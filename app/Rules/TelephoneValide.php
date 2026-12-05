<?php

namespace App\Rules;

use App\Support\Telephone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class TelephoneValide implements ValidationRule
{
    public function __construct(private ?string $pays)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $texte = (string) $value;

        if (str_contains($texte, '@')) {
            $fail(__('Entrez un numéro de téléphone, pas une adresse e-mail.'));
            return;
        }
        if (! preg_match('/^[\d\s().\-]+$/', $texte)) {
            $fail(__('Le numéro ne doit contenir que des chiffres.'));
            return;
        }
        if (Telephone::e164($this->pays, $texte) === null) {
            $fail(__('Numéro de téléphone invalide pour le pays choisi.'));
        }
    }
}
