<?php

namespace LaravLite\Facades;

use LaravLite\Http\Request;
use ReflectionFunction;
use ReflectionMethod;
use ReflectionNamedType;
use LaravLite\Http\Response;

class Route1
{
    public static $routes = [];
    public static $groupPrefix = '';
    public static $groupMiddleware = [];

    public static function get($uri, $callback, $middleware = [])
    {
        self::add('GET', $uri, $callback, $middleware);
    }

    public static function post($uri, $callback, $middleware = [])
    {
        self::add('POST', $uri, $callback, $middleware);
    }

    public static function put($uri, $callback, $middleware = [])
    {
        self::add('PUT', $uri, $callback, $middleware);
    }

    public static function delete($uri, $callback, $middleware = [])
    {
        self::add('DELETE', $uri, $callback, $middleware);
    }

    private static function add($method, $uri, $callback, $middleware = [])
    {
        $uri = trim(self::$groupPrefix . '/' . trim($uri, '/'), '/');
        $allMiddleware = array_merge(self::$groupMiddleware, $middleware);
        self::$routes[$method][$uri] = ['callback' => $callback, 'middleware' => $allMiddleware];
    }

    public static function group($options, $callback)
    {
        $previousPrefix = self::$groupPrefix;
        $previousMiddleware = self::$groupMiddleware;

        if (isset($options['prefix'])) {
            self::$groupPrefix = trim($previousPrefix . '/' . trim($options['prefix'], '/'), '/');
        }
        if (isset($options['middleware'])) {
            self::$groupMiddleware = array_merge($previousMiddleware, (array)$options['middleware']);
        }

        $callback();

        self::$groupPrefix = $previousPrefix;
        self::$groupMiddleware = $previousMiddleware;
    }

    public static function dispatch()
    {
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $uri = preg_replace('#^/public#', '', $uri);
        $uri = trim($uri, '/');

        $method = $_SERVER['REQUEST_METHOD'];

        if (!isset(self::$routes[$method])) {
            http_response_code(404);
            echo "404 Not Found";
            return;
        }

        foreach (self::$routes[$method] as $route => $data) {

            // Transformar {param?} y {param} a regex
            $pattern = preg_replace('#\{([a-zA-Z0-9_]+)\?\}#', '([a-zA-Z0-9_]*)', $route);
            $pattern = preg_replace('#\{([a-zA-Z0-9_]+)\}#', '([a-zA-Z0-9_]+)', $pattern);

            if (preg_match("#^$pattern$#", $uri, $matches)) {
                $paramsFromUri = array_slice($matches, 1);

                // Ejecutar middlewares
                foreach ($data['middleware'] as $mw) {
                    if (is_callable($mw)) $mw();
                }

                $callback = $data['callback'];
                $response = null;

                if (is_callable($callback)) {
                    // Closure
                    $ref = new ReflectionFunction($callback);
                    $args = self::resolveParameters($ref->getParameters(), $paramsFromUri);
                    $response = $callback(...$args);
                } elseif (is_array($callback)) {
                    // Controller
                    [$controllerClass, $methodName] = $callback;
                    $controller = new $controllerClass();
                    $ref = new ReflectionMethod($controller, $methodName);
                    $args = self::resolveParameters($ref->getParameters(), $paramsFromUri);
                    $response = $controller->{$methodName}(...$args);
                }

                // Enviar response
                if ($response instanceof Response) {
                    $response->send();
                } elseif (is_array($response) || is_object($response)) {
                    response()->json($response)->send();
                } else {
                    echo $response;
                }

                return;
            }
        }

        http_response_code(404);
        echo "404 Not Found";
    }

    protected static function resolveParameters(array $parameters, array $paramsFromUri): array
    {
        $args = [];

        foreach ($parameters as $i => $param) {
            $type = $param->getType();
            $typeName = $type instanceof \ReflectionNamedType ? $type->getName() : null;

            // Inyectar Request
            if ($typeName === Request::class) {
                $args[$i] = request();
            }
            // Inyectar modelos (Route Model Binding)
            elseif ($typeName && class_exists($typeName) && is_subclass_of($typeName, \LaravLite\Database\Eloquent\Model::class)) {
                // Tomar el valor de la URI correspondiente
                $value = $paramsFromUri[$i] ?? null;

                // Buscar la instancia del modelo (simula findOrFail)
                $args[$i] = $typeName::where('id', $value)->first();

                // Opcional: lanzar excepción si no existe
                if (!$args[$i]) {
                    http_response_code(404);
                    die("{$typeName} not found");
                }
            }
            // Parámetros de URI normales
            elseif (isset($paramsFromUri[$i])) {
                $args[$i] = $paramsFromUri[$i];
            }
            // Parámetros opcionales
            elseif ($param->isDefaultValueAvailable()) {
                $args[$i] = $param->getDefaultValue();
            } else {
                $args[$i] = null;
            }
        }

        return $args;
    }
}


class RouteItem
{
    public $uri;
    public $callback;
    public $middleware = [];
    public $method;

    public function __construct($uri, $callback, $method = 'GET', $middleware = [])
    {
        $this->uri = $uri;
        $this->callback = $callback;
        $this->method = $method;
        //$this->middleware = (array)$middleware;
        $this->middleware = array_merge(['global'], (array)$middleware);

        Route::$routes[] = $this;
    }

    public function middleware($mw)
    {
        $this->middleware = array_merge($this->middleware, (array)$mw);
        return $this; // permite encadenar
    }
}

class Route
{
    public static $routes = [];
    public static $groupPrefix = '';
    public static $groupMiddleware = [];
    public static $middlewareAliases = [];

    // Registrar alias de middleware
    public static function aliasMiddleware($alias, $class)
    {
        self::$middlewareAliases[$alias] = $class;
    }

    // Métodos HTTP
    public static function get($uri, $callback, $middleware = [])
    {
        return self::createRoute('GET', $uri, $callback, $middleware);
    }

    public static function post($uri, $callback, $middleware = [])
    {
        return self::createRoute('POST', $uri, $callback, $middleware);
    }

    public static function put($uri, $callback, $middleware = [])
    {
        return self::createRoute('PUT', $uri, $callback, $middleware);
    }

    public static function delete($uri, $callback, $middleware = [])
    {
        return self::createRoute('DELETE', $uri, $callback, $middleware);
    }

    private static function createRoute($method, $uri, $callback, $middleware = [])
    {
        $uri = trim(self::$groupPrefix . '/' . trim($uri, '/'), '/');
        $allMiddleware = array_merge(self::$groupMiddleware, (array)$middleware);

        $routeItem = new RouteItem($uri, $callback, $method, $allMiddleware);
        return $routeItem;
    }

    // Grupo de rutas
    public static function group($options, $callback)
    {
        $prevPrefix = self::$groupPrefix;
        $prevMiddleware = self::$groupMiddleware;

        if (isset($options['prefix'])) {
            self::$groupPrefix = trim($prevPrefix . '/' . trim($options['prefix'], '/'), '/');
        }

        if (isset($options['middleware'])) {
            self::$groupMiddleware = array_merge($prevMiddleware, (array)$options['middleware']);
        }

        $callback();

        self::$groupPrefix = $prevPrefix;
        self::$groupMiddleware = $prevMiddleware;
    }

    // Ejecutar la ruta actual
    public static function dispatch()
    {
        $requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        $basePath = dirname($_SERVER['SCRIPT_NAME']);

        $uri = trim(str_replace($basePath, '', $requestUri), '/');

        $method = $_SERVER['REQUEST_METHOD'];

        foreach (self::$routes as $routeItem) {
            if ($routeItem->method !== $method) continue;

            // Convertir {param?} y {param} a regex
            $pattern = preg_replace('#\{([a-zA-Z0-9_]+)\?\}#', '([a-zA-Z0-9_]*)', $routeItem->uri);
            $pattern = preg_replace('#\{([a-zA-Z0-9_]+)\}#', '([a-zA-Z0-9_]+)', $pattern);

            if (preg_match("#^$pattern$#", $uri, $matches)) {
                $paramsFromUri = array_slice($matches, 1);
                $request = request();

                // Pipeline de middlewares + ruta

                $pipeline = array_reduce(
                    array_reverse($routeItem->middleware),
                    function ($next, $mw) {
                        return function () use ($mw, $next) {
                            $request = request();
                            $params = [];

                            if (is_string($mw) && strpos($mw, ':') !== false) {
                                [$mw, $paramStr] = explode(':', $mw, 2);
                                $params = explode(',', $paramStr);
                                if (isset(Route::$middlewareAliases[$mw])) $mw = Route::$middlewareAliases[$mw];
                            }

                            if (is_string($mw) && isset(Route::$middlewareAliases[$mw])) $mw = Route::$middlewareAliases[$mw];

                            if (is_string($mw) && class_exists($mw)) {
                                $instance = new $mw();
                                return $instance->handle($request, $next, ...$params);
                            }

                            if (is_callable($mw)) return $mw($request, $next, ...$params);

                            throw new \Exception("Middleware inválido: " . (is_string($mw) ? $mw : gettype($mw)));
                        };
                    },
                    function () use ($routeItem, $paramsFromUri) {
                        $callback = $routeItem->callback;
                        $response = null;

                        if (is_callable($callback)) {
                            $ref = new ReflectionFunction($callback);
                            $args = Route::resolveParameters($ref->getParameters(), $paramsFromUri);
                            $response = $callback(...$args);
                        } elseif (is_array($callback)) {
                            [$controllerClass, $methodName] = $callback;
                            $controller = new $controllerClass();
                            $ref = new ReflectionMethod($controller, $methodName);
                            $args = Route::resolveParameters($ref->getParameters(), $paramsFromUri);
                            $response = $controller->{$methodName}(...$args);
                        }

                        return $response;
                    }
                );

                // Ejecutar pipeline y enviar respuesta
                $response = $pipeline();
                if ($response instanceof Response) $response->send();
                elseif (is_array($response) || is_object($response)) response()->json($response)->send();
                else echo $response;

                return;
            }
        }

        http_response_code(404);
        echo "404 Not Found";
    }

    // Resolver parámetros para Route Model Binding e Request
    protected static function resolveParameters(array $parameters, array $paramsFromUri): array
    {
        $args = [];
        foreach ($parameters as $i => $param) {
            $type = $param->getType();
            $typeName = $type instanceof ReflectionNamedType ? $type->getName() : null;

            if ($typeName === Request::class) $args[$i] = request();
            elseif ($typeName && class_exists($typeName) && is_subclass_of($typeName, \LaravLite\Database\Eloquent\Model::class)) {
                $value = $paramsFromUri[$i] ?? null;
                $args[$i] = $typeName::where('id', $value)->first();
                if (!$args[$i]) {
                    http_response_code(404);
                    die("{$typeName} not found");
                }
            } elseif (isset($paramsFromUri[$i])) $args[$i] = $paramsFromUri[$i];
            elseif ($param->isDefaultValueAvailable()) $args[$i] = $param->getDefaultValue();
            else $args[$i] = null;
        }
        return $args;
    }
}
