<?php

namespace LaravLite\Facades;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use JsonSerializable;

class Collection implements IteratorAggregate, Countable, JsonSerializable
{
    protected array $items;

    public function __construct(array $items = [])
    {
        $this->items = $items;
    }

    public function all(): array
    {
        return $this->items;
    }

    public function first($callback = null, $default = null)
    {
        if ($callback === null) {
            return $this->items[0] ?? $default;
        }
        foreach ($this->items as $item) {
            if ($callback($item)) return $item;
        }
        return $default;
    }

    public function map(callable $callback): self
    {
        return new self(array_map($callback, $this->items));
    }
    
    public function each(callable $callback): self
    {
        foreach ($this->items as $key => $item) {
            // Si el callback devuelve false, se interrumpe el bucle (como en Laravel)
            if ($callback($item, $key) === false) {
                break;
            }
        }
        return $this;
    }

    public function filter(callable $callback): self
    {
        return new self(array_filter($this->items, $callback));
    }

    public function reduce(callable $callback, $initial = null)
    {
        return array_reduce($this->items, $callback, $initial);
    }

    public function sort(callable $callback): self
    {
        $items = $this->items;
        usort($items, $callback);
        return new self($items);
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function push($item): self
    {
        $items = $this->items;
        $items[] = $item;
        return new self($items);
    }

    public function merge($items): self
    {
        if ($items instanceof self) $items = $items->all();
        return new self(array_merge($this->items, $items));
    }

    public function contains($value, $key = null): bool
    {
        foreach ($this->items as $item) {
            $val = $key !== null
                ? (is_array($item) ? ($item[$key] ?? null) : ($item->$key ?? null))
                : $item;

            if ($val === $value) return true;
        }
        return false;
    }

    public function pluck($key): self
    {
        //Todo:podrías añadir soporte para notación dot (user.name) más adelante, pero no es necesario por rendimiento.

        $values = [];
        foreach ($this->items as $item) {
            if (is_array($item) && isset($item[$key])) $values[] = $item[$key];
            elseif (is_object($item) && isset($item->$key)) $values[] = $item->$key;
        }
        return new self($values);
    }

    public function unique($key = null): self
    {
        $seen = [];
        $result = [];
        foreach ($this->items as $item) {
            $val = $key ? (is_array($item) ? ($item[$key] ?? null) : ($item->$key ?? null)) : $item;
            $hash = is_object($val) ? spl_object_hash($val) : (string)$val;

            if (!isset($seen[$hash])) {
                $seen[$hash] = true;
                $result[] = $item;
            }
        }
        return new self($result);
    }


    public function groupBy($key): self
    {
        $groups = [];
        foreach ($this->items as $item) {
            $val = is_array($item) ? ($item[$key] ?? null) : ($item->$key ?? null);
            if ($val !== null) $groups[$val][] = $item;
        }
        return new self($groups);
    }

    public function keys(): self
    {
        return new self(array_keys($this->items));
    }

    public function values(): self
    {
        return new self(array_values($this->items));
    }

    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->items);
    }

    public function isEmpty(): bool
    {
        return empty($this->items);
    }

    public function toArray(): array
    {
        return $this->items;
    }

    public function jsonSerialize(): mixed
    {
        return $this->items;
    }
}
