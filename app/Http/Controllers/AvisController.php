<?php

namespace App\Http\Controllers;

use App\Models\SousCommande;
use App\Services\AvisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AvisController extends Controller
{
    public function store(Request $request, SousCommande $sousCommande, AvisService $avisService): RedirectResponse
    {
        $max = (int) config('avis.commentaire_max', 1000);

        $validated = $request->validate([
            'vendeur_note'        => ['required', 'integer', 'min:1', 'max:5'],
            'vendeur_commentaire' => ['nullable', 'string', 'max:' . $max],
            'items'               => ['nullable', 'array'],
            'items.*.note'        => ['nullable', 'integer', 'min:1', 'max:5'],
            'items.*.commentaire' => ['nullable', 'string', 'max:' . $max],
        ]);

        $avisService->enregistrerAvis($request->user(), $sousCommande, $validated);

        return back()->with('success', __('Merci ! Votre avis a bien été publié.'));
    }

    public function update(Request $request, SousCommande $sousCommande, AvisService $avisService): RedirectResponse
    {
        $max = (int) config('avis.commentaire_max', 1000);

        $validated = $request->validate([
            'vendeur_note'        => ['required', 'integer', 'min:1', 'max:5'],
            'vendeur_commentaire' => ['nullable', 'string', 'max:' . $max],
            'items'               => ['nullable', 'array'],
            'items.*.note'        => ['nullable', 'integer', 'min:1', 'max:5'],
            'items.*.commentaire' => ['nullable', 'string', 'max:' . $max],
        ]);

        $avisService->modifierAvis($request->user(), $sousCommande, $validated);

        return back()->with('success', __('Votre avis a bien été mis à jour.'));
    }
}
