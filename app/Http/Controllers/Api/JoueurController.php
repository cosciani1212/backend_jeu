<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\JoueurResource;
use App\Models\Joueur;
use App\Models\Equipe;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class JoueurController extends Controller
{
    /**
     * Liste des joueurs de l'organisateur connecté.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Joueur::with('equipe')
            ->where('inserted_by', $user->id)
            ->where('deleted', false);

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('nom', 'like', '%' . $request->search . '%')
                    ->orWhere('prenom', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('equipe_id')) {
            $query->where('equipe_id', $request->equipe_id);
        }

        if ($request->has('active')) {
            $query->where('active', $request->boolean('active'));
        }

        $perPage = min(max((int) $request->get('per_page', 10), 1), 100);

        $joueurs = $query->latest()->paginate($perPage);

        return response()->json([
            'message' => 'Players retrieved successfully',
            'data' => JoueurResource::collection($joueurs),
            'meta' => [
                'current_page' => $joueurs->currentPage(),
                'last_page' => $joueurs->lastPage(),
                'per_page' => $joueurs->perPage(),
                'total' => $joueurs->total(),
            ],
            'status' => 200,
        ], 200);
    }

    /**
     * Rechercher des joueurs.
     */
    public function search(Request $request)
    {
        $user = $request->user();

        $query = Joueur::with('equipe')
            ->where('inserted_by', $user->id)
            ->where('deleted', false)
            ->where('active', true);

        if ($request->filled('q')) {
            $query->where(function ($q) use ($request) {
                $q->where('nom', 'like', '%' . $request->q . '%')
                    ->orWhere('prenom', 'like', '%' . $request->q . '%');
            });
        }

        $joueurs = $query->latest()->limit(20)->get();

        return response()->json([
            'message' => 'Players search results retrieved successfully',
            'data' => JoueurResource::collection($joueurs),
            'status' => 200,
        ], 200);
    }

    /**
     * Afficher un joueur.
     */
    public function show(Request $request, $id)
    {
        $joueur = Joueur::with('equipe')
            ->where('inserted_by', $request->user()->id)
            ->where('deleted', false)
            ->find($id);

        if (!$joueur) {
            return response()->json([
                'message' => 'Player not found',
                'status' => 404,
            ], 404);
        }

        return response()->json([
            'message' => 'Player retrieved successfully',
            'data' => new JoueurResource($joueur),
            'status' => 200,
        ], 200);
    }

    /**
     * Créer un joueur.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'equipe_id' => 'required|exists:equipes,id',
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'date_naissance' => 'nullable|date',
            'sexe' => 'nullable|in:masculin,feminin',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'telephone' => 'nullable|string|max:30',
            'date_inscription' => 'nullable|date',
            'active' => 'nullable|boolean',
        ], [
            'equipe_id.required' => 'L\'équipe est obligatoire.',
            'equipe_id.exists' => 'L\'équipe sélectionnée n\'existe pas.',
            'nom.required' => 'Le nom du joueur est obligatoire.',
            'prenom.required' => 'Le prénom du joueur est obligatoire.',
            'sexe.in' => 'Le sexe sélectionné est invalide.',
            'photo.image' => 'La photo doit être une image.',
            'photo.mimes' => 'Format de photo non autorisé.',
            'photo.max' => 'La photo ne doit pas dépasser 2 Mo.',
            'date_inscription.date' => 'La date d\'inscription est invalide.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Les données envoyées ne sont pas valides.',
                'errors' => $validator->errors(),
                'status' => 422,
            ], 422);
        }

        $user = $request->user();
        $data = $validator->validated();

        // Vérifier que l'équipe appartient à l'organisateur connecté.
        $equipe = Equipe::where('user_id', $user->id)
            ->where('deleted', false)
            ->where('active', true)
            ->find($data['equipe_id']);

        if (!$equipe) {
            return response()->json([
                'message' => 'Team not found or inactive.',
                'status' => 404,
            ], 404);
        }

        $photo = null;

        if ($request->hasFile('photo')) {
            $photo = $request->file('photo')->store('joueurs', 'public');
        }

        $joueur = Joueur::create([
            'equipe_id' => $data['equipe_id'],
            'nom' => $data['nom'],
            'prenom' => $data['prenom'],
            'date_naissance' => $data['date_naissance'] ?? null,
            'sexe' => $data['sexe'] ?? null,
            'photo' => $photo,
            'telephone' => $data['telephone'] ?? null,
            'date_inscription' => $data['date_inscription'] ?? now()->toDateString(),
            'active' => $data['active'] ?? true,
            'deleted' => false,
            'inserted_by' => $user->id,
        ]);

        $joueur->load('equipe');

        return response()->json([
            'message' => 'Player created successfully',
            'data' => new JoueurResource($joueur),
            'status' => 201,
        ], 201);
    }

    /**
     * Modifier un joueur.
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();

        $joueur = Joueur::where('inserted_by', $user->id)
            ->where('deleted', false)
            ->find($id);

        if (!$joueur) {
            return response()->json([
                'message' => 'Player not found',
                'status' => 404,
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'equipe_id' => 'sometimes|required|exists:equipes,id',
            'nom' => 'sometimes|required|string|max:255',
            'prenom' => 'sometimes|required|string|max:255',
            'date_naissance' => 'sometimes|nullable|date',
            'sexe' => 'sometimes|nullable|in:masculin,feminin',
            'photo' => 'sometimes|nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'telephone' => 'sometimes|nullable|string|max:30',
            'date_inscription' => 'sometimes|nullable|date',
            'active' => 'sometimes|boolean',
        ], [
            'equipe_id.exists' => 'L\'équipe sélectionnée n\'existe pas.',
            'nom.required' => 'Le nom du joueur est obligatoire.',
            'prenom.required' => 'Le prénom du joueur est obligatoire.',
            'sexe.in' => 'Le sexe sélectionné est invalide.',
            'photo.image' => 'La photo doit être une image.',
            'photo.mimes' => 'Format de photo non autorisé.',
            'photo.max' => 'La photo ne doit pas dépasser 2 Mo.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Les données envoyées ne sont pas valides.',
                'errors' => $validator->errors(),
                'status' => 422,
            ], 422);
        }

        $data = $validator->validated();

        // Si l'équipe change, vérifier qu'elle appartient à l'organisateur.
        if (isset($data['equipe_id'])) {
            $equipe = Equipe::where('user_id', $user->id)
                ->where('deleted', false)
                ->where('active', true)
                ->find($data['equipe_id']);

            if (!$equipe) {
                return response()->json([
                    'message' => 'Team not found or inactive.',
                    'status' => 404,
                ], 404);
            }
        }

        if ($request->hasFile('photo')) {
            if ($joueur->photo) {
                Storage::disk('public')->delete($joueur->photo);
            }

            $data['photo'] = $request->file('photo')->store('joueurs', 'public');
        } else {
            unset($data['photo']);
        }

        $data['updated_by'] = $user->id;

        $joueur->update($data);

        $joueur->load('equipe');

        return response()->json([
            'message' => 'Player updated successfully',
            'data' => new JoueurResource($joueur),
            'status' => 200,
        ], 200);
    }

    /**
     * Supprimer logiquement un joueur.
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();

        $joueur = Joueur::where('inserted_by', $user->id)
            ->where('deleted', false)
            ->find($id);

        if (!$joueur) {
            return response()->json([
                'message' => 'Player not found',
                'status' => 404,
            ], 404);
        }

        $joueur->update([
            'deleted' => true,
            'active' => false,
            'updated_by' => $user->id,
        ]);

        return response()->json([
            'message' => 'Player deleted successfully',
            'status' => 200,
        ], 200);
    }
}
