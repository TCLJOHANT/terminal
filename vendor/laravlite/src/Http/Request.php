<?php

namespace LaravLite\Http;

class Request
{
    public $query;
    public $body;
    public $server;
    public $headers;
    public $method;
    public $uri;       // /ruta/ejemplo
    public $fullUrl;   // https://dominio.com/ruta?param=1
    public $url;       // https://dominio.com/ruta
    public $segments;  // ['ruta','ejemplo']

    public function __construct()
    {
        $this->query = $_GET;
        $input = file_get_contents('php://input');
        $json = json_decode($input, true);
        $this->body = !empty($_POST) ? $_POST : ($json ?: []);
        $this->server = $_SERVER;
        $this->headers = getallheaders();
        $this->method = $_SERVER['REQUEST_METHOD'];

        $this->uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $this->segments = array_filter(explode('/', $this->uri), fn($v) => $v !== '');

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $this->fullUrl = $scheme . '://' . $host . $_SERVER['REQUEST_URI'];
        $this->url = $scheme . '://' . $host . $this->uri;

        $this->method = $_SERVER['REQUEST_METHOD'];
    }

    /**
     * Obtener la IP del cliente
     */
    public function ip(): string
    {
        // Primero revisar headers de proxy (si aplica)
        $headers = [
            'HTTP_CLIENT_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'REMOTE_ADDR'
        ];

        foreach ($headers as $key) {
            if (!empty($_SERVER[$key])) {
                // Puede haber varias IPs en X-Forwarded-For, tomar la primera
                $ip = trim(explode(',', $_SERVER[$key])[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }

        return '0.0.0.0'; // fallback
    }

    /**
     * Obtener un valor de la request (body + query) o todos los datos si $key es null.
     */
    public function get($key = null, $default = null)
    {
        $all = array_merge($this->query, $this->body);

        if ($key === null) {
            return $all;
        }

        return $all[$key] ?? $default;
    }

    public function set($key, $value)
    {
        // Permitir actualizar o agregar
        if ($this->has($key)) {
            if (isset($this->body[$key])) {
                $this->body[$key] = $value;
            } elseif (isset($this->query[$key])) {
                $this->query[$key] = $value;
            }
        } else {
            // Por defecto agregar al body
            $this->body[$key] = $value;
        }
    }


    // -----------------------------
    // Datos
    // -----------------------------
    public function input($key, $default = null)
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    public function query($key = null, $default = null)
    {
        if ($key === null) return $this->query;
        return $this->query[$key] ?? $default;
    }

    public function all()
    {
        return array_merge($this->query, $this->body ?? []);
    }

    public function only(array $keys)
    {
        return array_intersect_key($this->all(), array_flip($keys));
    }

    public function has($key)
    {
        return isset($this->body[$key]) || isset($this->query[$key]);
    }

    public function filled($key)
    {
        $value = $this->input($key);
        return !empty($value) || $value === '0';
    }

    public function header($key, $default = null)
    {
        $key = strtolower($key);
        foreach ($this->headers as $h => $v) {
            if (strtolower($h) === $key) return $v;
        }
        return $default;
    }

    public function path()
    {
        return $this->uri;
    }

    public function segment($index, $default = null)
    {
        return $this->segments[$index - 1] ?? $default;
    }

    public function getBaseUrl()
    {
        return $this->url;
    }

    // -----------------------------
    // Validación básica
    // -----------------------------
    public function validate(array $rules)
    {
        $errors = [];
        $data = $this->all();

        foreach ($rules as $field => $rule) {
            $rulesArr = explode('|', $rule);
            foreach ($rulesArr as $r) {
                if ($r === 'required' && empty($data[$field]) && $data[$field] !== '0') {
                    $errors[$field][] = 'El campo ' . $field . ' es obligatorio';
                }
                if (preg_match('/^min:(\d+)$/', $r, $matches) && isset($data[$field]) && strlen($data[$field]) < $matches[1]) {
                    $errors[$field][] = 'El campo ' . $field . ' debe tener al menos ' . $matches[1] . ' caracteres';
                }
                if ($r === 'email' && isset($data[$field]) && !filter_var($data[$field], FILTER_VALIDATE_EMAIL)) {
                    $errors[$field][] = 'El campo ' . $field . ' debe ser un correo válido';
                }
            }
        }

        if (!empty($errors)) {
            (new Response)->json(['errors' => $errors], 422);
            exit;
        }

        return $data;
    }

    // -----------------------------
    // Helpers método HTTP
    // -----------------------------
    public function isMethod($method)
    {
        return strtoupper($this->method) === strtoupper($method);
    }
    public function isGet()
    {
        return $this->isMethod('GET');
    }
    public function isPost()
    {
        return $this->isMethod('POST');
    }
    public function isPut()
    {
        return $this->isMethod('PUT');
    }
    public function isDelete()
    {
        return $this->isMethod('DELETE');
    }
}
