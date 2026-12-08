<?php
session_start();
require_once __DIR__ . "/conexion.php";

// Solo aceptar envíos del formulario
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit();
}

$correo   = strtolower(trim($_POST['correo'] ?? ""));
$password = $_POST['password'] ?? "";

if ($correo === "" || $password === "") {
    header("Location: ../index.php?error=2");
    exit();
}


// Buscar al usuario por correo (consulta preparada)
$sql  = "SELECT id_usuario, nombre, apellido, correo, password_hash, rol, telefono, direccion
         FROM usuarios
         WHERE correo = ?
         LIMIT 1";
$stmt = mysqli_prepare($conexion, $sql);

if ($stmt === false) {
    header("Location: ../index.php?error=6");
    exit();
}

mysqli_stmt_bind_param($stmt, "s", $correo);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);
$usuario   = mysqli_fetch_assoc($resultado);
mysqli_stmt_close($stmt);

// Verificar que exista y que la contraseña coincida con el hash
if ($usuario && password_verify($password, $usuario['password_hash'])) {

    session_regenerate_id(true);

    $_SESSION['id_usuario']  = $usuario['id_usuario'];
    $_SESSION['nombre']      = $usuario['nombre'];
    $_SESSION['apellido']    = $usuario['apellido'];
    $_SESSION['correo']      = $usuario['correo'];
    $_SESSION['rol']         = $usuario['rol'];
    $_SESSION['telefono']    = $usuario['telefono'];
    $_SESSION['direccion']   = $usuario['direccion'];
    $_SESSION['autenticado'] = true;

    if ($usuario['rol'] === 'Admin') {
        header("Location: ../admin/panel.php");
    } else {
        header("Location: ../catalogo.php");
    }
    exit();

} else {
    header("Location: ../index.php?error=1");
    exit();
}