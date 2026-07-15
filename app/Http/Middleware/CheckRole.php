<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
    {
        public function handle(Request $request, Closure $next, string ...$roles): Response
        {
            // On vérifie si l'utilisateur est connecté et si son rôle fait partie des rôles autorisés
            // Si aucun rôle n'est fourni, on autorise tout utilisateur authentifié
            if (!$request->user() || (count($roles) > 0 && !in_array($request->user()->role, $roles, true))) {
                return response()->json([
                    'message' => 'Accès interdit. Vous n\'avez pas les permissions nécessaires.'
                ], 403);
            }

            return $next($request);
        }
    }