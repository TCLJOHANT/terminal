<?php

namespace LaravLite;

class Config
{
    protected static array $items = [];
    protected static bool $loaded = false;

    /**
     * Carga las configuraciones desde el caché si existe,
     * de lo contrario, desde los archivos config/.
     */
    public static function load(string $configPath, string $cachePath): void
    {
        if (file_exists($cachePath)) {
            // Cargar desde el archivo cacheado
            static::$items = require $cachePath;
        } else {
            // Cargar cada archivo de config/ y guardar en memoria
            foreach (glob($configPath . '/*.php') as $file) {
                $key = basename($file, '.php');
                static::$items[$key] = require $file;
            }
        }

        static::$loaded = true;
    }

    /**
     * Obtiene el valor usando notación de puntos.
     */
    public static function get(string $key, $default = null)
    {
        if (!static::$loaded) {
            throw new \RuntimeException("Config no cargado. Llama a Config::load() primero.");
        }

        $segments = explode('.', $key);
        $value = static::$items;

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    /**
     * Devuelve todos los datos (útil para depuración).
     */
    public static function all(): array
    {
        return static::$items;
    }
}
