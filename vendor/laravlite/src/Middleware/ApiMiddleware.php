<?php

namespace LaravLite\Middleware;

use LaravLite\Http\Request;

class ApiMiddleware
{
    protected int $maxAttempts = 60; // Máx requests por minuto
    protected array $authenticatedTokens = [
        // token => user_id
        'token123' => 1,
        'token456' => 2,
    ];

    public function handle(Request $request, $next)
    {
        // 1️⃣ Limitar solicitudes
        $this->throttle($request);

        // 2️⃣ Autenticación simple (Bearer token)
        $user = $this->authenticate($request);
        if (!$user) {
            http_response_code(401);
            exit(json_encode(['error' => 'Unauthorized']));
        }

        // Se puede adjuntar el user a la request
        $request->set('user', $user);

        // Continuar con la app
        return $next($request);
    }

    protected function throttle(Request $request)
    {
        $key = 'throttle_' . ($request->ip() ?? 'unknown');
        $count = $_SESSION[$key] ?? 0;

        if ($count >= $this->maxAttempts) {
            http_response_code(429);
            exit(json_encode(['error' => 'Too Many Requests']));
        }

        $_SESSION[$key] = $count + 1;

        // Reset automático cada minuto
        if (!isset($_SESSION[$key . '_time'])) {
            $_SESSION[$key . '_time'] = time();
        } elseif (time() - $_SESSION[$key . '_time'] > 60) {
            $_SESSION[$key] = 1;
            $_SESSION[$key . '_time'] = time();
        }
    }

    protected function authenticate(Request $request)
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/Bearer\s+(.+)/', $header, $matches)) {
            $token = $matches[1];
            return $this->authenticatedTokens[$token] ?? null;
        }
        return null;
    }
}
