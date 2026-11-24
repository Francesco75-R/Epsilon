<?php

return [
    'commission_rate' => (float) env('EPSILON_COMMISSION_RATE', 0),
    'retrait_minimum' => (int) env('EPSILON_RETRAIT_MINIMUM', 5000),
    'delai_remboursement_heures' => (int) env('EPSILON_DELAI_REMBOURSEMENT_H', 72),
    'max_tentatives_code' => 5,
];
