<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\GroupeResource;
use App\Models\Groupe;
use App\Models\Etape;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class GroupeController extends Controller
{
    /**
     * Liste des groupes de l'organisateur connecté.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Groupe::with('etape')
            ->where('inserted_by', $user->id)
            ->where('deleted', false);

        if ($request->filled('search')) {
            $query->where('nom', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('etape_id')) {
            $query->where('etape_id', $request->etape_id);
        }

        if ($request->has('active')) {
            $query->where('active', $request->boolean('active'));
        }

        $perPage = min(max((int) $request->get('per_page', 10), 1), 100);

        $groupes = $query->latest()->paginate($perPage);

        return response()->json([
            'message' => 'Groups retrieved successfully',
            'data' => GroupeResource::collection($groupes),
            'meta' => [
                'current_page' => $groupes->currentPage(),
                'last_page' => $groupes->lastPage(),
                'per_page' => $groupes->perPage(),
                'total' => $groupes->total(),
            ],
            'status' => 200,
        ], 200);
    }

    /**
     * Rechercher des groupes.
     */
    public function search(Request $request)
    {
        $user = $request->user();

        $query = Groupe::with('etape')
            ->where('inserted_by', $user->id)
            ->where('deleted', false)
            ->where('active', true);

        if ($request->filled('q')) {
            $query->where('nom', 'like', '%' . $request->q . '%');
        }

        if ($request->filled('etape_id')) {
            $query->where('etape_id', $request->etape_id);
        }

        $groupes = $query->latest()->limit(20)->get();

        return response()->json([
            'message' => 'Groups search results retrieved successfully',
            'data' => GroupeResource::collection($groupes),
            'status' => 200,
        ], 200);
    }

    /**
     * Afficher un groupe.
     */
    public function show(Request $request, $id)
    {
        $groupe = Groupe::with('etape')
            ->where('inserted_by', $request->user()->id)
            ->where('deleted', false)
            ->find($id);

        if (!$groupe) {
            return response()->json([
                'message' => 'Group not found',
                'status' => 404,
            ], 404);
        }

        return response()->json([
            'message' => 'Group retrieved successfully',
            'data' => new GroupeResource($groupe),
            'status' => 200,
        ], 200);
    }

    /**
     * Créer un groupe.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'etape_id' => 'required|exists:etapes,id',
            'nom' => [
                'required',
                'string',
                'max:255',
                Rule::unique('groupes', 'nom')
                    ->where(fn ($query) => $query->where('etape_id', $request->etape_id)),
            ],
            'description' => 'nullable|string',
            'active' => 'nullable|boolean',
        ], [
            'etape_id.required' => 'L\'étape est obligatoire.',
            'etape_id.exists' => 'L\'étape sélectionnée n\'existe pas.',
            'nom.required' => 'Le nom du groupe est obligatoire.',
            'nom.unique' => 'Ce nom de groupe existe déjà dans cette étape.',
            'active.boolean' => 'La valeur du champ active est invalide.',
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

        // Vérifier que l'étape appartient à l'organisateur connecté.
        $etape = Etape::where('inserted_by', $user->id)
            ->where('deleted', false)
            ->where('active', true)
            ->find($data['etape_id']);

        if (!$etape) {
            return response()->json([
                'message' => 'Step not found or inactive.',
                'status' => 404,
            ], 404);
        }

        $groupe = Groupe::create([
            'etape_id' => $data['etape_id'],
            'nom' => $data['nom'],
            'description' => $data['description'] ?? null,
            'active' => $data['active'] ?? true,
            'deleted' => false,
            'inserted_by' => $user->id,
        ]);

        $groupe->load('etape');

        return response()->json([
            'message' => 'Group created successfully',
            'data' => new GroupeResource($groupe),
            'status' => 201,
        ], 201);
    }

    /**
     * Modifier un groupe.
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();

        $groupe = Groupe::where('inserted_by', $user->id)
            ->where('deleted', false)
            ->find($id);

        if (!$groupe) {
            return response()->json([
                'message' => 'Group not found',
                'status' => 404,
            ], 404);
        }

        $etapeId = $request->input('etape_id', $groupe->etape_id);

        $validator = Validator::make($request->all(), [
            'etape_id' => 'sometimes|required|exists:etapes,id',
            'nom' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('groupes', 'nom')
                    ->where(fn ($query) => $query->where('etape_id', $etapeId))
                    ->ignore($groupe->id),
            ],
            'description' => 'sometimes|nullable|string',
            'active' => 'sometimes|boolean',
        ], [
            'etape_id.exists' => 'L\'étape sélectionnée n\'existe pas.',
            'nom.required' => 'Le nom du groupe est obligatoire.',
            'nom.unique' => 'Ce nom de groupe existe déjà dans cette étape.',
            'active.boolean' => 'La valeur du champ active est invalide.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Les données envoyées ne sont pas valides.',
                'errors' => $validator->errors(),
                'status' => 422,
            ], 422);
        }

        $data = $validator->validated();

        // Si une nouvelle étape est envoyée, vérifier qu'elle appartient à l'organisateur.
        if (isset($data['etape_id'])) {
            $etape = Etape::where('inserted_by', $user->id)
                ->where('deleted', false)
                ->where('active', true)
                ->find($data['etape_id']);

            if (!$etape) {
                return response()->json([
                    'message' => 'Step not found or inactive.',
                    'status' => 404,
                ], 404);
            }
        }

        $data['updated_by'] = $user->id;

        $groupe->update($data);
        $groupe->load('etape');

        return response()->json([
            'message' => 'Group updated successfully',
            'data' => new GroupeResource($groupe),
            'status' => 200,
        ], 200);
    }

    /**
     * Supprimer logiquement un groupe.
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();

        $groupe = Groupe::where('inserted_by', $user->id)
            ->where('deleted', false)
            ->find($id);

        if (!$groupe) {
            return response()->json([
                'message' => 'Group not found',
                'status' => 404,
            ], 404);
        }

        $groupe->update([
            'deleted' => true,
            'active' => false,
            'updated_by' => $user->id,
        ]);

        return response()->json([
            'message' => 'Group deleted successfully',
            'status' => 200,
        ], 200);
    }
}
