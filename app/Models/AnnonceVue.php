<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Journal des visites uniques sur une annonce publique.
 */
class AnnonceVue extends Model
{
    use HasFactory;

    protected $table = 'annonce_vues';

    public $timestamps = false;

    protected $fillable = [
        'annonce_id',
        'user_id',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /**
     * L'annonce consultée.
     */
    public function annonce()
    {
        return $this->belongsTo(Annonce::class);
    }

    /**
     * Le visiteur authentifié (optionnel).
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
