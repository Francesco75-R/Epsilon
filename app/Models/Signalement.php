<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Signalement déposé par un utilisateur (lié à une annonce ou général).
 */
class Signalement extends Model
{
    use HasFactory;

    protected $table = 'signalements';

    public const MOTIFS = [
        'Arnaque ou fraude',
        'Contenu inapproprié',
        'Article contrefait ou interdit',
        'Article déjà vendu',
        'Prix trompeur ou faux stock',
        'Annonce en double ou spam',
        'Faux profil',
        'Autre problème',
    ];

    protected $fillable = [
        'user_id',
        'annonce_id',
        'reported_user_id',
        'motif',
        'description',
        'preuve',
        'statut',
        'reponse_admin',
    ];

    /**
     * L'utilisateur auteur du signalement.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * L'annonce concernée par le signalement (optionnelle).
     */
    public function annonce()
    {
        return $this->belongsTo(Annonce::class);
    }

    /**
     * L'utilisateur / vendeur visé par le signalement (optionnel).
     */
    public function reportedUser()
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }

    /**
     * URL publique résolue pour la pièce justificative (storage/ ou legacy).
     */
    public function getPreuveUrlAttribute(): ?string
    {
        if (empty($this->preuve)) {
            return null;
        }
        if (str_starts_with($this->preuve, 'http')) {
            return $this->preuve;
        }
        $path = ltrim((string) $this->preuve, '/');
        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        return Storage::disk(config('filesystems.media_disk'))->url($path);
    }

    /**
     * Libellé et styles Tailwind du badge correspondant au statut.
     *
     * @return array{label: string, classes: string, icon: string}
     */
    public function statutBadge(): array
    {
        $statut = strtolower(trim((string) ($this->statut ?? 'en_attente')));

        $map = [
            'en_attente' => [
                'label' => 'En attente',
                'classes' => 'bg-amber-50 text-amber-800 border-amber-200',
                'icon' => 'hourglass_top',
            ],
            'en_cours' => [
                'label' => 'En cours d\'examen',
                'classes' => 'bg-blue-50 text-blue-800 border-blue-200',
                'icon' => 'manage_search',
            ],
            'traite' => [
                'label' => 'Traité',
                'classes' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                'icon' => 'check_circle',
            ],
            'resolu' => [
                'label' => 'Résolu',
                'classes' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                'icon' => 'check_circle',
            ],
            'rejete' => [
                'label' => 'Rejeté',
                'classes' => 'bg-red-50 text-red-700 border-red-200',
                'icon' => 'cancel',
            ],
        ];

        return $map[$statut] ?? $map['en_attente'];
    }
}
