<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\EquipeResource;
use App\Models\Equipe;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;


class EquipeController extends Controller
{
    /**
     * Liste des équipes de l'utilisateur connecté.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Equipe::with('user')
            ->where('user_id', $user->id)
            ->where('deleted', false);

        // Recherche par nom
        if ($request->filled('search')) {
            $query->where('nom', 'like', '%' . $request->search . '%');
        }

        // Filtre par statut
        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        // Filtre par état actif
        if ($request->has('active')) {
            $query->where('active', $request->boolean('active'));
        }

        $perPage = min(max((int) $request->get('per_page', 10), 1), 100);

        $equipes = $query->latest()->paginate($perPage);

        return response()->json([
            'message' => 'Teams retrieved successfully',
            'data' => EquipeResource::collection($equipes),
            'meta' => [
                'current_page' => $equipes->currentPage(),
                'last_page' => $equipes->lastPage(),
                'per_page' => $equipes->perPage(),
                'total' => $equipes->total(),
            ],
            'status' => 200,
        ], 200);
    }

    /**
     * Recherche des équipes de l'utilisateur connecté.
     */
    public function search(Request $request)
    {
        $user = $request->user();

        $equipes = Equipe::with('user')
            ->where('user_id', $user->id)
            ->where('deleted', false)
            ->where('active', true)
            ->where('nom', 'like', '%' . $request->q . '%')
            ->limit(20)
            ->get();

        return response()->json([
            'message' => 'Teams search results retrieved successfully',
            'data' => EquipeResource::collection($equipes),
            'status' => 200,
        ], 200);
    }

    /**
     * Afficher une équipe.
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();

        $equipe = Equipe::with('user')
            ->where('user_id', $user->id)
            ->where('deleted', false)
            ->find($id);

        if (!$equipe) {
            return response()->json([
                'message' => 'Team not found',
                'status' => 404,
            ], 404);
        }

        return response()->json([
            'message' => 'Team retrieved successfully',
            'data' => new EquipeResource($equipe),
            'status' => 200,
        ], 200);
    }

    /**
     * Créer une équipe.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nom' => 'required|string|max:255',
            'description' => 'nullable|string',
            'statut' => 'nullable|in:active,inactive',
            'active' => 'nullable|boolean',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ], [
            'nom.required' => 'Le nom de l\'équipe est obligatoire.',
            'statut.in' => 'Le statut sélectionné est invalide.',
            'active.boolean' => 'La valeur du champ active est invalide.',
            'logo.image' => 'Le logo doit être une image.',
            'logo.mimes' => 'Format de logo non autorisé.',
            'logo.max' => 'Le logo ne doit pas dépasser 2 Mo.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Les données envoyées ne sont pas valides.',
                'errors' => $validator->errors(),
                'status' => 422,
            ], 422);
        }

        $user = $request->user();

        $statut = $request->statut ?? 'active';

        $active = $request->has('active')
            ? $request->boolean('active')
            : ($statut === 'active');

        // Enregistrement du logo
        $logo = null;

        if ($request->hasFile('logo')) {
            $logo = $request->file('logo')->store('equipes', 'public');
        }

        $equipe = Equipe::create([
            'user_id' => $user->id,
            'nom' => $request->nom,
            'description' => $request->description,
            'logo' => $logo,
            'statut' => $statut,
            'active' => $active,
            'deleted' => false,
            'inserted_by' => $user->id,
        ]);

        $equipe->load('user');

        return response()->json([
            'message' => 'Team created successfully',
            'data' => new EquipeResource($equipe),
            'status' => 201,
        ], 201);
    }

    /**
     * Modifier une équipe.
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();

        $equipe = Equipe::where('user_id', $user->id)
            ->where('deleted', false)
            ->find($id);

        if (!$equipe) {
            return response()->json([
                'message' => 'Team not found',
                'status' => 404,
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'nom' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|nullable|string',
            'statut' => 'sometimes|nullable|in:active,inactive',
            'active' => 'sometimes|boolean',
            'logo' => 'sometimes|nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ], [
            'nom.required' => 'Le nom de l\'équipe est obligatoire.',
            'statut.in' => 'Le statut sélectionné est invalide.',
            'active.boolean' => 'La valeur du champ active est invalide.',
            'logo.image' => 'Le logo doit être une image.',
            'logo.mimes' => 'Format de logo non autorisé.',
            'logo.max' => 'Le logo ne doit pas dépasser 2 Mo.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Les données envoyées ne sont pas valides.',
                'errors' => $validator->errors(),
                'status' => 422,
            ], 422);
        }

        $data = $validator->validated();

        // Gestion du statut et du champ active
        if (array_key_exists('statut', $data) && !array_key_exists('active', $data)) {
            $data['active'] = $data['statut'] === 'active';
        }

        if (array_key_exists('active', $data) && !array_key_exists('statut', $data)) {
            $data['statut'] = $data['active'] ? 'active' : 'inactive';
        }

        // Gestion du logo
        if ($request->hasFile('logo')) {

            if ($equipe->logo) {
                Storage::disk('public')->delete($equipe->logo);
            }

            $data['logo'] = $request->file('logo')->store('equipes', 'public');

        } else {
            unset($data['logo']);
        }

        $data['updated_by'] = $user->id;

        $equipe->update($data);

        $equipe->load('user');

        return response()->json([
            'message' => 'Team updated successfully',
            'data' => new EquipeResource($equipe),
            'status' => 200,
        ], 200);
    }

    /**
     * Supprimer logiquement une équipe.
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();

        $equipe = Equipe::where('user_id', $user->id)
            ->where('deleted', false)
            ->find($id);

        if (!$equipe) {
            return response()->json([
                'message' => 'Team not found',
                'status' => 404,
            ], 404);
        }

        $equipe->update([
            'deleted' => true,
            'active' => false,
            'statut' => 'inactive',
            'updated_by' => $user->id,
        ]);

        return response()->json([
            'message' => 'Team deleted successfully',
            'status' => 200,
        ], 200);
    }
}

