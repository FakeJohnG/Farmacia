<?php
session_start();
require_once __DIR__ . "/conexion.php";

// Solo aceptar envíos del formulario
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../crear_cuenta.php");
    exit();
}

$nombre    = trim($_POST['nombre'] ?? "");
$apellido  = trim($_POST['apellido'] ?? "");
$correo    = strtolower(trim($_POST['correo'] ?? ""));
$telefono  = trim($_POST['telefono'] ?? "");
$direccion = trim($_POST['direccion'] ?? "");
$password  = $_POST['password'] ?? "";
$password2 = $_POST['password2'] ?? "";

// Validaciones en el servidor (el HTML solo ayuda, no protege)
if ($nombre === "" || $apellido === "" || $correo === "" || $password === "") {
    header("Location: ../crear_cuenta.php?error=1");
    exit();
}
if (!filter_var($correo, FILTER_VALIDATE_EMAIL)
    || mb_strlen($correo) > 120 || mb_strlen($nombre) > 60 || mb_strlen($apellido) > 60) {
    header("Location: ../crear_cuenta.php?error=2");
    exit();
}
if ($password !== $password2) {
    header("Location: ../crear_cuenta.php?error=3");
    exit();
}
if (strlen($password) < 8) {
    header("Location: ../crear_cuenta.php?error=4");
    exit();
}

// Hash de la contraseña
$hash = password_hash($password, PASSWORD_BCRYPT);

// Insertar (consulta preparada). El rol no se pasa: la tabla usa 'Usuario' por defecto
$sql  = "INSERT INTO usuarios (nombre, apellido, correo, password_hash)
         VALUES (?, ?, ?, ?)";
$stmt = mysqli_prepare($conexion, $sql);

if ($stmt === false) {
    header("Location: ../crear_cuenta.php?error=6");
    exit();
}

mysqli_stmt_bind_param($stmt, "ssss", $nombre, $apellido, $correo, $hash);

if (!mysqli_stmt_execute($stmt)) {
    // 1062 = valor duplicado en una columna UNIQUE (el correo)
    $codigo = (mysqli_stmt_errno($stmt) === 1062) ? 5 : 6;
    mysqli_stmt_close($stmt);
    header("Location: ../crear_cuenta.php?error=$codigo");
    exit();
}

$idNuevo = mysqli_insert_id($conexion);
mysqli_stmt_close($stmt);

// Iniciar sesión automáticamente (como dice el caso de uso "Registrarse")
session_regenerate_id(true);
$_SESSION['id_usuario']  = $idNuevo;
$_SESSION['nombre']      = $nombre;
$_SESSION['apellido']    = $apellido;
$_SESSION['correo']      = $correo;
$_SESSION['rol']         = 'Usuario';
$_SESSION['autenticado'] = true;

header("Location: ../catalogo.php");
exit();