<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Annonce enregistrée en favori par un utilisateur.
 */
class Favori extends Model
{
    use HasFactory;

    protected $table = 'favoris';

    protected $fillable = [
        'user_id',
        'annonce_id',
        'vu',
    ];

    protected $casts = [
        'vu' => 'boolean',
    ];

    /**
     * L'utilisateur ayant ajouté le favori.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * L'annonce mise en favori.
     */
    public function annonce()
    {
        return $this->belongsTo(Annonce::class);
    }
}
