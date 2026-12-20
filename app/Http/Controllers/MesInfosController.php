<?php

namespace App\Http\Controllers;

use App\Models\VendeurCompteBancaire;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class MesInfosController extends Controller
{
    /**
     * Affiche « Mes infos » (réservé aux comptes vendeurs) avec statut et gestion du RIB bancaire.
     */
    public function index()
    {
        $user = Auth::user();
        if (!$user || ($user->profil ?? 'client') !== 'vendeur') {
            abort(403, __('Espace réservé aux comptes vendeurs.'));
        }

        $comptes = VendeurCompteBancaire::where('user_id', $user->id)->latest()->get();
        $hasRib = $comptes->isNotEmpty();

        return view('mes-infos', compact('user', 'comptes', 'hasRib'));
    }

    /**
     * Enregistre un nouveau RIB bancaire après confirmation du mot de passe actuel.
     */
    public function storeRib(Request $request)
    {
        $user = Auth::user();
        if (!$user || ($user->profil ?? 'client') !== 'vendeur') {
            abort(403, __('Espace réservé aux comptes vendeurs.'));
        }

        $validated = $request->validate([
            'titulaire' => ['required', 'string', 'min:2', 'max:120'],
            'nom_banque' => ['required', 'string', 'min:2', 'max:120'],
            'rib' => ['required', 'string', 'min:8', 'max:64'],
            'pays' => ['required', 'string', 'min:2', 'max:60'],
            'current_password' => ['required', 'string'],
        ], [
            'titulaire.required' => __('Le nom du titulaire du compte est requis.'),
            'nom_banque.required' => __('Le nom de la banque est requis.'),
            'rib.required' => __('Le numéro RIB / IBAN est requis.'),
            'rib.min' => __('Le RIB / IBAN doit comporter au moins 8 caractères.'),
            'current_password.required' => __('Veuillez confirmer votre mot de passe actuel.'),
        ]);

        if (!Hash::check((string) $validated['current_password'], (string) $user->password)) {
            return redirect()->route('mes-infos.index')
                ->withInput($request->except(['current_password', 'rib']))
                ->withErrors(['current_password' => __('Le mot de passe actuel est incorrect.')]);
        }

        $cleanRib = $this->normalizeRib($validated['rib']);
        if ($cleanRib === null) {
            return redirect()->route('mes-infos.index')
                ->withInput($request->except(['current_password']))
                ->withErrors(['rib' => __('Le RIB / IBAN ne doit contenir que des lettres et des chiffres (minimum 8 caractères).')]);
        }

        $compte = VendeurCompteBancaire::create([
            'user_id' => $user->id,
            'titulaire' => trim($validated['titulaire']),
            'nom_banque' => trim($validated['nom_banque']),
            'rib' => $cleanRib,
            'rib_last4' => substr($cleanRib, -4),
            'pays' => trim($validated['pays']),
        ]);

        $this->sendRibAlertEmail($user->email, trim("{$user->prenom} {$user->nom}"), 'ajouté', $compte);

        return redirect()->route('mes-infos.index')
            ->with('success', __('RIB enregistré en toute sécurité (:masked). Les prochains virements automatiques utiliseront ce compte.', [
                'masked' => $compte->maskedRib(),
            ]));
    }

    /**
     * Met à jour un RIB bancaire existant (autorisé même avec virements en cours car rib_snapshot protège les anciens).
     */
    public function updateRib(Request $request, VendeurCompteBancaire $compte)
    {
        $user = Auth::user();
        if (!$user || !Gate::allows('manage', $compte)) {
            abort(403, __('Espace réservé aux comptes vendeurs.'));
        }

        $validated = $request->validate([
            'titulaire' => ['required', 'string', 'min:2', 'max:120'],
            'nom_banque' => ['required', 'string', 'min:2', 'max:120'],
            'rib' => ['required', 'string', 'min:8', 'max:64'],
            'pays' => ['required', 'string', 'min:2', 'max:60'],
            'current_password' => ['required', 'string'],
        ], [
            'current_password.required' => __('Veuillez confirmer votre mot de passe actuel.'),
        ]);

        if (!Hash::check((string) $validated['current_password'], (string) $user->password)) {
            return redirect()->route('mes-infos.index')
                ->withErrors(['current_password' => __('Le mot de passe actuel est incorrect.')]);
        }

        $cleanRib = $this->normalizeRib($validated['rib']);
        if ($cleanRib === null) {
            return redirect()->route('mes-infos.index')
                ->withErrors(['rib' => __('Format de RIB / IBAN invalide.')]);
        }

        $compte->update([
            'titulaire' => trim($validated['titulaire']),
            'nom_banque' => trim($validated['nom_banque']),
            'rib' => $cleanRib,
            'rib_last4' => substr($cleanRib, -4),
            'pays' => trim($validated['pays']),
        ]);

        $this->sendRibAlertEmail($user->email, trim("{$user->prenom} {$user->nom}"), 'modifié', $compte);

        return redirect()->route('mes-infos.index')
            ->with('success', __('Coordonnées bancaires mises à jour (:masked). Les virements déjà générés conservent leur RIB figé d\'origine.', [
                'masked' => $compte->maskedRib(),
            ]));
    }

    /**
     * Supprime un RIB bancaire après confirmation du mot de passe actuel.
     */
    public function destroyRib(Request $request, VendeurCompteBancaire $compte)
    {
        $user = Auth::user();
        if (!$user || !Gate::allows('manage', $compte)) {
            abort(403, __('Espace réservé aux comptes vendeurs.'));
        }

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
        ], [
            'current_password.required' => __('Veuillez confirmer votre mot de passe actuel.'),
        ]);

        if (!Hash::check((string) $validated['current_password'], (string) $user->password)) {
            return redirect()->route('mes-infos.index')
                ->withErrors(['current_password' => __('Le mot de passe actuel est incorrect.')]);
        }

        $masked = $compte->maskedRib();
        $bankName = $compte->nom_banque;
        $compte->delete();

        if (!empty($user->email)) {
            try {
                $name = trim("{$user->prenom} {$user->nom}");
                Mail::raw(
                    "Bonjour {$name},\n\nVotre compte bancaire ({$bankName} • {$masked}) vient d'être supprimé depuis « Mes infos ».\nSi vous n'êtes pas à l'origine de cette action, contactez immédiatement le support TogoTroc.\n",
                    fn ($message) => $message->to($user->email, $name)->subject('🔐 Alerte sécurité RIB • TogoTroc')
                );
            } catch (\Throwable $e) {
                Log::info('Alerte email suppression RIB non envoyée : ' . $e->getMessage());
            }
        }

        return redirect()->route('mes-infos.index')
            ->with('success', __('Compte bancaire supprimé.'));
    }

    private function normalizeRib(string $raw): ?string
    {
        $clean = strtoupper(preg_replace('/\s+/', '', trim($raw)));
        if (strlen($clean) < 8 || !preg_match('/^[A-Z0-9\-]+$/', $clean)) {
            return null;
        }

        return $clean;
    }

    private function sendRibAlertEmail(?string $email, string $name, string $action, VendeurCompteBancaire $compte): void
    {
        if (empty($email)) {
            return;
        }

        try {
            $body = "Bonjour {$name},\n\n"
                . "Un compte bancaire ({$compte->nom_banque} • {$compte->maskedRib()}) vient d'être {$action} dans « Mes infos » sur TogoTroc.\n"
                . "Si vous n'êtes pas à l'origine de cette modification, contactez immédiatement le support TogoTroc.\n";

            Mail::raw($body, function ($message) use ($email, $name) {
                $message->to($email, $name)
                    ->subject('🔐 Alerte sécurité RIB • TogoTroc');
            });
        } catch (\Throwable $e) {
            Log::info('Alerte email RIB non envoyée : ' . $e->getMessage());
        }
    }
}
