class TerminalService {
    URL = window.location.origin + window.APP_BASE_URL;
    //AUTH
    async login(usuario, password) {
        try {
            const response = await fetch(this.URL + "/login", {
                method: "POST",
                body: JSON.stringify({
                    usuario: usuario,
                    password: password,
                    _token: Alpine.store("auth").token,
                }),
            });
            if (response.ok) {
                let data = await response.json();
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
                //console.log(data)
                return data;
            }
        } catch (e) {
            console.error(e);
            return false;
        }
    }

    async checkSesion() {
        try {
            const res = await fetch(this.URL + "/check-session");
            const data = await res.json();
            return data;
        } catch (e) {
            console.error(e);
            return false;
        }
    }

    async logout() {
        try {
            let response = await fetch(`${this.URL}/logout`);
            let data = await response.json();

            return data.status;
        } catch (e) {
            console.error(e);
            return false;
        }
    }

    //COMANDOS DE TERMINAL
    async addTerminal() {
        const response = await fetch(this.URL + "/add-terminal", {
            method: "POST",
            body: JSON.stringify({
                _token: Alpine.store("auth").token,
            }),
        });
        let data = await response.json();
        return data;
    }

    async runComando(command, terminalId) {
        try {
            const response = await fetch(this.URL + "/run-command", {
                method: "POST",
                body: JSON.stringify({
                    command: command,
                    terminalId: terminalId,
                    _token: Alpine.store("auth").token,
                }),
            });

            let data = await response.json();
            //console.log(data);
            return data;
        } catch (e) {
            console.error(e);
            return false;
        }
    }

    async outputComando(terminalId, indiceDeLectura) {
        try {
            const response = await fetch(
                this.URL +
                    "/output-comando/" +
                    terminalId +
                    "/" +
                    indiceDeLectura
            );
            let data = await response.json();
            return data;
        } catch (e) {
            console.error(e);
            return false;
        }
    }

    async destroyTerminal(terminalId) {
        try {
            const response = await fetch(this.URL + "/destroy-terminal", {
                method: "DELETE",
                body: JSON.stringify({
                    terminalId: terminalId,
                    _token: Alpine.store("auth").token,
                }),
            });
            let data = await response.json();
            return data;
        } catch (e) {
            console.error(e);
            return false;
        }
    }
}

export default TerminalService;
