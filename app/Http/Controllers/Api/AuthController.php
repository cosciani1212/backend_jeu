<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Structure;
use App\Models\Equipe;
use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    // CONNEXION
    public function login(Request $request)
    {
        // Validation des données
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        // Recherche de l'utilisateur
        $user = User::where('email', $request->email)->first();

        // Vérification des identifiants
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Identifiants incorrects'
            ], 401);
        }

        // 4. Vérification de l'adresse e-mail
        if (!$user->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Veuillez vérifier votre adresse e-mail avant de vous connecter.',
                'email_verified' => false,
            ], 403);
        }

        // Génération du token
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Connexion réussie',
            'user' => $user,
            'token' => $token,
            'token_type' => 'Bearer'
        ], 200);
    }


    /// INSCRIPTION UTILISATEUR ET CREATION DE STRUCTURE
    public function registerStructure(Request $request)
    {
        // 1. Validation des données
        $validator = Validator::make($request->all(), [
            // Informations utilisateur
            'name' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'telephone' => 'nullable|string|max:20',
            'password' => 'required|string|min:8|confirmed',

            // Informations structure
            'nom' => 'required|string|max:255',
            'sigle' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'adresse' => 'nullable|string|max:255',
            'telephone_structure' => 'nullable|string|max:20',
            'email_structure' => 'nullable|email|max:255',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $resultat = DB::transaction(function () use ($request) {

                // 2. Création de l'utilisateur
                $user = User::create([
                    'name' => $request->name,
                    'prenom' => $request->prenom,
                    'email' => $request->email,
                    'telephone' => $request->telephone,
                    'password' => $request->password,
                    'role_id' => Role::where('nom', 'Structure')->firstOrFail()->id,
                ]);

                // 3. Création de la structure
                $structure = Structure::create([
                    'user_id' => $user->id,
                    'nom' => $request->nom,
                    'sigle' => $request->sigle,
                    'description' => $request->description,
                    'adresse' => $request->adresse,
                    'telephone' => $request->telephone_structure,
                    'email' => $request->email_structure,
                    'active' => true,
                    'deleted' => false,
                    'inserted_by' => $user->id,
                ]);


                return [
                    'user' => $user->fresh(),
                    'structure' => $structure,
                ];
            });

            // 4. Envoi de l'e-mail de vérification
            $emailSent = true;

            try {
                $resultat['user']->sendEmailVerificationNotification();
            } catch (\Throwable $e) {
                $emailSent = false;
            }

            // 5. Réponse JSON
            return response()->json([
                'message' => $emailSent
                    ? 'Inscription réussie. Consultez votre boîte mail pour vérifier votre adresse e-mail.'
                    : 'Compte créé, mais l’envoi de l’e-mail a échoué. Vous pourrez demander un nouvel envoi.',
                'user' => $resultat['user'],
                'structure' => $resultat['structure'],
                'email_sent' => $emailSent,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Une erreur est survenue lors de l inscription',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    // INSCRIPTION UTILISATEUR ET CREATION D'EQUIPE
    public function registerEquipe(Request $request)
    {
        // 1. Validation des données
        $validator = Validator::make($request->all(), [
            // Informations du responsable
            'name' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'telephone' => 'nullable|string|max:20',
            'password' => 'required|string|min:8|confirmed',

            // Informations de l'équipe
            'nom' => 'required|string|max:255',
            'description' => 'nullable|string',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // 2. Création simultanée du compte et de l'équipe
            $resultat = DB::transaction(function () use ($request) {

                // Création du responsable
                $user = User::create([
                    'name' => $request->name,
                    'prenom' => $request->prenom,
                    'email' => $request->email,
                    'telephone' => $request->telephone,
                    'password' => $request->password,
                    'role_id' => Role::where('nom', 'Equipe')->firstOrFail()->id,
                ]);

                // Gestion du logo facultatif
                $logo = null;

                if ($request->hasFile('logo')) {
                    $logo = $request->file('logo')->store('equipes', 'public');
                }

                // Création de l'équipe
                $equipe = Equipe::create([
                    'user_id' => $user->id,
                    'nom' => $request->nom,
                    'description' => $request->description,
                    'logo' => $logo,
                    'active' => true,
                    'deleted' => false,
                    'inserted_by' => $user->id,
                ]);

                return [
                    'user' => $user->fresh(),
                    'equipe' => $equipe,
                ];
            });

            // 3. Envoi de l'e-mail de vérification
            $emailSent = true;

            try {
                $resultat['user']->sendEmailVerificationNotification();
            } catch (\Throwable $e) {
                $emailSent = false;
            }

            // 4. Réponse JSON
            return response()->json([
                'message' => $emailSent
                    ? 'Inscription réussie. Consultez votre boîte mail pour vérifier votre adresse e-mail.'
                    : 'Compte créé, mais l’envoi de l’e-mail a échoué. Vous pourrez demander un nouvel envoi.',
                'user' => $resultat['user'],
                'equipe' => $resultat['equipe'],
                'email_sent' => $emailSent,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Une erreur est survenue lors de l inscription de l equipe.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    // RENVOYER L'E-MAIL DE VERIFICATION
    public function resendVerificationEmail(Request $request)
    {
        // 1. Validation de l'adresse e-mail
        $request->validate([
            'email' => 'required|email',
        ]);

        // 2. Recherche de l'utilisateur
        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'message' => 'Aucun compte associé à cette adresse e-mail.',
            ], 404);
        }

        // 3. Vérifier si l'adresse est déjà confirmée
        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Cette adresse e-mail est déjà vérifiée.',
            ], 200);
        }

        // 4. Renvoyer l'e-mail de vérification
        $user->sendEmailVerificationNotification();

        return response()->json([
            'message' => 'Un nouvel e-mail de vérification a été envoyé.',
        ], 200);
    }

    // VERIFICATION DE L'ADRESSE E-MAIL
    public function verifyEmail(Request $request, $id, $hash)
    {
        // 1. Recherche de l'utilisateur
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'message' => 'Utilisateur introuvable.',
            ], 404);
        }

        // 2. Vérification du hash de l'adresse e-mail
        if (!hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            return response()->json([
                'message' => 'Lien de vérification invalide.',
            ], 403);
        }

        // 3. Vérifier si l'adresse est déjà confirmée
        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Votre adresse e-mail est déjà vérifiée.',
                'email_verified' => true,
            ], 200);
        }

        // 4. Confirmer l'adresse e-mail
        $user->markEmailAsVerified();

        return response()->json([
            'message' => 'Votre adresse e-mail a été vérifiée avec succès. Vous pouvez maintenant vous connecter.',
            'email_verified' => true,
        ], 200);
    }

    // DECONNEXION
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Déconnexion réussie'
        ], 200);
    }

    // UTILISATEUR CONNECTÉ


    public function me(Request $request)
{
    $user = $request->user()->load('role');

    return response()->json([
        'user' => $user,
        'account_type' => strtolower($user->role->nom),
    ], 200);
    
}
}
