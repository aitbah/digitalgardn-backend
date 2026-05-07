<?php

namespace App\Http\Middleware\Auth;

use App\Constants\TableStates\UserStatusState;
use App\Helpers\ApiCodes;
use App\Helpers\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware qui bloque les utilisateurs inactifs ou bannis.
 */
class StatusMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Recupere l'utilisateur authentifie
        $user = $request->user();
        // Verifie si l'utilisateur n'existe pas ou si son status est "Inactif" ou "Banni"
        if (!$user || in_array($user->status, [UserStatusState::INACTIF, UserStatusState::BANNI])) {
            return ApiResponse::send(ApiCodes::FORBIDDEN, 403);
        }
        // Passe la requete
        return $next($request);
    }
}
