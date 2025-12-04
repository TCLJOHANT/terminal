<?php

namespace app;

namespace App\Http\Controllers;

use LaravLite\Http\Request;

class AuthController extends Controller
{
    public function logout()
    {
        if (isset($_SESSION['usuario'])) {
            $dir = storage_path("app/temp") . "/" . session_id();
            $this->deleteDirectory($dir);
            session_destroy();
        }

        return response()->json(['mensaje' => 'Sesión cerrada', 'status' => true]);
    }

    public function login(Request $request)
    {
        $autorizadosUsuarios = [
            ["user" => env('USER_SHELL'), "password" => env('PASSWORD_SHELL')],
        ];

        $isLogin = false;

        $usuario = $request->input('usuario') ?? '';
        $password = $request->input('password') ?? '';

        foreach ($autorizadosUsuarios as $credenciales) {
            if (
                $credenciales['user'] === $usuario &&
                password_verify($password, $credenciales['password'])
            ) {
                $_SESSION['usuario'] = $usuario;
                $isLogin = true;
                if (!isset($_SESSION['directorioTerminalBase'])) {
                    $_SESSION['directorioTerminalBase'] =  dirname(dirname(getcwd()));
                }
                break;
            }
        }

        return $isLogin
            ? response()->json([
                'mensaje' => 'Bienvenido',
                'status' => $isLogin,
                'data' => [
                    'usuario' => $_SESSION['usuario'],
                    '_token' => $_SESSION['_token'],
                    'directorioTerminalBase' => $_SESSION['directorioTerminalBase'],
                ]
            ])
            : response()->json(['mensaje' => 'Usuario o contraseña incorrectos', 'status' => false]);
    }

    public function checkSession()
    {
        $autorizadosUsuarios = [
            ["user" => env('USER_SHELL'), "password" => env('PASSWORD_SHELL')],
        ];
        $isLogin = false;
        if (isset($_SESSION['usuario'])) {
            foreach ($autorizadosUsuarios as $usuarioAutorizado) {
                if ($usuarioAutorizado['user'] === $_SESSION['usuario']) {
                    $isLogin = true;
                    break;
                }
            }
        }
        return response()->json(
            ['status' => $isLogin, 'data' => [
                'usuario' => $_SESSION['usuario'] ?? '',
                '_token' => $_SESSION['_token'] ?? '',
                'directorioTerminalBase' =>  dirname(dirname(getcwd())),
                'terminales' => $_SESSION['terminales'] ?? [],
            ]]
        );
    }

    private function deleteDirectory($dir)
    {
        if (!is_dir($dir)) return;

        $files = scandir($dir);

        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;

            $path = $dir . DIRECTORY_SEPARATOR . $file;

            if (is_dir($path)) {
                $this->deleteDirectory($path);
            } else {
                unlink($path);
            }
        }

        rmdir($dir);
    }
}
