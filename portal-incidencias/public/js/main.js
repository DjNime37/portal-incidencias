document.addEventListener("DOMContentLoaded", () => {
    const formularios = document.querySelectorAll("form");

    formularios.forEach((form) => {
        form.addEventListener("submit", (event) => {
            const boton = form.querySelector('button[type="submit"]');
            if (!boton) {
                return;
            }

            if (boton.dataset.confirmar && !window.confirm(boton.dataset.confirmar)) {
                event.preventDefault();
                return;
            }

            if (form.dataset.enviando === "1") {
                event.preventDefault();
                return;
            }

            form.dataset.enviando = "1";
            boton.disabled = true;
        });
    });
});