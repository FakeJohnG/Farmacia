/* MediPTY — Panel Admin (Módulo C). JavaScript mínimo, sin dependencias. */
(function () {
    'use strict';

    // Menú lateral plegable en móvil.
    var boton = document.querySelector('.menu-toggle');
    var sidebar = document.getElementById('admin-menu');
    if (boton && sidebar) {
        boton.addEventListener('click', function () {
            var abierto = sidebar.classList.toggle('abierto');
            boton.setAttribute('aria-expanded', abierto ? 'true' : 'false');
        });
    }

    // Confirmación antes de desactivar / reactivar / eliminar (flujo del CU "Eliminar Producto").
    document.querySelectorAll('form[data-confirmar]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (!window.confirm(form.getAttribute('data-confirmar'))) {
                ev.preventDefault();
            }
        });
    });

    // Vista previa de la imagen elegida.
    var archivo = document.getElementById('imagen');
    var preview = document.getElementById('imagen-preview');
    if (archivo && preview) {
        archivo.addEventListener('change', function () {
            var f = archivo.files && archivo.files[0];
            if (!f) { return; }
            preview.src = URL.createObjectURL(f);
            preview.hidden = false;
        });
    }
})();
