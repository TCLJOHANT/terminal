<?php

namespace App\DTO;

class UserSessionDTO
{
    public function __construct(
        public string $username,
        public string $baseDirectory,
        public array $terminales
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            $data['username'],
            $data['baseDirectory'],
            $data['terminales'] ?? []
        );
    }

    public function toArray(): array
    {
        return [
            'username' => $this->username,
            'baseDirectory' => $this->baseDirectory,
            'terminales' => $this->terminales,
        ];
    }

    public function __toString()
    {
        return json_encode($this);
    }
}
