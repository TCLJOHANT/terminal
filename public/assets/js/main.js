import Alpine from "https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/module.esm.js";
import LoginComponent from "./Components/LoginComponent.js";
import TerminalComponent from "./Components/TerminalComponent.js";
import { ConfiguracionComponent } from "./Components/ConfiguracionComponent.js";
import { AppComponent } from "./Components/AppComponent.js";

window.Alpine = Alpine;

Alpine.store("auth", {
    estaAutorizado: false,
    user: null,
    token: null,
    setAuth(value) {
        this.estaAutorizado = value;
    },
    setUser(value) {
        this.user = value;
    },
    setToken(value) {
        this.token = value;
    },
});

Alpine.store("app", {
    directorioTerminalBase: "user@web ",
    terminales: [],
    terminalFocused: null,
    theme: localStorage.getItem("theme") || "theme-dark",
    setDirectorioTerminalBase(directorioTerminalBase) {
        this.directorioTerminalBase = directorioTerminalBase;
    },
    setTerminalFocused(terminalFocused) {
        this.terminalFocused = terminalFocused;
    },
    removeTerminal(terminalId) {
        this.terminales = this.terminales.filter((t) => t.id !== terminalId);
        if (this.terminalFocused && this.terminalFocused.id === terminalId) {
            this.terminalFocused = this.terminales[0] ?? null;
        }
    },
});

Alpine.data("LoginComponent", LoginComponent);
Alpine.data("TerminalComponent", TerminalComponent);
Alpine.data("ConfiguracionComponent", ConfiguracionComponent);
Alpine.data("AppComponent", AppComponent);
Alpine.start();
