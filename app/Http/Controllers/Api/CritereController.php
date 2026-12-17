<?php

namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\CritereResource;
use App\Models\Critere;
use App\Models\Etape;
use Illuminate\Support\Facades\Validator;

class CritereController extends Controller
{
    /**
     * Liste des critères des étapes des jeux du user connecté.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Critere::with('etape.jeu')
            ->where('deleted', false)
            ->whereHas('etape.jeu', function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->where('deleted', false);
            });

        if ($request->filled('search')) {
            $query->where('nom', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('etape_id')) {
            $query->where('etape_id', $request->etape_id);
        }

        $criteres = $query->orderBy('id', 'desc')
            ->paginate($request->get('per_page', 10));

        return response()->json([
            'message' => 'Critères récupérés avec succès.',
            'data' => CritereResource::collection($criteres),
            'meta' => [
                'current_page' => $criteres->currentPage(),
                'last_page' => $criteres->lastPage(),
                'total' => $criteres->total(),
            ],
        ], 200);
    }

    /**
     * Afficher un critère appartenant à une étape d'un jeu du user connecté.
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();

        $critere = Critere::with('etape.jeu')
            ->where('deleted', false)
            ->whereHas('etape.jeu', function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->where('deleted', false);
            })
            ->find($id);

        if (!$critere) {
            return response()->json([
                'message' => 'Critère introuvable.',
                'status' => 404,
            ], 404);
        }

        return response()->json([
            'message' => 'Critère récupéré avec succès.',
            'data' => new CritereResource($critere),
        ], 200);
    }

    /**
     * Créer un critère pour une étape d'un jeu du user connecté.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'etape_id' => 'required|integer|exists:etapes,id',
            'nom' => 'required|string|max:255',
            'description' => 'nullable|string',
            'coefficient' => 'nullable|numeric|min:0',
            'active' => 'nullable|boolean',
        ], [
            'etape_id.required' => 'L\'étape est obligatoire.',
            'etape_id.integer' => 'L\'identifiant de l\'étape doit être un entier.',
            'etape_id.exists' => 'L\'étape sélectionnée n\'existe pas.',

            'nom.required' => 'Le nom du critère est obligatoire.',
            'nom.string' => 'Le nom doit être une chaîne de caractères.',
            'nom.max' => 'Le nom ne peut pas dépasser 255 caractères.',

            'description.string' => 'La description doit être une chaîne de caractères.',

            'coefficient.numeric' => 'Le coefficient doit être un nombre.',
            'coefficient.min' => 'Le coefficient doit être supérieur ou égal à zéro.',

            'active.boolean' => 'L\'état actif doit être un booléen.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Les données envoyées ne sont pas valides.',
                'errors' => $validator->errors(),
                'status' => 422,
            ], 422);
        }

        $user = $request->user();

        // Vérifier que l'étape appartient à un jeu du user connecté.
        $etape = Etape::where('deleted', false)
            ->whereHas('jeu', function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->where('deleted', false);
            })
            ->find($request->etape_id);

        if (!$etape) {
            return response()->json([
                'message' => 'Étape introuvable ou vous n\'êtes pas autorisé à l\'utiliser.',
                'status' => 403,
            ], 403);
        }

        $critere = Critere::create([
            'etape_id' => $etape->id,
            'nom' => $request->nom,
            'description' => $request->description,
            'coefficient' => $request->coefficient ?? 1,
            'active' => $request->active ?? true,
            'deleted' => false,
            'inserted_by' => $user->id,
        ]);

        return response()->json([
            'message' => 'Critère créé avec succès.',
            'data' => new CritereResource($critere->load('etape.jeu')),
            'status' => 201,
        ], 201);
    }

    /**
     * Mettre à jour un critère du user connecté uniquement.
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();

        // Vérifier que le critère appartient à une étape d'un jeu du user connecté.
        $critere = Critere::where('deleted', false)
            ->whereHas('etape.jeu', function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->where('deleted', false);
            })
            ->find($id);

        if (!$critere) {
            return response()->json([
                'message' => 'Critère introuvable.',
                'status' => 404,
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'etape_id' => 'sometimes|required|integer|exists:etapes,id',
            'nom' => 'required|string|max:255',
            'description' => 'nullable|string',
            'coefficient' => 'nullable|numeric|min:0',
            'active' => 'nullable|boolean',
        ], [
            'etape_id.required' => 'L\'étape est obligatoire.',
            'etape_id.integer' => 'L\'identifiant de l\'étape doit être un entier.',
            'etape_id.exists' => 'L\'étape sélectionnée n\'existe pas.',

            'nom.required' => 'Le nom du critère est obligatoire.',
            'nom.string' => 'Le nom doit être une chaîne de caractères.',
            'nom.max' => 'Le nom ne peut pas dépasser 255 caractères.',

            'description.string' => 'La description doit être une chaîne de caractères.',

            'coefficient.numeric' => 'Le coefficient doit être un nombre.',
            'coefficient.min' => 'Le coefficient doit être supérieur ou égal à zéro.',

            'active.boolean' => 'L\'état actif doit être un booléen.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Les données envoyées ne sont pas valides.',
                'errors' => $validator->errors(),
                'status' => 422,
            ], 422);
        }

        // Si une nouvelle étape est envoyée, vérifier qu'elle appartient à un jeu du user.
        if ($request->filled('etape_id')) {
            $etape = Etape::where('deleted', false)
                ->whereHas('jeu', function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                      ->where('deleted', false);
                })
                ->find($request->etape_id);

            if (!$etape) {
                return response()->json([
                    'message' => 'Étape introuvable ou vous n\'êtes pas autorisé à l\'utiliser.',
                    'status' => 403,
                ], 403);
            }
        }

        $critere->update([
            'etape_id' => $request->etape_id ?? $critere->etape_id,
            'nom' => $request->nom,
            'description' => $request->description,
            'coefficient' => $request->coefficient ?? $critere->coefficient,
            'active' => $request->active ?? $critere->active,
            'updated_by' => $user->id,
        ]);

        return response()->json([
            'message' => 'Critère modifié avec succès.',
            'data' => new CritereResource($critere->load('etape.jeu')),
            'status' => 200,
        ], 200);
    }

    /**
     * Supprimer (soft delete) un critère du user connecté uniquement.
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();

        $critere = Critere::where('deleted', false)
            ->whereHas('etape.jeu', function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->where('deleted', false);
            })
            ->find($id);

        if (!$critere) {
            return response()->json([
                'message' => 'Critère introuvable.',
                'status' => 404,
            ], 404);
        }

        $critere->update([
            'deleted' => true,
            'active' => false,
            'updated_by' => $user->id,
        ]);

        return response()->json([
            'message' => 'Critère supprimé avec succès.',
            'status' => 200,
        ], 200);
    }

    /**
     * Recherche des critères des étapes des jeux du user connecté.
     */
    public function search(Request $request)
    {
        $user = $request->user();

        $query = Critere::with('etape.jeu')
            ->where('deleted', false)
            ->whereHas('etape.jeu', function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->where('deleted', false);
            });

        if ($request->filled('search')) {
            $query->where('nom', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('etape_id')) {
            $query->where('etape_id', $request->etape_id);
        }

        $criteres = $query->orderBy('id', 'desc')->get();

        return response()->json([
            'message' => 'Critères récupérés avec succès.',
            'data' => CritereResource::collection($criteres),
            'status' => 200,
        ], 200);
    }
}