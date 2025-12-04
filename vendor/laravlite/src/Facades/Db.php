<?php

namespace LaravLite\Facades;

use LaravLite\Database\Eloquent\Builder;
use LaravLite\Database\Eloquent\Model;

class DB
{
    public static function table(string $table): Builder
    {
        $pdo = Model::connect();
        return new Builder($pdo, $table);
    }

    public static function raw(string $sql, array $params = []): array
    {
        $pdo = Model::connect();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}
