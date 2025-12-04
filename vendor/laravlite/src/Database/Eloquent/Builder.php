<?php

namespace LaravLite\Database\Eloquent;

use LaravLite\Facades\Collection;
use PDO;

class Builder
{
    protected string $table;
    protected string $sql = '';
    protected array $params = [];
    protected ?PDO $pdo = null;
    protected ?string $modelClass = null;

    public function __construct(PDO|null $pdo, string $table, ?string $modelClass = null)
    {
        $this->pdo = $pdo;
        $this->table = $table;
        $this->modelClass = $modelClass;
    }

    public function where(string $column, $value, string $operator = '='): static
    {
        $this->sql = "SELECT * FROM {$this->table} WHERE {$column} {$operator} :value";
        $this->params = ['value' => $value];
        return $this;
    }

    public function orderBy(string $column, string $direction = 'ASC'): static
    {
        $this->sql .= " ORDER BY {$column} {$direction}";
        return $this;
    }

    public function first(): ?object
    {
        $sql = ($this->sql ?: "SELECT * FROM {$this->table}") . " LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($this->params);
        // version optimizada

        //$stmt->setFetchMode(PDO::FETCH_CLASS, $this->modelClass);
        //return $stmt->fetch() ?: null;

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) return null;

        if ($this->modelClass) {
            $model = new $this->modelClass();
            return $model->fill($row); // Asigna a $attributes
        }

        return (object)$row;
    }


    public function get(): Collection
    {
        $sql = $this->sql ?: "SELECT * FROM {$this->table}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($this->params);
        // FETCH_CLASS evita foreach manual (optimizado)

        if ($this->modelClass) {
            $stmt->setFetchMode(PDO::FETCH_CLASS, $this->modelClass);
        } else {
            $stmt->setFetchMode(PDO::FETCH_ASSOC);
        }

        return new Collection($stmt->fetchAll());

        // version sin optimizar
        //$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        //$modelClass = $this->modelClass ?? null;
        //if ($modelClass) {
        //    $models = [];
        //    foreach ($rows as $row){
        //        $models[] = (new $this->modelClass())->fill($row);
        //    }            

        //    return new Collection($models);
        //}

        //return new Collection($rows);

        //revisar esta otra optimización
        // En Builder
        //$stmt->setFetchMode(PDO::FETCH_CLASS, $this->modelClass);
        //$results = $stmt->fetchAll();

        //// Si el modelo define fill() o usa atributos especiales, hacemos un "post-proceso"
        //if (method_exists($this->modelClass, 'afterFetch')) {
        //    foreach ($results as $model) {
        //        $model->afterFetch(); // ejemplo: casts, eventos
        //    }
        //}

        //return new Collection($results);


    }

    public function paginate($page = 10): Collection
    {
        return $this->get();
    }
}
