<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\InscriptionResource;
use App\Models\Inscription;
use App\Models\Equipe;
use App\Models\Jeu;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class InscriptionController extends Controller
{
    /**
     * Liste des inscriptions de l'utilisateur connecté.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Inscription::with(['equipe', 'jeu'])
            ->where('inserted_by', $user->id)
            ->where('deleted', false);

        // Filtres
        if ($request->filled('equipe_id')) {
            $query->where('equipe_id', $request->equipe_id);
        }

        if ($request->filled('jeu_id')) {
            $query->where('jeu_id', $request->jeu_id);
        }

        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->has('active')) {
            $query->where('active', $request->boolean('active'));
        }

        $perPage = min(max((int) $request->input('per_page', 10), 1), 100);

        $inscriptions = $query->latest()->paginate($perPage);

        return response()->json([
            'message' => 'Liste des inscriptions récupérée avec succès.',
            'data' => InscriptionResource::collection($inscriptions->items()),
            'meta' => [
                'current_page' => $inscriptions->currentPage(),
                'last_page' => $inscriptions->lastPage(),
                'per_page' => $inscriptions->perPage(),
                'total' => $inscriptions->total(),
            ],
            'status' => 200,
        ], 200);
    }

    /**
     * Afficher une inscription.
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();

        $inscription = Inscription::with(['equipe', 'jeu'])
            ->where('inserted_by', $user->id)
            ->where('deleted', false)
            ->find($id);

        if (!$inscription) {
            return response()->json([
                'message' => 'Inscription introuvable.',
                'status' => 404,
            ], 404);
        }

        return response()->json([
            'message' => 'Inscription récupérée avec succès.',
            'data' => new InscriptionResource($inscription),
            'status' => 200,
        ], 200);
    }

    /**
     * Inscrire une équipe à un jeu.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'equipe_id' => 'required|exists:equipes,id',
            'jeu_id' => 'required|exists:jeus,id',
            'montant' => 'nullable|numeric|min:0',
        ], [
            'equipe_id.required' => 'L\'équipe est obligatoire.',
            'equipe_id.exists' => 'L\'équipe sélectionnée n\'existe pas.',
            'jeu_id.required' => 'Le jeu est obligatoire.',
            'jeu_id.exists' => 'Le jeu sélectionné n\'existe pas.',
            'montant.numeric' => 'Le montant doit être un nombre.',
            'montant.min' => 'Le montant ne peut pas être négatif.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation.',
                'errors' => $validator->errors(),
                'status' => 422,
            ], 422);
        }

        $data = $validator->validated();

        // Vérifier que l'équipe appartient à l'utilisateur.
        $equipe = Equipe::where('user_id', $user->id)
            ->where('deleted', false)
            ->where('active', true)
            ->find($data['equipe_id']);

        if (!$equipe) {
            return response()->json([
                'message' => 'Équipe introuvable ou inactive.',
                'status' => 404,
            ], 404);
        }

        // Vérifier que le jeu appartient à l'utilisateur.
        $jeu = Jeu::where('user_id', $user->id)
            ->where('deleted', false)
            ->where('active', true)
            ->find($data['jeu_id']);

        if (!$jeu) {
            return response()->json([
                'message' => 'Jeu introuvable ou inactif.',
                'status' => 404,
            ], 404);
        }

        // Vérifier si l'équipe possède déjà une inscription à ce jeu.
        $ancienneInscription = Inscription::where('equipe_id', $equipe->id)
            ->where('jeu_id', $jeu->id)
            ->where('inserted_by', $user->id)
            ->first();

        if ($ancienneInscription && !$ancienneInscription->deleted) {
            return response()->json([
                'message' => 'Cette équipe est déjà inscrite à ce jeu.',
                'status' => 422,
            ], 422);
        }

        // Réactiver une ancienne inscription supprimée logiquement.
        if ($ancienneInscription) {
            $ancienneInscription->update([
                'date_inscription' => now(),
                'montant' => $data['montant'] ?? 0,
                'statut' => 'en_attente',
                'active' => true,
                'deleted' => false,
                'updated_by' => $user->id,
            ]);

            $inscription = $ancienneInscription;
        } else {
            $inscription = Inscription::create([
                'equipe_id' => $equipe->id,
                'jeu_id' => $jeu->id,
                'date_inscription' => now(),
                'montant' => $data['montant'] ?? 0,
                'reference' => (string) Str::uuid(),
                'statut' => 'en_attente',
                'active' => true,
                'deleted' => false,
                'inserted_by' => $user->id,
            ]);
        }

        $inscription->load(['equipe', 'jeu']);

        return response()->json([
            'message' => 'Équipe inscrite avec succès au jeu.',
            'data' => new InscriptionResource($inscription),
            'status' => 201,
        ], 201);
    }

    /**
     * Modifier une inscription.
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();

        $inscription = Inscription::where('inserted_by', $user->id)
            ->where('deleted', false)
            ->find($id);

        if (!$inscription) {
            return response()->json([
                'message' => 'Inscription introuvable.',
                'status' => 404,
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'montant' => 'sometimes|required|numeric|min:0',
            'statut' => 'sometimes|required|in:en_attente,validee,refusee,annulee',
            'active' => 'sometimes|required|boolean',
        ], [
            'montant.numeric' => 'Le montant doit être un nombre.',
            'montant.min' => 'Le montant ne peut pas être négatif.',
            'statut.in' => 'Le statut sélectionné est invalide.',
            'active.boolean' => 'La valeur du champ active est invalide.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation.',
                'errors' => $validator->errors(),
                'status' => 422,
            ], 422);
        }

        $data = $validator->validated();

        $data['updated_by'] = $user->id;

        $inscription->update($data);

        $inscription->load(['equipe', 'jeu']);

        return response()->json([
            'message' => 'Inscription modifiée avec succès.',
            'data' => new InscriptionResource($inscription),
            'status' => 200,
        ], 200);
    }

    /**
     * Supprimer logiquement une inscription.
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();

        $inscription = Inscription::where('inserted_by', $user->id)
            ->where('deleted', false)
            ->find($id);

        if (!$inscription) {
            return response()->json([
                'message' => 'Inscription introuvable.',
                'status' => 404,
            ], 404);
        }

        $inscription->update([
            'deleted' => true,
            'active' => false,
            'updated_by' => $user->id,
        ]);

        return response()->json([
            'message' => 'Inscription supprimée avec succès.',
            'status' => 200,
        ], 200);
    }

    /**
     * Rechercher les inscriptions de l'utilisateur connecté.
     */
    public function search(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'search' => 'nullable|string|max:255',
            'equipe_id' => 'nullable|integer|exists:equipes,id',
            'jeu_id' => 'nullable|integer|exists:jeus,id',
            'statut' => 'nullable|in:en_attente,validee,refusee,annulee',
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

        $query = Inscription::with(['equipe', 'jeu'])
            ->where('inserted_by', $user->id)
            ->where('deleted', false);

        // Recherche par référence, nom d'équipe ou nom du jeu.
        if (!empty($data['search'])) {
            $search = $data['search'];

            $query->where(function ($q) use ($search) {

                $q->where('reference', 'LIKE', "%{$search}%")

                    ->orWhereHas('equipe', function ($equipeQuery) use ($search) {
                        $equipeQuery->where('nom', 'LIKE', "%{$search}%");
                    })

                    ->orWhereHas('jeu', function ($jeuQuery) use ($search) {
                        $jeuQuery->where('nom', 'LIKE', "%{$search}%");
                    });
            });
        }

        // Filtres complémentaires.
        if (isset($data['equipe_id'])) {
            $query->where('equipe_id', $data['equipe_id']);
        }

        if (isset($data['jeu_id'])) {
            $query->where('jeu_id', $data['jeu_id']);
        }

        if (isset($data['statut'])) {
            $query->where('statut', $data['statut']);
        }

        if (array_key_exists('active', $data)) {
            $query->where('active', $data['active']);
        }

        $perPage = min(max((int) $request->input('per_page', 10), 1), 100);

        $inscriptions = $query->latest()->paginate($perPage);

        return response()->json([
            'message' => 'Résultats de la recherche récupérés avec succès.',
            'data' => InscriptionResource::collection($inscriptions->items()),
            'meta' => [
                'current_page' => $inscriptions->currentPage(),
                'last_page' => $inscriptions->lastPage(),
                'per_page' => $inscriptions->perPage(),
                'total' => $inscriptions->total(),
            ],
            'status' => 200,
        ], 200);
    }
}
