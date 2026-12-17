<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\EtapeResource;
use App\Models\Etape;
use Illuminate\Support\Facades\Validator;
use App\Models\Jeu;

class EtapeController extends Controller
{
    /**
     * Liste des étapes des jeux de l'utilisateur connecté.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Etape::with('jeu')
            ->where('deleted', false)
            ->whereHas('jeu', function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->where('deleted', false);
            });

        if ($request->filled('search')) {
            $query->where('nom', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->filled('jeu_id')) {
            $query->where('jeu_id', $request->jeu_id);
        }

        $etapes = $query->orderBy('numero_ordre')
            ->paginate($request->get('per_page', 10));

        return response()->json([
            'message' => 'Etapes retrieved successfully',
            'data' => EtapeResource::collection($etapes),
            'meta' => [
                'current_page' => $etapes->currentPage(),
                'last_page' => $etapes->lastPage(),
                'total' => $etapes->total(),
            ],
            'status' => 200,
        ], 200);
    }

    /**
     * Recherche rapide des étapes.
     */
    public function search(Request $request)
    {
        $user = $request->user();

        $query = Etape::with('jeu')
            ->where('deleted', false)
            ->where('active', true)
            ->whereHas('jeu', function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->where('deleted', false);
            });

        if ($request->filled('q')) {
            $query->where('nom', 'like', '%' . $request->q . '%');
        }

        if ($request->filled('jeu_id')) {
            $query->where('jeu_id', $request->jeu_id);
        }

        $etapes = $query->orderBy('numero_ordre')
            ->limit(20)
            ->get();

        return response()->json([
            'message' => 'Search completed successfully',
            'data' => EtapeResource::collection($etapes),
            'status' => 200,
        ], 200);
    }

    /**
     * Afficher une étape précise.
     */
    public function show(Request $request, $id)
    {
        $etape = Etape::with('jeu')
            ->where('deleted', false)
            ->whereHas('jeu', function ($q) use ($request) {
                $q->where('user_id', $request->user()->id)
                  ->where('deleted', false);
            })
            ->find($id);

        if (!$etape) {
            return response()->json([
                'message' => 'Etape not found',
                'status' => 404,
            ], 404);
        }

        return response()->json([
            'message' => 'Etape retrieved successfully',
            'data' => new EtapeResource($etape),
            'status' => 200,
        ], 200);
    }

    /**
     * Créer une nouvelle étape.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'jeu_id' => 'required|exists:jeus,id',
            'nom' => 'required|string|max:255',
            'description' => 'nullable|string',
            'numero_ordre' => 'required|integer|min:1',
            'type_etape' => 'nullable|string|max:255',
            'date_debut' => 'nullable|date',
            'date_debut' => 'nullable|date|after_or_equal:date_debut',
            'statut' => 'nullable|string|max:50',
            'active' => 'nullable|boolean',
        ], [
            'jeu_id.required' => 'Le jeu est obligatoire.',
            'jeu_id.exists' => 'Le jeu sélectionné est invalide.',
            'nom.required' => 'Le nom de l\'étape est obligatoire.',
            'numero_ordre.required' => 'Le numéro d\'ordre est obligatoire.',
            'date_fin.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.',
        ]);

        // 1. Vérifier les données envoyées
        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
                'status' => 422,
            ], 422);
        }

        // 2. Vérifier que le jeu appartient à l'utilisateur
        $jeu = Jeu::where('id', $request->jeu_id)
            ->where('user_id', $request->user()->id)
            ->where('deleted', false)
            ->first();

        if (!$jeu) {
            return response()->json([
                'message' => 'Ce jeu ne vous appartient pas ou n\'existe pas.',
                'status' => 403,
            ], 403);
        }

        // 3. Créer l'étape
        $etape = Etape::create([
            'jeu_id' => $request->jeu_id,
            'nom' => $request->nom,
            'description' => $request->description,
            'numero_ordre' => $request->numero_ordre,
            'type_etape' => $request->type_etape,
            'date_debut' => $request->date_debut,
            'date_fin' => $request->date_fin,
            'statut' => $request->statut ?? 'en_attente',
            'active' => $request->boolean('active', true),
            'deleted' => false,
            'inserted_by' => $request->user()->id,
        ]);

        $etape->load('jeu');

        return response()->json([
            'message' => 'Etape created successfully',
            'data' => new EtapeResource($etape),
            'status' => 201,
        ], 201);
    }

    /**
     * Mettre à jour une étape.
     */
    public function update(Request $request, $id)
    {
        $etape = Etape::where('deleted', false)
            ->whereHas('jeu', function ($q) use ($request) {
                $q->where('user_id', $request->user()->id)
                  ->where('deleted', false);
            })
            ->find($id);

        if (!$etape) {
            return response()->json([
                'message' => 'Etape not found',
                'status' => 404,
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'jeu_id' => 'sometimes|required|exists:jeus,id',
            'nom' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'numero_ordre' => 'sometimes|required|integer|min:1',
            'type_etape' => 'nullable|string|max:255',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date|after_or_equal:date_debut',
            'statut' => 'nullable|string|max:50',
            'active' => 'nullable|boolean',
        ], [
            'jeu_id.required' => 'Le jeu est obligatoire.',
            'jeu_id.exists' => 'Le jeu sélectionné est invalide.',
            'nom.required' => 'Le nom de l\'étape est obligatoire.',
            'numero_ordre.required' => 'Le numéro d\'ordre est obligatoire.',
            'date_fin.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation errors',
                'errors' => $validator->errors(),
                'status' => 422,
            ], 422);
        }

        // 1. Vérifier que le nouveau jeu appartient à l'utilisateur
        if ($request->filled('jeu_id')) {
            $jeu = Jeu::where('id', $request->jeu_id)
                ->where('user_id', $request->user()->id)
                ->where('deleted', false)
                ->first();

            if (!$jeu) {
                return response()->json([
                    'message' => 'Ce jeu ne vous appartient pas ou n\'existe pas.',
                    'status' => 403,
                ], 403);
            }
        }

        // 2. Mettre à jour les informations
        $etape->update($request->only([
            'jeu_id',
            'nom',
            'description',
            'numero_ordre',
            'type_etape',
            'date_debut',
            'date_fin',
            'statut',
            'active',
        ]));

        $etape->updated_by = $request->user()->id;
        $etape->save();

        $etape->load('jeu');

        return response()->json([
            'message' => 'Etape updated successfully',
            'data' => new EtapeResource($etape),
            'status' => 200,
        ], 200);
    }

    /**
     * Suppression logique (soft delete via colonne deleted).
     */
    public function destroy(Request $request, $id)
    {
        $etape = Etape::where('deleted', false)
            ->whereHas('jeu', function ($q) use ($request) {
                $q->where('user_id', $request->user()->id)
                  ->where('deleted', false);
            })
            ->find($id);

        if (!$etape) {
            return response()->json([
                'message' => 'Etape not found',
                'status' => 404,
            ], 404);
        }

        $etape->update([
            'deleted' => true,
            'active' => false,
            'updated_by' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Etape deleted successfully',
            'status' => 200,
        ], 200);
    }
}