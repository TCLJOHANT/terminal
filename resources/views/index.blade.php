<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terminal Web</title>
    <script defer src=""></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"
        integrity="sha512-Evv84Mr4kqVGRNSgIGL/F/aIDqQb7xQ2vcrdIwxfjThSH8CSR7PBEakCr51Ck+w+/U6swU2Im1vVX0SVk9ABhg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body :class="$store.app.theme" x-data="AppComponent">
    <main>
        <template x-if="!$store.auth.estaAutorizado">
            <div class="loginContainer login-modern" x-data="LoginComponent" x-cloak>
                <div class="login-header">
                    <h2>Bienvenido de nuevo</h2>
                    <p class="subtitle">Ingresa para continuar</p>
                </div>

                <form method="POST" class="login-form" @submit.prevent="login">

                    <div class="input-group">
                        <label for="usuario">Usuario</label>
                        <input type="text" x-model="loginForm.usuario" id="usuario" name="usuario"
                            placeholder="Tu usuario..." required>
                    </div>

                    <div class="input-group">
                        <label for="password">Contraseña</label>
                        <input type="password" x-model="loginForm.password" id="password" name="password"
                            placeholder="Tu contraseña..." required>
                    </div>

                    <button type="submit" class="login-btn">
                        <span>Iniciar sesión</span>
                    </button>
                </form>
            </div>

        </template>
        <template x-if="$store.auth.estaAutorizado">
            <div class="container mt-4" x-cloak>
                <div class="row">
                    <div class="col-md-11 d-flex justify-content-start align-items-center">
                        <template x-for="(terminal, index) in $store.app.terminales" :key="terminal.id">
                            <div class="ventana" @click.prevent="terminalFocused(terminal)"
                                :style="{ opacity: terminal.id === $store.app.terminalFocused.id ? '1' : '0.5' }">
                                <span x-text="index + 1"></span>
                                <template x-if="$store.app.terminales.length > 1">
                                    <i class="fa fa-times mx-2  text-danger" style="cursor: pointer"
                                        @click.prevent="$store.app.removeTerminal(terminal.id)"></i>
                                </template>
                            </div>
                        </template>
                        <span style="font-size:25px;margin: 0 3px;cursor: pointer;"
                            @click.prevent="addTerminalWindow">+</span>
                    </div>
                    <div class="col-md-1 d-flex justify-content-end align-items-center">
                        <i class="fa fa-gear mx-4 fa-spin" x-data="ConfiguracionComponent" title="configuracion"
                            @click.prevent="configuracion" style="cursor: pointer;"></i>
                        <button class="btn btn-sm btn-danger fa fa-sign-out-alt" @click.prevent="cerrarSesion"></button>
                    </div>
                </div>

                <template x-for="terminal in $store.app.terminales" :key="terminal.id">
                    <div class="terminal" x-data="TerminalComponent(terminal)" x-ref="terminalDom"
                        :class="{ 'd-none': terminal.id !== $store.app.terminalFocused.id }">
                        <!-- <pre x-text="terminalOutput"></pre> -->
                        <div x-ref="terminalRender" x-html="terminalHtmlOutput" class="terminal-output"></div>

                        <form method="POST" class="mt-3 d-flex align-items-center" id="commandForm">
                            <!-- Prompt -->
                            <span x-text="directorioTerminal + ' %'" class="text-bold prompt me-2"></span>
                            <div class="autocomplete-wrapper position-relative flex-grow-1">
                                <!-- sugerencia comando-->
                                <div class="ghost-text position-absolute">
                                    <span x-text="commandInput"></span><span style="opacity:0.4;"
                                        x-text="comandoSugerido.slice(commandInput.length)"></span>
                                </div>
                                <!-- Real input -->
                                <input x-show="!comandoEnEjecucion" x-ref="inputComando" :disabled="comandoEnEjecucion"
                                    type="text" id="commandInput" name="commandInput" x-model="commandInput"
                                    class="input-area position-relative bg-transparent"
                                    placeholder="Escribe un comando..." autocomplete="off" @input="sugerenciaComando"
                                    @keydown.tab.prevent="autocompletarComando" @keydown.up.prevent="manejarHistorial"
                                    @keydown.down.prevent="manejarHistorial">
                                <i class="fa fa-spinner fa-spin mx-2" x-show="comandoEnEjecucion"></i>
                            </div>
                        </form>
                    </div>
                </template>
                <p x-data="{ year: new Date().getFullYear() }" class="text-center  mt-4 small">
                    &copy; <span x-text="year"></span> tcljohant. Todos los derechos reservados.
                </p>
            </div>
        </template>
    </main>
    <script>
        window.APP_BASE_URL = "{{ rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') }}";
    </script>
    <script type="module" src="{{ asset('assets/js/main.js') }}"></script>

</body>

</html>
