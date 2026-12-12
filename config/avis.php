<?php

return [
    'poids_prior'              => (int) env('AVIS_POIDS_PRIOR', 5),
    'moyenne_defaut'           => (float) env('AVIS_MOYENNE_DEFAUT', 4.0),
    'seuil_moyenne_globale'    => 10,
    'delai_notation_jours'     => 30,
    'delai_modification_jours' => 7,
    'commentaire_max'          => 1000,
];
