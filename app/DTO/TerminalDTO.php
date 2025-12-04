<?php

namespace App\DTO;

class TerminalDTO
{
    public function __construct(
        public string $id,
        public string $directory,
        public ?string $output,
        public ?string $command,
        public ?int $exitCode
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            $data['id'],
            $data['directory'],
            $data['output'],
            $data['command'],
            $data['exitCode'] ?? null
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'directory' => $this->directory,
            'output' => $this->output,
            'command' => $this->command,
            'exitCode' => $this->exitCode,
        ];
    }

    public function __toString()
    {
        return json_encode($this);
    }
}
