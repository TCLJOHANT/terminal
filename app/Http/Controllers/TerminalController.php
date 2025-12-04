<?php

namespace App\Http\Controllers;

use App\DTO\TerminalDTO;
use App\Services\ShellService;
use App\Support\TerminalRules;
use LaravLite\Http\Request;
use LaravLite\Log;

class TerminalController extends Controller
{
    private ShellService $shellService;
    public function __construct()
    {
        $this->shellService = new ShellService();
    }
    public function index()
    {
        return view('index');
    }

    public function addTerminal()
    {
        $newTerminal = $this->shellService->addShell();
        return response()->json(['status' => true, 'terminal' => $newTerminal]);
    }

    public function run(Request $request)
    {
        //ss
        if (!isset($_SESSION['usuario'])) {
            return response()->json(["status" => false, "output" => "Usted no esta autorizado", "asynchronous" => false]);
        }
        if (!$request->filled('terminalId')) {
            return response()->json(["status" => false, "output" => "TerminalId no encontrado", "asynchronous" => false]);
        }

        if (!$request->filled('command')) {
            return response()->json(["status" => false, "output" => "No se ha enviado un comando para procesar", "asynchronous" => false]);
        }

        $terminalId = $request->input('terminalId');
        $command = trim($request->input('command'));


        $intanciaTerminal = $this->shellService->find($terminalId);
        if (!$intanciaTerminal) {
            $intanciaTerminal = $this->shellService->addShell();
        }

        $primerComando = preg_split('/\s+/', $command)[0];

        if (in_array($primerComando, TerminalRules::PROHIBIDOS, true)) {
            return response()->json(["status" => false, "output" => "Error: Comando no permitido.", "asynchronous" => false]);
        }

        if (in_array($primerComando, TerminalRules::NO_SOPORTADOS, true)) {
            return response()->json(["status" => false, "output" => "Error: Comando no soportado.", "asynchronous" => false]);
        }

        $baseDir = storage_path("app/temp") . "/" . session_id() . "/terminal_" . $terminalId;

        if (!file_exists($baseDir)) {
            mkdir($baseDir, 0777, true);
        }

        if (preg_match('/^cd\s+(.*)$/', $command, $matches)) {
            $newDir = trim($matches[1]);

            // Manejar el caso de "cd .." para retroceder un directorio
            if ($newDir === '..') {
                // Prevenir retroceder fuera del directorio de trabajo
                if ($intanciaTerminal->directory === $this->shellService->directorioTerminalBase) {
                    //echo json_encode(["output"=>"Error: No se puede retroceder más allá del directorio base."]);
                    return response()->json(["status" => true, "output" => "", "asynchronous" => false, 'data' => [
                        'usuario' => $_SESSION['usuario'],
                        'directorioTerminal' => $intanciaTerminal->directory,
                    ]]);
                }
                // Retroceder un nivel en el directorio
                $newDir = dirname($intanciaTerminal->directory);
            } elseif ($newDir !== '') {
                // Resolver una ruta absoluta o relativa
                $newDir = realpath($intanciaTerminal->directory . '/' . $newDir);
            }

            // Verificar si el directorio existe y si es un directorio
            if ($newDir !== false && is_dir($newDir)) {
                $intanciaTerminal->directory = $newDir;

                $this->shellService->update($intanciaTerminal);

                return response()->json(["status" => true, "output" => "",  "asynchronous" => false, 'data' => [
                    'usuario' => $_SESSION['usuario'],
                    'directorioTerminal' => $intanciaTerminal->directory,
                ]]);
            } else {
                return response()->json(["status" => true, "output" => "Error: El directorio no existe o no es accesible.", "asynchronous" => false]);
            }
        } else {
            $isMac = (PHP_OS_FAMILY === 'Darwin');

            $id = session_id();
            $outputFile = "$baseDir/output_$id.txt";
            $pidFile = "$baseDir/pid_$id.txt";
            $exitCodeFile = "$baseDir/exitcode_$id.txt";

            file_put_contents($outputFile, '');
            file_put_contents($pidFile, '');
            file_put_contents($exitCodeFile, '');

            $directorio = escapeshellarg($intanciaTerminal->directory);
            $cmdFinal = "cd $directorio && $command";

            // ==================================
            //  MACOS
            // ==================================
            if ($isMac) {
                // macOS (BSD): NO soporta -f ni -c ni --
                $scriptCmd =
                    "script -q " . escapeshellarg($outputFile) .
                    " bash -c " . escapeshellarg($cmdFinal);
            }

            // ==================================
            //  LINUX (hosting compartido)
            // ==================================
            else {
                // Linux: soporta -f y -c
                $scriptCmd =
                    "script -q -f " . escapeshellarg($outputFile) .
                    " -c " . escapeshellarg($cmdFinal);
            }

            $home =  getenv('HOME') ?: (function_exists('posix_getpwuid')
                ? posix_getpwuid(posix_getuid())['dir']
                : null);

            if (!$home) {
                $home = "/tmp"; // último respaldo
            }

            $envShell = [
                'HOME'          => $home,
                'COMPOSER_HOME' => "$home/.composer",
                'PATH'          => getenv("PATH") ?: "/usr/local/bin:/usr/bin:/bin:/usr/local/sbin:/usr/sbin:/sbin",
                'TERM'          => 'xterm-256color'
            ];

            // Lanzar en background
            $fullCmd =
                "$scriptCmd ; echo \$? > " . escapeshellarg($exitCodeFile) .
                " & echo \$! > " . escapeshellarg($pidFile);

            $process = proc_open(
                "bash -c " . escapeshellarg($fullCmd),
                [
                    1 => ["file", $outputFile, "a"],
                    2 => ["file", $outputFile, "a"],
                ],
                $pipes,
                null,     // working directory
                $envShell
            );


            if (!is_resource($process)) {
                return response()->json(["status" => false, "output" => "No se pudo ejecutar"]);
            }

            $resultadoComoVaElProceso = $this->verProceso($terminalId, 0, 5, 0.1);

            if ($resultadoComoVaElProceso['done']) {
                return response()->json([
                    "status" => true,
                    "output" => $resultadoComoVaElProceso['output'],
                    "asynchronous" => false
                ]);
            }

            return response()->json(["status" => true, "asynchronous" => true]);
        }
    }

    public function output($terminalId, $indiceDeLectura)
    {
        $data = $this->verProceso($terminalId, $indiceDeLectura);

        return response()->json([
            "output" => $data['output'],
            "length" => $data['length'],
            "done" => $data['done'],
            "exitCode" => $data['exitCode']
        ]);
    }

    private function verProceso($terminalId, $indiceDeLectura = 0, $timeout = 30, $intervalo = 0.5)
    {
        $id = session_id();
        $baseDir = storage_path("app/temp") . "/$id" . "/terminal_" . $terminalId;

        $outputFile = "$baseDir/output_$id.txt";
        $pidFile = "$baseDir/pid_$id.txt";
        $exitCodeFile = "$baseDir/exitcode_$id.txt";

        $timeout = $timeout;    // tiempo máximo en segundos
        $intervalo = $intervalo; // intervalo de polling en segundos
        $inicio = time();
        $output = '';
        $newLength = 0;
        $done = false;
        $exitCode = null;

        // Función para verificar si un proceso sigue activo
        $procesoFinalizado = function () use ($pidFile) {
            if (!file_exists($pidFile)) return false;

            $pid = trim(file_get_contents($pidFile));
            if ($pid === '' || !ctype_digit($pid)) return false;

            $pid = (int)$pid;

            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                // Windows: verificar con tasklist
                exec("tasklist /FI \"PID eq $pid\"", $outputLines);
                return (count($outputLines) <= 1); // si no aparece en tasklist → terminó
            } else {
                // Linux / Unix: verificar con posix_kill(pid, 0)
                return !posix_kill($pid, 0);
            }
        };

        // Loop principal de lectura
        while (true) {
            // Leer nueva salida si existe
            if (file_exists($outputFile)) {
                $fp = fopen($outputFile, 'r');
                fseek($fp, (int)$indiceDeLectura);
                $chunk = stream_get_contents($fp);
                fclose($fp);

                if ($chunk !== false && strlen($chunk) > 0) {
                    $output .= $chunk;
                    $newLength = strlen($output);
                    break;
                }
            }

            if ($procesoFinalizado()) {
                $done = true;
                break;
            }

            if ((time() - $inicio) >= $timeout) {
                break;
            }

            usleep((int)($intervalo * 1_000_000)); // sleep en microsegundos
        }

        // Última verificación: exit code
        if ($procesoFinalizado()) {
            $done = true;

            if (file_exists($pidFile)) unlink($pidFile);

            if (file_exists($exitCodeFile)) {
                $exitCodeContent = trim(file_get_contents($exitCodeFile));
                if (is_numeric($exitCodeContent)) $exitCode = (int)$exitCodeContent;
                unlink($exitCodeFile);
            }
        }

        // Elimina únicamente retrocesos y spinners
        //$output = preg_replace('/[\x08]/', '', $output);           // borra backspaces
        //$output = preg_replace('/[\r]/', '', $output);             // borra return carriage
        //$output = preg_replace('/[⠙⠹⠸⠼⠴⠦⠧⠇⠏⠋]/u', '', $output); // elimina frames del spinner

        $output = preg_replace('/Script (started|done).*\n?/i', '', $output);


        return [
            "output" => $output,
            "length" => $newLength,
            "done" => $done,
            "exitCode" => $exitCode
        ];
    }

    protected function comandToAnsi(string $command): string
    {
        $command = trim($command);
        $comandoBase = explode(' ', $command)[0];

        // Si no tiene ni --no-ansi ni --ansi y es composer, agregar --ansi
        if (
            !str_contains($command, '--no-ansi')
            && !str_contains($command, '--ansi')
            && ($comandoBase === 'composer' || $comandoBase === './composer.sh')
        ) {
            $command .= ' --ansi';
        }

        // Para git, agregar opción color
        if ($comandoBase === 'git') {
            // quitamos 'git' y cualquier espacio después
            $restoComando = trim(substr($command, 3));
            $command = $comandoBase . ' -c color.ui=always ' . $restoComando;
        }

        return $command;
    }

    public function destroy(Request $request)
    {
        $terminalId = $request->input('terminalId');
        $this->shellService->delete($terminalId);

        return response()->json(['status' => true]);
    }
}
