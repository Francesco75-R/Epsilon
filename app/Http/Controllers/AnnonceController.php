<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Annonce;
use App\Models\AnnonceVue;
use App\Models\Favori;
use App\Models\Message;
use App\Models\Panier;
use App\Models\Signalement;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Exception;
use App\Support\Categories;
use Illuminate\Validation\Rule;

class AnnonceController extends Controller
{
    /**
     * Page d'accueil publique (index.blade.php) :
     * Affiche la liste globale des annonces filtrées dynamiquement avec comptages réels par catégorie.
     */
    public function index(Request $request)
    {
        $listingData = $this->buildFilteredListings($request);
        $categoryCounts = $this->getCategoryCounts();

        return view('index', array_merge($listingData, [
            'categoryCounts' => $categoryCounts,
        ]));
    }

    /**
     * Espace Membre (dashboard.blade.php) :
     * Affiche le tableau de bord connecté aux statistiques réelles (vues, messages, région principale)
     * et liste uniquement les annonces de l'utilisateur connecté.
     */
    public function dashboard(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        $user->syncVerificationStatus();

        // Si un compte client (ou non vérifié) tente d'accéder à la création d'annonce via ?tab=publier
        if ($request->query('tab') === 'publier' && !$user->canPublishAnnonce()) {
            return redirect()->route('verification.create')
                ->with('error', 'Vous devez avoir un compte vendeur vérifié pour pouvoir publier des annonces.');
        }

        $userId = (int) Auth::id();
        $myAnnonces = Annonce::where('user_id', $userId)->latest()->get();
        $myAnnonceIds = $myAnnonces->pluck('id');

        // 1. Vues totales & évolution réelle sur les 7 derniers jours vs 7 jours précédents
        $vuesTotales = (int) Annonce::where('user_id', $userId)->sum('vues');
        $vuesSemaineActuelle = $myAnnonceIds->isNotEmpty()
            ? AnnonceVue::whereIn('annonce_id', $myAnnonceIds)
                ->where('created_at', '>=', now()->subDays(7))
                ->count()
            : 0;
        $vuesSemainePrecedente = $myAnnonceIds->isNotEmpty()
            ? AnnonceVue::whereIn('annonce_id', $myAnnonceIds)
                ->whereBetween('created_at', [now()->subDays(14), now()->subDays(7)])
                ->count()
            : 0;

        if ($vuesSemainePrecedente > 0) {
            $evolutionVues = round((($vuesSemaineActuelle - $vuesSemainePrecedente) / $vuesSemainePrecedente) * 100, 1);
        } elseif ($vuesSemaineActuelle > 0) {
            $evolutionVues = 100.0;
        } else {
            $evolutionVues = 0.0;
        }

        // 2. Messages reçus & messages non lus réels depuis la table `messages`
        $messagesRecus = (int) Message::where('receiver_id', $userId)->count();
        $messagesNonLus = (int) Message::where('receiver_id', $userId)->where('lu', false)->count();

        // 3. Région principale (ville où l'utilisateur a le plus d'annonces -> sinon adresse -> sinon Togo National)
        $topRegion = Annonce::where('user_id', $userId)
            ->whereNotNull('lieu')
            ->where('lieu', '!=', '')
            ->selectRaw('lieu, COUNT(*) as total')
            ->groupBy('lieu')
            ->orderByDesc('total')
            ->first();

        if ($topRegion && !empty($topRegion->lieu)) {
            $regionPrincipale = $topRegion->lieu;
            $regionSousTexte = $topRegion->total . ' ' . __('annonce(s) publiée(s)');
        } elseif (!empty($user->adresse)) {
            $regionPrincipale = $user->adresse;
            $regionSousTexte = __('Basé sur votre profil');
        } else {
            $regionPrincipale = __('Togo National');
            $regionSousTexte = __('Diffusion partout au Togo');
        }

        return view('dashboard', compact(
            'user',
            'myAnnonces',
            'vuesTotales',
            'evolutionVues',
            'vuesSemaineActuelle',
            'messagesRecus',
            'messagesNonLus',
            'regionPrincipale',
            'regionSousTexte'
        ));
    }

    /**
     * Fiche publique détaillée d'une annonce (/annonces/{id}) avec comptage anti-spam des vues.
     */
    public function show(Request $request, $id)
    {
        $annonce = Annonce::with('user')->findOrFail($id);
        $this->trackAnnonceView($request, $annonce);

        return view('annonces.show', compact('annonce'));
    }

    public function connexionRequise(Request $request, Annonce $annonce, string $action)
    {
        abort_unless(Annonce::whereKey($annonce->getKey())->exists(), 404);

        $fiche = route('annonces.show', $annonce);

        if (Auth::check()) {
            return redirect($fiche);
        }

        $request->session()->put('url.intended', $fiche);

        $messages = [
            'favori' => __('Connectez-vous pour ajouter cette annonce à vos favoris.'),
            'signaler' => __('Connectez-vous pour signaler cette annonce.'),
        ];

        return redirect()->route('login')->with('info', $messages[$action]);
    }

    public function edit(Annonce $annonce)
    {
        Gate::authorize('update', $annonce);

        return view('annonces.edit', compact('annonce'));
    }

    public function photos(Annonce $annonce)
    {
        $isOwner = Auth::check() && (int) Auth::id() === (int) $annonce->user_id;
        if (!$isOwner) {
            // Les annonces sans champ de publication sont actuellement toutes publiées.
        }

        $photos = is_array($annonce->photos) ? $annonce->photos : [];
        $urls = array_values(array_map(fn ($photo) => $annonce->photoUrl($photo), $photos));

        return response()->json(['photos' => $urls]);
    }

    /**
     * Endpoint JSON léger appelé à l'ouverture de la fiche modale publique d'une annonce.
     */
    public function recordView(Request $request, $id)
    {
        $annonce = Annonce::find($id);
        if (!$annonce) {
            return response()->json(['recorded' => false], 404);
        }

        $recorded = $this->trackAnnonceView($request, $annonce);

        return response()->json([
            'recorded' => $recorded,
            'vues' => (int) $annonce->fresh()->vues,
        ]);
    }

    /**
     * Enregistre une visite unique sur une annonce (hors propriétaire, anti-spam 1 heure par IP/session).
     */
    private function trackAnnonceView(Request $request, Annonce $annonce): bool
    {
        $viewerId = Auth::check() ? (int) Auth::id() : null;

        // Ne jamais compter les visites du propriétaire de l'annonce lui-même
        if ($viewerId !== null && $viewerId === (int) $annonce->user_id) {
            return false;
        }

        $sessionKey = 'viewed_annonce_' . $annonce->id;
        if ($request->hasSession() && $request->session()->has($sessionKey)) {
            try {
                if (Carbon::parse($request->session()->get($sessionKey))->gt(now()->subHour())) {
                    return false;
                }
            } catch (\Throwable $e) {
                // Ignorer si valeur de session corrompue
            }
        }

        $ip = $request->ip();
        $recentDbView = AnnonceVue::where('annonce_id', $annonce->id)
            ->where('created_at', '>=', now()->subHour())
            ->where(function ($q) use ($viewerId, $ip) {
                if ($viewerId !== null) {
                    $q->where('user_id', $viewerId);
                }
                if (!empty($ip)) {
                    $viewerId !== null ? $q->orWhere('ip_address', $ip) : $q->where('ip_address', $ip);
                }
            })
            ->exists();

        if ($recentDbView) {
            if ($request->hasSession()) {
                $request->session()->put($sessionKey, now()->toIso8601String());
            }
            return false;
        }

        AnnonceVue::create([
            'annonce_id' => $annonce->id,
            'user_id' => $viewerId,
            'ip_address' => $ip,
            'created_at' => now(),
        ]);

        $annonce->increment('vues');

        if ($request->hasSession()) {
            $request->session()->put($sessionKey, now()->toIso8601String());
        }

        return true;
    }

    /**
     * Accès au formulaire de création d'annonce :
     * Redirige vers la vérification si l'utilisateur n'est pas un vendeur vérifié avec carte renseignée.
     */
    public function create()
    {
        $user = Auth::user();

        if (!$user || !$user->canPublishAnnonce()) {
            return redirect()->route('verification.create')
                ->with('error', 'Vous devez avoir un compte vendeur vérifié pour pouvoir publier des annonces.');
        }

        return redirect()->route('dashboard', ['tab' => 'publier']);
    }

    /**
     * Espace Client / Page Client (page_client.blade.php) :
     * - Sans identifiant (/page-client) : affiche toutes les annonces globales du marketplace
     *   avec recherche multi-critères, comptages exacts et actions Panier/Favoris.
     * - Avec identifiant (/page-client/{id}) : affiche la boutique d'un vendeur spécifique.
     */
    public function showClientProfile(Request $request, $id = null)
    {
        $isVendorShop = $id !== null;

        if ($isVendorShop) {
            $client = User::findOrFail($id);
            abort_unless($client->profil === 'vendeur', 404);
            $vendorId = (int) $client->id;
            $base = Annonce::with('user')->where('user_id', $vendorId);

            Categories::filtrer($base, $request->input('categorie'));

            $q = trim((string) $request->input('q', ''));
            if ($q !== '') {
                $base->where(function ($sous) use ($q) {
                    $sous->where('titre', 'like', '%' . $q . '%')
                        ->orWhere('description', 'like', '%' . $q . '%');
                });
            }

            $annonces = $base->latest()->paginate(12)->withQueryString();
            $comptes = Categories::comptes($vendorId);

            return view('boutique', [
                'vendeur' => $client,
                'annonces' => $annonces,
                'comptes' => $comptes,
            ]);
        } elseif (Auth::check()) {
            $client = Auth::user();
            $vendorId = null;
        } else {
            return redirect()->route('login')->with('error', 'Veuillez vous connecter pour accéder à votre espace.');
        }

        $listingData = $this->buildFilteredListings($request, $vendorId);
        $categoryCounts = $this->getCategoryCounts($vendorId);

        return view('page_client', array_merge($listingData, [
            'client' => $client,
            'isVendorShop' => $isVendorShop,
            'categoryCounts' => $categoryCounts,
        ]));
    }

    /**
     * Construit la requête filtrée des annonces (recherche avancée multi-champs,
     * pluriels, synonymes sémantiques, tri par pertinence, catégorie, lieu).
     */
    private function buildFilteredListings(Request $request, ?int $vendorId = null): array
    {
        $query = Annonce::with('user');

        if ($vendorId !== null) {
            $query->where('user_id', $vendorId);
        }

        $hasActiveFilters = false;

        // 1. Filtrage par mot-clé (multi-champs, insensible casse/accents, pluriels & synonymes)
        $keyword = trim((string) $request->input('q', ''));
        $relevanceSqlParts = [];
        $relevanceBindings = [];

        if ($keyword !== '') {
            $hasActiveFilters = true;
            $tokens = $this->extractSearchTokens($keyword);
            $directTextRoots = [];
            $semanticCategories = [];

            $query->where(function ($outer) use ($tokens, &$directTextRoots, &$semanticCategories) {
                foreach ($tokens as $token) {
                    $expanded = $this->expandSearchToken($token);
                    $directTextRoots = array_merge($directTextRoots, $expanded['direct']);
                    $semanticCategories = array_merge($semanticCategories, $expanded['categories']);

                    $outer->where(function ($sub) use ($expanded) {
                        foreach ($expanded['terms'] as $term) {
                            $escaped = $this->escapeLike($term);
                            $sub->orWhere('titre', 'LIKE', "%{$escaped}%")
                                ->orWhere('description', 'LIKE', "%{$escaped}%")
                                ->orWhere('categorie', 'LIKE', "%{$escaped}%")
                                ->orWhere('etat', 'LIKE', "%{$escaped}%")
                                ->orWhere('lieu', 'LIKE', "%{$escaped}%");
                        }

                        foreach ($expanded['categories'] as $catTerm) {
                            $escapedCat = $this->escapeLike($catTerm);
                            $sub->orWhere('categorie', 'LIKE', "%{$escapedCat}%");
                        }
                    });
                }
            });

            // Construction du score de pertinence paramétré : titre > catégorie > description > lieu/état
            $phraseVariants = $this->uniqueNormalizedVariants([$keyword, $this->stripAccents($keyword)]);
            foreach ($phraseVariants as $phrase) {
                $escapedPhrase = $this->escapeLike($phrase);
                $relevanceSqlParts[] = '(CASE WHEN titre LIKE ? THEN 120 ELSE 0 END)';
                $relevanceBindings[] = "%{$escapedPhrase}%";
                $relevanceSqlParts[] = '(CASE WHEN categorie LIKE ? THEN 30 ELSE 0 END)';
                $relevanceBindings[] = "%{$escapedPhrase}%";
                $relevanceSqlParts[] = '(CASE WHEN description LIKE ? THEN 15 ELSE 0 END)';
                $relevanceBindings[] = "%{$escapedPhrase}%";
            }

            foreach (array_slice(array_values(array_unique($directTextRoots)), 0, 12) as $root) {
                $escapedRoot = $this->escapeLike($root);
                $relevanceSqlParts[] = '(CASE WHEN titre LIKE ? THEN 40 ELSE 0 END)';
                $relevanceBindings[] = "%{$escapedRoot}%";
                $relevanceSqlParts[] = '(CASE WHEN categorie LIKE ? THEN 18 ELSE 0 END)';
                $relevanceBindings[] = "%{$escapedRoot}%";
                $relevanceSqlParts[] = '(CASE WHEN description LIKE ? THEN 8 ELSE 0 END)';
                $relevanceBindings[] = "%{$escapedRoot}%";
                $relevanceSqlParts[] = '(CASE WHEN lieu LIKE ? OR etat LIKE ? THEN 4 ELSE 0 END)';
                $relevanceBindings[] = "%{$escapedRoot}%";
                $relevanceBindings[] = "%{$escapedRoot}%";
            }

            foreach (array_slice(array_values(array_unique($semanticCategories)), 0, 10) as $semCat) {
                $escapedSemCat = $this->escapeLike($semCat);
                $relevanceSqlParts[] = '(CASE WHEN categorie LIKE ? THEN 14 ELSE 0 END)';
                $relevanceBindings[] = "%{$escapedSemCat}%";
            }
        }

        // 2. Filtrage par catégorie (supporte libellés BDD et alias UI)
        $cat = trim((string) $request->input('categorie', ''));
        $catLower = mb_strtolower($cat, 'UTF-8');
        if ($cat !== '' && $catLower !== 'all' && !str_contains($catLower, 'toutes')) {
            $hasActiveFilters = true;
            Categories::filtrer($query, $cat);
        }

        // 3. Filtrage par localisation / ville
        $lieu = trim((string) $request->input('lieu', ''));
        $lieuLower = mb_strtolower($lieu, 'UTF-8');
        if ($lieu !== '' && !str_contains($lieuLower, 'tout le togo')) {
            $hasActiveFilters = true;
            $lieuVariants = $this->uniqueNormalizedVariants([$lieu, $this->stripAccents($lieu)]);
            $query->where(function ($q) use ($lieuVariants) {
                foreach ($lieuVariants as $lv) {
                    $escapedLieu = $this->escapeLike($lv);
                    $q->orWhere('lieu', 'LIKE', "%{$escapedLieu}%");
                }
            });
        }

        $totalCount = (clone $query)->count();

        if (!empty($relevanceSqlParts)) {
            $query->orderByRaw('(' . implode(' + ', $relevanceSqlParts) . ') DESC', $relevanceBindings);
        }

        $showAll = $request->boolean('all') || $request->input('limit') === 'all' || $hasActiveFilters;
        $limit = $request->input('limit');

        if (!$showAll && (!$limit || !is_numeric($limit))) {
            $query->take(10);
        } elseif (is_numeric($limit)) {
            $query->take((int) $limit);
        }

        $annonces = $query->latest()->get();

        return compact('annonces', 'totalCount', 'showAll', 'hasActiveFilters');
    }

    /**
     * Découpe la saisie en mots pertinents en ignorant les mots-outils si d'autres mots existent.
     *
     * @return list<string>
     */
    private function extractSearchTokens(string $search): array
    {
        $normalizedSpaces = preg_replace('/\s+/u', ' ', trim($search)) ?? trim($search);
        $rawTokens = array_values(array_filter(
            explode(' ', $normalizedSpaces),
            fn (string $t) => $t !== ''
        ));

        $stopWords = [
            'de', 'du', 'des', 'd', 'la', 'le', 'les', 'l',
            'un', 'une', 'et', 'ou', 'à', 'a', 'au', 'aux',
            'en', 'pour', 'par', 'avec', 'sur', 'dans', 'chez',
            'the', 'and', 'for', 'with', 'of', 'in',
        ];

        $meaningful = array_values(array_filter($rawTokens, function (string $token) use ($stopWords): bool {
            $lower = mb_strtolower($this->stripAccents($token), 'UTF-8');
            return !in_array($lower, $stopWords, true);
        }));

        return !empty($meaningful) ? $meaningful : $rawTokens;
    }

    /**
     * Génère les variantes singulier/pluriel, sans accents et les synonymes/catégories d'un mot-clé.
     *
     * @return array{direct: list<string>, terms: list<string>, categories: list<string>}
     */
    private function expandSearchToken(string $token): array
    {
        $clean = trim($token);
        $lower = mb_strtolower($clean, 'UTF-8');
        $ascii = $this->stripAccents($lower);

        $directVariants = [$clean, $lower, $ascii];

        // Gestion Singulier / Pluriel (retrait du 's' ou 'x' final, plus racines -aux/-eaux)
        foreach ([$lower, $ascii] as $base) {
            if (mb_strlen($base, 'UTF-8') > 3) {
                if (str_ends_with($base, 's') || str_ends_with($base, 'x')) {
                    $root = mb_substr($base, 0, -1, 'UTF-8');
                    $directVariants[] = $root;
                }
                if (str_ends_with($base, 'aux') && mb_strlen($base, 'UTF-8') > 4) {
                    $directVariants[] = mb_substr($base, 0, -3, 'UTF-8') . 'al';
                }
                if (str_ends_with($base, 'eaux') && mb_strlen($base, 'UTF-8') > 5) {
                    $directVariants[] = mb_substr($base, 0, -1, 'UTF-8');
                }
            } elseif (mb_strlen($base, 'UTF-8') === 3 && str_ends_with($base, 's')) {
                // Ex: "pcs" -> "pc"
                $directVariants[] = mb_substr($base, 0, -1, 'UTF-8');
            }
        }

        $directVariants = $this->uniqueNormalizedVariants($directVariants);
        $expandedTerms = $directVariants;
        $expandedCategories = [];

        // Dictionnaire intelligent de synonymes et catégories
        $dictionary = [
            'vehicules' => [
                'triggers' => [
                    'voiture', 'auto', 'automobile', 'vehicule', 'moto', 'camion',
                    '4x4', 'suv', 'berline', 'toyota', 'mercedes', 'peugeot',
                    'hyundai', 'honda', 'nissan', 'kia',
                ],
                'categories' => ['Véhicules', 'Vehicules'],
                'terms' => ['voiture', 'véhicule', 'vehicule', 'auto'],
            ],
            'mode' => [
                'triggers' => [
                    'chaussure', 'basket', 'sneaker', 'nike', 'adidas', 'puma',
                    'jordan', 'sandale', 'talon', 'botte', 'habit', 'vetement',
                    'robe', 'pantalon', 'chemise', 't-shirt', 'tshirt', 'sac', 'montre',
                    'mode', 'beaute',
                ],
                'categories' => ['Mode', 'Mode & Beauté', 'Chaussures', 'Vêtements', 'Vetements'],
                'terms' => ['chaussure', 'vêtement', 'vetement', 'mode', 'basket'],
            ],
            'immobilier' => [
                'triggers' => [
                    'maison', 'appartement', 'chambre', 'salon', 'studio', 'villa',
                    'terrain', 'parcelle', 'immeuble', 'boutique', 'magasin',
                    'bureau', 'location', 'louer', 'immobilier',
                ],
                'categories' => ['Immobilier'],
                'terms' => [],
            ],
            'electronique' => [
                'triggers' => [
                    'telephone', 'portable', 'smartphone', 'iphone', 'samsung',
                    'tecno', 'infinix', 'ordinateur', 'pc', 'laptop', 'macbook',
                    'tablette', 'tv', 'television', 'frigo', 'climatiseur',
                    'electronique', 'high-tech', 'tech',
                ],
                'categories' => ['Électronique', 'Electronique', 'Smartphones & Tech', 'Tech'],
                'terms' => ['téléphone', 'telephone', 'smartphone', 'électronique', 'electronique'],
            ],
            'maison' => [
                'triggers' => [
                    'meuble', 'canape', 'lit', 'matelas', 'table',
                    'chaise', 'armoire', 'fauteuil', 'cuisine', 'deco',
                ],
                'categories' => ['Maison', 'Mode & Maison'],
                'terms' => ['meuble', 'maison'],
            ],
        ];

        $asciiCandidates = array_map(
            fn (string $v) => mb_strtolower($this->stripAccents($v), 'UTF-8'),
            $directVariants
        );

        foreach ($dictionary as $group) {
            $matched = false;
            foreach ($asciiCandidates as $candidate) {
                foreach ($group['triggers'] as $trigger) {
                    if ($candidate === $trigger || str_contains($candidate, $trigger)) {
                        $matched = true;
                        break 2;
                    }
                }
            }

            if ($matched) {
                $expandedCategories = array_merge($expandedCategories, $group['categories']);
                $expandedTerms = array_merge($expandedTerms, $group['terms']);
            }
        }

        return [
            'direct' => $directVariants,
            'terms' => $this->uniqueNormalizedVariants($expandedTerms),
            'categories' => $this->uniqueNormalizedVariants($expandedCategories),
        ];
    }

    /**
     * Déduplique les chaînes non vides tout en conservant la casse d'origine pour les variantes distinctes.
     *
     * @param  array<int, string>  $values
     * @return list<string>
     */
    private function uniqueNormalizedVariants(array $values): array
    {
        $seen = [];
        $out = [];
        foreach ($values as $val) {
            $trimmed = trim($val);
            if ($trimmed === '') {
                continue;
            }
            $key = mb_strtolower($trimmed, 'UTF-8');
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $out[] = $trimmed;
            }
        }

        return $out;
    }

    /**
     * Supprime les accents d'une chaîne pour une recherche tolérante.
     */
    private function stripAccents(string $text): string
    {
        return strtr($text, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a', 'å' => 'a',
            'À' => 'A', 'Â' => 'A', 'Ä' => 'A', 'Á' => 'A', 'Ã' => 'A', 'Å' => 'A',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E',
            'î' => 'i', 'ï' => 'i', 'ì' => 'i', 'í' => 'i',
            'Î' => 'I', 'Ï' => 'I', 'Ì' => 'I', 'Í' => 'I',
            'ô' => 'o', 'ö' => 'o', 'ò' => 'o', 'ó' => 'o', 'õ' => 'o', 'ø' => 'o',
            'Ô' => 'O', 'Ö' => 'O', 'Ò' => 'O', 'Ó' => 'O', 'Õ' => 'O', 'Ø' => 'O',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u',
            'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U', 'Ú' => 'U',
            'ç' => 'c', 'Ç' => 'C',
            'ñ' => 'n', 'Ñ' => 'N',
            'ÿ' => 'y', 'Ÿ' => 'Y',
            'œ' => 'oe', 'Œ' => 'OE',
            'æ' => 'ae', 'Æ' => 'AE',
        ]);
    }

    /**
     * Calcule les comptages exacts par catégorie en base de données.
     */
    private function getCategoryCounts(?int $vendorId = null): array
    {
        $base = fn () => $vendorId !== null ? Annonce::where('user_id', $vendorId) : Annonce::query();
        $rows = $base()
            ->selectRaw('categorie as valeur, COUNT(*) as n')
            ->groupBy('categorie')
            ->pluck('n', 'valeur');

        $counts = array_fill_keys(Categories::slugs(), 0);
        $counts['_autres'] = 0;
        $counts['_total'] = 0;
        foreach ($rows as $valeur => $n) {
            $slug = Categories::slugPour((string) $valeur);
            $counts[$slug ?? '_autres'] += (int) $n;
            $counts['_total'] += (int) $n;
        }
        $counts['total'] = $counts['_total'];
        $counts['vehicules'] = $counts['vehicules'];
        $counts['immo'] = $counts['immobilier'];
        $counts['tech'] = $counts['electronique'];
        $counts['mode'] = $counts['mode-beaute'];
        $counts['maison'] = $counts['maison'];
        $counts['services'] = $counts['services'];
        return $counts;
    }

    /**
     * Applique un filtre de catégorie tolérant sur une requête Eloquent.
     */
    private function applyCategoryConstraint($q, string $cat): void
    {
        $lower = mb_strtolower(trim($cat), 'UTF-8');
        $escaped = $this->escapeLike(trim($cat));

        if (str_contains($lower, 'véhicule') || str_contains($lower, 'vehicule') || str_contains($lower, 'auto') || str_contains($lower, 'moto')) {
            $q->where('categorie', 'LIKE', '%Véhicule%')
              ->orWhere('categorie', 'LIKE', '%Vehicule%')
              ->orWhere('categorie', 'LIKE', '%Auto%')
              ->orWhere('categorie', 'LIKE', '%Moto%');
        } elseif (str_contains($lower, 'immo')) {
            $q->where('categorie', 'LIKE', '%Immo%');
        } elseif (str_contains($lower, 'tech') || str_contains($lower, 'électro') || str_contains($lower, 'electro') || str_contains($lower, 'smartphone') || str_contains($lower, 'infor')) {
            $q->where('categorie', 'LIKE', '%Tech%')
              ->orWhere('categorie', 'LIKE', '%Smartphone%')
              ->orWhere('categorie', 'LIKE', '%Électronique%')
              ->orWhere('categorie', 'LIKE', '%Electronique%')
              ->orWhere('categorie', 'LIKE', '%Infor%');
        } elseif (str_contains($lower, 'mode') && str_contains($lower, 'maison')) {
            $q->where('categorie', 'LIKE', '%Mode%')
              ->orWhere('categorie', 'LIKE', '%Beauté%')
              ->orWhere('categorie', 'LIKE', '%Beaute%')
              ->orWhere('categorie', 'LIKE', '%Vêtement%')
              ->orWhere('categorie', 'LIKE', '%Maison%')
              ->orWhere('categorie', 'LIKE', '%Meuble%');
        } elseif (str_contains($lower, 'mode') || str_contains($lower, 'beauté') || str_contains($lower, 'beaute') || str_contains($lower, 'vêtement') || str_contains($lower, 'vetement') || str_contains($lower, 'chaussure')) {
            $q->where('categorie', 'LIKE', '%Mode%')
              ->orWhere('categorie', 'LIKE', '%Beauté%')
              ->orWhere('categorie', 'LIKE', '%Beaute%')
              ->orWhere('categorie', 'LIKE', '%Vêtement%')
              ->orWhere('categorie', 'LIKE', '%Vetement%')
              ->orWhere('categorie', 'LIKE', '%Chaussure%');
        } elseif (str_contains($lower, 'maison') || str_contains($lower, 'meuble') || str_contains($lower, 'déco') || str_contains($lower, 'deco')) {
            $q->where('categorie', 'LIKE', '%Maison%')
              ->orWhere('categorie', 'LIKE', '%Meuble%')
              ->orWhere('categorie', 'LIKE', '%Déco%');
        } elseif (str_contains($lower, 'service') || str_contains($lower, 'emploi')) {
            $q->where('categorie', 'LIKE', '%Service%')
              ->orWhere('categorie', 'LIKE', '%Emploi%');
        } else {
            $q->where('categorie', 'LIKE', "%{$escaped}%");
        }
    }

    /**
     * Échappe les jokers LIKE SQL (%, _, \).
     */
    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    /**
     * Publication d'une nouvelle annonce (Store).
     * Stocke les photos physiques dans public/produit/ (jusqu'à 5 photos).
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        // Restriction stricte : seul un compte vendeur vérifié avec carte renseignée peut publier
        if (!$user || !$user->canPublishAnnonce()) {
            return redirect()->route('verification.create')
                ->with('error', 'Vous devez avoir un compte vendeur vérifié pour pouvoir publier des annonces.');
        }

        $messages = [
            'titre.required' => 'Le titre de l\'annonce est obligatoire.',
            'titre.max' => 'Le titre ne peut dépasser 150 caractères.',
            'categorie.required' => 'Veuillez sélectionner une catégorie.',
            'etat.required' => 'Veuillez indiquer l\'état du produit.',
            'lieu.required' => 'Le lieu / emplacement est obligatoire.',
            'photos.required' => 'Veuillez ajouter au moins une photo pour illustrer votre annonce.',
            'photos.min' => 'Veuillez ajouter au moins une photo.',
            'photos.max' => 'Vous ne pouvez pas envoyer plus de 5 photos par annonce.',
            'photos.*.image' => 'Chaque fichier doit être une image valide.',
            'photos.*.mimes' => 'Formats acceptés : JPG, JPEG, PNG, WEBP.',
            'photos.*.max' => 'Chaque photo ne doit pas dépasser 5 Mo.',
            'prix.required' => 'Le prix est obligatoire.',
            'prix.numeric' => 'Le prix doit être un nombre valide.',
            'prix.min' => 'Le prix doit être supérieur ou égal à 0.',
            'stock.required' => 'La quantité disponible en stock est obligatoire.',
            'stock.integer' => 'La quantité disponible doit être un nombre entier.',
            'stock.min' => 'La quantité disponible doit être d\'au moins 1.',
            'description.required' => 'La description détaillée est obligatoire.',
            'description.min' => 'La description doit comporter au moins 10 caractères.',
        ];

        $request->validate([
            'titre' => 'required|string|max:150',
            'categorie' => ['required', Rule::in(Categories::slugs())],
            'etat' => 'required|string',
            'lieu' => 'required|string|max:100',
            'photos' => 'required|array|min:1|max:5',
            'photos.*' => 'image|mimes:jpeg,jpg,png,webp|max:10240',
            'prix' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:1',
            'description' => 'required|string|min:10',
        ], $messages);

        try {
            $photoPaths = [];

            if ($request->hasFile('photos')) {
                // Les photos reçues respectent l'ordre ordonné par le glisser-déposer
                foreach ($request->file('photos') as $photo) {
                    $filename = time() . '_' . uniqid() . '.' . $photo->getClientOriginalExtension();
                    $storedPath = $photo->storeAs('produit', $filename, config('filesystems.media_disk'));
                    if ($storedPath === false) {
                        throw new \RuntimeException('Impossible d’enregistrer une photo de l’annonce.');
                    }
                    $photoPaths[] = $storedPath;
                }
            }

            // Normalisation de l'état
            $etat = $this->normalizeEtat($request->etat);

            $annonce = Annonce::create([
                'user_id' => Auth::id(),
                'titre' => trim($request->titre),
                'categorie' => Categories::valeurStockee($request->string('categorie')->toString()),
                'etat' => $etat,
                'lieu' => trim($request->lieu),
                'photos' => $photoPaths,
                'prix' => (int) $request->prix,
                'stock' => (int) $request->stock,
                'description' => trim($request->description),
            ]);

            if (request()->expectsJson() || request()->is('api/*')) {
                return response()->json([
                    'status' => 'success',
                    'code' => 201,
                    'message' => 'Félicitations ! Votre annonce « ' . $annonce->titre . ' » a été publiée avec succès.',
                    'data' => $annonce,
                ], 201);
            }

            return redirect()->route('dashboard', ['tab' => 'mes-annonces'])
                ->with('success', 'Félicitations ! Votre annonce « ' . $annonce->titre . ' » a été publiée avec succès.');

        } catch (Exception $e) {
            Log::error('Erreur publication annonce : ' . $e->getMessage(), ['exception' => $e]);

            if (request()->expectsJson() || request()->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'code' => 500,
                    'message' => 'Une erreur interne est survenue lors de la publication de votre annonce.'
                ], 500);
            }

            return redirect()->back()
                ->withInput()
                ->with('error', 'Une erreur inattendue est survenue lors de la publication de votre annonce. Veuillez réessayer.');
        }
    }

    /**
     * Met à jour une annonce existante (notamment son prix, sa description et son stock).
     */
    public function update(Request $request, Annonce $annonce)
    {
        Gate::authorize('update', $annonce);

        $request->validate([
            'titre' => 'required|string|max:150',
            'categorie' => ['required', Rule::in(Categories::slugs())],
            'etat' => 'required|string',
            'lieu' => 'required|string|max:100',
            'prix' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:1',
            'description' => 'required|string|min:10',
            'photos' => 'nullable|array|max:5',
            'photos.*' => 'image|mimes:jpeg,jpg,png,webp|max:10240',
            'supprimer_photos' => 'nullable|array',
            'photo_principale' => 'nullable|string',
        ], [
            'titre.required' => 'Le titre de l\'annonce est obligatoire.',
            'categorie.required' => 'Veuillez sélectionner une catégorie.',
            'etat.required' => 'Veuillez indiquer l\'état du produit.',
            'lieu.required' => 'Le lieu est obligatoire.',
            'prix.required' => 'Le prix est obligatoire.',
            'prix.numeric' => 'Le prix doit être un nombre valide.',
            'prix.min' => 'Le prix doit être supérieur ou égal à 0.',
            'stock.required' => 'La quantité disponible en stock est obligatoire.',
            'stock.integer' => 'La quantité disponible doit être un nombre entier.',
            'stock.min' => 'La quantité disponible doit être d\'au moins 1.',
            'description.required' => 'La description détaillée est obligatoire.',
            'description.min' => 'La description doit comporter au moins 10 caractères.',
        ]);

        try {
            $hasActiveOrder = \App\Models\CommandeItem::where('annonce_id', $annonce->id)
                ->whereHas('sousCommande', function ($query) {
                    $query->where('legacy', false)
                        ->whereNotIn('statut', ['livree', 'annulee', 'remboursee']);
                })
                ->exists();

            if ($hasActiveOrder && (int) $request->prix !== (int) $annonce->prix) {
                return back()->withInput()->with('error', __('Le prix ne peut pas être modifié pendant une commande en cours.'));
            }

            $currentPhotos = is_array($annonce->photos) ? $annonce->photos : [];
            $removed = $request->input('supprimer_photos', []);
            $currentPhotos = array_values(array_filter($currentPhotos, fn ($photo) => !in_array($photo, $removed, true)));

            if ($request->hasFile('photos')) {
                foreach ($request->file('photos') as $photo) {
                    $filename = time() . '_' . uniqid() . '.' . $photo->getClientOriginalExtension();
                    $storedPath = $photo->storeAs('produit', $filename, config('filesystems.media_disk'));
                    if ($storedPath === false) {
                        throw new \RuntimeException('Impossible d’enregistrer une photo de l’annonce.');
                    }
                    $currentPhotos[] = $storedPath;
                }
            }

            if (empty($currentPhotos)) {
                $currentPhotos = ['photo/default.png'];
            }

            $main = $request->input('photo_principale');
            if (is_string($main) && in_array($main, $currentPhotos, true)) {
                $currentPhotos = array_values(array_filter($currentPhotos, fn ($photo) => $photo !== $main));
                array_unshift($currentPhotos, $main);
            }

            foreach ($removed as $removedPhoto) {
                if ($removedPhoto !== 'photo/default.png' && !str_starts_with((string) $removedPhoto, 'http')) {
                    Storage::disk(config('filesystems.media_disk'))->delete(ltrim((string) $removedPhoto, '/'));
                }
            }

            $annonce->update([
                'titre' => trim($request->titre),
                'categorie' => Categories::valeurStockee($request->string('categorie')->toString()),
                'etat' => $this->normalizeEtat($request->etat),
                'lieu' => trim($request->lieu),
                'prix' => (int) $request->prix,
                'stock' => (int) $request->stock,
                'description' => trim($request->description),
                'photos' => $currentPhotos,
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'code' => 200,
                    'message' => 'L\'annonce « ' . $annonce->titre . ' » a été mise à jour avec succès.',
                    'data' => $annonce->fresh(),
                ], 200);
            }

            return redirect()->route('dashboard', ['tab' => 'mes-annonces'])
                ->with('success', 'L\'annonce « ' . $annonce->titre . ' » a été mise à jour avec succès.');
        } catch (\Throwable $e) {
            Log::error('Erreur modification annonce ID ' . $annonce->id . ' : ' . $e->getMessage(), ['exception' => $e]);

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'code' => 500,
                    'message' => 'Une erreur interne est survenue lors de la modification de l\'annonce.'
                ], 500);
            }

            return redirect()->route('dashboard', ['tab' => 'mes-annonces'])
                ->with('error', 'Une erreur inattendue est survenue lors de la modification de l\'annonce.');
        }
    }

    /**
     * Normalise le libellé d'état du produit vers 'Neuf' ou 'Usagé'.
     */
    private function normalizeEtat(string $etat): string
    {
        $lower = strtolower($etat);
        if (str_contains($lower, 'neuf')) {
            return 'Neuf';
        }
        if (str_contains($lower, 'usage') || str_contains($lower, 'usagé') || str_contains($lower, 'occasion')) {
            return 'Usagé';
        }

        return $etat;
    }

    /**
     * Suppression d'une annonce appartenant à l'utilisateur connecté.
     * Gère explicitement 404 (Introuvable), 403 (Non autorisé) et 500 (Erreur serveur).
     */
    public function destroy($id)
    {
        $annonce = Annonce::find($id);

        if (!$annonce) {
            if (request()->expectsJson() || request()->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'code' => 404,
                    'message' => 'L\'annonce demandée est introuvable ou a déjà été supprimée.'
                ], 404);
            }
            abort(404, 'L\'annonce demandée est introuvable.');
        }

        // Vérification d'autorisation (403 Forbidden)
        if ($annonce->user_id !== Auth::id()) {
            if (request()->expectsJson() || request()->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'code' => 403,
                    'message' => 'Action non autorisée. Vous n\'êtes pas le propriétaire de cette annonce.'
                ], 403);
            }
            abort(403, 'Action non autorisée. Vous n\'avez pas les droits pour supprimer cette annonce.');
        }

        $hasActiveOrder = \App\Models\CommandeItem::where('annonce_id', $annonce->id)
            ->whereHas('sousCommande', function ($query) {
                $query->where('legacy', false)
                    ->whereNotIn('statut', ['livree', 'annulee', 'remboursee']);
            })
            ->exists();

        if ($hasActiveOrder) {
            if (request()->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'code' => 409,
                    'message' => __('Cette annonce ne peut pas être supprimée pendant une commande en cours.')
                ], 409);
            }
            return redirect()->back()->with('error', __('Cette annonce ne peut pas être supprimée pendant une commande en cours.'));
        }

        try {
            // Suppression des fichiers physiques des photos (sans jamais supprimer l'image par défaut)
            if (is_array($annonce->photos)) {
                foreach ($annonce->photos as $path) {
                    if (str_contains((string) $path, 'default.png')) {
                        continue;
                    }
                    if (!str_starts_with((string) $path, 'http')) {
                        Storage::disk(config('filesystems.media_disk'))->delete(ltrim((string) $path, '/'));
                    }
                }
            }

            Panier::where('annonce_id', $annonce->id)->delete();
            Favori::where('annonce_id', $annonce->id)->delete();
            AnnonceVue::where('annonce_id', $annonce->id)->delete();
            Message::where('annonce_id', $annonce->id)->update(['annonce_id' => null]);
            $signalementsLies = Signalement::where('annonce_id', $annonce->id)->get();
            foreach ($signalementsLies as $sig) {
                if ($sig->preuve && !str_starts_with($sig->preuve, 'http')) {
                    $preuvePath = ltrim($sig->preuve, '/');
                    if (str_starts_with($preuvePath, 'storage/')) {
                        $preuvePath = substr($preuvePath, strlen('storage/'));
                    }
                    Storage::disk(config('filesystems.media_disk'))->delete($preuvePath);
                }
            }
            Signalement::where('annonce_id', $annonce->id)->delete();

            $annonce->delete();

            if (request()->expectsJson() || request()->is('api/*')) {
                return response()->json([
                    'status' => 'success',
                    'code' => 200,
                    'message' => 'L\'annonce a été supprimée avec succès.'
                ], 200);
            }

            return redirect()->route('dashboard', ['tab' => 'mes-annonces'])
                ->with('success', 'L\'annonce a été supprimée avec succès.');
        } catch (\Throwable $e) {
            Log::error('Erreur suppression annonce ID ' . $id . ' : ' . $e->getMessage(), ['exception' => $e]);

            if (request()->expectsJson() || request()->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'code' => 500,
                    'message' => 'Une erreur interne est survenue lors de la suppression de l\'annonce.'
                ], 500);
            }

            return redirect()->route('dashboard', ['tab' => 'mes-annonces'])
                ->with('error', 'Une erreur inattendue est survenue lors de la suppression de l\'annonce.');
        }
    }
}
