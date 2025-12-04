import TerminalService from "../Services/TerminalService.js";
import { AnsiUp } from "https://cdn.jsdelivr.net/npm/ansi_up@6.0.6/+esm";

const TerminalComponent = (terminal) => {
    return {
        _destruida: false, //seal para limpiar instancia cuando se destruye
        terminalId: null,
        terminalService: new TerminalService(),
        commandInput: "",
        indice_de_lectura: 0,
        comandoEnEjecucion: false,
        terminalOutput: "",
        terminalHtmlOutput: "",
        //comandosLocalStorage:
        //    JSON.parse(localStorage.getItem("comandosLocalStorage")) || [],
        comandosLocalStorage: JSON.parse(
            localStorage.getItem("cmdHistory")
        ) || ["clear"],
        historialIndex: -1,
        directorioTerminal: null,
        comandoSugerido: "",
        ansi_up: new AnsiUp(),
        init() {
            this.terminalId = terminal.id;
            this.directorioTerminal =
                terminal.directory ||
                Alpine.store("app").directorioTerminalBase;

            window.addEventListener("keydown", (e) => this.escucharTeclado(e));
        },
        async cerrarSesion() {
            let response = await this.terminalService.logout();

            if (response == true) {
                Alpine.store("auth").setAuth(false);
            }
        },
        async ejecutarComando() {
            if (this.comandoEnEjecucion) {
                return;
            }
            this.commandInput = this.commandInput.trim();
            if (this.commandInput.length === 0) {
                alert("No se ha ingresado ningún comando");
                return;
            }

            //this.storeCommand(this.commandInput);

            if (this.commandInput === "clear") {
                this.terminalOutput = ""; // Limpiar la salida
                this.terminalHtmlOutput = ""; // Limpiar la salida HTML
                this.indice_de_lectura = 0; // Reiniciar el indice_de_lectura
                this.commandInput = ""; // Limpiar el input
                this.comandoSugerido = ""; // Limpiar el comando sugerido
                return;
            }

            this.comandoEnEjecucion = true;
            let response = await this.terminalService.runComando(
                this.commandInput,
                this.terminalId
            );

            if (!response || response.status == false) {
                alert("Error al ejecutar el comando");
                this.comandoEnEjecucion = false;
                this.comandoSugerido = "";
                this.commandInput = "";
                return;
            }

            if (response.output == "Usted no esta autorizado") {
                alert("No autorizado");
                Alpine.store("auth").setAuth(false);
                this.commandInput = "";
                this.terminalOutput = "";
                this.terminalHtmlOutput = "";
                this.indice_de_lectura = 0;
                this.comandoEnEjecucion = false;
                return;
            }

            if (response.asynchronous === false) {
                this.guardarComandoEnHistorial(this.commandInput);

                let data = response.output;
                // this.terminalOutput +=
                //   this.directorioTerminal + " % " + this.commandInput + "\n";
                this.terminalHtmlOutput += `<span class="prompt">${this.directorioTerminal} % ${this.commandInput}</span><br>`;

                //data = data.split("\n");
                // this.terminalOutput += data || "";
                // this.terminalOutput += "\n";
                this.terminalHtmlOutput += this.ansi_up.ansi_to_html(
                    data || ""
                );
                this.terminalHtmlOutput += "<br>";

                //DIRECTORIO DE ESTA INTANCIA DE TERMINAL (si cambia)
                if (response?.data?.directorioTerminal) {
                    this.directorioTerminal = response.data.directorioTerminal;
                }

                this.$nextTick(() => {
                    const el = this.$refs.terminalDom;
                    el.scrollTop = el.scrollHeight;
                    this.commandInput = "";
                    this.indice_de_lectura = 0; // Reiniciar el indice_de_lectura
                    this.comandoEnEjecucion = false;
                    this.comandoSugerido = ""; // Limpiar el comando sugerido
                    setTimeout(() => {
                        if (!this._destruida) this.$refs.inputComando.focus();
                    }, 50);
                });
                return;
            }
            this.guardarComandoEnHistorial(this.commandInput);

            //INICIO LONG POLLING
            // this.terminalOutput +=
            //   this.directorioTerminal + " % " + this.commandInput + "\n";

            this.terminalHtmlOutput += `<span class="prompt">${this.directorioTerminal} % ${this.commandInput}</span><br>`;

            this.comandoSugerido = "";
            this.commandInput = "";

            const hacerLongPolling = async () => {
                if (this._destruida) return;
                try {
                    const data = await this.terminalService.outputComando(
                        this.terminalId,
                        this.indice_de_lectura
                    );

                    if (this._destruida) return; // seguridad extra

                    if (data && data.output) {
                        // this.terminalOutput += data.output;
                        // Elimina códigos ANSI que mueven cursor o borran línea
                        let limpio = data.output.replace(
                            /\x1b\[[0-9;]*[GKF]/g,
                            ""
                        );
                        this.terminalHtmlOutput += this.ansi_up.ansi_to_html(
                            limpio || ""
                        );
                        this.$nextTick(() => {
                            this.$refs.terminalDom.scrollTop =
                                this.$refs.terminalDom.scrollHeight;
                        });
                        this.indice_de_lectura += data.length;
                    }

                    if (data && data.done) {
                        this.indice_de_lectura = 0;
                        this.comandoEnEjecucion = false;
                        // this.terminalOutput += "\n";
                        //this.terminalHtmlOutput += "<br>";
                        setTimeout(() => {
                            if (!this._destruida)
                                this.$refs.inputComando.focus();
                        }, 50);
                        return;
                    }
                    hacerLongPolling();
                } catch (error) {
                    console.error("Error en long polling:", error);
                    setTimeout(hacerLongPolling, 3000);
                }
            };

            hacerLongPolling();
        },
        sugerenciaComandoOld() {
            const query = this.commandInput.toLowerCase();
            let comandosSugeridos = this.comandosLocalStorage.filter((cmd) =>
                cmd.toLowerCase().startsWith(query)
            );

            if (comandosSugeridos.length > 0 && this.commandInput != "") {
                this.comandoSugerido = comandosSugeridos[0];
            }
        },
        autocompletarComandoOld() {
            if (this.comandoSugerido.length > 0) {
                this.commandInput = this.comandoSugerido; // Autocompletar el comando
            }
        },
        storeCommand(command) {
            if (!this.comandosLocalStorage.includes(command)) {
                this.comandosLocalStorage.push(command);
                localStorage.setItem(
                    "comandosLocalStorage",
                    JSON.stringify(this.comandosLocalStorage)
                );
            }
        },

        destroy() {
            console.log("🧹 Destruyendo terminal " + this.terminalId);
            this._destruida = true;

            this.terminalHtmlOutput = "";
            this.terminalOutput = "";
            this.commandInput = "";
            this.comandoSugerido = "";
            this.indice_de_lectura = 0;

            this.terminalService.destroyTerminal(this.terminalId);

            console.log(
                "Terminal " + this.terminalId + " correctamente limpiada."
            );
        },
        escucharTeclado(e) {
            if (this.terminalId !== Alpine.store("app").terminalFocused.id)
                return;

            if (document.activeElement !== this.$refs.inputComando) {
                this.$refs.inputComando.focus();
            }

            if (e.key === "Enter") {
                e.preventDefault();
                this.ejecutarComando();
                return;
            }

            if (e.key === "Backspace") {
                return; // x-model ya borra correctamente
            }

            if (e.key.length !== 1) return;
        },
        guardarComandoEnHistorial(cmd) {
            cmd = cmd.trim();
            if (!cmd) return;

            // Evitar duplicados consecutivos
            if (this.comandosLocalStorage[0] === cmd) return;

            // Insertar al inicio (como Bash)
            this.comandosLocalStorage.unshift(cmd);

            // Limitar historial a 100
            if (this.comandosLocalStorage.length > 100) {
                this.comandosLocalStorage.pop();
            }

            localStorage.setItem(
                "cmdHistory",
                JSON.stringify(this.comandosLocalStorage)
            );
        },

        sugerenciaComando() {
            const query = this.commandInput.toLowerCase().trim();

            if (!query) {
                this.comandoSugerido = "";
                return;
            }

            const sugeridos = this.comandosLocalStorage.filter((cmd) =>
                cmd.toLowerCase().startsWith(query)
            );

            this.comandoSugerido = sugeridos.length ? sugeridos[0] : "";
        },

        autocompletarComando() {
            if (this.comandoSugerido) {
                this.commandInput = this.comandoSugerido;
            }
        },
        manejarHistorial(e) {
            if (e.key === "ArrowUp") {
                if (
                    this.historialIndex <
                    this.comandosLocalStorage.length - 1
                ) {
                    this.historialIndex++;
                    this.commandInput =
                        this.comandosLocalStorage[this.historialIndex];
                }
            }

            if (e.key === "ArrowDown") {
                if (this.historialIndex > 0) {
                    this.historialIndex--;
                    this.commandInput =
                        this.comandosLocalStorage[this.historialIndex];
                } else {
                    this.historialIndex = -1;
                    this.commandInput = "";
                }
            }
        },
    };
};

export default TerminalComponent;
