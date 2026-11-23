<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\JuryResource;
use App\Models\Jury;
use App\Models\Evenement;
use Illuminate\Support\Facades\Validator;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class JuryController extends Controller
{
    /**
     * Liste des jurys créés par l'organisateur connecté.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Jury::with(['evenement', 'user'])
            ->where('inserted_by', $user->id)
            ->where('deleted', false);

        // Filtres
        if ($request->filled('evenement_id')) {
            $query->where('evenement_id', $request->evenement_id);
        }

        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->has('active')) {
            $query->where('active', $request->boolean('active'));
        }

        $perPage = min(max((int) $request->input('per_page', 10), 1), 100);

        $juries = $query->latest()->paginate($perPage);

        return response()->json([
            'message' => 'Liste des jurys récupérée avec succès.',
            'data' => JuryResource::collection($juries->items()),
            'meta' => [
                'current_page' => $juries->currentPage(),
                'last_page' => $juries->lastPage(),
                'per_page' => $juries->perPage(),
                'total' => $juries->total(),
            ],
            'status' => 200,
        ], 200);
    }

    /**
     * Afficher un jury.
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();

        $jury = Jury::with(['evenement', 'user'])
            ->where('inserted_by', $user->id)
            ->where('deleted', false)
            ->find($id);

        if (!$jury) {
            return response()->json([
                'message' => 'Jury introuvable.',
                'status' => 404,
            ], 404);
        }

        return response()->json([
            'message' => 'Jury récupéré avec succès.',
            'data' => new JuryResource($jury),
            'status' => 200,
        ], 200);
    }

    /**
     * Créer un jury et son compte utilisateur.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'evenement_id' => 'required|exists:evenements,id',
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'contact' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation.',
                'errors' => $validator->errors(),
                'status' => 422,
            ], 422);
        }

        $data = $validator->validated();

        // Vérifier que l'événement appartient à l'organisateur.
        $evenement = Evenement::where('user_id', $user->id)
            ->where('deleted', false)
            ->find($data['evenement_id']);

        if (!$evenement) {
            return response()->json([
                'message' => 'Événement introuvable ou non autorisé.',
                'status' => 403,
            ], 403);
        }

        // Vérifier si le jury existe déjà pour cet événement.
        $existant = Jury::where('evenement_id', $data['evenement_id'])
            ->where('contact', $data['contact'])
            ->first();

        if ($existant && !$existant->deleted) {
            return response()->json([
                'message' => 'Ce jury est déjà enregistré pour cet événement.',
                'status' => 409,
            ], 409);
        }

        // Vérifier que le rôle Jury existe.
        $roleJury = Role::where('nom', 'Jury')->first();

        if (!$roleJury) {
            return response()->json([
                'message' => 'Le rôle Jury est introuvable.',
                'status' => 404,
            ], 404);
        }

        // Création du compte et du jury dans une transaction.
        $jury = DB::transaction(function () use (
            $data,
            $user,
            $roleJury,
            $existant
        ) {

            // Réutiliser l'ancien compte si le jury est réactivé.
            if ($existant && $existant->user_id) {

                $compte = User::findOrFail($existant->user_id);

                $compte->update([
                    'name' => $data['nom'],
                    'prenom' => $data['prenom'],
                    'telephone' => $data['contact'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                    'role_id' => $roleJury->id,
                ]);

                $compte->active = true;
                $compte->deleted = false;
                $compte->save();

            } else {

                // Créer un nouveau compte utilisateur.
                $compte = User::create([
                    'name' => $data['nom'],
                    'prenom' => $data['prenom'],
                    'telephone' => $data['contact'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                    'role_id' => $roleJury->id,
                ]);
            }

            $donneesJury = [
                'evenement_id' => $data['evenement_id'],
                'user_id' => $compte->id,
                'nom' => $data['nom'],
                'prenom' => $data['prenom'],
                'contact' => $data['contact'],
                'statut' => 'en_attente',
                'active' => true,
                'deleted' => false,
                'updated_by' => $user->id,
            ];

            if ($existant) {

                $existant->update($donneesJury);

                return $existant;
            }

            $donneesJury['inserted_by'] = $user->id;

            return Jury::create($donneesJury);
        });

        return response()->json([
            'message' => 'Jury et compte utilisateur créés avec succès.',
            'data' => new JuryResource(
                $jury->load(['evenement', 'user'])
            ),
            'status' => 201,
        ], 201);
    }

    /**
     * Modifier un jury et les informations de son compte.
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();

        $jury = Jury::where('inserted_by', $user->id)
            ->where('deleted', false)
            ->find($id);

        if (!$jury) {
            return response()->json([
                'message' => 'Jury introuvable.',
                'status' => 404,
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'nom' => 'sometimes|required|string|max:255',
            'prenom' => 'sometimes|required|string|max:255',
            'contact' => 'sometimes|required|string|max:255',

            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($jury->user_id),
            ],

            'password' => 'sometimes|required|string|min:8',
            'active' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation.',
                'errors' => $validator->errors(),
                'status' => 422,
            ], 422);
        }

        $data = $validator->validated();

        DB::transaction(function () use ($jury, $data, $user) {

            $donneesJury = [];

            foreach (['nom', 'prenom', 'contact', 'active'] as $champ) {
                if (array_key_exists($champ, $data)) {
                    $donneesJury[$champ] = $data[$champ];
                }
            }

            $donneesJury['updated_by'] = $user->id;

            $jury->update($donneesJury);

            // Mettre à jour également le compte utilisateur.
            if ($jury->user) {

                $donneesCompte = [];

                if (isset($data['nom'])) {
                    $donneesCompte['name'] = $data['nom'];
                }

                if (isset($data['prenom'])) {
                    $donneesCompte['prenom'] = $data['prenom'];
                }

                if (isset($data['contact'])) {
                    $donneesCompte['telephone'] = $data['contact'];
                }

                if (isset($data['email'])) {
                    $donneesCompte['email'] = $data['email'];
                }

                if (isset($data['password'])) {
                    $donneesCompte['password'] = $data['password'];
                }

                $jury->user->update($donneesCompte);

                if (array_key_exists('active', $data)) {
                    $jury->user->active = $data['active'];
                    $jury->user->save();
                }
            }
        });

        return response()->json([
            'message' => 'Jury modifié avec succès.',
            'data' => new JuryResource(
                $jury->fresh()->load(['evenement', 'user'])
            ),
            'status' => 200,
        ], 200);
    }

    /**
     * Supprimer un jury et désactiver son compte.
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();

        $jury = Jury::with('user')
            ->where('inserted_by', $user->id)
            ->where('deleted', false)
            ->find($id);

        if (!$jury) {
            return response()->json([
                'message' => 'Jury introuvable.',
                'status' => 404,
            ], 404);
        }

        DB::transaction(function () use ($jury, $user) {

            $jury->update([
                'deleted' => true,
                'active' => false,
                'updated_by' => $user->id,
            ]);

            if ($jury->user) {
                $jury->user->active = false;
                $jury->user->deleted = true;
                $jury->user->save();
            }
        });

        return response()->json([
            'message' => 'Jury supprimé avec succès.',
            'status' => 200,
        ], 200);
    }

    /**
     * Rechercher les jurys de l'organisateur connecté.
     */
    public function search(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'search' => 'nullable|string|max:255',
            'evenement_id' => 'nullable|integer|exists:evenements,id',
            'statut' => 'nullable|string|max:255',
            'active' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation.',
                'errors' => $validator->errors(),
                'status' => 422,
            ], 422);
        }

        $data = $validator->validated();

        $query = Jury::with(['evenement', 'user'])
            ->where('inserted_by', $user->id)
            ->where('deleted', false);

        // Recherche par nom, prénom, contact, email ou événement.
        if (!empty($data['search'])) {

            $search = $data['search'];

            $query->where(function ($q) use ($search) {

                $q->where('nom', 'LIKE', "%{$search}%")
                    ->orWhere('prenom', 'LIKE', "%{$search}%")
                    ->orWhere('contact', 'LIKE', "%{$search}%")

                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('email', 'LIKE', "%{$search}%");
                    })

                    ->orWhereHas('evenement', function ($evenementQuery) use ($search) {
                        $evenementQuery->where('titre', 'LIKE', "%{$search}%");
                    });
            });
        }

        // Filtres complémentaires.
        if (isset($data['evenement_id'])) {
            $query->where('evenement_id', $data['evenement_id']);
        }

        if (isset($data['statut'])) {
            $query->where('statut', $data['statut']);
        }

        if (array_key_exists('active', $data)) {
            $query->where('active', $data['active']);
        }

        $perPage = min(max((int) $request->input('per_page', 10), 1), 100);

        $juries = $query->latest()->paginate($perPage);

        return response()->json([
            'message' => 'Résultats de la recherche récupérés avec succès.',
            'data' => JuryResource::collection($juries->items()),
            'meta' => [
                'current_page' => $juries->currentPage(),
                'last_page' => $juries->lastPage(),
                'per_page' => $juries->perPage(),
                'total' => $juries->total(),
            ],
            'status' => 200,
        ], 200);
    }
}


