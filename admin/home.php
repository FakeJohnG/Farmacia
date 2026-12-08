<?php
session_start();
if (!isset($_SESSION['autenticado']) || $_SESSION['autenticado'] !== true || $_SESSION['rol'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}
?>

<html>
    <head>
        <title>ADMIN-Home</title>
    </head>
    <body>
        <?php
        include "../include/header.php";
        ?>
        <p>Nothing to see here. Yet</p>
        <!-- Imagen solo esta ahi de placeholder al editar el archivo pls borrar. Juan -->
        <img src="../assests/admin_test.png" alt="Admin Test Image">
        <?php
        include "../include/footer.php";
        ?>