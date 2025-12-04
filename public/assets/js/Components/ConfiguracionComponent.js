export const ConfiguracionComponent = () => {
    return {
        theme: Alpine.store("app").theme,
        themes: [
            "theme-dark",
            "theme-cyberwave",
            "theme-neongrid",
            "theme-matrix",
            "theme-tron",
            "theme-glass",
            "theme-hacker",
        ],

        setTheme(theme) {
            Alpine.store("app").theme = theme;
            this.theme = theme;
        },

        setThemeTemporal(theme) {
            document.body.className = theme;
        },

        configuracion() {
            Swal.fire({
                title: "Configuración",
                html: `
                    <div class="form-group text-start">
                        <label class="form-label">Selecciona el tema:</label>
                        <select id="themeSelect" class="form-select mb-3">
                            ${this.themes
                                .map(
                                    (theme) => `
                                        <option value="${theme}" ${
                                        this.theme === theme ? "selected" : ""
                                    }>
                                            ${theme.replace("theme-", "")}
                                        </option>
                                    `
                                )
                                .join("")}
                        </select>
                    </div>
                `,
                didOpen: () => {
                    const select = document.getElementById("themeSelect");

                    select.addEventListener("change", (e) => {
                        this.setThemeTemporal(e.target.value);
                    });
                },
                showCloseButton: true,
                confirmButtonText: "✔ Aplicar",
            }).then((result) => {
                if (result.isConfirmed) {
                    const value = document.getElementById("themeSelect").value;
                    localStorage.setItem("theme", value);
                    this.setTheme(value);
                }
            });
        },
    };
};
