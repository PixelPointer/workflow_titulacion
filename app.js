// Comportamiento común de las pantallas del flujo
document.addEventListener('DOMContentLoaded', function () {

    // Zona de carga de PDF: muestra el nombre del archivo y admite arrastrar y soltar
    document.querySelectorAll('[data-dropzone]').forEach(function (zona) {
        var input = zona.querySelector('input[type=file]');
        var etiqueta = zona.querySelector('[data-file-name]');
        if (!input) { return; }
        var original = etiqueta ? etiqueta.textContent : '';

        function actualizar() {
            if (!etiqueta) { return; }
            if (input.files && input.files.length) {
                var f = input.files[0];
                etiqueta.textContent = f.name + ' (' + (f.size / 1048576).toFixed(2) + ' MB)';
                zona.classList.add('has-file');
            } else {
                etiqueta.textContent = original;
                zona.classList.remove('has-file');
            }
        }

        input.addEventListener('change', actualizar);
        ['dragenter', 'dragover'].forEach(function (ev) {
            zona.addEventListener(ev, function (e) { e.preventDefault(); zona.classList.add('is-drag'); });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            zona.addEventListener(ev, function (e) { e.preventDefault(); zona.classList.remove('is-drag'); });
        });
        zona.addEventListener('drop', function (e) {
            if (e.dataTransfer && e.dataTransfer.files.length) {
                input.files = e.dataTransfer.files;
                actualizar();
            }
        });
    });

    // Contador de caracteres: <input data-counter="idDelSpan">
    document.querySelectorAll('[data-counter]').forEach(function (campo) {
        var salida = document.getElementById(campo.getAttribute('data-counter'));
        if (!salida) { return; }
        function contar() { salida.textContent = campo.value.length; }
        campo.addEventListener('input', contar);
        contar();
    });

    // Botones que exigen una observación: <button data-require="idDelTextarea">
    document.querySelectorAll('[data-require]').forEach(function (boton) {
        boton.addEventListener('click', function (e) {
            var campo = document.getElementById(boton.getAttribute('data-require'));
            if (campo && campo.value.trim().length < 10) {
                e.preventDefault();
                campo.classList.add('is-invalid');
                campo.focus();
            }
        });
    });

    // Al pulsar "Anterior", copia lo escrito en la pantalla al formulario
    // del motor para que se guarde como borrador del proceso.
    document.querySelectorAll('form[data-form-anterior]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var origen = document.querySelector('form:not([data-form-anterior])');
            if (!origen) { return; }
            Array.prototype.forEach.call(origen.elements, function (campo) {
                if (!campo.name || campo.disabled) { return; }
                if (campo.type === 'file' || campo.type === 'submit' ||
                    campo.type === 'button' || campo.type === 'reset') { return; }
                if ((campo.type === 'checkbox' || campo.type === 'radio') && !campo.checked) { return; }
                var oculto = document.createElement('input');
                oculto.type = 'hidden';
                oculto.name = campo.name;
                oculto.value = campo.value;
                form.appendChild(oculto);
            });
        });
    });

    // Evita enviar dos veces el mismo formulario
    document.querySelectorAll('form[data-once]').forEach(function (form) {
        form.addEventListener('submit', function () {
            setTimeout(function () {
                form.querySelectorAll('button[type=submit]').forEach(function (b) { b.disabled = true; });
            }, 0);
        });
    });
});
