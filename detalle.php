<?php
session_start();
$id = $_GET["id"] ?? null;

if (!defined('BASE_URL')) {
    define('BASE_URL', '/Projecto_final_web/Farmacia');
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle del medicamento | MediPTY</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assests/css/catalogo.css">
</head>
<body>

    <?php include "include/header.php"; ?>

    <main>
        <section id="detalle-medicamento">
            <p>Cargando información del medicamento...</p>
        </section>

        <a href="catalogo.php">Volver al catálogo</a>
    </main>

    <script>
        const idMedicamento = <?php echo json_encode($id); ?>;
    </script>

    <script src="<?= BASE_URL ?>/assests/js/detalle.js"></script>
    
    <?php include "include/footer.php"; ?>
</body>
</html>