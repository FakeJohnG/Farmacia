<?php
header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../Funciones/conexion.php";
session_start();

$metodo = $_SERVER["REQUEST_METHOD"];

// Verificar permisos para operaciones administrativas
if (in_array($metodo, ["POST", "PUT", "DELETE"], true)) {
    if (
        !isset($_SESSION["autenticado"]) ||
        $_SESSION["autenticado"] !== true ||
        !isset($_SESSION["rol"]) ||
        $_SESSION["rol"] !== "Admin"
    ) {
        http_response_code(403);
        echo json_encode([
            "mensaje" => "Acceso denegado. Se requiere una sesión de Administrador."
        ]);
        exit;
    }
}

try {
    if ($metodo === "GET") {
        // Consultar todas las categorías
        if (isset($_GET["categorias"])) {
            $sql = "SELECT * FROM categorias ORDER BY nombre";
            $resultado = mysqli_query($conexion, $sql);

            if (!$resultado) {
                throw new RuntimeException("Error al consultar categorías");
            }

            $categorias = [];
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $categorias[] = $fila;
            }

            echo json_encode($categorias);
            exit;
        }

        $id = $_GET["id"] ?? null;
        $busqueda = trim((string) ($_GET["buscar"] ?? ""));
        $categoria = trim((string) ($_GET["categoria"] ?? ""));

        if ($id !== null) {
            $idEntero = (int) $id;
            $sql = "SELECT * FROM medicamentos
                    WHERE id_medicamento = $idEntero
                    AND estado_activo = 1";

            $resultado = mysqli_query($conexion, $sql);
            $medicamento = $resultado ? mysqli_fetch_assoc($resultado) : null;

            echo json_encode($medicamento ?: [
                "mensaje" => "Medicamento no encontrado"
            ]);
            exit;
        }

        $sql = "SELECT m.*, c.nombre AS categoria
                FROM medicamentos m
                INNER JOIN categorias c
                ON m.id_categoria = c.id_categoria
                WHERE m.estado_activo = 1";

        if ($busqueda !== "") {
            $buscarEsc = mysqli_real_escape_string($conexion, $busqueda);
            $sql .= " AND (m.nombre_comercial LIKE '%$buscarEsc%'
                      OR m.principio_activo LIKE '%$buscarEsc%')";
        }

        if ($categoria !== "") {
            $ids = array_filter(array_map("intval", explode(",", $categoria)));
            if (!empty($ids)) {
                $sql .= " AND m.id_categoria IN (" . implode(",", $ids) . ")";
            }
        }

        $sql .= " ORDER BY m.nombre_comercial";

        $resultado = mysqli_query($conexion, $sql);
        $filas = [];
        if ($resultado) {
            while ($fila = mysqli_fetch_assoc($resultado)) {
                $filas[] = $fila;
            }
        }

        echo json_encode($filas);
    } elseif ($metodo === "POST") {
        $datos = json_decode(file_get_contents("php://input"), true);

        if (
            !is_array($datos) ||
            empty($datos["id_categoria"]) ||
            empty(trim($datos["nombre_comercial"] ?? "")) ||
            empty(trim($datos["principio_activo"] ?? "")) ||
            empty(trim($datos["concentracion"] ?? "")) ||
            empty(trim($datos["presentacion"] ?? "")) ||
            !isset($datos["precio"]) ||
            !isset($datos["stock"])
        ) {
            http_response_code(400);
            echo json_encode([
                "mensaje" => "Faltan datos obligatorios del medicamento."
            ]);
            exit;
        }

        $precio = $datos["precio"];
        $stock = $datos["stock"];

        if (
            !is_numeric($precio) ||
            $precio < 0 ||
            filter_var($stock, FILTER_VALIDATE_INT) === false ||
            $stock < 0
        ) {
            http_response_code(400);
            echo json_encode([
                "mensaje" => "El precio o el stock no son válidos."
            ]);
            exit;
        }

        $idCategoria = (int) $datos["id_categoria"];
        $resCat = mysqli_query($conexion, "SELECT id_categoria FROM categorias WHERE id_categoria = $idCategoria");
        if (!$resCat || mysqli_num_rows($resCat) === 0) {
            http_response_code(400);
            echo json_encode([
                "mensaje" => "La categoría indicada no existe."
            ]);
            exit;
        }

        $nombreComercial = mysqli_real_escape_string($conexion, trim($datos["nombre_comercial"]));
        $principioActivo = mysqli_real_escape_string($conexion, trim($datos["principio_activo"]));
        $concentracion = mysqli_real_escape_string($conexion, trim($datos["concentracion"]));
        $presentacion = mysqli_real_escape_string($conexion, trim($datos["presentacion"]));
        $precioNum = (float) $precio;
        $stockNum = (int) $stock;
        $imagenSql = !empty($datos["imagen_url"])
            ? "'" . mysqli_real_escape_string($conexion, trim($datos["imagen_url"])) . "'"
            : "NULL";

        $sql = "INSERT INTO medicamentos (
                    id_categoria,
                    nombre_comercial,
                    principio_activo,
                    concentracion,
                    presentacion,
                    precio,
                    stock,
                    imagen_url,
                    estado_activo
                ) VALUES (
                    $idCategoria,
                    '$nombreComercial',
                    '$principioActivo',
                    '$concentracion',
                    '$presentacion',
                    $precioNum,
                    $stockNum,
                    $imagenSql,
                    1
                )";

        if (!mysqli_query($conexion, $sql)) {
            throw new RuntimeException("Error al registrar medicamento");
        }

        http_response_code(201);
        echo json_encode([
            "mensaje" => "Medicamento registrado correctamente.",
            "id_medicamento" => mysqli_insert_id($conexion)
        ]);
    } elseif ($metodo === "PUT") {
        // Editar un medicamento: medicamentos.php?id=5 con los datos en JSON
        $id = (int) ($_GET["id"] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode([
                "mensaje" => "Falta el id del medicamento."
            ]);
            exit;
        }

        // Verificar que el medicamento exista y esté activo
        $resExiste = mysqli_query(
            $conexion,
            "SELECT id_medicamento FROM medicamentos
             WHERE id_medicamento = $id AND estado_activo = 1"
        );
        if (!$resExiste || mysqli_num_rows($resExiste) === 0) {
            http_response_code(404);
            echo json_encode([
                "mensaje" => "Medicamento no encontrado."
            ]);
            exit;
        }

        $datos = json_decode(file_get_contents("php://input"), true);

        if (
            !is_array($datos) ||
            empty($datos["id_categoria"]) ||
            empty(trim($datos["nombre_comercial"] ?? "")) ||
            empty(trim($datos["principio_activo"] ?? "")) ||
            empty(trim($datos["concentracion"] ?? "")) ||
            empty(trim($datos["presentacion"] ?? "")) ||
            !isset($datos["precio"]) ||
            !isset($datos["stock"])
        ) {
            http_response_code(400);
            echo json_encode([
                "mensaje" => "Faltan datos obligatorios del medicamento."
            ]);
            exit;
        }

        $precio = $datos["precio"];
        $stock = $datos["stock"];

        if (
            !is_numeric($precio) ||
            $precio < 0 ||
            filter_var($stock, FILTER_VALIDATE_INT) === false ||
            $stock < 0
        ) {
            http_response_code(400);
            echo json_encode([
                "mensaje" => "El precio o el stock no son válidos."
            ]);
            exit;
        }

        $idCategoria = (int) $datos["id_categoria"];
        $resCat = mysqli_query($conexion, "SELECT id_categoria FROM categorias WHERE id_categoria = $idCategoria");
        if (!$resCat || mysqli_num_rows($resCat) === 0) {
            http_response_code(400);
            echo json_encode([
                "mensaje" => "La categoría indicada no existe."
            ]);
            exit;
        }

        $nombreComercial = mysqli_real_escape_string($conexion, trim($datos["nombre_comercial"]));
        $principioActivo = mysqli_real_escape_string($conexion, trim($datos["principio_activo"]));
        $concentracion = mysqli_real_escape_string($conexion, trim($datos["concentracion"]));
        $presentacion = mysqli_real_escape_string($conexion, trim($datos["presentacion"]));
        $precioNum = (float) $precio;
        $stockNum = (int) $stock;
        $imagenSql = !empty($datos["imagen_url"])
            ? "'" . mysqli_real_escape_string($conexion, trim($datos["imagen_url"])) . "'"
            : "NULL";

        $sql = "UPDATE medicamentos SET
                    id_categoria     = $idCategoria,
                    nombre_comercial = '$nombreComercial',
                    principio_activo = '$principioActivo',
                    concentracion    = '$concentracion',
                    presentacion     = '$presentacion',
                    precio           = $precioNum,
                    stock            = $stockNum,
                    imagen_url       = $imagenSql
                WHERE id_medicamento = $id";

        if (!mysqli_query($conexion, $sql)) {
            throw new RuntimeException("Error al actualizar medicamento");
        }

        echo json_encode([
            "mensaje" => "Medicamento actualizado correctamente."
        ]);
    } elseif ($metodo === "DELETE") {
        // Eliminar (borrado lógico): medicamentos.php?id=5
        $id = (int) ($_GET["id"] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode([
                "mensaje" => "Falta el id del medicamento."
            ]);
            exit;
        }

        $resExiste = mysqli_query(
            $conexion,
            "SELECT id_medicamento FROM medicamentos
             WHERE id_medicamento = $id AND estado_activo = 1"
        );
        if (!$resExiste || mysqli_num_rows($resExiste) === 0) {
            http_response_code(404);
            echo json_encode([
                "mensaje" => "Medicamento no encontrado."
            ]);
            exit;
        }

        // No se borra la fila para no romper el historial de detalle_pedidos
        $sql = "UPDATE medicamentos
                SET estado_activo = 0
                WHERE id_medicamento = $id";

        if (!mysqli_query($conexion, $sql)) {
            throw new RuntimeException("Error al eliminar medicamento");
        }

        echo json_encode([
            "mensaje" => "Medicamento eliminado correctamente."
        ]);
    } else {
        http_response_code(405);
        echo json_encode([
            "mensaje" => "Método no permitido"
        ]);
    }
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode([
        "mensaje" => "Error al consultar los medicamentos"
    ]);
}
?>