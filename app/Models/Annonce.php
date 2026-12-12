<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Annonce extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'titre',
        'categorie',
        'etat',
        'lieu',
        'photos',
        'prix',
        'stock',
        'vues',
        'description',
    ];

    protected $casts = [
        'photos' => 'array',
        'prix' => 'integer',
        'stock' => 'integer',
        'vues' => 'integer',
        'avis_count' => 'integer',
        'avis_moyenne' => 'float',
        'score_classement' => 'float',
    ];

    public function photoUrl(string $path): string
    {
        if (str_starts_with($path, 'http')) {
            return $path;
        }

        $path = ltrim($path, '/');

        return $path === 'photo/default.png'
            ? asset($path)
            : Storage::disk(config('filesystems.media_disk'))->url($path);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Lignes de panier associées à cette annonce.
     */
    public function paniers()
    {
        return $this->hasMany(Panier::class);
    }

    /**
     * Favoris associés à cette annonce.
     */
    public function favoris()
    {
        return $this->hasMany(Favori::class);
    }

    /**
     * Signalements associés à cette annonce.
     */
    public function signalements()
    {
        return $this->hasMany(Signalement::class);
    }

    /**
     * Enregistrements de vues uniques associés à cette annonce.
     */
    public function annonceVues()
    {
        return $this->hasMany(AnnonceVue::class);
    }

    /**
     * Messages mentionnant cette annonce.
     */
    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    /**
     * Lignes de commandes associées à cette annonce.
     */
    public function commandeItems()
    {
        return $this->hasMany(CommandeItem::class, 'annonce_id');
    }

    /**
     * Avis associés à cette annonce.
     */
    public function avis()
    {
        return $this->hasMany(AvisAnnonce::class, 'annonce_id');
    }

    /**
     * Formate la date de publication au format relatif personnalisé en français :
     * "Il y a 1 heure", "Il y a 2 j" (au lieu de 48h ou 369j), "Il y a 1 an", "Il y a 1 an 8 mois".
     */
    public function getFormattedDateAttribute(): string
    {
        if (!$this->created_at) {
            return __('Récemment');
        }

        $now = now();
        $diffMinutes = (int) $this->created_at->diffInMinutes($now);
        $diffHours = (int) $this->created_at->diffInHours($now);
        $diffDays = (int) $this->created_at->diffInDays($now);
        $diffMonths = (int) $this->created_at->diffInMonths($now);
        $diffYears = (int) $this->created_at->diffInYears($now);

        if ($diffMinutes < 1) {
            return __("À l'instant");
        } elseif ($diffMinutes < 60) {
            return __('Il y a :count min', ['count' => $diffMinutes]);
        } elseif ($diffHours < 24) {
            return $diffHours === 1
                ? __('Il y a 1 heure')
                : __('Il y a :count heures', ['count' => $diffHours]);
        } elseif ($diffDays < 30) {
            return __('Il y a :count j', ['count' => $diffDays]);
        } elseif ($diffYears < 1) {
            return $diffMonths === 1
                ? __('Il y a 1 mois')
                : __('Il y a :count mois', ['count' => $diffMonths]);
        } else {
            $remainingMonths = $diffMonths % 12;
            if ($remainingMonths > 0) {
                return $diffYears === 1
                    ? __('Il y a 1 an :months mois', ['months' => $remainingMonths])
                    : __('Il y a :years ans :months mois', ['years' => $diffYears, 'months' => $remainingMonths]);
            }
            return $diffYears === 1
                ? __('Il y a 1 an')
                : __('Il y a :count ans', ['count' => $diffYears]);
        }
    }
}
