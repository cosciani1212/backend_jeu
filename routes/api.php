<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\StructureController;
use App\Http\Controllers\Api\CategorieController;
use App\Http\Controllers\Api\EquipeController;
use App\Http\Controllers\Api\EvenementController;
use App\Http\Controllers\Api\JuryController;
use App\Http\Controllers\Api\JeuController;
use App\Http\Controllers\Api\CritereController;
use App\Http\Controllers\Api\EtapeController;
use App\Http\Controllers\Api\JoueurController;
use App\Http\Controllers\Api\GroupeController;
use App\Http\Controllers\Api\EquipeGroupeController;
use App\Http\Controllers\Api\InscriptionController;
use App\Http\Controllers\Api\PaiementController;
use App\Http\Controllers\Api\BattleController;
use App\Http\Controllers\Api\NoteController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/public/battles', [BattleController::class, 'publicIndex']);

// AUTHENTIFICATION
Route::post('login', [AuthController::class, 'login']);

Route::post('/register-structure', [AuthController::class, 'registerStructure']);

Route::post('/register-equipe', [AuthController::class, 'registerEquipe']);

Route::post(
    '/email/resend',
    [AuthController::class, 'resendVerificationEmail']
)->middleware('throttle:3,1');

Route::get(
    '/email/verify/{id}/{hash}',
    [AuthController::class, 'verifyEmail']
)->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);

    Route::get('me', [AuthController::class, 'me']);

    // TEST DES ROLES
Route::middleware('role:Structure')->get('/test-structure', function () {
    return response()->json([
        'message' => 'Accès autorisé au compte Structure.',
    ]);
});

Route::middleware('role:Equipe')->get('/test-equipe', function () {
    return response()->json([
        'message' => 'Accès autorisé au compte Equipe.',
    ]);
});

    // ROLES
    Route::get('roles/search', [RoleController::class, 'search']);
    Route::apiResource('roles', RoleController::class);

    // USERS
    Route::get('users/search', [UserController::class, 'search']);
    Route::apiResource('users', UserController::class);

    // STRUCTURES
    Route::get('structures/search', [StructureController::class, 'search']);
    Route::apiResource('structures', StructureController::class);

    // CATEGORIES
    Route::get('categories/search', [CategorieController::class, 'search']);
    Route::apiResource('categories', CategorieController::class);

    // JEUS
    Route::get('jeus/search', [JeuController::class, 'search']);
    Route::apiResource('jeus', JeuController::class);

    //CRITERES
    Route::get('criteres/search', [CritereController::class, 'search']);
    Route::apiResource('criteres', CritereController::class);

    // ETAPES
    Route::get('etapes/search', [EtapeController::class, 'search']);
    Route::apiResource('etapes', EtapeController::class);

    // EQUIPES
    Route::get('equipes/search', [EquipeController::class, 'search']);
    Route::apiResource('equipes', EquipeController::class);

    // JOUEURS
    Route::get('joueurs/search', [JoueurController::class, 'search']);
    Route::apiResource('joueurs', JoueurController::class);

    //GROUPES
    Route::get('groupes/search', [GroupeController::class, 'search']);
    Route::apiResource('groupes', GroupeController::class);

    //EQUIPE-GROUPE
    Route::get('equipe-groupes/search', [EquipeGroupeController::class, 'search']);
    Route::apiResource('equipe-groupes', EquipeGroupeController::class);

    // EVENEMENTS
    Route::get('evenements/search', [EvenementController::class, 'search']);
    Route::apiResource('evenements', EvenementController::class);

    //INSCRIPTIONS
    Route::get('inscriptions/search', [InscriptionController::class, 'search']);
    Route::apiResource('inscriptions', InscriptionController::class);

    // PAIEMENTS
    Route::get('paiements/search', [PaiementController::class, 'search']);
    Route::apiResource('paiements', PaiementController::class);

    // BATTLES
    Route::get('battles/search', [BattleController::class, 'search']);
    Route::apiResource('battles', BattleController::class);

    //NOTES
    Route::get('notes/search', [NoteController::class, 'search']);
    Route::apiResource('notes', NoteController::class);

    // JURYS
    Route::get('jurys/search', [JuryController::class, 'search']);
    Route::apiResource('jurys', JuryController::class);
});
