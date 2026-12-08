const detalle = document.getElementById("detalle-medicamento");

async function cargarDetalle() {
    try {
        const respuesta = await fetch("api/medicamentos.php?id=" + encodeURIComponent(idMedicamento));

        if (!respuesta.ok) {
            throw new Error("No se pudo consultar el medicamento");
        }

        const medicamento = await respuesta.json();

        if (!medicamento.id_medicamento) {
            detalle.innerHTML = "<p>Medicamento no encontrado.</p>";
            return;
        }

        const stockMax = Math.max(1, parseInt(medicamento.stock, 10) || 1);
        const imagenSrc = medicamento.imagen_url ? medicamento.imagen_url : "img/medicamento.png";

        detalle.innerHTML =
            '<img src="' + imagenSrc + '" alt="' + medicamento.nombre_comercial + '">' +
            "<h2>" + medicamento.nombre_comercial + "</h2>" +
            "<p><strong>Principio activo:</strong> " + medicamento.principio_activo + "</p>" +
            "<p><strong>Concentración:</strong> " + medicamento.concentracion + "</p>" +
            "<p><strong>Presentación:</strong> " + medicamento.presentacion + "</p>" +
            "<p><strong>Precio:</strong> $" + medicamento.precio + "</p>" +
            "<p><strong>Stock disponible:</strong> " + medicamento.stock + "</p>" +
            '<div class="acciones-carrito">' +
                '<label for="cantidad-carrito">Cantidad:</label> ' +
                '<input type="number" id="cantidad-carrito" min="1" max="' + stockMax + '" value="1">' +
                '<button type="button" id="btn-agregar-carrito">Agregar al carrito</button>' +
            "</div>" +
            '<p id="mensaje-carrito"></p>';

        const btnAgregar = document.getElementById("btn-agregar-carrito");
        const inputCantidad = document.getElementById("cantidad-carrito");
        const mensajeCarrito = document.getElementById("mensaje-carrito");

        btnAgregar.addEventListener("click", async () => {
            const cantidad = parseInt(inputCantidad.value, 10);

            if (!cantidad || cantidad < 1 || cantidad > stockMax) {
                mensajeCarrito.textContent = "Ingresa una cantidad entre 1 y " + stockMax + ".";
                return;
            }

            const datos = new URLSearchParams();
            datos.append("accion", "agregar");
            datos.append("id_medicamento", medicamento.id_medicamento);
            datos.append("cantidad", cantidad);

            const resCarrito = await fetch("Funciones/carrito_accion.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded"
                },
                body: datos.toString()
            });

            if (resCarrito.ok) {
                window.location.href = "catalogo.php";
            } else {
                mensajeCarrito.textContent = "No se pudo agregar el producto al carrito.";
            }
        });
    } catch (error) {
        detalle.innerHTML = "<p>Error al cargar la información del medicamento.</p>";
        console.error(error);
    }
}

cargarDetalle();