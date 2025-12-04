<?php

namespace LaravLite\Database\Eloquent;

use PDO;
use Exception;
use JsonSerializable;

class Model implements JsonSerializable
{
    protected static ?PDO $pdo = null;
    protected string $table = '';

    protected array $attributes = [];
    protected static array $tableCache = [];

    public function __get($key)
    {
        return $this->attributes[$key] ?? null;
    }

    public function __set($key, $value)
    {
        $this->attributes[$key] = $value;
    }

    public function fill(array $data): static
    {
        foreach ($data as $k => $v) {
            $this->attributes[$k] = $v;
        }
        return $this;
    }

    public function toArray(): array
    {
        return $this->attributes;
    }
    public function __debugInfo(): array
    {
        return $this->attributes;
    }
    public function jsonSerialize(): mixed
    {
        return $this->attributes;
    }

    public function __toString(): string
    {
        return json_encode($this->attributes, JSON_PRETTY_PRINT);
    }

    public static function query(): Builder
    {
        $pdo = static::connect();
        static $tableCache = [];
        $class = static::class;
        $table = $tableCache[$class] ??= (new static())->table ?: strtolower((new \ReflectionClass($class))->getShortName()) . 's';
        return new Builder($pdo, $table, $class);
    }

    public static function connect(): PDO
    {
        if (!self::$pdo) {
            $driver = env('DB_CONNECTION', 'sqlite');

            if ($driver === 'sqlite') {
                $dsn = 'sqlite:' . database_path('database.sqlite');
                self::$pdo = new PDO($dsn);
            } else {
                $dsn = sprintf('%s:' . 'host=%s;dbname=%s;charset=utf8mb4', $driver, env('DB_HOST', '127.0.0.1'), env('DB_DATABASE', ''));

                self::$pdo = new PDO($dsn, env('DB_USERNAME', ''), env('DB_PASSWORD', ''));
            }

            self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        }

        return self::$pdo;
    }


    public static function __callStatic($name, $arguments)
    {
        $builder = static::query();

        if (method_exists($builder, $name)) {
            return $builder->$name(...$arguments);
        }

        throw new Exception("Método {$name} no existe.");
    }

    public function __call($name, $arguments)
    {
        $builder = static::query();

        if (method_exists($builder, $name)) {
            return $builder->$name(...$arguments);
        }

        throw new \BadMethodCallException("El método {$name} no existe en " . static::class);
    }
}
