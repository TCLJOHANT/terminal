<?php

namespace LaravLite;

class Log
{
    protected static string $file = __DIR__ . '/../storage/logs/laravlite.log';

    public static function info(string $message): void
    {
        self::write('INFO', $message);
    }

    public static function error(string $message): void
    {
        self::write('ERROR', $message);
    }

    protected static function write(string $level, string $message): void
    {
        $date = date('Y-m-d H:i:s');
        $line = "[$date] $level: $message" . PHP_EOL;
        file_put_contents(self::$file, $line, FILE_APPEND);
    }
}
