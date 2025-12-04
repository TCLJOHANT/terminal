import TerminalService from "../Services/TerminalService.js";

export const AppComponent = () => {
    return {
        terminalService: new TerminalService(),
        async init() {
            let data = await this.terminalService.checkSesion();

            if (data) {
                Alpine.store("auth").setAuth(data.status);

                if (data?.data?.directorioTerminalBase) {
                    Alpine.store("app").setDirectorioTerminalBase(
                        data.data.directorioTerminalBase
                    );
                }
                if (data?.data?._token) {
                    Alpine.store("auth").setToken(data.data._token);
                }
                if (data?.data?.usuario) {
                    Alpine.store("auth").setUser(data.data.usuario);
                }

                if (data.data?.terminales && data.data.terminales.length > 0) {
                    Alpine.store("app").terminales = [];

                    data.data.terminales.forEach((terminal) => {
                        Alpine.store("app").terminales.push(terminal);
                    });

                    this.terminalFocused(data.data.terminales[0]);
                }

                if (
                    data.data?.terminales &&
                    data.data.terminales.length === 0
                ) {
                    this.addTerminalWindow();
                }
            }
        },
        async addTerminalWindow() {
            if (Alpine.store("app").terminales.length >= 10) {
                alert("Se ha alcanzado el número máximo de terminales (10)");
                return;
            }

            const response = await this.terminalService.addTerminal();

            if (response.status === true) {
                Alpine.store("app").terminales.push(response.terminal);
                this.terminalFocused(response.terminal);
            }
        },
        terminalFocused(terminalFocused) {
            //if (Alpine.store("app").terminalFocused.id === terminalFocused.id) {
            //    return;
            //}
            //if (!Alpine.store("app").terminales.includes(terminalFocused.id)) {
            //    alert("Terminal no encontrado " + terminalFocused.id);
            //    return;
            //}
            Alpine.store("app").setTerminalFocused(terminalFocused);
        },

        async removeTerminal(terminalId) {
            let response = await this.terminalService.destroyTerminal(
                terminalId
            );
            console.log(response);
            if (response == true) {
                Alpine.store("app").removeTerminal(terminalId);
            }
        },
        async cerrarSesion() {
            let response = await new TerminalService().logout();

            if (response == true) {
                Alpine.store("auth").setAuth(false);
            }
        },
    };
};
