<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VendeurCompteBancaire extends Model
{
    use HasFactory;

    protected $table = 'vendeur_comptes_bancaires';

    protected $fillable = [
        'user_id',
        'titulaire',
        'nom_banque',
        'rib',
        'rib_last4',
        'pays',
        'verifie_at',
    ];

    protected $casts = [
        'rib' => 'encrypted',
        'verifie_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function payouts()
    {
        return $this->hasMany(Payout::class, 'compte_bancaire_id');
    }

    public static function maskRibString(?string $rib): string
    {
        $clean = strtoupper(preg_replace('/\s+/', '', (string) $rib));
        if ($clean === '') {
            return '•••• ••••';
        }
        $last4 = substr($clean, -4);

        return '•••• •••• •••• ' . $last4;
    }

    public function maskedRib(): string
    {
        $last4 = $this->rib_last4 ?: substr(strtoupper(preg_replace('/\s+/', '', (string) $this->rib)), -4);

        return '•••• •••• •••• ' . ($last4 ?: 'XXXX');
    }
}
