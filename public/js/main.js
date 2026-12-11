document.addEventListener("DOMContentLoaded", () => {
    const formularios = document.querySelectorAll("form");

    formularios.forEach((form) => {
        form.addEventListener("submit", (event) => {
            const boton = event.submitter instanceof HTMLButtonElement
                ? event.submitter
                : form.querySelector('button[type="submit"]');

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

window.addEventListener("pageshow", () => {
    document.querySelectorAll("form[data-enviando]").forEach((form) => {
        delete form.dataset.enviando;
        form.querySelectorAll('button[type="submit"][disabled]').forEach((boton) => {
            boton.disabled = false;
        });
    });
});