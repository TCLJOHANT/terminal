<?php

namespace App\Services;

use App\DTO\TerminalDTO;
use App\DTO\UserSessionDTO;

class ShellService
{
    protected UserSessionDTO $usuarioData;
    public string $directorioTerminalBase;
    public function __construct()
    {
        $this->directorioTerminalBase = dirname(dirname(getcwd()));
        /** @var TerminalDTO[] $terminales */
        $terminales = [];

        if (!isset($_SESSION['terminales'])) {
            $_SESSION['terminales'] = [];
        }
        foreach ($_SESSION['terminales'] as $terminal) {
            $terminales[] = TerminalDTO::fromArray([
                'id' => $terminal->id,
                'directory' => $terminal->directory,
                'output' => $terminal->output,
                'command' => $terminal->command,
                'exitCode' => $terminal->exitCode
            ]);
        }

        if (isset($_SESSION['usuario'])) {
            $this->usuarioData = UserSessionDTO::fromArray([
                'username' => $_SESSION['usuario'],
                'baseDirectory' => $this->directorioTerminalBase,
                'terminales' => $terminales,
            ]);
        }
    }

    public function addShell()
    {
        $newTerminal = TerminalDTO::fromArray([
            'id' => uniqid(),
            'directory' => $this->usuarioData->baseDirectory,
            'output' => null,
            'command' => null,
            'exitCode' => null
        ]);
        $_SESSION['terminales'][] = $newTerminal;
        $this->usuarioData->terminales[] = $newTerminal;
        return $newTerminal;
    }

    public function find($terminalId): ?TerminalDTO
    {
        foreach ($this->usuarioData->terminales as $terminal) {
            if ($terminal->id === $terminalId) {
                return $terminal;
            }
        }
        return null;
    }

    public function delete($terminalId)
    {
        foreach ($_SESSION['terminales'] as $index => $terminal) {
            if ($terminal->id === $terminalId) {
                array_splice($_SESSION['terminales'], $index, 1);
                break;
            }
        }

        $pathTerminal = storage_path("app/temp") . "/" . session_id() . "/terminal_" . $terminalId;

        $pidFile = $pathTerminal . "/pid_" . session_id() . ".txt";
        $exitCodeFile = $pathTerminal . "/exitcode_" . session_id() . ".txt";
        $outputFile = $pathTerminal . "/output_" . session_id() . ".txt";

        // 🔥 1. DETENER EL PROCESO SI SIGUE ACTIVO
        if (file_exists($pidFile)) {
            $pid = intval(trim(file_get_contents($pidFile)));

            if ($pid > 0) {
                // Verificar si aún está corriendo
                $isRunning = posix_kill($pid, 0);

                if ($isRunning) {
                    // Enviar señal para matar el proceso
                    posix_kill($pid, 9); // SIGKILL
                }
            }
        }

        // 🔥 2. BORRAR ARCHIVOS Y DIRECTORIO
        if (is_dir($pathTerminal)) {
            $files = glob($pathTerminal . '/*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            rmdir($pathTerminal);
        }
    }
    public function update(TerminalDTO $terminal): TerminalDTO
    {
        foreach ($_SESSION['terminales'] as $index => $terminalGuardado) {
            if ($terminalGuardado->id === $terminal->id) {
                $_SESSION['terminales'][$index] = $terminal;
                break;
            }
        }

        return $terminal;
    }
}
