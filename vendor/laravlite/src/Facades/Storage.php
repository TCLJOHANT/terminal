<?php

namespace LaravLite\Facades;

class Storage
{
    protected static string $root = __DIR__ . '/../storage/app/';

    public static function put(string $path, string $content): bool
    {
        $full = self::$root . $path;
        if (!is_dir(dirname($full))) {
            mkdir(dirname($full), 0777, true);
        }
        return file_put_contents($full, $content) !== false;
    }

    public static function get(string $path): ?string
    {
        $full = self::$root . $path;
        return file_exists($full) ? file_get_contents($full) : null;
    }

    public static function delete(string $path): bool
    {
        $full = self::$root . $path;
        return file_exists($full) ? unlink($full) : false;
    }
}
