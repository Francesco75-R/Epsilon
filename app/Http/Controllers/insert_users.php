<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Exception;
use App\Support\Telephone;
use App\Rules\TelephoneValide;
use Illuminate\Validation\Rule;

class insert_users extends Controller
{
    public function store(Request $request)
    {
        // 1. Validation complète avec messages d'erreur détaillés en français
        $messages = [
            'nom.required' => 'Le nom est obligatoire.',
            'nom.string' => 'Le nom doit être une chaîne de caractères valide.',
            'nom.max' => 'Le nom ne peut pas dépasser 60 caractères.',

            'prenom.required' => 'Le prénom est obligatoire.',
            'prenom.string' => 'Le prénom doit être une chaîne de caractères valide.',
            'prenom.max' => 'Le prénom ne peut pas dépasser 60 caractères.',

            'email.required' => 'L\'adresse email est obligatoire.',
            'email.email' => 'Veuillez saisir une adresse email valide.',
            'email.unique' => 'Cet email existe déjà dans notre système. Veuillez vous connecter ou utiliser un autre email.',
            'email.max' => 'L\'email ne peut pas dépasser 90 caractères.',

            'telephone_pays.required' => 'Le pays du numéro de téléphone est obligatoire.',
            'telephone_pays.in' => 'Veuillez choisir un pays valide.',
            'telephone_numero.required' => 'Le numéro de téléphone est obligatoire.',
            'telephone_numero.string' => 'Le numéro de téléphone n\'est pas valide.',
            'telephone_numero.max' => 'Le numéro de téléphone ne peut pas dépasser 20 caractères.',

            'password.required' => 'Le mot de passe est obligatoire.',
            'password.string' => 'Le mot de passe doit être valide.',
            'password.min' => 'Le mot de passe doit comporter au moins 8 caractères.',
            'password.confirmed' => 'Les deux mots de passe ne sont pas identiques.',
        ];

        $request->validate([
            'nom' => 'required|string|max:60',
            'prenom' => 'required|string|max:60',
            'email' => 'required|email|max:90|unique:users,email',
            'telephone_pays' => ['required', Rule::in(array_keys(Telephone::PAYS))],
            'telephone_numero' => ['required', 'string', 'max:20', new TelephoneValide($request->input('telephone_pays'))],
            'password' => 'required|string|min:8|confirmed',
        ], $messages);

        $telephone = Telephone::e164($request->input('telephone_pays'), $request->input('telephone_numero'));
        if ($telephone === null) {
            return back()->withInput()->withErrors([
                'telephone_numero' => __('Numéro de téléphone invalide pour le pays choisi.'),
            ]);
        }

        try {
            // Génération d'un code OTP à 6 chiffres pour la vérification obligatoire du compte
            $otp = (string) random_int(100000, 999999);

            $nom = trim($request->nom);
            $prenom = trim($request->prenom);
            $email = strtolower(trim($request->email));
            $phone = $telephone;
            $hashedPassword = Hash::make($request->password);

            // Mémorisation en session : Le compte N'EST PAS ENREGISTRÉ en base de données tant que le code n'est pas validé
            session([
                'pending_client_registration' => [
                    'nom' => $nom,
                    'prenom' => $prenom,
                    'email' => $email,
                    'telephone' => $phone,
                    'password' => $hashedPassword,
                ],
                'verify_email' => $email,
                'register_otp' => $otp,
                'register_otp_expires_at' => now()->addMinutes(15),
            ]);

            // Envoi de l'e-mail avec le code de confirmation
            try {
                Mail::to($email, $prenom . ' ' . $nom)->send(
                    new \App\Mail\VerificationOtpMail($prenom, (string) $otp, 'inscription')
                );
            } catch (\Throwable $e) {
                Log::error('Erreur SMTP Inscription : ' . $e->getMessage());
            }

            // Redirection vers l'écran de validation du code OTP
            return redirect()->route('verification.otp.form')
                ->with('status', 'Un code de confirmation à 6 chiffres a été envoyé à ' . $email . '. Veuillez le renseigner pour finaliser la création de votre compte.');
        } catch (Exception $e) {
            Log::error('Erreur inscription client : ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->route('login')
                ->withInput()
                ->with('error', 'Une erreur inattendue est survenue lors du traitement de votre inscription. Veuillez vérifier vos informations et réessayer.')
                ->with('active_tab', 'signup');
        }
    }
}
