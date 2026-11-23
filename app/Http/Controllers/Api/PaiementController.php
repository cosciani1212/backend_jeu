<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\PaiementResource;
use App\Models\Paiement;
use App\Models\Inscription;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PaiementController extends Controller
{
    /**
     * Liste des paiements de l'utilisateur connecté.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Paiement::with('inscription')
            ->where('inserted_by', $user->id)
            ->where('deleted', false);

        // Filtres
        if ($request->filled('inscription_id')) {
            $query->where('inscription_id', $request->inscription_id);
        }

        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->has('active')) {
            $query->where('active', $request->boolean('active'));
        }

        $perPage = min(max((int) $request->input('per_page', 10), 1), 100);

        $paiements = $query->latest()->paginate($perPage);

        return response()->json([
            'message' => 'Liste des paiements récupérée avec succès.',
            'data' => PaiementResource::collection($paiements->items()),
            'meta' => [
                'current_page' => $paiements->currentPage(),
                'last_page' => $paiements->lastPage(),
                'per_page' => $paiements->perPage(),
                'total' => $paiements->total(),
            ],
            'status' => 200,
        ], 200);
    }

    /**
     * Afficher un paiement précis.
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();

        $paiement = Paiement::with('inscription')
            ->where('inserted_by', $user->id)
            ->where('deleted', false)
            ->find($id);

        if (!$paiement) {
            return response()->json([
                'message' => 'Paiement introuvable.',
                'status' => 404,
            ], 404);
        }

        return response()->json([
            'message' => 'Paiement récupéré avec succès.',
            'data' => new PaiementResource($paiement),
            'status' => 200,
        ], 200);
    }

    /**
     * Créer un paiement.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'inscription_id' => 'required|exists:inscriptions,id',
            'mode_paiement' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation.',
                'errors' => $validator->errors(),
                'status' => 422,
            ], 422);
        }

        $data = $validator->validated();

        // Vérifier que l'inscription appartient à l'utilisateur connecté.
        $inscription = Inscription::where('inserted_by', $user->id)
            ->where('deleted', false)
            ->where('active', true)
            ->find($data['inscription_id']);

        if (!$inscription) {
            return response()->json([
                'message' => 'Inscription introuvable ou non autorisée.',
                'status' => 403,
            ], 403);
        }

        // Vérifier que l'inscription nécessite un paiement.
        if ((float) $inscription->montant <= 0) {
            return response()->json([
                'message' => 'Cette inscription ne nécessite pas de paiement.',
                'status' => 422,
            ], 422);
        }

        $paiement = Paiement::create([
            'inscription_id' => $inscription->id,
            'montant' => $inscription->montant,
            'reference' => (string) Str::uuid(),
            'mode_paiement' => $data['mode_paiement'] ?? null,
            'transaction_reference' => null,
            'statut' => 'en_attente',
            'date_paiement' => null,
            'active' => true,
            'deleted' => false,
            'inserted_by' => $user->id,
        ]);

        return response()->json([
            'message' => 'Paiement créé avec succès.',
            'data' => new PaiementResource(
                $paiement->load('inscription')
            ),
            'status' => 201,
        ], 201);
    }

    /**
     * Modifier un paiement.
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();

        $paiement = Paiement::where('inserted_by', $user->id)
            ->where('deleted', false)
            ->find($id);

        if (!$paiement) {
            return response()->json([
                'message' => 'Paiement introuvable.',
                'status' => 404,
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'mode_paiement' => 'sometimes|nullable|string|max:255',
            'active' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation.',
                'errors' => $validator->errors(),
                'status' => 422,
            ], 422);
        }

        $paiement->update([
            ...$validator->validated(),
            'updated_by' => $user->id,
        ]);

        return response()->json([
            'message' => 'Paiement modifié avec succès.',
            'data' => new PaiementResource(
                $paiement->load('inscription')
            ),
            'status' => 200,
        ], 200);
    }

    /**
     * Suppression logique d'un paiement.
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();

        $paiement = Paiement::where('inserted_by', $user->id)
            ->where('deleted', false)
            ->find($id);

        if (!$paiement) {
            return response()->json([
                'message' => 'Paiement introuvable.',
                'status' => 404,
            ], 404);
        }

        $paiement->update([
            'deleted' => true,
            'active' => false,
            'updated_by' => $user->id,
        ]);

        return response()->json([
            'message' => 'Paiement supprimé avec succès.',
            'status' => 200,
        ], 200);
    }

    /**
     * Rechercher les paiements de l'utilisateur connecté.
     */
    public function search(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'search' => 'nullable|string|max:255',
            'inscription_id' => 'nullable|integer|exists:inscriptions,id',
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

        $query = Paiement::with('inscription')
            ->where('inserted_by', $user->id)
            ->where('deleted', false);

        // Recherche par référence du paiement,
        // référence de transaction ou référence d'inscription.
        if (!empty($data['search'])) {

            $search = $data['search'];

            $query->where(function ($q) use ($search) {

                $q->where('reference', 'LIKE', "%{$search}%")
                    ->orWhere('transaction_reference', 'LIKE', "%{$search}%")

                    ->orWhereHas('inscription', function ($inscriptionQuery) use ($search) {
                        $inscriptionQuery->where('reference', 'LIKE', "%{$search}%");
                    });
            });
        }

        // Filtres complémentaires.
        if (isset($data['inscription_id'])) {
            $query->where('inscription_id', $data['inscription_id']);
        }

        if (isset($data['statut'])) {
            $query->where('statut', $data['statut']);
        }

        if (array_key_exists('active', $data)) {
            $query->where('active', $data['active']);
        }

        $perPage = min(max((int) $request->input('per_page', 10), 1), 100);

        $paiements = $query->latest()->paginate($perPage);

        return response()->json([
            'message' => 'Résultats de la recherche récupérés avec succès.',
            'data' => PaiementResource::collection($paiements->items()),
            'meta' => [
                'current_page' => $paiements->currentPage(),
                'last_page' => $paiements->lastPage(),
                'per_page' => $paiements->perPage(),
                'total' => $paiements->total(),
            ],
            'status' => 200,
        ], 200);
    }
}
