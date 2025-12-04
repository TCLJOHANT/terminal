<?php

namespace LaravLite\Middleware;

use Closure;
use LaravLite\Http\Request;
use LaravLite\Http\Response;

class AuthMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $authorized = false;
        $token = $request->header('Authorization');

        if ($token || $token == 'mi_token_de_prueba') {
            $authorized = true;
        }

        if (!$authorized) {
            return (new Response)->json(['error' => 'Unauthorized'], 401);
        }

        return $next($request);
    }

    //public static function handle(callable $next)
    //{
    //    // Para APIs
    //    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
    //        $token = str_replace('Bearer ', '', $_SERVER['HTTP_AUTHORIZATION']);
    //
    //        // Validar token aquí (ej: comparar con base de datos o JWT)
    //        if ($token === 'mi-token-secreto') {
    //            // Todo bien, continúa
    //            return $next();
    //        }
    //
    //        http_response_code(401);
    //        echo json_encode(['error' => 'Unauthorized']);
    //        return;
    //    }
    //
    //    // Para monolito (sesión)
    //    session_start();
    //    if (isset($_SESSION['user_id'])) {
    //        return $next();
    //    }
    //
    //    // Redirigir si no autenticado
    //    header('Location: /login');
    //    exit;
    //}
}
