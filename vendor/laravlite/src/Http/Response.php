<?php

namespace LaravLite\Http;

class Response
{
    protected mixed $data = '';
    protected int $status = 200;
    protected array $headers = [];
    protected array $cookies = [];

    /**
     * Setear contenido JSON
     */
    public function json(mixed $data, int $status = 200): static
    {
        $this->data = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->status = $status;
        $this->headers['Content-Type'] = 'application/json';
        return $this;
    }

    /**
     * Setear vista (requiere tu engine simple o PHP nativo)
     */
    public function view(string $template, array $data = []): static
    {
        $this->status = 200;
        $this->headers['Content-Type'] = 'text/html';

        // Extraer variables para la vista
        extract($data);
        ob_start();
        require $template; // $template debe ser ruta completa o relativa a tu "views path"
        $this->data = ob_get_clean();

        return $this;
    }

    /**
     * Redirección
     */
    public function redirect(string $url, int $status = 302): static
    {
        $this->status = $status;
        $this->headers['Location'] = $url;
        $this->data = ''; // no hay body en redirect
        return $this;
    }

    /**
     * Añadir header personalizado
     */
    public function header(string $key, string $value): static
    {
        $this->headers[$key] = $value;
        return $this;
    }

    /**
     * Añadir cookie
     */
    public function cookie(string $name, string $value, int $expire = 0, string $path = '/', string $domain = '', bool $secure = false, bool $httponly = false): static
    {
        $this->cookies[] = func_get_args(); // guardamos los argumentos
        return $this;
    }

    /**
     * Cambiar status HTTP
     */
    public function status(int $code): static
    {
        $this->status = $code;
        return $this;
    }

    /**
     * Enviar la respuesta al cliente
     */
    public function send(): void
    {
        http_response_code($this->status);

        // Headers
        foreach ($this->headers as $k => $v) {
            header("$k: $v");
        }

        // Cookies
        foreach ($this->cookies as $args) {
            call_user_func_array('setcookie', $args);
        }

        // Body
        echo $this->data;
    }
}
