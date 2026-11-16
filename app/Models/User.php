<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nom',
        'prenom',
        'email',
        'telephone',
        'adresse',
        'genre',
        'photo',
        'profil',
        'langue',
        'password',
        'email_verified_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Les annonces publiées par l'utilisateur.
     */
    public function annonces()
    {
        return $this->hasMany(Annonce::class);
    }

    /**
     * Les articles présents dans le panier de l'utilisateur.
     */
    public function paniers()
    {
        return $this->hasMany(Panier::class);
    }

    /**
     * Les annonces mises en favoris par l'utilisateur.
     */
    public function favoris()
    {
        return $this->hasMany(Favori::class);
    }

    /**
     * Les signalements soumis par l'utilisateur.
     */
    public function signalements()
    {
        return $this->hasMany(Signalement::class);
    }

    /**
     * Les signalements reçus à l'encontre de cet utilisateur.
     */
    public function reportedSignalements()
    {
        return $this->hasMany(Signalement::class, 'reported_user_id');
    }

    /**
     * Messages envoyés par l'utilisateur.
     */
    public function sentMessages()
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    /**
     * Messages reçus par l'utilisateur.
     */
    public function receivedMessages()
    {
        return $this->hasMany(Message::class, 'receiver_id');
    }

    /**
     * Consultations d'annonces effectuées par l'utilisateur.
     */
    public function annonceVues()
    {
        return $this->hasMany(AnnonceVue::class);
    }

    /**
     * Toutes les demandes de vérification de l'utilisateur.
     */
    public function verifications()
    {
        return $this->hasMany(Verification::class);
    }

    /**
     * La dernière demande de vérification de l'utilisateur.
     */
    public function verification()
    {
        return $this->hasOne(Verification::class)->latestOfMany();
    }

    /**
     * Synchronise automatiquement le profil de l'utilisateur avec sa dernière demande de vérification :
     * Si la demande dans `verifications` a le statut "verifier", `users.profil` passe à "vendeur"
     * et `verifications.verified_at` est renseigné s'il était vide.
     */
    public function syncVerificationStatus(): void
    {
        $latestVerification = $this->verification()->first();

        if (!$latestVerification) {
            return;
        }

        if ($latestVerification->isVerifiedStatus()) {
            if (is_null($latestVerification->verified_at)) {
                $latestVerification->verified_at = now();
                $latestVerification->saveQuietly();
            }

            if ($this->profil !== 'vendeur') {
                $this->profil = 'vendeur';
                $this->saveQuietly();
            }
        } elseif ($this->profil === 'vendeur') {
            $this->profil = 'client';
            $this->saveQuietly();
        }
    }

    /**
     * Vérifie si l'utilisateur a un compte vendeur vérifié (profil = 'vendeur' et demande au statut 'verifier').
     */
    public function canPublishAnnonce(): bool
    {
        $this->syncVerificationStatus();

        if (($this->profil ?? 'client') !== 'vendeur') {
            return false;
        }

        $latestVerification = $this->verification()->first();

        return $latestVerification !== null
            && !empty($latestVerification->carte)
            && $latestVerification->isVerifiedStatus();
    }
}
