<?php
session_start();


if (!defined('BASE_URL')) {
    define('BASE_URL', '/Projecto_final_web/Farmacia');
}
?>

<html>
<head>
    <title>MediPTY - Catálogo</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assests/css/catalogo.css">
</head>
<body>
    <?php include "include/header.php"; ?>

    <main class="contenedor">
        <h2>Catálogo de medicamentos</h2>

        <div class="contenido-catalogo">
            <aside class="filtros">
                <h3>Filtrar medicamentos</h3>

                <h4>Categorías</h4>
                <div id="categorias">
                    <p>Cargando categorías...</p>
                </div>

                <h4>Rango de precio</h4>
                <input type="number" id="precioMin" placeholder="Precio mínimo">
                <input type="number" id="precioMax" placeholder="Precio máximo">
            </aside>

            <section id="catalogo" class="productos">
                <p>Cargando medicamentos...</p>
            </section>
        </div>
    </main>

    <?php include "include/footer.php"; ?>

    <script src="<?= BASE_URL ?>/assests/js/catalogo.js"></script>
</body>
</html>