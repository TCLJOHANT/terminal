<?php

namespace LaravLite\Middleware;

use LaravLite\Http\Request;

class GlobalMiddleware
{
    protected array $corsAllowedOrigins = ['*']; // Ajusta según tu app
    protected array $corsAllowedMethods = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'];
    protected array $corsAllowedHeaders = ['Content-Type', 'X-Requested-With', 'Authorization'];

    public function handle(Request $request, $next)
    {
        // Limpiar strings y convertir vacíos a null
        $this->trimStrings($request);
        $this->convertEmptyStringsToNull($request);

        // Validar tamaño de POST
        $this->validatePostSize($request);

        // Agregar headers CORS
        $this->handleCors($request);
        return $next($request);
    }

    protected function trimStrings(Request $request)
    {
        foreach ($request->all() as $key => $value) {
            if (is_string($value)) {
                $request->set($key, trim($value));
            }
        }
    }

    protected function convertEmptyStringsToNull(Request $request)
    {
        foreach ($request->all() as $key => $value) {
            if ($value === '') {
                $request->set($key, null);
            }
        }
    }

    protected function validatePostSize(Request $request)
    {
        $maxSize = ini_get('post_max_size');
        $maxBytes = $this->parseSize($maxSize);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['CONTENT_LENGTH']) && $_SERVER['CONTENT_LENGTH'] > $maxBytes) {
            http_response_code(413); // Payload Too Large
            exit('POST data exceeds max size of ' . $maxSize);
        }
    }

    protected function parseSize(string $size): int
    {
        $unit = strtolower(substr($size, -1));
        $value = (int) $size;

        return match ($unit) {
            'g' => $value * 1024 * 1024 * 1024,
            'm' => $value * 1024 * 1024,
            'k' => $value * 1024,
            default => $value,
        };
    }

    protected function handleCors(Request $request)
    {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
        if (in_array('*', $this->corsAllowedOrigins) || in_array($origin, $this->corsAllowedOrigins)) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Access-Control-Allow-Methods: ' . implode(', ', $this->corsAllowedMethods));
            header('Access-Control-Allow-Headers: ' . implode(', ', $this->corsAllowedHeaders));
            header('Access-Control-Allow-Credentials: true');
        }

        // Responder inmediatamente OPTIONS preflight requests
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }
}
