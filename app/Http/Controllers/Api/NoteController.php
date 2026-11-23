<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\NoteResource;
use App\Models\Battle;
use App\Models\Critere;
use App\Models\Equipe;
use App\Models\Etape;
use App\Models\Groupe;
use App\Models\Jeu;
use App\Models\Joueur;
use App\Models\Jury;
use App\Models\Note;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class NoteController extends Controller
{
    /**
     * Récupérer le jury correspondant à l'utilisateur connecté.
     */
    private function juryConnecte()
    {
        return Jury::where('user_id', auth()->id())
            ->where('active', true)
            ->where('deleted', false)
            ->first();
    }

    /**
     * Relations à charger pour les réponses.
     */
    private function relations()
    {
        return [
            'critere',
            'jury',
            'battle',
            'etape',
            'groupe',
            'joueur',
            'equipe',
        ];
    }

    /**
     * Vérifier que le contexte et la cible de la note sont cohérents.
     */
    private function verifierContexte(array $data, Jury $jury, $validator)
    {
        // Une note doit concerner soit un joueur, soit une équipe.
        $aJoueur = !empty($data['joueur_id']);
        $aEquipe = !empty($data['equipe_id']);

        if ($aJoueur === $aEquipe) {
            $validator->errors()->add(
                'joueur_id',
                'Vous devez sélectionner un joueur ou une équipe, mais pas les deux.'
            );
        }

        // Une note doit être liée soit à un combat, soit à une étape.
        $aBattle = !empty($data['battle_id']);
        $aEtape = !empty($data['etape_id']);

        if ($aBattle === $aEtape) {
            $validator->errors()->add(
                'battle_id',
                'Vous devez sélectionner un combat ou une étape, mais pas les deux.'
            );
        }

        // Le groupe ne peut être utilisé qu'avec une étape.
        if (!empty($data['groupe_id']) && !$aEtape) {
            $validator->errors()->add(
                'groupe_id',
                'Un groupe doit obligatoirement être associé à une étape.'
            );
        }

        if (empty($data['critere_id'])) {
            return;
        }

        $critere = Critere::find($data['critere_id']);

        if (!$critere) {
            return;
        }

        $jeu = Jeu::find($critere->jeu_id);

        if (!$jeu || $jeu->evenement_id != $jury->evenement_id) {
            $validator->errors()->add(
                'critere_id',
                'Ce critère ne fait pas partie d’un jeu de votre événement.'
            );

            return;
        }

        // Vérification du combat.
        if ($aBattle) {
            $battle = Battle::where('id', $data['battle_id'])
                ->where('jeu_id', $jeu->id)
                ->where('active', true)
                ->where('deleted', false)
                ->first();

            if (!$battle) {
                $validator->errors()->add(
                    'battle_id',
                    'Ce combat ne correspond pas au jeu du critère.'
                );
            } else {
                // Le joueur doit participer au combat.
                if ($aJoueur) {
                    if (!in_array(
                        (int) $data['joueur_id'],
                        [
                            (int) $battle->joueur_1_id,
                            (int) $battle->joueur_2_id,
                        ]
                    )) {
                        $validator->errors()->add(
                            'joueur_id',
                            'Ce joueur ne participe pas à ce combat.'
                        );
                    }
                }

                // L'équipe doit participer au combat.
                if ($aEquipe) {
                    if (!in_array(
                        (int) $data['equipe_id'],
                        [
                            (int) $battle->equipe_1_id,
                            (int) $battle->equipe_2_id,
                        ]
                    )) {
                        $validator->errors()->add(
                            'equipe_id',
                            'Cette équipe ne participe pas à ce combat.'
                        );
                    }
                }
            }
        }

        // Vérification de l'étape.
        if ($aEtape) {
            $etape = Etape::where('id', $data['etape_id'])
                ->where('jeu_id', $jeu->id)
                ->where('active', true)
                ->where('deleted', false)
                ->first();

            if (!$etape) {
                $validator->errors()->add(
                    'etape_id',
                    'Cette étape ne correspond pas au jeu du critère.'
                );

                return;
            }

            // Vérification du groupe.
            if (!empty($data['groupe_id'])) {
                $groupe = Groupe::where('id', $data['groupe_id'])
                    ->where('etape_id', $etape->id)
                    ->where('active', true)
                    ->where('deleted', false)
                    ->first();

                if (!$groupe) {
                    $validator->errors()->add(
                        'groupe_id',
                        'Ce groupe n’appartient pas à cette étape.'
                    );

                    return;
                }

                // L'équipe doit être inscrite dans le groupe.
                if ($aEquipe) {
                    $appartientAuGroupe = DB::table('equipe_groupe')
                        ->where('equipe_id', $data['equipe_id'])
                        ->where('groupe_id', $groupe->id)
                        ->where('active', true)
                        ->where('deleted', false)
                        ->exists();

                    if (!$appartientAuGroupe) {
                        $validator->errors()->add(
                            'equipe_id',
                            'Cette équipe ne fait pas partie de ce groupe.'
                        );
                    }
                }

                // Le joueur doit appartenir à une équipe du groupe.
                if ($aJoueur) {
                    $joueur = Joueur::find($data['joueur_id']);

                    if ($joueur) {
                        $appartientAuGroupe = DB::table('equipe_groupe')
                            ->where('equipe_id', $joueur->equipe_id)
                            ->where('groupe_id', $groupe->id)
                            ->where('active', true)
                            ->where('deleted', false)
                            ->exists();

                        if (!$appartientAuGroupe) {
                            $validator->errors()->add(
                                'joueur_id',
                                'Le joueur ne fait pas partie d’une équipe de ce groupe.'
                            );
                        }
                    }
                }
            }
        }

        // Vérifier que la cible est active.
        if ($aJoueur) {
            $joueur = Joueur::where('id', $data['joueur_id'])
                ->where('active', true)
                ->where('deleted', false)
                ->first();

            if (!$joueur) {
                $validator->errors()->add(
                    'joueur_id',
                    'Le joueur sélectionné est introuvable ou inactif.'
                );
            }
        }

        if ($aEquipe) {
            $equipe = Equipe::where('id', $data['equipe_id'])
                ->where('active', true)
                ->where('deleted', false)
                ->first();

            if (!$equipe) {
                $validator->errors()->add(
                    'equipe_id',
                    'L’équipe sélectionnée est introuvable ou inactive.'
                );
            }
        }
    }

    /**
     * Liste des notes du jury connecté.
     */
    public function index(Request $request)
    {
        $jury = $this->juryConnecte();

        if (!$jury) {
            return response()->json([
                'message' => 'Aucun profil jury actif associé à votre compte.',
                'data' => null,
                'status' => 403,
            ], 403);
        }

        $notes = Note::with($this->relations())
            ->where('jury_id', $jury->id)
            ->where('deleted', false)
            ->when($request->filled('critere_id'), function ($query) use ($request) {
                $query->where('critere_id', $request->critere_id);
            })
            ->when($request->filled('battle_id'), function ($query) use ($request) {
                $query->where('battle_id', $request->battle_id);
            })
            ->when($request->filled('etape_id'), function ($query) use ($request) {
                $query->where('etape_id', $request->etape_id);
            })
            ->when($request->filled('groupe_id'), function ($query) use ($request) {
                $query->where('groupe_id', $request->groupe_id);
            })
            ->when($request->filled('joueur_id'), function ($query) use ($request) {
                $query->where('joueur_id', $request->joueur_id);
            })
            ->when($request->filled('equipe_id'), function ($query) use ($request) {
                $query->where('equipe_id', $request->equipe_id);
            })
            ->latest()
            ->paginate(10);

        return response()->json([
            'message' => 'Liste des notes récupérée avec succès.',
            'data' => NoteResource::collection($notes->items()),
            'meta' => [
                'current_page' => $notes->currentPage(),
                'last_page' => $notes->lastPage(),
                'total' => $notes->total(),
            ],
            'status' => 200,
        ], 200);
    }

    /**
     * Afficher une note.
     */
    public function show($id)
    {
        $jury = $this->juryConnecte();

        if (!$jury) {
            return response()->json([
                'message' => 'Aucun profil jury actif associé à votre compte.',
                'data' => null,
                'status' => 403,
            ], 403);
        }

        $note = Note::with($this->relations())
            ->where('id', $id)
            ->where('jury_id', $jury->id)
            ->where('deleted', false)
            ->first();

        if (!$note) {
            return response()->json([
                'message' => 'Note introuvable.',
                'data' => null,
                'status' => 404,
            ], 404);
        }

        return response()->json([
            'message' => 'Note récupérée avec succès.',
            'data' => new NoteResource($note),
            'status' => 200,
        ], 200);
    }

    /**
     * Enregistrer une nouvelle note.
     */
    public function store(Request $request)
    {
        $jury = $this->juryConnecte();

        if (!$jury) {
            return response()->json([
                'message' => 'Aucun profil jury actif associé à votre compte.',
                'data' => null,
                'status' => 403,
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'critere_id' => [
                'required',
                'integer',
                'exists:criteres,id',
            ],
            'battle_id' => [
                'nullable',
                'integer',
                'exists:battles,id',
            ],
            'etape_id' => [
                'nullable',
                'integer',
                'exists:etapes,id',
            ],
            'groupe_id' => [
                'nullable',
                'integer',
                'exists:groupes,id',
            ],
            'joueur_id' => [
                'nullable',
                'integer',
                'exists:joueurs,id',
            ],
            'equipe_id' => [
                'nullable',
                'integer',
                'exists:equipes,id',
            ],
            'note' => [
                'required',
                'numeric',
                'min:0',
                'max:10',
            ],
            'commentaire' => [
                'nullable',
                'string',
            ],
        ], [
            'critere_id.required' => 'Le critère est obligatoire.',
            'critere_id.exists' => 'Le critère sélectionné est invalide.',
            'note.required' => 'La note est obligatoire.',
            'note.numeric' => 'La note doit être un nombre.',
            'note.min' => 'La note ne peut pas être inférieure à 0.',
            'note.max' => 'La note ne peut pas dépasser 10.',
            'commentaire.string' => 'Le commentaire doit être un texte.',
        ]);

        $this->verifierContexte($request->all(), $jury, $validator);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation.',
                'errors' => $validator->errors(),
                'status' => 422,
            ], 422);
        }

        $data = $validator->validated();

        $data['jury_id'] = $jury->id;
        $data['active'] = true;
        $data['deleted'] = false;
        $data['inserted_by'] = auth()->id();

        $note = Note::create($data);

        $note->load($this->relations());

        return response()->json([
            'message' => 'Note enregistrée avec succès.',
            'data' => new NoteResource($note),
            'status' => 201,
        ], 201);
    }

    /**
     * Modifier une note appartenant au jury connecté.
     */
    public function update(Request $request, $id)
    {
        $jury = $this->juryConnecte();

        if (!$jury) {
            return response()->json([
                'message' => 'Aucun profil jury actif associé à votre compte.',
                'data' => null,
                'status' => 403,
            ], 403);
        }

        $note = Note::where('id', $id)
            ->where('jury_id', $jury->id)
            ->where('deleted', false)
            ->first();

        if (!$note) {
            return response()->json([
                'message' => 'Note introuvable.',
                'data' => null,
                'status' => 404,
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'critere_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:criteres,id',
            ],
            'battle_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:battles,id',
            ],
            'etape_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:etapes,id',
            ],
            'groupe_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:groupes,id',
            ],
            'joueur_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:joueurs,id',
            ],
            'equipe_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:equipes,id',
            ],
            'note' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
                'max:10',
            ],
            'commentaire' => [
                'sometimes',
                'nullable',
                'string',
            ],
        ]);

        // Combiner les anciennes valeurs avec les nouvelles pour vérifier
        // la cohérence de l'ensemble après modification.
        $data = array_merge(
            $note->only([
                'critere_id',
                'battle_id',
                'etape_id',
                'groupe_id',
                'joueur_id',
                'equipe_id',
                'note',
                'commentaire',
            ]),
            $request->only([
                'critere_id',
                'battle_id',
                'etape_id',
                'groupe_id',
                'joueur_id',
                'equipe_id',
                'note',
                'commentaire',
            ])
        );

        $this->verifierContexte($data, $jury, $validator);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation.',
                'errors' => $validator->errors(),
                'status' => 422,
            ], 422);
        }

        $note->update($validator->validated() + [
            'updated_by' => auth()->id(),
        ]);

        $note->load($this->relations());

        return response()->json([
            'message' => 'Note modifiée avec succès.',
            'data' => new NoteResource($note),
            'status' => 200,
        ], 200);
    }

    /**
     * Supprimer logiquement une note.
     */
    public function destroy($id)
    {
        $jury = $this->juryConnecte();

        if (!$jury) {
            return response()->json([
                'message' => 'Aucun profil jury actif associé à votre compte.',
                'data' => null,
                'status' => 403,
            ], 403);
        }

        $note = Note::where('id', $id)
            ->where('jury_id', $jury->id)
            ->where('deleted', false)
            ->first();

        if (!$note) {
            return response()->json([
                'message' => 'Note introuvable.',
                'data' => null,
                'status' => 404,
            ], 404);
        }

        $note->update([
            'active' => false,
            'deleted' => true,
            'updated_by' => auth()->id(),
        ]);

        return response()->json([
            'message' => 'Note supprimée avec succès.',
            'data' => null,
            'status' => 200,
        ], 200);
    }

    /**
     * Rechercher les notes du jury connecté.
     */
    public function search(Request $request)
    {
        $jury = $this->juryConnecte();

        if (!$jury) {
            return response()->json([
                'message' => 'Aucun profil jury actif associé à votre compte.',
                'data' => null,
                'status' => 403,
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'search' => 'nullable|string|max:255',
            'critere_id' => 'nullable|integer',
            'battle_id' => 'nullable|integer',
            'etape_id' => 'nullable|integer',
            'groupe_id' => 'nullable|integer',
            'joueur_id' => 'nullable|integer',
            'equipe_id' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation.',
                'errors' => $validator->errors(),
                'status' => 422,
            ], 422);
        }

        $notes = Note::with($this->relations())
            ->where('jury_id', $jury->id)
            ->where('deleted', false)
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->search;

                $query->where(function ($q) use ($search) {
                    $q->where('commentaire', 'LIKE', "%{$search}%")
                        ->orWhereHas('critere', function ($critere) use ($search) {
                            $critere->where('nom', 'LIKE', "%{$search}%");
                        })
                        ->orWhereHas('joueur', function ($joueur) use ($search) {
                            $joueur->where('nom', 'LIKE', "%{$search}%")
                                ->orWhere('prenom', 'LIKE', "%{$search}%");
                        })
                        ->orWhereHas('equipe', function ($equipe) use ($search) {
                            $equipe->where('nom', 'LIKE', "%{$search}%");
                        });
                });
            })
            ->when($request->filled('critere_id'), function ($query) use ($request) {
                $query->where('critere_id', $request->critere_id);
            })
            ->when($request->filled('battle_id'), function ($query) use ($request) {
                $query->where('battle_id', $request->battle_id);
            })
            ->when($request->filled('etape_id'), function ($query) use ($request) {
                $query->where('etape_id', $request->etape_id);
            })
            ->when($request->filled('groupe_id'), function ($query) use ($request) {
                $query->where('groupe_id', $request->groupe_id);
            })
            ->when($request->filled('joueur_id'), function ($query) use ($request) {
                $query->where('joueur_id', $request->joueur_id);
            })
            ->when($request->filled('equipe_id'), function ($query) use ($request) {
                $query->where('equipe_id', $request->equipe_id);
            })
            ->latest()
            ->paginate(10);

        return response()->json([
            'message' => 'Résultats de la recherche récupérés avec succès.',
            'data' => NoteResource::collection($notes->items()),
            'meta' => [
                'current_page' => $notes->currentPage(),
                'last_page' => $notes->lastPage(),
                'total' => $notes->total(),
            ],
            'status' => 200,
        ], 200);
    }
}
