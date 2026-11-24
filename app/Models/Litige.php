<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Litige extends Model
{
    use HasFactory;

    protected $table = 'litiges';

    protected $fillable = [
        'sous_commande_id',
        'ouvert_par_user_id',
        'ouvert_par',
        'motif',
        'statut',
        'resolution',
        'resolu_par_admin_id',
        'resolu_at',
    ];

    protected $casts = [
        'resolu_at' => 'datetime',
    ];

    public function sousCommande()
    {
        return $this->belongsTo(SousCommande::class, 'sous_commande_id');
    }

    public function auteur()
    {
        return $this->belongsTo(User::class, 'ouvert_par_user_id');
    }

    public function adminResoluteur()
    {
        return $this->belongsTo(Admin::class, 'resolu_par_admin_id');
    }
}
