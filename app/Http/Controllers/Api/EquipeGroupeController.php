<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\EquipeGroupeResource;
use App\Models\EquipeGroupe;
use App\Models\Equipe;
use App\Models\Groupe;
use Illuminate\Support\Facades\Validator;

class EquipeGroupeController extends Controller
{
    /**
     * Liste des affectations de l'utilisateur connecté.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = EquipeGroupe::with(['equipe', 'groupe.etape'])
            ->where('inserted_by', $user->id)
            ->where('deleted', false);

        if ($request->filled('equipe_id')) {
            $query->where('equipe_id', $request->equipe_id);
        }

        if ($request->filled('groupe_id')) {
            $query->where('groupe_id', $request->groupe_id);
        }

        if ($request->has('active')) {
            $query->where('active', $request->boolean('active'));
        }

        $perPage = min(max((int) $request->get('per_page', 10), 1), 100);

        $affectations = $query->latest()->paginate($perPage);

        return response()->json([
            'message' => 'Team group assignments retrieved successfully',
            'data' => EquipeGroupeResource::collection($affectations),
            'meta' => [
                'current_page' => $affectations->currentPage(),
                'last_page' => $affectations->lastPage(),
                'per_page' => $affectations->perPage(),
                'total' => $affectations->total(),
            ],
            'status' => 200,
        ], 200);
    }

    /**
     * Afficher une affectation.
     */
    public function show(Request $request, $id)
    {
        $affectation = EquipeGroupe::with(['equipe', 'groupe.etape'])
            ->where('inserted_by', $request->user()->id)
            ->where('deleted', false)
            ->find($id);

        if (!$affectation) {
            return response()->json([
                'message' => 'Assignment not found',
                'status' => 404,
            ], 404);
        }

        return response()->json([
            'message' => 'Assignment retrieved successfully',
            'data' => new EquipeGroupeResource($affectation),
            'status' => 200,
        ], 200);
    }

    /**
     * Affecter une équipe à un groupe.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'equipe_id' => 'required|exists:equipes,id',
            'groupe_id' => 'required|exists:groupes,id',
        ], [
            'equipe_id.required' => 'L\'équipe est obligatoire.',
            'equipe_id.exists' => 'L\'équipe sélectionnée n\'existe pas.',
            'groupe_id.required' => 'Le groupe est obligatoire.',
            'groupe_id.exists' => 'Le groupe sélectionné n\'existe pas.',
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

        // Vérifier que l'équipe appartient à l'utilisateur.
        $equipe = Equipe::where('inserted_by', $user->id)
            ->where('deleted', false)
            ->where('active', true)
            ->find($data['equipe_id']);

        if (!$equipe) {
            return response()->json([
                'message' => 'Team not found or inactive.',
                'status' => 404,
            ], 404);
        }

        // Vérifier que le groupe appartient à l'utilisateur.
        $groupe = Groupe::where('inserted_by', $user->id)
            ->where('deleted', false)
            ->where('active', true)
            ->find($data['groupe_id']);

        if (!$groupe) {
            return response()->json([
                'message' => 'Group not found or inactive.',
                'status' => 404,
            ], 404);
        }

        // Vérifier si cette affectation existe déjà.
        $ancienneAffectation = EquipeGroupe::where('equipe_id', $equipe->id)
            ->where('groupe_id', $groupe->id)
            ->first();

        if ($ancienneAffectation && !$ancienneAffectation->deleted) {
            return response()->json([
                'message' => 'This team is already assigned to this group.',
                'status' => 422,
            ], 422);
        }

        // Vérifier que l'équipe n'est pas déjà dans un autre groupe
        // de la même étape.
        $conflit = EquipeGroupe::where('equipe_id', $equipe->id)
            ->where('deleted', false)
            ->where('active', true)
            ->where('inserted_by', $user->id)
            ->whereHas('groupe', function ($query) use ($groupe) {
                $query->where('etape_id', $groupe->etape_id);
            })
            ->when($ancienneAffectation, function ($query) use ($ancienneAffectation) {
                $query->where('id', '!=', $ancienneAffectation->id);
            })
            ->exists();

        if ($conflit) {
            return response()->json([
                'message' => 'This team already belongs to another group in this step.',
                'status' => 422,
            ], 422);
        }

        // Réactiver une ancienne affectation si elle avait été supprimée.
        if ($ancienneAffectation) {
            $ancienneAffectation->update([
                'active' => true,
                'deleted' => false,
                'updated_by' => $user->id,
            ]);

            $affectation = $ancienneAffectation;
        } else {
            $affectation = EquipeGroupe::create([
                'equipe_id' => $equipe->id,
                'groupe_id' => $groupe->id,
                'active' => true,
                'deleted' => false,
                'inserted_by' => $user->id,
            ]);
        }

        $affectation->load(['equipe', 'groupe.etape']);

        return response()->json([
            'message' => 'Team successfully assigned to group',
            'data' => new EquipeGroupeResource($affectation),
            'status' => 201,
        ], 201);
    }

    /**
     * Activer ou désactiver une affectation.
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();

        $affectation = EquipeGroupe::where('inserted_by', $user->id)
            ->where('deleted', false)
            ->find($id);

        if (!$affectation) {
            return response()->json([
                'message' => 'Assignment not found',
                'status' => 404,
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'active' => 'sometimes|required|boolean',
        ], [
            'active.required' => 'Le statut est obligatoire.',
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

        // Si on veut activer l'affectation, vérifier les conflits.
        if (($data['active'] ?? false) === true) {
            $groupe = $affectation->groupe;

            $conflit = EquipeGroupe::where('equipe_id', $affectation->equipe_id)
                ->where('id', '!=', $affectation->id)
                ->where('deleted', false)
                ->where('active', true)
                ->whereHas('groupe', function ($query) use ($groupe) {
                    $query->where('etape_id', $groupe->etape_id);
                })
                ->exists();

            if ($conflit) {
                return response()->json([
                    'message' => 'This team already belongs to another group in this step.',
                    'status' => 422,
                ], 422);
            }
        }

        $affectation->update([
            'active' => $data['active'],
            'updated_by' => $user->id,
        ]);

        $affectation->load(['equipe', 'groupe.etape']);

        return response()->json([
            'message' => 'Assignment updated successfully',
            'data' => new EquipeGroupeResource($affectation),
            'status' => 200,
        ], 200);
    }

    /**
     * Supprimer logiquement une affectation.
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();

        $affectation = EquipeGroupe::where('inserted_by', $user->id)
            ->where('deleted', false)
            ->find($id);

        if (!$affectation) {
            return response()->json([
                'message' => 'Assignment not found',
                'status' => 404,
            ], 404);
        }

        $affectation->update([
            'deleted' => true,
            'active' => false,
            'updated_by' => $user->id,
        ]);

        return response()->json([
            'message' => 'Assignment deleted successfully',
            'status' => 200,
        ], 200);
    }
}
