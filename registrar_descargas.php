<?php
// Detectar automáticamente la sesión activa
$session_names = ['tutor_session', 'psicologa_session', 'Administrador(a)'];

foreach ($session_names as $session_name) {
    session_name($session_name);
    session_start();
    
    if (isset($_SESSION["email"]) && isset($_SESSION["cargo"])) {
        // Sesión encontrada, usar esta
        break;
    } else {
        session_write_close();
    }
}

include("Conexion.php");

// Verificar que hay una sesión activa
if (!isset($_SESSION["email"]) || !isset($_SESSION["cargo"])) {
    die("No hay sesión activa");
}

$roles_permitidos = ['Tutor', 'Psicologa', 'Subdirector'];
if (!in_array($_SESSION["cargo"], $roles_permitidos)) {
    die("Acceso no autorizado. Cargo: " . $_SESSION["cargo"]);
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("ID de estudiante no especificado");
}

$id_estudiante = intval($_GET['id']);
$usuario_descarga = $_SESSION['nombre']; // Usar el nombre de la sesión detectada
$tipo_archivo = "PDF";

// DEBUG: Verificar datos
error_log("DEBUG REGISTRAR_DESCARGA: Usuario: $usuario_descarga, Cargo: " . $_SESSION['cargo']);

// Obtener datos del estudiante
$sql_estudiante = "SELECT nombre_completo FROM ficha_estudiante2 WHERE id = ?";
$stmt = $conexion->prepare($sql_estudiante);
$stmt->bind_param("i", $id_estudiante);
$stmt->execute();
$result_estudiante = $stmt->get_result();

if ($result_estudiante->num_rows === 0) {
    die("Estudiante no encontrado con ID: $id_estudiante");
}

$estudiante = $result_estudiante->fetch_assoc();
$nombre_estudiante = $estudiante['nombre_completo'];

// Registrar la descarga con el usuario de la sesión ACTUAL
$sql_insert = "INSERT INTO descargas_fichas (id_estudiante, nombre_estudiante, usuario_descarga, tipo_archivo, fecha_descarga) 
               VALUES (?, ?, ?, ?, NOW())";
$stmt_insert = $conexion->prepare($sql_insert);
$stmt_insert->bind_param("isss", $id_estudiante, $nombre_estudiante, $usuario_descarga, $tipo_archivo);

if ($stmt_insert->execute()) {
    // DEBUG: Registro exitoso
    error_log("DEBUG: Descarga registrada para: $usuario_descarga - Estudiante: $nombre_estudiante");
    
    // Redirigir según el cargo
    switch($_SESSION["cargo"]) {
        case 'Tutor':
            header("Location: descarga_T.php?descarga=ok");
            break;
        case 'Psicologa':
            header("Location: descarga_P.php?descarga=ok");
            break;
        case 'Subdirector':
            header("Location: descarga_S.php?descarga=ok");
            break;
        default:
            header("Location: inicio.php");
    }
} else {
    // DEBUG: Error en el registro
    error_log("DEBUG: Error al registrar descarga: " . $stmt_insert->error);
    
    switch($_SESSION["cargo"]) {
        case 'Tutor':
            header("Location: descarga_T.php?descarga=error&msg=" . urlencode($stmt_insert->error));
            break;
        case 'Psicologa':
            header("Location: descarga_P.php?descarga=error&msg=" . urlencode($stmt_insert->error));
            break;
        case 'Subdirector':
            header("Location: descarga_S.php?descarga=error&msg=" . urlencode($stmt_insert->error));
            break;
        default:
            header("Location: inicio.php");
    }
}
exit();
?>