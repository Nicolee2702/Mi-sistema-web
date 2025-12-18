<?php
// Sesión específica para Administrador(a) - CORREGIDO
session_name('Administrador(a)');
session_start();

if (!isset($_SESSION["email"]) || $_SESSION["cargo"] !== 'Administrador(a)') {
    header("Location: login.php");
    exit();
}
require 'conexion.php';
$nombre = explode(" ", $_SESSION["nombre"])[0];
$apellido = explode(" ", $_SESSION["nombre"])[1] ?? "";
$email = $_SESSION["email"];
$cargo = $_SESSION["cargo"];
$gradoSeccion = $_SESSION["grado_seccion"] ?? "";
$celular = $_SESSION["celular"];
$seccion = isset($_GET['seccion']) ? $_GET['seccion'] : 'inicio';

// Contar usuarios pendientes de aprobación
$sql_usuarios_pendientes = "SELECT COUNT(*) as total FROM datos1 WHERE activo = 0 AND cargo != 'Administrador(a)'";
$result_usuarios_pendientes = $conexion->query($sql_usuarios_pendientes);
$total_usuarios_pendientes = $result_usuarios_pendientes->fetch_assoc()['total'];

// VERIFICAR SI EXISTEN LAS COLUMNAS NECESARIAS EN ficha_estudiante2
$check_columns = $conexion->query("SHOW COLUMNS FROM ficha_estudiante2 LIKE 'total_reportes'");
$has_alert_columns = $check_columns->num_rows > 0;

if (!$has_alert_columns) {
    // Si no existen las columnas, crearlas
    $conexion->query("ALTER TABLE ficha_estudiante2 
                     ADD COLUMN total_reportes INT DEFAULT 0,
                     ADD COLUMN estado_alerta VARCHAR(20) DEFAULT 'normal',
                     ADD COLUMN fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
}

// OBTENER ESTUDIANTES CON ALERTAS ACTIVAS PARA EL PANEL (estado_alerta != 'normal')
$alertas_query = $conexion->query("
    SELECT id, nombre_completo, grado, seccion, total_reportes, estado_alerta 
    FROM ficha_estudiante2 
    WHERE total_reportes >= 1 AND estado_alerta != 'normal'
    ORDER BY total_reportes DESC, estado_alerta DESC
    LIMIT 10
");

// OBTENER DATOS PARA FILTROS DE HISTORIAL (SOLO ESTUDIANTES CON REPORTES)
$estudiantes_filtro = $conexion->query("SELECT DISTINCT id, nombre_completo FROM ficha_estudiante2 WHERE total_reportes >= 1 ORDER BY nombre_completo");
$grados_filtro = $conexion->query("SELECT DISTINCT grado FROM ficha_estudiante2 WHERE total_reportes >= 1 ORDER BY grado");
$secciones_filtro = $conexion->query("SELECT DISTINCT seccion FROM ficha_estudiante2 WHERE total_reportes >= 1 ORDER BY seccion");

// ACTUALIZAR CONTADORES DE REPORTES DESDE LA TABLA reportes_tutores1
$update_counters = $conexion->query("
    UPDATE ficha_estudiante2 fe
    SET total_reportes = (
        SELECT COUNT(*) 
        FROM reportes_tutores1 rt 
        WHERE rt.nombre_estudiante = fe.nombre_completo 
        AND rt.grado_seccion_estudiante = CONCAT(fe.grado, fe.seccion)
    )
");

// Procesar activación/desactivación de usuarios
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion_usuario'])) {
    $usuario_id = $_POST['usuario_id'];
    $accion = $_POST['accion_usuario'];
    
    // Inicializar variables
    $activo = 0;
    $mensaje = "Acción completada";
    
    if ($accion == 'activar') {
        $activo = 1;
        $mensaje = " Usuario activado correctamente";
    } elseif ($accion == 'desactivar') {
        $activo = 0;
        $mensaje = "Usuario desactivado correctamente";
        
        // Obtener información del usuario para cerrar su sesión
        $sql_usuario = "SELECT email, cargo FROM datos1 WHERE id = ?";
        $stmt_usuario = $conexion->prepare($sql_usuario);
        $stmt_usuario->bind_param("i", $usuario_id);
        $stmt_usuario->execute();
        $result_usuario = $stmt_usuario->get_result();
        
        if ($usuario_data = $result_usuario->fetch_assoc()) {
            // Determinar qué sesión cerrar según el cargo
            $session_name = '';
            switch($usuario_data['cargo']) {
                case 'Tutor':
                    $session_name = 'tutor_session';
                    break;
                case 'Psicóloga':
                    $session_name = 'psicologa_session';
                    break;
                case 'Administrador(a)':
                    $session_name = 'Administrador(a)';
                    break;
            }
            
            if ($session_name) {
                // Guardar la sesión actual del administrador
                $current_session = $_SESSION;
                
                // Cerrar sesión actual temporalmente
                session_write_close();
                
                // Iniciar sesión del usuario a desactivar
                session_name($session_name);
                session_start();
                
                // Destruir la sesión del usuario desactivado
                session_destroy();
                
                // Limpiar cookie de sesión del usuario desactivado
                setcookie($session_name, '', time() - 3600, '/');
                
                // Volver a la sesión del administrador
                session_name('Administrador(a)');
                session_start();
                $_SESSION = $current_session;
            }
        }
        $stmt_usuario->close();
    }
    
    $stmt = $conexion->prepare("UPDATE datos1 SET activo = ? WHERE id = ?");
    $stmt->bind_param("ii", $activo, $usuario_id);
    
    if ($stmt->execute()) {
        $success_message = $mensaje;
        // Redirigir para evitar reenvío del formulario
        header("Location: inicio_subdirectora.php?seccion=gestion_usuarios&mensaje=" . urlencode($mensaje));
        exit();
    } else {
        $error_message = "Error al actualizar el usuario";
    }
    $stmt->close();
}

// Procesar aprobación/rechazo de solicitudes
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion_solicitud'])) {
    $usuario_id = $_POST['usuario_id'];
    $accion = $_POST['accion_solicitud'];
    
    // Inicializar variable mensaje
    $mensaje = "Acción completada";
    
    if ($accion == 'aceptar') {
        $activo = 1;
        $mensaje = " Solicitud aceptada correctamente";
        
        $stmt = $conexion->prepare("UPDATE datos1 SET activo = ? WHERE id = ?");
        $stmt->bind_param("ii", $activo, $usuario_id);
        
        if ($stmt->execute()) {
            $success_message = $mensaje;
            header("Location: inicio_subdirectora.php?seccion=gestion_usuarios&mensaje=" . urlencode($mensaje));
            exit();
        } else {
            $error_message = "Error al procesar la solicitud";
        }
        $stmt->close();
        
    } elseif ($accion == 'rechazar') {
        // Eliminar usuario rechazado
        $stmt = $conexion->prepare("DELETE FROM datos1 WHERE id = ?");
        $stmt->bind_param("i", $usuario_id);
        
        if ($stmt->execute()) {
            $success_message = "❌ Solicitud rechazada correctamente";
            header("Location: inicio_subdirectora.php?seccion=gestion_usuarios&mensaje=" . urlencode($success_message));
            exit();
        } else {
            $error_message = "Error al rechazar la solicitud";
        }
        $stmt->close();
    }
}

// MODIFICACIÓN IMPORTANTE: Cuando se marca como "solucionado", SOLO se cambia el estado_alerta
// Esto hace que el estudiante desaparezca de las alertas activas pero NO se elimina
// El estudiante sigue apareciendo en la lista pero sin alertas visuales
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['marcar_solucionado'])) {
    $estudiante_id = $_POST['estudiante_id'];
    
    // SOLO cambia el estado_alerta a 'normal' para que desaparezca de alertas
    // PERO mantiene los reportes (total_reportes) y el estudiante NO se elimina
    $stmt = $conexion->prepare("UPDATE ficha_estudiante2 SET estado_alerta = 'normal' WHERE id = ?");
    $stmt->bind_param("i", $estudiante_id);
    
    if ($stmt->execute()) {
        $success_message = " Caso marcado como solucionado. El estudiante desaparecerá de las alertas activas pero seguirá apareciendo en la lista de estudiantes.";
        header("Location: inicio_subdirectora.php?seccion=alertas_estudiantes&mensaje=" . urlencode($success_message));
        exit();
    } else {
        $error_message = "Error al marcar como solucionado";
    }
    $stmt->close();
}

// Mostrar mensaje desde URL
if (isset($_GET['mensaje'])) {
    $success_message = $_GET['mensaje'];
}

// Obtener usuarios pendientes (solicitudes nuevas - activo = 0)
$usuarios_pendientes = $conexion->query("SELECT id, nombre_completo, email, cargo, grado_seccion, celular, fecha_registro, activo FROM datos1 WHERE activo = 0 AND cargo != 'Administrador(a)' ORDER BY fecha_registro DESC");

// Obtener usuarios activos (activo = 1)
$usuarios_activos = $conexion->query("SELECT id, nombre_completo, email, cargo, grado_seccion, celular, fecha_registro, activo FROM datos1 WHERE activo = 1 AND cargo != 'Administrador(a)' ORDER BY cargo, fecha_registro");

// Obtener usuarios inactivos (usuarios que fueron activados y luego desactivados)
$usuarios_inactivos = $conexion->query("SELECT id, nombre_completo, email, cargo, grado_seccion, celular, fecha_registro, activo FROM datos1 WHERE activo = 0 AND cargo != 'Administrador(a)' AND fecha_registro < DATE_SUB(NOW(), INTERVAL 1 HOUR) ORDER BY fecha_registro DESC");

// OBTENER HISTORIAL DE ESTUDIANTES CON FILTROS (SOLO ESTUDIANTES CON 1 O MÁS REPORTES)
$filtro_estudiante = isset($_GET['filtro_estudiante']) ? $_GET['filtro_estudiante'] : '';
$filtro_grado = isset($_GET['filtro_grado']) ? $_GET['filtro_grado'] : '';
$filtro_seccion = isset($_GET['filtro_seccion']) ? $_GET['filtro_seccion'] : '';
$filtro_alerta = isset($_GET['filtro_alerta']) ? $_GET['filtro_alerta'] : '';
$filtro_estado = isset($_GET['filtro_estado']) ? $_GET['filtro_estado'] : '';

// Construir consulta para historial - TODOS LOS ESTUDIANTES CON REPORTES
$sql_historial = "SELECT id, nombre_completo, grado, seccion, total_reportes, estado_alerta, fecha_actualizacion 
                  FROM ficha_estudiante2 
                  WHERE total_reportes >= 1";
$params = [];
$types = "";

if (!empty($filtro_estudiante)) {
    $sql_historial .= " AND id = ?";
    $params[] = $filtro_estudiante;
    $types .= "i";
}

if (!empty($filtro_grado)) {
    $sql_historial .= " AND grado = ?";
    $params[] = $filtro_grado;
    $types .= "s";
}

if (!empty($filtro_seccion)) {
    $sql_historial .= " AND seccion = ?";
    $params[] = $filtro_seccion;
    $types .= "s";
}

if (!empty($filtro_alerta)) {
    switch($filtro_alerta) {
        case 'muy-alto':
            $sql_historial .= " AND total_reportes >= 5";
            break;
        case 'alto':
            $sql_historial .= " AND total_reportes BETWEEN 3 AND 4";
            break;
        case 'medio':
            $sql_historial .= " AND total_reportes = 2";
            break;
        case 'bajo':
            $sql_historial .= " AND total_reportes = 1";
            break;
    }
}

// En historial, mostrar todos los estados (activos y solucionados)
if (!empty($filtro_estado)) {
    if ($filtro_estado == 'solucionado') {
        $sql_historial .= " AND estado_alerta = 'normal'";
    } elseif ($filtro_estado == 'activo') {
        $sql_historial .= " AND estado_alerta != 'normal'";
    }
}

$sql_historial .= " ORDER BY total_reportes DESC, nombre_completo ASC";

if (!empty($params)) {
    $stmt_historial = $conexion->prepare($sql_historial);
    $stmt_historial->bind_param($types, ...$params);
    $stmt_historial->execute();
    $historial_result = $stmt_historial->get_result();
} else {
    $historial_result = $conexion->query($sql_historial);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= ucfirst($seccion) ?> - Panel Administrador(a)</title>
<link rel="icon" type="image/png" href="logo1.png">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
/* TODOS LOS ESTILOS CSS ANTERIORES PERMANECEN IGUALES */
* {margin:0;padding:0;box-sizing:border-box;}
body {font-family:'Poppins',sans-serif;background:#f8f9fa;color:#333;min-height:100vh;overflow-x:hidden;}
.container {display:flex;min-height:100vh;}

/* SIDEBAR CON SCROLL DISCRETO */
.sidebar {
    width: 250px;
    background:#0b1d3a;
    color:white;
    display:flex;
    flex-direction:column;
    padding:20px 0;
    transition: all 0.3s ease;
    position: fixed;
    left: 0;
    top: 0;
    bottom: 0;
    z-index: 1000;
    overflow-y: auto;
    overflow-x: hidden;
    height: 100vh;
}

/* SCROLL DISCRETO Y SEMI-TRANSPARENTE */
.sidebar::-webkit-scrollbar {
    width: 5px;
    background: transparent;
}

.sidebar::-webkit-scrollbar-track {
    background: transparent;
}

.sidebar::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.2);
    border-radius: 3px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background: rgba(255, 255, 255, 0.3);
}

/* Para Firefox */
.sidebar {
    scrollbar-width: thin;
    scrollbar-color: rgba(255, 255, 255, 0.2) transparent;
}

.sidebar:hover {
    width: 250px;
}

.sidebar:not(:hover) {
    width: 80px;
}

.sidebar:not(:hover) .logo-container .user-info,
.sidebar:not(:hover) .menu a span,
.sidebar:not(:hover) .logout a span {
    opacity: 0;
    visibility: hidden;
    transition: all 0.2s ease;
}

.sidebar:not(:hover) .logo-container {
    padding: 15px 5px;
}

.sidebar:not(:hover) .menu a {
    justify-content: center;
    padding: 12px 10px;
}

.sidebar:not(:hover) .logout a {
    justify-content: center;
}

.sidebar .logo-container {
    display:flex;
    flex-direction:column;
    align-items:center;
    padding:25px 15px;
    margin-bottom:25px;
    transition: all 0.3s ease;
    border-bottom: 2px solid rgba(255,255,255,0.1);
    flex-shrink: 0;
}

.sidebar .logo-container img {
    height: 80px;
    width: auto;
    margin-bottom: 15px;
    transition: all 0.3s ease;
}

.sidebar:not(:hover) .logo-container img {
    height: 50px;
    margin-bottom: 5px;
}

.user-info {
    text-align:center;
    color:white;
    margin-bottom:25px;
    padding:0 15px;
    transition: all 0.3s ease;
    flex-shrink: 0;
}

.user-cargo {
    font-weight:600;
    font-size:1.1em;
    margin-bottom:8px;
}

.user-nombre {
    font-size:1em;
    opacity:0.9;
}

/* MENÚ CON SCROLL PROPIO */
.menu {
    display:flex;
    flex-direction:column;
    flex: 1;
    min-height: 0;
    overflow-y: auto;
}

.menu a {
    text-decoration:none;
    color:white;
    padding:15px 20px;
    font-size:1em;
    font-weight:500;
    margin:6px 12px;
    display:flex;
    align-items:center;
    gap:12px;
    transition:all 0.3s;
    border-radius:8px;
    position: relative;
    flex-shrink: 0;
}

.menu a:hover,.menu a.activo {
    background-color:#a30000;
    transform: translateX(5px);
}

.menu a span {
    transition: all 0.3s ease;
}

/* LOGOUT FIJO AL FINAL */
.logout{
    margin-top: auto;
    padding:20px;
    border-top:2px solid rgba(255,255,255,0.1);
    flex-shrink: 0;
    position: sticky;
    bottom: 0;
    background: #0b1d3a;
    z-index: 2;
}

.logout a{
    color:#e0e6ed;
    text-decoration:none;
    display:flex;
    align-items:center;
    gap:12px;
    padding:10px;
    transition: all 0.3s;
}

.logout a:hover{
    color:#a30000;
    transform: translateX(5px);
}

.main-content {
    flex:1;
    padding:25px;
    display:flex;
    flex-direction:column;
    align-items:center;
    background:#fff;
    transition: all 0.3s ease;
    margin-left: 250px;
    width: calc(100% - 250px);
    min-height: 100vh;
}

.sidebar:not(:hover) + .main-content {
    margin-left: 80px;
    width: calc(100% - 80px);
}

header {
    width:95%;
    max-width:1300px;
    height:70px;
    background: linear-gradient(135deg, #a30000, #c40000);
    color:white;
    display:flex;
    align-items:center;
    padding:0 25px;
    border-radius:10px;
    margin-bottom:25px;
    box-shadow: 0 4px 12px rgba(163, 0, 0, 0.2);
    position: relative;
}

header h1 {
    font-size:1.5em;
    font-weight:600;
    letter-spacing: 0.5px;
}

.cards {
    display:flex;
    flex-wrap:wrap;
    justify-content:center;
    gap:30px;
    margin-top: 20px;
}

.card {
    background:white;
    width:280px;
    min-height:220px;
    border-radius:12px;
    box-shadow:0 6px 15px rgba(0,0,0,0.1);
    text-align:center;
    padding:30px 25px;
    border:2px solid #f0f0f0;
    cursor:pointer;
    transition:all 0.4s;
    position: relative;
    overflow: hidden;
}

.card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: #a30000;
}

.card:hover {
    transform:translateY(-8px);
    box-shadow:0 12px 25px rgba(0,0,0,0.15);
    border-color: #a30000;
}

.card img {
    width:85px;
    height:85px;
    margin-bottom:20px;
    transition: transform 0.3s;
}

.card:hover img {
    transform: scale(1.1);
}

.card h3 {
    font-size:1.4em;
    color:#a30000;
    margin-bottom:12px;
    font-weight:600;
}

.card p {
    font-size:1em;
    line-height:1.5;
    color:#666;
}

.perfil-card {
    background:white;
    padding:35px;
    border-radius:15px;
    box-shadow:0 8px 25px rgba(0,0,0,0.1);
    width:75%;
    max-width:550px;
    margin:35px auto;
    border:2px solid #f0f0f0;
    position: relative;
}

.perfil-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background-color: #a30000;
}

.perfil-card h2 {
    color:#a30000;
    margin-bottom:25px;
    font-size:1.6em;
    text-align:center;
    font-weight:600;
}

.perfil-card p {
    font-size:1.1em;
    margin:15px 0;
    border-bottom:2px solid #f8f8f8;
    display:flex;
    justify-content:space-between;
    padding-bottom:12px;
    align-items: center;
}

.perfil-card p strong {
    color:#0b1d3a;
    font-weight:600;
}

.perfil-card p span {
    color:#555;
    font-weight:500;
}

.notificaciones{
    width:90%;
    max-width:1100px;
    background:white;
    padding:35px;
    border-radius:16px;
    box-shadow:0 8px 25px rgba(0,0,0,0.1);
    border:2px solid #e9ecef;
    position: relative;
}

.notificaciones::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background-color: #a30000;
}

.notificaciones h2{
    color:#a30000;
    margin-bottom:25px;
    text-align:center;
    font-size:1.6em;
    font-weight:600;
}

.solicitud-card{
    border:2px solid #e9ecef;
    padding:20px;
    margin:15px 0;
    border-radius:12px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    transition:0.3s;
    background:#f8f9fa;
    font-family:'Poppins',sans-serif;
}

.solicitud-card:hover{
    box-shadow:0 6px 15px rgba(0,0,0,0.1);
    transform: translateY(-2px);
}

.solicitud-info{
    flex:1;
}

.solicitud-info p{
    margin:8px 0;
}

.solicitud-nombre{
    font-weight:600;
    font-size:1.2em;
    color:#333;
    font-family:'Poppins',sans-serif;
}

.solicitud-detalles{
    color:#666;
    font-size:1em;
    font-family:'Poppins',sans-serif;
}

.solicitud-botones button{
    margin-left:12px;
    padding:10px 20px;
    border:none;
    border-radius:8px;
    color:white;
    cursor:pointer;
    font-weight:500;
    font-family:'Poppins',sans-serif;
    transition:0.3s;
}

.solicitud-botones button:hover{
    transform: translateY(-2px);
}

button.aceptar{
    background:#28a745;
}

button.aceptar:hover{
    background:#218838;
    box-shadow:0 4px 8px rgba(40, 167, 69, 0.3);
}

button.rechazar{
    background:#dc3545;
}

button.rechazar:hover{
    background:#c82333;
    box-shadow:0 4px 8px rgba(220, 53, 69, 0.3);
}

.notificacion-badge{
    background:#dc3545;
    color:white;
    border-radius:50%;
    width:22px;
    height:22px;
    font-size:0.8em;
    display:flex;
    align-items:center;
    justify-content:center;
    margin-left:10px;
    font-weight:600;
}

.alerta-notificacion{
    background:#dc3545;
    color:white;
    padding:10px 20px;
    border-radius:20px;
    font-size:0.95em;
    margin-left:auto;
    animation: parpadeo 2s infinite;
    font-weight:500;
    font-family:'Poppins',sans-serif;
}

.usuario-card{
    border:2px solid #e9ecef;
    padding:20px;
    margin:15px 0;
    border-radius:12px;
    background:#f8f9fa;
    transition:0.3s;
    font-family:'Poppins',sans-serif;
}

.usuario-card:hover{
    box-shadow:0 6px 15px rgba(0,0,0,0.1);
    transform: translateY(-2px);
}

.usuario-info{
    margin-bottom:15px;
}

.usuario-nombre{
    font-weight:600;
    font-size:1.2em;
    color:#333;
    font-family:'Poppins',sans-serif;
}

.usuario-detalles{
    color:#666;
    font-size:1em;
    margin:8px 0;
    font-family:'Poppins',sans-serif;
}

.usuario-estado{
    padding:6px 15px;
    border-radius:20px;
    font-size:0.85em;
    font-weight:500;
    font-family:'Poppins',sans-serif;
}

.estado-activo{
    background:#d4edda;
    color:#155724;
}

.estado-inactivo{
    background:#f8d7da;
    color:#721c24;
}

.estado-pendiente{
    background:#fff3cd;
    color:#856404;
}

.usuario-botones{
    margin-top:15px;
}

.btn-activar{
    background:#28a745;
    color:white;
    padding:10px 20px;
    border:none;
    border-radius:8px;
    cursor:pointer;
    margin-right:10px;
    transition:all 0.3s;
    font-family:'Poppins',sans-serif;
    font-weight:500;
}

.btn-activar:hover{
    background:#218838;
    transform:translateY(-2px);
    box-shadow:0 4px 8px rgba(40, 167, 69, 0.3);
}

.btn-desactivar{
    background:#dc3545;
    color:white;
    padding:10px 20px;
    border:none;
    border-radius:8px;
    cursor:pointer;
    transition:all 0.3s;
    font-family:'Poppins',sans-serif;
    font-weight:500;
}

.btn-desactivar:hover{
    background:#c82333;
    transform:translateY(-2px);
    box-shadow:0 4px 8px rgba(220, 53, 69, 0.3);
}

.btn-aceptar{
    background:#28a745;
    color:white;
    padding:10px 20px;
    border:none;
    border-radius:8px;
    cursor:pointer;
    margin-right:10px;
    transition:all 0.3s;
    font-family:'Poppins',sans-serif;
    font-weight:500;
}

.btn-aceptar:hover{
    background:#218838;
    transform:translateY(-2px);
    box-shadow:0 4px 8px rgba(40, 167, 69, 0.3);
}

.btn-rechazar{
    background:#dc3545;
    color:white;
    padding:10px 20px;
    border:none;
    border-radius:8px;
    cursor:pointer;
    transition:all 0.3s;
    font-family:'Poppins',sans-serif;
    font-weight:500;
}

.btn-rechazar:hover{
    background:#c82333;
    transform:translateY(-2px);
    box-shadow:0 4px 8px rgba(220, 53, 69, 0.3);
}

.auto-submit{
    background:#ff6b35;
    color:white;
    padding:10px 20px;
    border:none;
    border-radius:8px;
    cursor:pointer;
    transition:all 0.3s;
    font-family:'Poppins',sans-serif;
    font-weight:500;
}

.auto-submit:hover{
    background:#e55a2b;
    transform:translateY(-2px);
    box-shadow:0 4px 8px rgba(255, 107, 53, 0.3);
}

.seccion-titulo{
    color:#a30000;
    margin:25px 0 20px 0;
    font-size:1.4em;
    border-bottom:2px solid #a30000;
    padding-bottom:10px;
    font-weight:600;
    font-family:'Poppins',sans-serif;
}

.alertas-container {
    width: 95%;
    max-width: 1200px;
    margin-bottom: 30px;
}

.alerta-item {
    background: #fff;
    border: 2px solid #ddd;
    border-radius: 8px;
    padding: 18px;
    margin-bottom: 12px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: all 0.3s ease;
    font-family:'Poppins',sans-serif;
}

.alerta-item.muy-alto {
    border-color: #dc3545;
    background: linear-gradient(135deg, #ffe6e6 0%, #ffcccc 100%);
    animation: alertaCritica 2s infinite;
}

.alerta-item.alto {
    border-color: #fd7e14;
    background: linear-gradient(135deg, #ffe8d6 0%, #ffd8b3 100%);
}

.alerta-item.medio {
    border-color: #ffc107;
    background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
}

.alerta-item.bajo {
    border-color: #20c997;
    background: linear-gradient(135deg, #d1f2eb 0%, #a8e6cf 100%);
}

.alerta-info {
    flex: 1;
}

.alerta-nombre {
    font-weight: 600;
    font-size: 1.2em;
    margin-bottom: 8px;
    font-family:'Poppins',sans-serif;
}

.alerta-detalles {
    color: #666;
    font-size: 1em;
    font-family:'Poppins',sans-serif;
}

.alerta-badge {
    padding: 6px 15px;
    border-radius: 15px;
    font-size: 0.85em;
    font-weight: 600;
    margin-right: 15px;
    font-family:'Poppins',sans-serif;
}

.badge-muy-alto {
    background: #dc3545;
    color: white;
    box-shadow: 0 2px 4px rgba(220, 53, 69, 0.3);
}

.badge-alto {
    background: #fd7e14;
    color: white;
    box-shadow: 0 2px 4px rgba(253, 126, 20, 0.3);
}

.badge-medio {
    background: #ffc107;
    color: #000;
    box-shadow: 0 2px 4px rgba(255, 193, 7, 0.3);
}

.badge-bajo {
    background: #20c997;
    color: white;
    box-shadow: 0 2px 4px rgba(32, 201, 151, 0.3);
}

.reporte-badge {
    padding: 4px 10px;
    border-radius: 10px;
    font-size: 0.8em;
    font-weight: 600;
    margin-left: 12px;
    font-family:'Poppins',sans-serif;
}

.badge-rojo {
    background: #dc3545;
    color: white;
}

.badge-naranja {
    background: #fd7e14;
    color: white;
}

.badge-amarillo {
    background: #ffc107;
    color: #000;
}

.badge-verde {
    background: #28a745;
    color: white;
}

.btn-solucionado {
    background: #28a745;
    color: white;
    padding: 12px 24px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 1em;
    transition: 0.3s;
    font-weight: 500;
    font-family:'Poppins',sans-serif;
}

.btn-solucionado:hover {
    background: #218838;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(40, 167, 69, 0.3);
}

.sin-alertas {
    text-align: center;
    color: #666;
    padding: 50px;
    background: #f8f9fa;
    border-radius: 12px;
    font-style: italic;
    font-size: 1.1em;
    font-family:'Poppins',sans-serif;
}

.leyenda-alertas {
    background: #f8f9fa;
    border: 2px solid #dee2e6;
    border-radius: 8px;
    padding: 20px;
    margin-bottom: 25px;
    font-family:'Poppins',sans-serif;
}

.leyenda-horizontal {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
}

.leyenda-item-horizontal {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 0.9em;
    flex: 1;
    min-width: 200px;
    font-family:'Poppins',sans-serif;
}

.leyenda-color {
    width: 25px;
    height: 25px;
    border-radius: 4px;
    border: 2px solid #ddd;
}

.color-muy-alto { background: #ffe6e6; border-color: #dc3545; }
.color-alto { background: #ffe8d6; border-color: #fd7e14; }
.color-medio { background: #fff3cd; border-color: #ffc107; }
.color-bajo { background: #d1f2eb; border-color: #20c997; }

.filtros-container {
    background: #f8f9fa;
    border: 2px solid #dee2e6;
    border-radius: 8px;
    padding: 25px;
    margin-bottom: 25px;
    width: 95%;
    max-width: 1200px;
}

.filtros-form {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    align-items: end;
}

.filtro-group {
    display: flex;
    flex-direction: column;
}

.filtro-group label {
    font-weight: 600;
    margin-bottom: 8px;
    color: #333;
    font-family:'Poppins',sans-serif;
}

.filtro-group select,
.filtro-group input {
    padding: 10px 12px;
    border: 2px solid #ddd;
    border-radius: 6px;
    font-family:'Poppins',sans-serif;
    font-size: 1em;
    transition: all 0.3s;
}

.filtro-group select:focus,
.filtro-group input:focus {
    border-color: #a30000;
    outline: none;
    box-shadow: 0 0 0 3px rgba(163, 0, 0, 0.1);
}

.btn-filtrar {
    background: #a30000;
    color: white;
    padding: 12px 24px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 1em;
    font-weight: 600;
    transition: all 0.3s;
    font-family:'Poppins',sans-serif;
}

.btn-filtrar:hover {
    background: #8a0000;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(163, 0, 0, 0.3);
}

.btn-limpiar {
    background: #6c757d;
    color: white;
    padding: 12px 24px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 1em;
    font-weight: 600;
    transition: all 0.3s;
    font-family:'Poppins',sans-serif;
    text-decoration: none;
    display: inline-block;
    text-align: center;
}

.btn-limpiar:hover {
    background: #5a6268;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(108, 117, 125, 0.3);
}

.historial-container {
    width: 95%;
    max-width: 1200px;
    margin-bottom: 30px;
    max-height: 70vh;
    overflow-y: auto;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    padding: 20px;
    background: white;
}

.historial-table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.historial-table th {
    background: #a30000;
    color: white;
    padding: 15px;
    text-align: left;
    font-weight: 600;
    font-family:'Poppins',sans-serif;
    position: sticky;
    top: 0;
    z-index: 10;
}

.historial-table td {
    padding: 12px 15px;
    border-bottom: 1px solid #eee;
    font-family:'Poppins',sans-serif;
}

.historial-table tr:hover {
    background: #f8f9fa;
}

.historial-table tr:last-child td {
    border-bottom: none;
}

.estado-normal {
    background: #d4edda;
    color: #155724;
    padding: 6px 12px;
    border-radius: 15px;
    font-size: 0.85em;
    font-weight: 500;
    font-family:'Poppins',sans-serif;
}

.estado-alerta {
    background: #fff3cd;
    color: #856404;
    padding: 6px 12px;
    border-radius: 15px;
    font-size: 0.85em;
    font-weight: 500;
    font-family:'Poppins',sans-serif;
}

.estado-solucionado {
    background: #d1ecf1;
    color: #0c5460;
    padding: 6px 12px;
    border-radius: 15px;
    font-size: 0.85em;
    font-weight: 500;
    font-family:'Poppins',sans-serif;
}

.sin-resultados {
    text-align: center;
    color: #666;
    padding: 50px;
    background: #f8f9fa;
    border-radius: 12px;
    font-style: italic;
    font-size: 1.1em;
    font-family:'Poppins',sans-serif;
}

.sin-solicitudes {
    text-align: center;
    color: #666;
    padding: 50px;
    background: #f8f9fa;
    border-radius: 12px;
    font-style: italic;
    font-size: 1.1em;
    font-family:'Poppins',sans-serif;
}

@keyframes alertaCritica {
    0% { box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3); }
    50% { box-shadow: 0 4px 20px rgba(220, 53, 69, 0.6); }
    100% { box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3); }
}

@keyframes parpadeo{
    0%{opacity:1;}
    50%{opacity:0.7;}
    100%{opacity:1;}
}

@keyframes logoResize {
    from { transform: scale(1); }
    to { transform: scale(0.85); }
}

.sidebar:not(:hover) .logo-container img {
    animation: logoResize 0.3s ease forwards;
}

.sidebar:hover .logo-container img {
    animation: none;
    transform: scale(1);
}

@media(max-width:768px){
    .container{
        flex-direction:column;
    }
    .sidebar{
        width:100%;
        height:auto;
        min-height: auto;
        position: relative;
        overflow-y: visible;
    }
    .sidebar:not(:hover) {
        width: 100%;
    }
    .sidebar:not(:hover) .logo-container .user-info,
    .sidebar:not(:hover) .menu a span,
    .sidebar:not(:hover) .logout a span {
        opacity: 1;
        visibility: visible;
    }
    .sidebar:not(:hover) .logo-container img {
        height: 80px;
        margin-bottom: 15px;
    }
    .sidebar:not(:hover) .menu a {
        justify-content: flex-start;
    }
    .sidebar:not(:hover) .logout a {
        justify-content: flex-start;
    }
    .main-content{
        padding:20px;
        margin-left: 0;
        width: 100%;
    }
    .sidebar:not(:hover) + .main-content {
        margin-left: 0;
        width: 100%;
    }
    .perfil-card,
    .notificaciones {
        width:95%;
        padding:25px;
    }
    header{
        width:95%;
        height:65px;
    }
    .cards {
        gap:20px;
    }
    .card {
        width:100%;
        max-width:300px;
        min-height:200px;
    }
    .alerta-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }
    .alerta-botones {
        align-self: flex-end;
    }
    .solicitud-card, .usuario-card {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }
    .solicitud-botones, .usuario-botones {
        align-self: flex-end;
    }
    .leyenda-horizontal {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }
    .leyenda-item-horizontal {
        min-width: 100%;
    }
    .filtros-form {
        grid-template-columns: 1fr;
    }
    .historial-table {
        display: block;
        overflow-x: auto;
    }
    .historial-container {
        max-height: none;
        overflow-y: visible;
    }
}

@media(max-width:480px){
    .sidebar .logo-container img {
        height:65px;
    }
    .sidebar:not(:hover) .logo-container img {
        height: 65px;
    }
    .card {
        min-height:180px;
        padding:25px 20px;
    }
    .card img {
        width:70px;
        height:70px;
    }
    header h1 {
        font-size:1.3em;
    }
    .perfil-card,
    .notificaciones {
        padding:20px;
    }
    .perfil-card p {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
}
</style>
</head>
<body>
<div class="container">
    <!-- Sidebar con scroll discreto -->
    <div class="sidebar">
        <div class="logo-container">
            <img src="logo1.png" alt="Logo">
            <div class="user-info">
                <div class="user-cargo">Administrador(a)</div>
                <div class="user-nombre"><?= htmlspecialchars($nombre . ' ' . $apellido) ?></div>
            </div>
        </div>
        
        <div class="menu">
            <a href="inicio_subdirectora.php?seccion=inicio" class="<?= $seccion=='inicio'?'activo':'' ?>">
                <span>Inicio</span>
            </a>
            <a href="inicio_subdirectora.php?seccion=perfil" class="<?= $seccion=='perfil'?'activo':'' ?>">
                <span>Perfil</span>
            </a>
            <a href="inicio_subdirectora.php?seccion=alertas_estudiantes" class="<?= $seccion=='alertas_estudiantes'?'activo':'' ?>">
                <span>Alertas Estudiantes</span>
                <?php if($alertas_query && $alertas_query->num_rows > 0): ?>
                    <span class="notificacion-badge"><?= $alertas_query->num_rows ?></span>
                <?php endif; ?>
            </a>
            <a href="inicio_subdirectora.php?seccion=historial_estudiantes" class="<?= $seccion=='historial_estudiantes'?'activo':'' ?>">
                <span>Historial Estudiantes</span>
            </a>
            <a href="inicio_subdirectora.php?seccion=gestion_usuarios" class="<?= $seccion=='gestion_usuarios'?'activo':'' ?>">
                <span>Gestión Usuarios</span>
                <?php if($total_usuarios_pendientes > 0): ?>
                    <span class="notificacion-badge"><?= $total_usuarios_pendientes ?></span>
                <?php endif; ?>
            </a>
        </div>
        
        <div class="logout">
            <a href="mensaje_cierre.php">
                <span>Cerrar sesión</span>
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <header>
            <h1><?= ucfirst($seccion) ?></h1>
            <?php if($seccion == 'inicio' && $total_usuarios_pendientes > 0): ?>
                <div class="alerta-notificacion">
                    ⚠️ Tienes <?= $total_usuarios_pendientes ?> solicitud(es) pendiente(s) de aprobación
                </div>
            <?php endif; ?>
        </header>

        <!-- Mensajes de éxito/error -->
        <?php if(isset($success_message)): ?>
            <div style="background:#d4edda; color:#155724; padding:15px; border-radius:8px; margin-bottom:25px; width:90%; max-width:900px; text-align:center; font-family:'Poppins',sans-serif; font-weight:500;">
                <?= $success_message ?>
            </div>
        <?php endif; ?>

        <?php if(isset($error_message)): ?>
            <div style="background:#f8d7da; color:#721c24; padding:15px; border-radius:8px; margin-bottom:25px; width:90%; max-width:900px; text-align:center; font-family:'Poppins',sans-serif; font-weight:500;">
                <?= $error_message ?>
            </div>
        <?php endif; ?>

        <?php if($seccion=='inicio'): ?>
        <div class="cards">
            <!-- MODIFICACIÓN: Añadido type="button" y onclick para redirigir directamente -->
            <div class="card" onclick="window.location.href='estudiantes_S.php'">
                <img src="estudiantespng.png" alt="Estudiantes">
                <h3>Estudiantes</h3>
                <p>Visualiza el registro general de los estudiantes.</p>
            </div>
            <div class="card" onclick="window.location.href='descarga_S.php'">
                <img src="descarga.png" alt="Descargas">
                <h3>Descargas</h3>
                <p>Accede a documentos y archivos compartidos.</p>
            </div>
            <div class="card" onclick="window.location.href='reportes_S.php'">
                <img src="reporte.png" alt="Reportes">
                <h3>Reportes</h3>
                <p>Visualiza reportes estadísticos.</p>
            </div>
        </div>

        <?php elseif($seccion=='perfil'): ?>
        <div class="perfil-card">
            <h2>Información Personal</h2>
            <p><strong>Nombre:</strong> <span><?= htmlspecialchars($_SESSION["nombre"]) ?></span></p>
            <p><strong>Cargo:</strong> <span><?= htmlspecialchars($cargo) ?></span></p>
            <p><strong>Correo:</strong> <span><?= htmlspecialchars($email) ?></span></p>
            <p><strong>Celular:</strong> <span><?= htmlspecialchars($celular) ?></span></p>
            <p><strong>Grado/Sección:</strong> <span><?= htmlspecialchars($gradoSeccion) ?></span></p>
        </div>

        <?php elseif($seccion=='alertas_estudiantes'): ?>
        <!-- PANEL DE ALERTAS DE ESTUDIANTES MEJORADO -->
        <div class="alertas-container">
            <h2 style="color: #a30000; margin-bottom: 25px; text-align: center;">Alertas de Estudiantes</h2>
            
            <!-- LEYENDA HORIZONTAL -->
            <div class="leyenda-alertas">
                <h4 style="color: #a30000; margin-bottom: 15px; text-align: center;">Colores de reportes:</h4>
                <div class="leyenda-horizontal">
                    <div class="leyenda-item-horizontal">
                        <div class="leyenda-color color-muy-alto"></div>
                        <span><strong>5+ reportes:</strong> Muy alto (Rojo)</span>
                    </div>
                    <div class="leyenda-item-horizontal">
                        <div class="leyenda-color color-alto"></div>
                        <span><strong>3-4 reportes:</strong> Alto (Naranja)</span>
                    </div>
                    <div class="leyenda-item-horizontal">
                        <div class="leyenda-color color-medio"></div>
                        <span><strong>2 reportes:</strong> Medio (Amarillo)</span>
                    </div>
                    <div class="leyenda-item-horizontal">
                        <div class="leyenda-color color-bajo"></div>
                        <span><strong>1 reporte:</strong> Bajo (Verde)</span>
                    </div>
                </div>
            </div>
            
            <?php if($alertas_query && $alertas_query->num_rows > 0): ?>
                <?php while($alerta = $alertas_query->fetch_assoc()): 
                    // Determinar nivel de alerta basado en el número de reportes
                    $nivel_alerta = '';
                    $badge_class = '';
                    $badge_text = '';
                    $color_badge = '';
                    
                    if ($alerta['total_reportes'] >= 5) {
                        $nivel_alerta = 'muy-alto';
                        $badge_class = 'badge-muy-alto';
                        $badge_text = '🔴 MUY ALTO';
                        $color_badge = 'badge-rojo';
                    } elseif ($alerta['total_reportes'] >= 3) {
                        $nivel_alerta = 'alto';
                        $badge_class = 'badge-alto';
                        $badge_text = '🟠 ALTO';
                        $color_badge = 'badge-naranja';
                    } elseif ($alerta['total_reportes'] == 2) {
                        $nivel_alerta = 'medio';
                        $badge_class = 'badge-medio';
                        $badge_text = '🟡 MEDIO';
                        $color_badge = 'badge-amarillo';
                    } else {
                        $nivel_alerta = 'bajo';
                        $badge_class = 'badge-bajo';
                        $badge_text = '🟢 BAJO';
                        $color_badge = 'badge-verde';
                    }
                ?>
                    <div class="alerta-item <?= $nivel_alerta ?>">
                        <div class="alerta-info">
                            <div class="alerta-nombre">
                                <span class="alerta-badge <?= $badge_class ?>">
                                    <?= $badge_text ?>
                                </span>
                                <?= htmlspecialchars($alerta['nombre_completo']) ?>
                                <span class="reporte-badge <?= $color_badge ?>">
                                    <?= $alerta['total_reportes'] ?> reporte(s)
                                </span>
                            </div>
                            <div class="alerta-detalles">
                                Grado <?= $alerta['grado'] ?> - Sección <?= $alerta['seccion'] ?> 
                                | Última actualización: <?= date('d/m/Y') ?>
                            </div>
                        </div>
                        <div class="alerta-botones">
                            <!-- MODIFICACIÓN: Botón "solucionado" que solo cambia el estado_alerta -->
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="estudiante_id" value="<?= $alerta['id'] ?>">
                                <button type="submit" name="marcar_solucionado" value="1" class="btn-solucionado" 
                                        onclick="return confirm('¿Estás segura de marcar esta alerta como solucionada? Las alertas visuales desaparecerán pero el estudiante seguirá apareciendo en la lista.')">
                                    Solucionado
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="sin-alertas">
                    <p>🎉 No hay alertas activas en este momento.</p>
                    <p style="font-size: 0.9em; color: #888; margin-top: 10px;">Todos los estudiantes están en buen estado.</p>
                </div>
            <?php endif; ?>
        </div>

        <?php elseif($seccion=='historial_estudiantes'): ?>
        <!-- NUEVA SECCIÓN: HISTORIAL DE ESTUDIANTES - CON SCROLL -->
        <div class="historial-container">
            <h2 style="color: #a30000; margin-bottom: 25px; text-align: center;"> Historial de Estudiantes</h2>
            
            <!-- FILTROS -->
            <div class="filtros-container">
                <form method="GET" class="filtros-form">
                    <input type="hidden" name="seccion" value="historial_estudiantes">
                    
                    <div class="filtro-group">
                        <label for="filtro_estudiante">Estudiante:</label>
                        <select name="filtro_estudiante" id="filtro_estudiante">
                            <option value="">Todos los estudiantes</option>
                            <?php while($estudiante = $estudiantes_filtro->fetch_assoc()): ?>
                                <option value="<?= $estudiante['id'] ?>" <?= $filtro_estudiante == $estudiante['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($estudiante['nombre_completo']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="filtro-group">
                        <label for="filtro_grado">Grado:</label>
                        <select name="filtro_grado" id="filtro_grado">
                            <option value="">Todos los grados</option>
                            <?php while($grado = $grados_filtro->fetch_assoc()): ?>
                                <option value="<?= $grado['grado'] ?>" <?= $filtro_grado == $grado['grado'] ? 'selected' : '' ?>>
                                    Grado <?= $grado['grado'] ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="filtro-group">
                        <label for="filtro_seccion">Sección:</label>
                        <select name="filtro_seccion" id="filtro_seccion">
                            <option value="">Todas las secciones</option>
                            <?php while($seccion_item = $secciones_filtro->fetch_assoc()): ?>
                                <option value="<?= $seccion_item['seccion'] ?>" <?= $filtro_seccion == $seccion_item['seccion'] ? 'selected' : '' ?>>
                                    Sección <?= $seccion_item['seccion'] ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="filtro-group">
                        <label for="filtro_alerta">Nivel de Alerta:</label>
                        <select name="filtro_alerta" id="filtro_alerta">
                            <option value="">Todos los niveles</option>
                            <option value="muy-alto" <?= $filtro_alerta == 'muy-alto' ? 'selected' : '' ?>>Muy Alto (5+ reportes)</option>
                            <option value="alto" <?= $filtro_alerta == 'alto' ? 'selected' : '' ?>>Alto (3-4 reportes)</option>
                            <option value="medio" <?= $filtro_alerta == 'medio' ? 'selected' : '' ?>>Medio (2 reportes)</option>
                            <option value="bajo" <?= $filtro_alerta == 'bajo' ? 'selected' : '' ?>>Bajo (1 reporte)</option>
                        </select>
                    </div>
                    
                    <div class="filtro-group">
                        <label for="filtro_estado">Estado:</label>
                        <select name="filtro_estado" id="filtro_estado">
                            <option value="">Todos los estados</option>
                            <option value="activo" <?= $filtro_estado == 'activo' ? 'selected' : '' ?>>Alertas Activas</option>
                            <option value="solucionado" <?= $filtro_estado == 'solucionado' ? 'selected' : '' ?>>Solucionados</option>
                        </select>
                    </div>
                    
                    <div class="filtro-group">
                        <button type="submit" class="btn-filtrar"> Filtrar</button>
                    </div>
                    
                    <div class="filtro-group">
                        <a href="inicio_subdirectora.php?seccion=historial_estudiantes" class="btn-limpiar">Limpiar Filtros</a>
                    </div>
                </form>
            </div>
            
            <!-- TABLA DE RESULTADOS CON SCROLL -->
            <?php if($historial_result && $historial_result->num_rows > 0): ?>
                <table class="historial-table">
                    <thead>
                        <tr>
                            <th>Estudiante</th>
                            <th>Grado</th>
                            <th>Sección</th>
                            <th>Reportes</th>
                            <th>Estado</th>
                            <th>Última Actualización</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($estudiante = $historial_result->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($estudiante['nombre_completo']) ?></td>
                                <td><?= $estudiante['grado'] ?></td>
                                <td><?= $estudiante['seccion'] ?></td>
                                <td><?= $estudiante['total_reportes'] ?></td>
                                <td>
                                    <?php if($estudiante['estado_alerta'] == 'normal'): ?>
                                        <span class="estado-solucionado"> Solucionado</span>
                                    <?php elseif($estudiante['total_reportes'] >= 5): ?>
                                        <span class="estado-alerta">🔴 Muy Alto</span>
                                    <?php elseif($estudiante['total_reportes'] >= 3): ?>
                                        <span class="estado-alerta">🟠 Alto</span>
                                    <?php elseif($estudiante['total_reportes'] == 2): ?>
                                        <span class="estado-alerta">🟡 Medio</span>
                                    <?php else: ?>
                                        <span class="estado-alerta">🟢 Bajo</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $estudiante['fecha_actualizacion'] ? date('d/m/Y H:i', strtotime($estudiante['fecha_actualizacion'])) : 'N/A' ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="sin-resultados">
                    <p>📭 No se encontraron estudiantes que coincidan con los filtros seleccionados.</p>
                </div>
            <?php endif; ?>
        </div>

        <?php elseif($seccion=='gestion_usuarios'): ?>
        <div class="notificaciones">
            <!-- Sección de solicitudes pendientes -->
            <?php if($usuarios_pendientes->num_rows > 0): ?>
                <h2 class="seccion-titulo">📋 Solicitudes Pendientes de Aprobación</h2>
                <p style="color: #666; margin-bottom: 15px; font-style: italic; font-family:'Poppins',sans-serif;">
                    Estos usuarios se registraron y están esperando aprobación para acceder al sistema.
                </p>
                <?php while($solicitud = $usuarios_pendientes->fetch_assoc()): ?>
                <div class="solicitud-card">
                    <div class="solicitud-info">
                        <div class="solicitud-nombre"><?= htmlspecialchars($solicitud['nombre_completo']) ?></div>
                        <div class="solicitud-detalles">
                            <strong>Email:</strong> <?= htmlspecialchars($solicitud['email']) ?> | 
                            <strong>Cargo:</strong> <?= htmlspecialchars($solicitud['cargo']) ?> | 
                            <strong>Grado/Sección:</strong> <?= htmlspecialchars($solicitud['grado_seccion']) ?>
                        </div>
                        <div class="solicitud-detalles">
                            <strong>Registro:</strong> <?= date('d/m/Y H:i', strtotime($solicitud['fecha_registro'])) ?> | 
                            <strong>Estado:</strong> 
                            <span class="usuario-estado estado-pendiente">
                                ⏳ Pendiente de Aprobación
                            </span>
                        </div>
                    </div>
                    <div class="solicitud-botones">
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="usuario_id" value="<?= $solicitud['id'] ?>">
                            <button type="submit" name="accion_solicitud" value="aceptar" class="btn-aceptar">
                                 Aceptar
                            </button>
                            <button type="submit" name="accion_solicitud" value="rechazar" class="btn-rechazar" 
                                    onclick="return confirm('¿Estás segura de rechazar esta solicitud? Esta acción no se puede deshacer.')">
                                 Rechazar
                            </button>
                        </form>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php endif; ?>

            <!-- Sección de usuarios activos -->
            <?php if($usuarios_activos->num_rows > 0): ?>
                <h2 class="seccion-titulo"> Usuarios Activos</h2>
                <p style="color: #666; margin-bottom: 15px; font-style: italic; font-family:'Poppins',sans-serif;">
                    Estos usuarios están activos y pueden acceder al sistema.
                </p>
                <?php while($usuario = $usuarios_activos->fetch_assoc()): ?>
                <div class="usuario-card">
                    <div class="usuario-info">
                        <div class="usuario-nombre"><?= htmlspecialchars($usuario['nombre_completo']) ?></div>
                        <div class="usuario-detalles">
                            <strong>Email:</strong> <?= htmlspecialchars($usuario['email']) ?> | 
                            <strong>Cargo:</strong> <?= htmlspecialchars($usuario['cargo']) ?> | 
                            <strong>Grado/Sección:</strong> <?= htmlspecialchars($usuario['grado_seccion']) ?>
                        </div>
                        <div class="usuario-detalles">
                            <strong>Registro:</strong> <?= date('d/m/Y H:i', strtotime($usuario['fecha_registro'])) ?> | 
                            <strong>Estado:</strong> 
                            <span class="usuario-estado estado-activo">
                                 Activo
                            </span>
                        </div>
                    </div>
                    <div class="usuario-botones">
                        <form method="POST" style="display:inline;" class="auto-submit-form">
                            <input type="hidden" name="usuario_id" value="<?= $usuario['id'] ?>">
                            <button type="submit" name="accion_usuario" value="desactivar" class="btn-desactivar">
                                 Desactivar Usuario
                            </button>
                        </form>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php endif; ?>

            <!-- Sección de usuarios inactivos -->
            <?php if($usuarios_inactivos->num_rows > 0): ?>
                <h2 class="seccion-titulo">❌ Usuarios Inactivos</h2>
                <p style="color: #666; margin-bottom: 15px; font-style: italic; font-family:'Poppins',sans-serif;">
                    Estos usuarios fueron desactivados y no pueden acceder al sistema.
                </p>
                <?php while($usuario = $usuarios_inactivos->fetch_assoc()): ?>
                <div class="usuario-card">
                    <div class="usuario-info">
                        <div class="usuario-nombre"><?= htmlspecialchars($usuario['nombre_completo']) ?></div>
                        <div class="usuario-detalles">
                            <strong>Email:</strong> <?= htmlspecialchars($usuario['email']) ?> | 
                            <strong>Cargo:</strong> <?= htmlspecialchars($usuario['cargo']) ?> | 
                            <strong>Grado/Sección:</strong> <?= htmlspecialchars($usuario['grado_seccion']) ?>
                        </div>
                        <div class="usuario-detalles">
                            <strong>Registro:</strong> <?= date('d/m/Y H:i', strtotime($usuario['fecha_registro'])) ?> | 
                            <strong>Estado:</strong> 
                            <span class="usuario-estado estado-inactivo">
                                ❌ Inactivo
                            </span>
                        </div>
                    </div>
                    <div class="usuario-botones">
                        <form method="POST" style="display:inline;" class="auto-submit-form">
                            <input type="hidden" name="usuario_id" value="<?= $usuario['id'] ?>">
                            <button type="submit" name="accion_usuario" value="activar" class="btn-activar">
                                 Activar Usuario
                            </button>
                        </form>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php endif; ?>

            <?php if($usuarios_pendientes->num_rows == 0 && $usuarios_activos->num_rows == 0 && $usuarios_inactivos->num_rows == 0): ?>
                <div class="sin-solicitudes">
                    <p>No hay usuarios registrados.</p>
                </div>
            <?php endif; ?>
        </div>

        <?php endif; ?>
        
        <script>
        // Enviar formularios automáticamente sin confirmación (excepto rechazar)
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('.auto-submit-form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    // No prevenir el envío, dejar que se envíe automáticamente
                    // Se mostrará el mensaje de éxito después
                });
            });

            // Efecto adicional para el logo
            const logo = document.querySelector('.sidebar .logo-container img');
            const sidebar = document.querySelector('.sidebar');
            
            sidebar.addEventListener('mouseenter', function() {
                logo.style.transform = 'scale(1)';
            });
            
            sidebar.addEventListener('mouseleave', function() {
                logo.style.transform = 'scale(0.85)';
            });
            
            // Ajustar altura del menú para scroll
            function adjustMenuHeight() {
                const menu = document.querySelector('.menu');
                const sidebar = document.querySelector('.sidebar');
                const logoHeight = document.querySelector('.logo-container').offsetHeight;
                const logoutHeight = document.querySelector('.logout').offsetHeight;
                
                // Calcular altura disponible
                const availableHeight = window.innerHeight - logoHeight - logoutHeight - 40;
                
                // Si el sidebar está en modo contraído, ajustar la altura
                if (sidebar.classList.contains('contracted') || window.innerWidth <= 768) {
                    menu.style.maxHeight = 'none';
                } else {
                    menu.style.maxHeight = availableHeight + 'px';
                }
            }
            
            // Ajustar al cargar y al cambiar tamaño de ventana
            adjustMenuHeight();
            window.addEventListener('resize', adjustMenuHeight);
            
            // Función para redirigir a las páginas de estudiantes, descargas y reportes
            document.querySelectorAll('.card').forEach(card => {
                card.addEventListener('click', function() {
                    const imgAlt = this.querySelector('img').alt;
                    let url = '';
                    
                    switch(imgAlt) {
                        case 'Estudiantes':
                            url = 'estudiantes_S.php';
                            break;
                        case 'Descargas':
                            url = 'descarga_S.php';
                            break;
                        case 'Reportes':
                            url = 'reportes_S.php';
                            break;
                    }
                    
                    if (url) {
                        window.location.href = url;
                    }
                });
            });
        });
        </script>

    </div>
</div>
</body>
</html>