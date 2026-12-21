<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();
        // Vérifier que l'utilisateur possède un rôle
        if (!$user || !$user->role) {
            return response()->json([
                'message' => 'Aucun rôle attribué à cet utilisateur.',
            ], 403);
        }

        // Vérifier si le rôle correspond à celui demandé
        if (strtolower($user->role->nom) !== strtolower($role)) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à accéder à cette fonctionnalité.',
            ], 403);
        }

        return $next($request);
    }
}