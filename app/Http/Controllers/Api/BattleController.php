<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\BattleResource;
use App\Models\Battle;
use App\Models\Jeu;
use App\Models\Etape;
use App\Models\Joueur;
use App\Models\Equipe;
use Illuminate\Support\Facades\Validator;

class BattleController extends Controller
{
    /**
     * Liste des battles de l'utilisateur connecté.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Battle::with([
            'jeu',
            'etape',
            'joueur1',
            'joueur2',
            'equipe1',
            'equipe2',
        ])
            ->where('inserted_by', $user->id)
            ->where('deleted', false);

        // Filtres
        if ($request->has('jeu_id')) {
            $query->where('jeu_id', $request->jeu_id);
        }

        if ($request->has('etape_id')) {
            $query->where('etape_id', $request->etape_id);
        }

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->has('active')) {
            $query->where('active', $request->boolean('active'));
        }

        $perPage = min(max((int) $request->input('per_page', 10), 1), 100);

        $battles = $query->latest()->paginate($perPage);

        return response()->json([
            'message' => 'Liste des battles récupérée avec succès.',
            'data' => BattleResource::collection($battles->items()),
            'meta' => [
                'current_page' => $battles->currentPage(),
                'last_page' => $battles->lastPage(),
                'per_page' => $battles->perPage(),
                'total' => $battles->total(),
            ],
            'status' => 200,
        ], 200);
    }


    /**
 * Liste publique des battles (accessible sans authentification).
 */
public function publicIndex(Request $request)
{
    $query = Battle::with([
        'jeu',
        'etape',
        'joueur1',
        'joueur2',
        'equipe1',
        'equipe2',
    ])
        ->where('deleted', false)
        ->where('active', true);

    // On ne montre que les battles publiées ou en cours (pas les brouillons)
    // À adapter selon ta logique métier
    $query->whereIn('statut', ['en_attente', 'en_cours', 'terminee']);

    if ($request->has('jeu_id')) {
        $query->where('jeu_id', $request->jeu_id);
    }
    if ($request->has('etape_id')) {
        $query->where('etape_id', $request->etape_id);
    }
    if ($request->has('type')) {
        $query->where('type', $request->type);
    }
    if ($request->has('statut')) {
        $query->where('statut', $request->statut);
    }

    $perPage = min(max((int) $request->input('per_page', 10), 1), 100);
    $battles = $query->latest()->paginate($perPage);

    return response()->json([
        'message' => 'Liste publique des battles récupérée avec succès.',
        'data' => BattleResource::collection($battles->items()),
        'meta' => [
            'current_page' => $battles->currentPage(),
            'last_page' => $battles->lastPage(),
            'per_page' => $battles->perPage(),
            'total' => $battles->total(),
        ],
        'status' => 200,
    ], 200);
}
    /**
     * Afficher une battle.
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();

        $battle = Battle::with([
            'jeu',
            'etape',
            'joueur1',
            'joueur2',
            'equipe1',
            'equipe2',
        ])
            ->where('inserted_by', $user->id)
            ->where('deleted', false)
            ->find($id);

        if (!$battle) {
            return response()->json([
                'message' => 'Battle introuvable.',
                'status' => 404,
            ], 404);
        }

        return response()->json([
            'message' => 'Battle récupérée avec succès.',
            'data' => new BattleResource($battle),
            'status' => 200,
        ], 200);
    }

    /**
     * Enregistrer une battle.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'jeu_id' => 'required|exists:jeus,id',
            'etape_id' => 'nullable|exists:etapes,id',

            'type' => 'required|in:individuelle,equipe',

            'joueur_1_id' => [
                'prohibited_if:type,equipe',
                'required_if:type,individuelle',
                'nullable',
                'exists:joueurs,id',
            ],

            'joueur_2_id' => [
                'prohibited_if:type,equipe',
                'required_if:type,individuelle',
                'nullable',
                'exists:joueurs,id',
            ],

            'equipe_1_id' => [
                'prohibited_if:type,individuelle',
                'required_if:type,equipe',
                'nullable',
                'exists:equipes,id',
            ],

            'equipe_2_id' => [
                'prohibited_if:type,individuelle',
                'required_if:type,equipe',
                'nullable',
                'exists:equipes,id',
            ],

            'date_battle' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation.',
                'errors' => $validator->errors(),
                'status' => 422,
            ], 422);
        }

        $data = $validator->validated();

        // Vérifier que le jeu appartient à l'utilisateur.
        $jeu = Jeu::where('user_id', $user->id)
            ->where('deleted', false)
            ->find($data['jeu_id']);

        if (!$jeu) {
            return response()->json([
                'message' => 'Jeu introuvable ou non autorisé.',
                'status' => 403,
            ], 403);
        }

        // Vérifier que l'étape appartient au jeu sélectionné.
        if (!empty($data['etape_id'])) {

            $etape = Etape::where('jeu_id', $jeu->id)
                ->where('deleted', false)
                ->find($data['etape_id']);

            if (!$etape) {
                return response()->json([
                    'message' => 'Cette étape n’appartient pas au jeu sélectionné.',
                    'status' => 422,
                ], 422);
            }
        }

        // Vérifications pour une battle individuelle.
        if ($data['type'] === 'individuelle') {

            if ($data['joueur_1_id'] == $data['joueur_2_id']) {
                return response()->json([
                    'message' => 'Un joueur ne peut pas affronter lui-même.',
                    'status' => 422,
                ], 422);
            }

            foreach ([
                $data['joueur_1_id'],
                $data['joueur_2_id'],
            ] as $joueurId) {

                $joueur = Joueur::where('active', true)
                    ->where('deleted', false)
                    ->whereHas('equipe', function ($query) use ($user) {
                        $query->where('user_id', $user->id)
                            ->where('active', true)
                            ->where('deleted', false);
                    })
                    ->find($joueurId);

                if (!$joueur) {
                    return response()->json([
                        'message' => 'Un joueur est introuvable ou ne vous appartient pas.',
                        'status' => 403,
                    ], 403);
                }
            }
        }

        // Vérifications pour une battle par équipes.
        if ($data['type'] === 'equipe') {

            if ($data['equipe_1_id'] == $data['equipe_2_id']) {
                return response()->json([
                    'message' => 'Une équipe ne peut pas affronter elle-même.',
                    'status' => 422,
                ], 422);
            }

            foreach ([
                $data['equipe_1_id'],
                $data['equipe_2_id'],
            ] as $equipeId) {

                $equipe = Equipe::where('user_id', $user->id)
                    ->where('active', true)
                    ->where('deleted', false)
                    ->find($equipeId);

                if (!$equipe) {
                    return response()->json([
                        'message' => 'Une équipe est introuvable ou ne vous appartient pas.',
                        'status' => 403,
                    ], 403);
                }
            }
        }

        $battle = Battle::create([
            'jeu_id' => $data['jeu_id'],
            'etape_id' => $data['etape_id'] ?? null,
            'type' => $data['type'],

            'joueur_1_id' => $data['joueur_1_id'] ?? null,
            'joueur_2_id' => $data['joueur_2_id'] ?? null,

            'equipe_1_id' => $data['equipe_1_id'] ?? null,
            'equipe_2_id' => $data['equipe_2_id'] ?? null,

            'date_battle' => $data['date_battle'] ?? null,

            'statut' => 'en_attente',
            'active' => true,
            'deleted' => false,

            'inserted_by' => $user->id,
        ]);

        return response()->json([
            'message' => 'Battle enregistrée avec succès.',
            'data' => new BattleResource(
                $battle->load([
                    'jeu',
                    'etape',
                    'joueur1',
                    'joueur2',
                    'equipe1',
                    'equipe2',
                ])
            ),
            'status' => 201,
        ], 201);
    }

    /**
     * Modifier une battle.
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();

        $battle = Battle::where('inserted_by', $user->id)
            ->where('deleted', false)
            ->find($id);

        if (!$battle) {
            return response()->json([
                'message' => 'Battle introuvable.',
                'status' => 404,
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'date_battle' => 'sometimes|nullable|date',
            'statut' => 'sometimes|required|in:en_attente,en_cours,terminee',
            'active' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation.',
                'errors' => $validator->errors(),
                'status' => 422,
            ], 422);
        }

        $battle->update([
            ...$validator->validated(),
            'updated_by' => $user->id,
        ]);

        return response()->json([
            'message' => 'Battle modifiée avec succès.',
            'data' => new BattleResource(
                $battle->load([
                    'jeu',
                    'etape',
                    'joueur1',
                    'joueur2',
                    'equipe1',
                    'equipe2',
                ])
            ),
            'status' => 200,
        ], 200);
    }

    /**
     * Supprimer une battle (suppression logique).
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();

        $battle = Battle::where('inserted_by', $user->id)
            ->where('deleted', false)
            ->find($id);

        if (!$battle) {
            return response()->json([
                'message' => 'Battle introuvable.',
                'status' => 404,
            ], 404);
        }

        $battle->update([
            'deleted' => true,
            'active' => false,
            'updated_by' => $user->id,
        ]);

        return response()->json([
            'message' => 'Battle supprimée avec succès.',
            'status' => 200,
        ], 200);
    }

    /**
     * Rechercher les battles de l'utilisateur connecté.
     */
    public function search(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'search' => 'nullable|string|max:255',
            'jeu_id' => 'nullable|integer|exists:jeus,id',
            'etape_id' => 'nullable|integer|exists:etapes,id',
            'type' => 'nullable|in:individuelle,equipe',
            'statut' => 'nullable|in:en_attente,en_cours,terminee',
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

        $query = Battle::with([
            'jeu',
            'etape',
            'joueur1',
            'joueur2',
            'equipe1',
            'equipe2',
        ])
            ->where('inserted_by', $user->id)
            ->where('deleted', false);

        // Recherche textuelle dans les informations de la battle
        // et dans les modèles associés.
        if (!empty($data['search'])) {
            $search = $data['search'];

            $query->where(function ($q) use ($search) {

                $q->where('type', 'LIKE', "%{$search}%")
                    ->orWhere('statut', 'LIKE', "%{$search}%")

                    ->orWhereHas('jeu', function ($jeuQuery) use ($search) {
                        $jeuQuery->where('nom', 'LIKE', "%{$search}%");
                    })

                    ->orWhereHas('etape', function ($etapeQuery) use ($search) {
                        $etapeQuery->where('nom', 'LIKE', "%{$search}%");
                    })

                    ->orWhereHas('joueur1', function ($joueurQuery) use ($search) {
                        $joueurQuery->where('nom', 'LIKE', "%{$search}%")
                            ->orWhere('prenom', 'LIKE', "%{$search}%");
                    })

                    ->orWhereHas('joueur2', function ($joueurQuery) use ($search) {
                        $joueurQuery->where('nom', 'LIKE', "%{$search}%")
                            ->orWhere('prenom', 'LIKE', "%{$search}%");
                    })

                    ->orWhereHas('equipe1', function ($equipeQuery) use ($search) {
                        $equipeQuery->where('nom', 'LIKE', "%{$search}%");
                    })

                    ->orWhereHas('equipe2', function ($equipeQuery) use ($search) {
                        $equipeQuery->where('nom', 'LIKE', "%{$search}%");
                    });
            });
        }

        // Filtres complémentaires
        if (isset($data['jeu_id'])) {
            $query->where('jeu_id', $data['jeu_id']);
        }

        if (isset($data['etape_id'])) {
            $query->where('etape_id', $data['etape_id']);
        }

        if (isset($data['type'])) {
            $query->where('type', $data['type']);
        }

        if (isset($data['statut'])) {
            $query->where('statut', $data['statut']);
        }

        if (array_key_exists('active', $data)) {
            $query->where('active', $data['active']);
        }

        $perPage = min(max((int) $request->input('per_page', 10), 1), 100);

        $battles = $query->latest()->paginate($perPage);

        return response()->json([
            'message' => 'Résultats de la recherche récupérés avec succès.',
            'data' => BattleResource::collection($battles->items()),
            'meta' => [
                'current_page' => $battles->currentPage(),
                'last_page' => $battles->lastPage(),
                'per_page' => $battles->perPage(),
                'total' => $battles->total(),
            ],
            'status' => 200,
        ], 200);
    }
}
