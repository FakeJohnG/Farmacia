// Elementos del catálogo
const catalogo = document.getElementById("catalogo");
const buscador = document.getElementById("buscador");
const categorias = document.getElementById("categorias");
// Elementos del filtro de precio
const precioMin = document.getElementById("precioMin");
const precioMax = document.getElementById("precioMax");

// Lista de medicamentos
let medicamentos = [];
// Lista de categorías
let listaCategorias = [];

// Mostrar categorías en pantalla

function mostrarCategorias() {

    categorias.innerHTML = "";

    listaCategorias.forEach(categoria => {

        const etiqueta = document.createElement("label");

        etiqueta.innerHTML = `
            <input type="checkbox" value="${categoria.id_categoria}">
            ${categoria.nombre}
        `;

        const checkbox = etiqueta.querySelector("input");

        checkbox.addEventListener("change", filtrarPorCategoria);

        categorias.appendChild(etiqueta);
    });
}

// Mostrar medicamentos en pantalla
function mostrarMedicamentos(lista) {

    catalogo.innerHTML = "";

    if (lista.length === 0) {
        catalogo.innerHTML = "<p>No se encontraron medicamentos.</p>";
        return;
    }

    lista.forEach(medicamento => {

        const tarjeta = document.createElement("article");
        tarjeta.classList.add("tarjeta-medicamento");

        tarjeta.innerHTML = `
            <img src="${medicamento.imagen_url || 'img/medicamento.png'}"
                 alt="${medicamento.nombre_comercial}">

            <h3>${medicamento.nombre_comercial}</h3>

            <p><strong>Principio activo:</strong> ${medicamento.principio_activo}</p>

            <p><strong>Concentración:</strong> ${medicamento.concentracion}</p>

            <p><strong>Precio:</strong> $${medicamento.precio}</p>

            <p><strong>Stock disponible:</strong> ${medicamento.stock}</p>

            <button type="button" onclick="window.location.href='detalle.php?id=${medicamento.id_medicamento}'">
    Ver detalle
</button>
        `;

        catalogo.appendChild(tarjeta);
    });
}

// Filtrar medicamentos por categoría
function filtrarPorCategoria() {
    aplicarFiltros();
}

// Aplicar todos los filtros
function aplicarFiltros() {

    const texto = buscador.value.toLowerCase();

    const seleccionadas = Array.from(
        categorias.querySelectorAll("input:checked")
    ).map(checkbox => checkbox.value);

    const minimo = precioMin.value === ""
        ? 0
        : parseFloat(precioMin.value);

    const maximo = precioMax.value === ""
        ? Infinity
        : parseFloat(precioMax.value);

    const resultados = medicamentos.filter(medicamento => {

        const coincideTexto =
            medicamento.nombre_comercial.toLowerCase().includes(texto) ||
            medicamento.principio_activo.toLowerCase().includes(texto);

        const coincideCategoria =
            seleccionadas.length === 0 ||
            seleccionadas.includes(String(medicamento.id_categoria));

        const precio = parseFloat(medicamento.precio);

        const coincidePrecio =
            precio >= minimo && precio <= maximo;

        return coincideTexto && coincideCategoria && coincidePrecio;
    });

    mostrarMedicamentos(resultados);
}
 // Filtrar medicamentos por rango de precio
function filtrarPorPrecio() {
    aplicarFiltros();
}

// Detectar cambios en los campos de precio
precioMin.addEventListener("input", filtrarPorPrecio);
precioMax.addEventListener("input", filtrarPorPrecio);
// Buscar medicamentos
const formBuscador = buscador ? buscador.closest("form") : null;

if (formBuscador && window.location.pathname.endsWith("catalogo.php")) {
    formBuscador.addEventListener("submit", (e) => {
        e.preventDefault();
        aplicarFiltros();
    });
}

if (buscador) {
    buscador.addEventListener("input", aplicarFiltros);
}

// Cargar categorías desde la API
async function cargarCategorias() {

    try {
        const respuesta = await fetch("api/medicamentos.php?categorias=1");

        if (!respuesta.ok) {
            throw new Error("Error al consultar las categorías");
        }

        listaCategorias = await respuesta.json();

        mostrarCategorias();

    } catch (error) {
        categorias.innerHTML = "<p>No se pudieron cargar las categorías.</p>";
        console.error(error);
    }
}
// Cargar medicamentos desde la API
async function cargarMedicamentos() {

    try {
        const respuesta = await fetch("api/medicamentos.php");

        if (!respuesta.ok) {
            throw new Error("Error al consultar la API");
        }

        medicamentos = await respuesta.json();
        if (buscador && buscador.value.trim() !== "") {
        aplicarFiltros();
         } else {
         mostrarMedicamentos(medicamentos);
      }

        

    } catch (error) {
        catalogo.innerHTML = "<p>No se pudieron cargar los medicamentos.</p>";
        console.error(error);
    }
}

// Ejecutar la carga inicial
cargarMedicamentos();
cargarCategorias();