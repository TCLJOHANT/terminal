<?php

namespace LaravLite\Middleware;

use LaravLite\Http\Request;

class CsrfMiddleware
{
    public function handle(Request $request, $next)
    {
        session_start();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $request->input('_token') ?? $request->header('X-CSRF-TOKEN');
            if (!$token || $token !== ($_SESSION['_token'] ?? null)) {
                http_response_code(419);
                exit('CSRF token mismatch.');
            }
        }

        // Regenerar token si no existe
        if (!isset($_SESSION['_token'])) {
            $_SESSION['_token'] = bin2hex(random_bytes(32));
        }

        return $next($request);
    }
}
