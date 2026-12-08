<?php
session_start();

$autenticado = !empty($_SESSION['autenticado']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MediPTY - Inicio</title>
    <link rel="stylesheet" href="/Projecto_final_web/Farmacia/assests/css/home.css">
</head>
<body class="home-pagina">

    <?php include __DIR__ . "/include/header.php"; ?>

    <main class="home-contenido">

        <section class="hero">
            <div class="hero-texto">
                <h1>Tu farmacia, ahora en línea</h1>
                <p class="hero-descripcion">
                    Consulta información de medicamentos, búscalos por nombre o categoría
                    y compra en línea de forma segura.
                </p>

                <a class="btn-catalogo" href="catalogo.php">Ir al catálogo</a>

                <?php if (!$autenticado): ?>
                    <p class="hero-nota">
                        Puedes explorar el catálogo sin cuenta. Para comprar,
                        <a href="index.php">inicia sesión</a> o
                        <a href="registro.php">regístrate</a>.
                    </p>
                <?php endif; ?>
            </div>

            <div class="hero-arte" aria-hidden="true">
                <svg viewBox="0 0 120 120" width="100%" height="100%">
                    <circle cx="60" cy="60" r="56" fill="currentColor" opacity="0.1"/>
                    <rect x="50" y="24" width="20" height="72" rx="5" fill="currentColor"/>
                    <rect x="24" y="50" width="72" height="20" rx="5" fill="currentColor"/>
                </svg>
            </div>
        </section>

        <?php include __DIR__ . "/include/avisos_publicos.php"; // Avisos vigentes (RF-11) ?>

        <section class="ventajas" aria-label="Qué puedes hacer en MediPTY">
            <article class="ventaja">
                <h2>Busca fácil</h2>
                <p>Encuentra medicamentos por nombre comercial o por categoría.</p>
            </article>
            <article class="ventaja">
                <h2>Compra en línea</h2>
                <p>Arma tu carrito y confirma tu pedido desde cualquier dispositivo.</p>
            </article>
            <article class="ventaja">
                <h2>Entrega o retiro</h2>
                <p>Elige entrega a domicilio o retiro en sucursal.</p>
            </article>
        </section>

    </main>

    <?php include __DIR__ . "/include/footer.php"; ?>

</body>
</html>