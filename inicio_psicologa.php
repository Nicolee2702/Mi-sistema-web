<?php
// Sesión específica para psicóloga - CORREGIDO
session_name('psicologa_session');
session_start();

if (!isset($_SESSION["email"]) || $_SESSION["cargo"] !== 'Psicóloga') {
    header("Location: login.php");
    exit();
}

require 'conexion.php'; 

$nombre = explode(" ", $_SESSION["nombre"])[0];
$apellido = explode(" ", $_SESSION["nombre"])[1] ?? "";
$email = $_SESSION["email"];
$cargo = $_SESSION["cargo"];
$gradoSeccion = $_SESSION["gradoSeccion"];
$celular = $_SESSION["celular"];
$seccion = isset($_GET['seccion']) ? $_GET['seccion'] : 'inicio';

// --- Acciones: guardar, editar, eliminar ---
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $id = $_POST['id'] ?? '';
    $fecha = $_POST['fecha'] ?? '';
    $nota = $_POST['nota'] ?? '';

    if($accion === 'guardar' && $fecha && $nota){
        $stmt = $conexion->prepare("INSERT INTO reuniones1 (fecha, nota, vista) VALUES (?, ?, 0)");
        $stmt->bind_param("ss", $fecha, $nota);
        $stmt->execute();
        $stmt->close();
    }

    if($accion === 'editar' && $id && $fecha && $nota){
        $stmt = $conexion->prepare("UPDATE reuniones1 SET fecha=?, nota=? WHERE id=?");
        $stmt->bind_param("ssi", $fecha, $nota, $id);
        $stmt->execute();
        $stmt->close();
    }

    if($accion === 'eliminar' && $id){
        $stmt = $conexion->prepare("DELETE FROM reuniones1 WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: inicio_psicologa.php?seccion=calendario");
    exit();
}

// --- Traer reuniones ---
$reuniones1 = $conexion->query("SELECT * FROM reuniones1 ORDER BY fecha ASC");

// OBTENER ESTUDIANTES CON ALERTAS ACTIVAS PARA EL PANEL (estado_alerta != 'solucionado')
$alertas_query = $conexion->query("
    SELECT id, nombre_completo, grado, seccion, total_reportes, estado_alerta 
    FROM ficha_estudiante2 
    WHERE total_reportes >= 1 AND estado_alerta != 'solucionado'
    ORDER BY total_reportes DESC, estado_alerta DESC
    LIMIT 10
");

// Obtener reportes de tutores para la sección de reportes
$reportes = [];
$mensaje = "";
if($seccion == 'reportes') {
    try {
        $stmt = $conexion->prepare("SELECT * FROM reportes_tutores1 ORDER BY fecha DESC, hora DESC");
        $stmt->execute();
        $result = $stmt->get_result();
        $reportes = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } catch (Exception $e) {
        $mensaje = "❌ Error al cargar los reportes: " . $e->getMessage();
    }
}

// OBTENER HISTORIAL DE ESTUDIANTES CON FILTROS (SOLO ESTUDIANTES CON 1 O MÁS REPORTES) - IGUAL QUE SUBDIRECTORA
$filtro_estudiante = isset($_GET['filtro_estudiante']) ? $_GET['filtro_estudiante'] : '';
$filtro_grado = isset($_GET['filtro_grado']) ? $_GET['filtro_grado'] : '';
$filtro_seccion = isset($_GET['filtro_seccion']) ? $_GET['filtro_seccion'] : '';
$filtro_alerta = isset($_GET['filtro_alerta']) ? $_GET['filtro_alerta'] : '';
$filtro_estado = isset($_GET['filtro_estado']) ? $_GET['filtro_estado'] : '';

// OBTENER DATOS PARA FILTROS DE HISTORIAL (SOLO ESTUDIANTES CON REPORTES)
$estudiantes_filtro = $conexion->query("SELECT DISTINCT id, nombre_completo FROM ficha_estudiante2 WHERE total_reportes >= 1 ORDER BY nombre_completo");
$grados_filtro = $conexion->query("SELECT DISTINCT grado FROM ficha_estudiante2 WHERE total_reportes >= 1 ORDER BY grado");
$secciones_filtro = $conexion->query("SELECT DISTINCT seccion FROM ficha_estudiante2 WHERE total_reportes >= 1 ORDER BY seccion");

// Construir consulta para historial - SOLO ESTUDIANTES CON REPORTES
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

if (!empty($filtro_estado)) {
    if ($filtro_estado == 'solucionado') {
        $sql_historial .= " AND estado_alerta = 'solucionado'";
    } elseif ($filtro_estado == 'activo') {
        $sql_historial .= " AND estado_alerta != 'solucionado'";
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
<title><?= ucfirst($seccion) ?> - Panel Psicóloga</title>
<link rel="icon" type="image/png" href="logo1.png">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.js"></script>
<style>
* {margin:0;padding:0;box-sizing:border-box;}
body {font-family:'Poppins',sans-serif;background:#f8f9fa;color:#333;min-height:100vh;}
.container {display:flex;min-height:100vh;}

/* SIDEBAR CON EFECTO DE OCULTAR - CORREGIDO */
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
    height: 100vh;
    z-index: 1000;
    overflow-y: auto;
}

/* Efecto de ocultar cuando el cursor no está cerca */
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

/* Logo que se achica y agranda */
.sidebar .logo-container {
    display:flex;
    flex-direction:column;
    align-items:center;
    padding:25px 15px;
    margin-bottom:25px;
    transition: all 0.3s ease;
    border-bottom: 2px solid rgba(255,255,255,0.1);
}

.sidebar .logo-container img {
    height: 80px;
    width: auto;
    margin-bottom: 15px;
    transition: all 0.3s ease;
}

/* Logo más pequeño cuando el sidebar está contraído */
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

.menu {
    display:flex;
    flex-direction:column;
    flex:1;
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
}

.menu a:hover,.menu a.activo {
    background-color:#a30000;
    transform: translateX(5px);
}

.menu a span {
    transition: all 0.3s ease;
}

.logout{
    margin-top:auto;
    padding:20px;
    border-top:2px solid rgba(255,255,255,0.1);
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

/* CONTENIDO PRINCIPAL - MÁS GRANDE */
.main-content {
    flex:1;
    padding:25px;
    display:flex;
    flex-direction:column;
    align-items:center;
    background:#fff;
    transition: all 0.3s ease;
    min-height: 100vh;
    margin-left: 250px;
    width: calc(100% - 250px);
}

/* Ajuste cuando el sidebar está contraído */
.sidebar:not(:hover) ~ .main-content {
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

.calendario{
    width:90%;
    max-width:1000px;
    background:white;
    padding:35px;
    border-radius:16px;
    box-shadow:0 8px 25px rgba(0,0,0,0.1);
    border:2px solid #e9ecef;
    position: relative;
}

.calendario::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background-color: #a30000;
}

.calendario h2{
    color:#a30000;
    margin-bottom:25px;
    text-align:center;
    font-size:1.6em;
    font-weight:600;
}

form{
    display:flex;
    flex-direction:column;
    gap:15px;
    margin-bottom:25px;
}

input[type="datetime-local"], textarea{
    width:100%;
    padding:12px;
    border:1px solid #ccc;
    border-radius:8px;
    font-family:'Poppins',sans-serif;
    font-size:1em;
    transition: border 0.3s;
}

input[type="datetime-local"]:focus, textarea:focus{
    border-color:#a30000;
    outline:none;
}

button{
    background-color:#a30000;
    color:white;
    border:none;
    padding:12px 25px;
    border-radius:8px;
    cursor:pointer;
    font-weight:600;
    transition:0.3s;
    font-family:'Poppins',sans-serif;
}

button:hover{
    background-color:#7a0000;
    transform: translateY(-2px);
}

#calendar{
    margin-top:25px;
}

#listaReuniones{
    margin-top:25px;
    background:#f8f9fa;
    padding:20px;
    border-radius:10px;
    max-width:900px;
    border:1px solid #e9ecef;
}

#listaReuniones h3{
    color:#0b1d3a;
    margin-bottom:15px;
    font-size:1.3em;
    font-weight:600;
}

#listaReuniones p{
    background:white;
    padding:18px;
    border-radius:8px;
    margin-bottom:12px;
    border-left:4px solid #a30000;
    position:relative;
    font-size:1em;
}

.edit-btn, .delete-btn{
    cursor:pointer;
    margin-left:12px;
    color:#a30000;
    font-weight:bold;
    font-size:1.2em;
    transition:0.3s;
}

.edit-btn:hover{
    color:#0056b3;
    transform: scale(1.1);
}

.delete-btn:hover{
    color:#dc3545;
    transform: scale(1.1);
}

.toast{
    position: fixed;
    top: 20px;
    right: 20px;
    background: #a30000;
    color: white;
    padding: 12px 20px;
    border-radius:8px;
    box-shadow:0 4px 12px rgba(0,0,0,0.3);
    display: none;
    z-index: 9999;
    font-family:'Poppins',sans-serif;
}

/* Estilos para el botón Cancelar */
.btn-cancelar {
    background-color: #0b1d3a !important;
    color: white !important;
    border: none;
    padding: 12px 25px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    transition: 0.3s;
    margin-left: 10px;
    font-family:'Poppins',sans-serif;
}

.btn-cancelar:hover {
    background-color: #1a2d4f !important;
    transform: translateY(-2px);
}

.botones-form {
    display: flex;
    gap: 12px;
    align-items: center;
}

/* NUEVOS ESTILOS PARA PANEL DE ALERTAS */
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
    background: linear-gradient(135deg, #ffe6e6 0%, #ffffff 100%);
    animation: alertaCritica 2s infinite;
}

.alerta-item.alto {
    border-color: #fd7e14;
    background: linear-gradient(135deg, #ffe8d6 0%, #ffffff 100%);
}

.alerta-item.medio {
    border-color: #ffc107;
    background: linear-gradient(135deg, #fff3cd 0%, #ffffff 100%);
}

.alerta-item.bajo {
    border-color: #20c997;
    background: linear-gradient(135deg, #d1f2eb 0%, #ffffff 100%);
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
}

.badge-alto {
    background: #fd7e14;
    color: white;
}

.badge-medio {
    background: #ffc107;
    color: #000;
}

.badge-bajo {
    background: #20c997;
    color: white;
}

.btn-ver-detalles {
    background: #a30000;
    color: white;
    padding: 10px 18px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 0.95em;
    transition: 0.3s;
    font-family:'Poppins',sans-serif;
    font-weight:500;
}

.btn-ver-detalles:hover {
    background: #7a0000;
    transform: translateY(-2px);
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

/* ESTILOS MEJORADOS PARA LA SECCIÓN DE REPORTES */
.reportes-container {
    width: 95%;
    max-width: 1200px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.08);
    padding: 35px;
    border: 2px solid #e9ecef;
    position: relative;
    font-family:'Poppins',sans-serif;
    margin-bottom: 30px;
}

.reportes-container::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background-color: #a30000;
}

.info-importante {
    background-color: #e3f2fd;
    border: 1px solid #2196f3;
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 25px;
    font-size: 1em;
    font-family:'Poppins',sans-serif;
}

.info-importante strong {
    color: #1976d2;
}

.mensaje {
    text-align: center;
    margin-bottom: 20px;
    font-weight: 500;
    color: #155724;
    font-size: 1em;
    font-family:'Poppins',sans-serif;
}

.mensaje.error {
    color: #721c24;
    background-color: #f8d7da;
    padding: 12px;
    border-radius: 6px;
    border: 1px solid #f5c6cb;
}

.filtros {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 25px;
    border: 1px solid #e9ecef;
}

.filtro-row {
    display: flex;
    gap: 18px;
    align-items: end;
    flex-wrap: wrap;
}

.filtro-group {
    flex: 1;
    min-width: 180px;
}

.filtro-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    font-size: 1em;
    font-family:'Poppins',sans-serif;
}

.filtro-group select,
.filtro-group input {
    width: 100%;
    padding: 10px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 1em;
    font-family:'Poppins',sans-serif;
}

.btn-buscar {
    background: #0b1d3a;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 500;
    font-family:'Poppins',sans-serif;
    transition:0.3s;
}

.btn-buscar:hover {
    background: #1a2d4f;
    transform: translateY(-2px);
}

.btn-limpiar {
    background: #6c757d;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 500;
    font-family:'Poppins',sans-serif;
    transition:0.3s;
}

.btn-limpiar:hover {
    background: #5a6268;
    transform: translateY(-2px);
}

.contador {
    background: #e9ecef;
    padding: 12px 20px;
    border-radius: 6px;
    font-size: 1em;
    margin-bottom: 20px;
    text-align: center;
    font-family:'Poppins',sans-serif;
    font-weight:500;
}

.sin-reportes {
    text-align: center;
    padding: 50px;
    color: #666;
    font-style: italic;
    background: #f8f9fa;
    border-radius: 8px;
    margin-top: 25px;
    font-size: 1.1em;
    font-family:'Poppins',sans-serif;
}

/* NUEVOS ESTILOS PARA LA INFORMACIÓN DE COLORES */
.info-colores {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 25px;
    margin-bottom: 30px;
    border: 1px solid #e9ecef;
    font-family:'Poppins',sans-serif;
}

.info-colores h3 {
    color: #a30000;
    margin-bottom: 20px;
    font-size: 1.3em;
    font-weight:600;
}

.lista-colores {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
}

.item-color {
    display: flex;
    align-items: center;
    gap: 12px;
    flex: 1;
    min-width: 220px;
    font-family:'Poppins',sans-serif;
}

.color-box {
    width: 25px;
    height: 25px;
    border-radius: 4px;
    border: 1px solid #ddd;
}

.color-muy-alto {
    background: #dc3545;
}

.color-alto {
    background: #fd7e14;
}

.color-medio {
    background: #ffc107;
}

.color-bajo {
    background: #20c997;
}

/* ESTILOS PARA LA TABLA DE REPORTES - MEJORADA */
.table-container {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    background: white;
    max-height: 600px;
    overflow-y: auto;
}

.reportes-table {
    width: 100%;
    border-collapse: collapse;
    margin: 0;
    font-family:'Poppins',sans-serif;
    min-width: 800px;
}

.reportes-table th {
    background-color: #a30000;
    color: white;
    padding: 15px 12px;
    text-align: left;
    font-weight: 600;
    font-size: 1em;
    position: sticky;
    top: 0;
    z-index: 10;
}

.reportes-table th:first-child {
    border-radius: 8px 0 0 0;
}

.reportes-table th:last-child {
    border-radius: 0 8px 0 0;
}

.reportes-table td {
    padding: 12px 10px;
    border-bottom: 1px solid #eee;
    background: #fff;
    font-size: 0.95em;
}

.reportes-table tr:hover td {
    background-color: #f8f9fa;
}

.reportes-table tr:last-child td {
    border-bottom: none;
}

/* AGREGAR ESTOS ESTILOS NUEVOS PARA EL HISTORIAL COMO SUBDIRECTORA */

/* ESTILOS PARA FILTROS DE HISTORIAL */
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

.btn-limpiar-historial {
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

.btn-limpiar-historial:hover {
    background: #5a6268;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(108, 117, 125, 0.3);
}

/* ESTILOS PARA TABLA DE HISTORIAL - CON SCROLL */
.historial-container-nuevo {
    width: 95%;
    max-width: 1200px;
    margin-bottom: 30px;
    max-height: 70vh; /* ALTURA MÁXIMA PARA EL CONTENEDOR */
    overflow-y: auto; /* SCROLL VERTICAL SOLO AQUÍ */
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

@keyframes alertaCritica {
    0% { box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3); }
    50% { box-shadow: 0 4px 20px rgba(220, 53, 69, 0.6); }
    100% { box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3); }
}

/* RESPONSIVE */
@media(max-width:768px){
    .container{
        flex-direction:column;
    }
    .sidebar{
        width:100%;
        height:auto;
        min-height: auto;
        position: relative;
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
        margin-left: 0 !important;
        width: 100% !important;
    }
    .perfil-card,
    .calendario,
    .reportes-container,
    .historial-container {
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
    .botones-form {
        flex-direction: column;
    }
    .btn-cancelar {
        margin-left: 0;
        margin-top: 10px;
    }
    .reportes-table {
        font-size: 0.9em;
    }
    .reportes-table th,
    .reportes-table td {
        padding: 10px 8px;
    }
    .alerta-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }
    .btn-ver-detalles {
        align-self: flex-end;
    }
    .filtro-row {
        flex-direction: column;
    }
    .filtro-group {
        min-width: 100%;
    }
    .lista-colores {
        flex-direction: column;
    }
    .item-color {
        min-width: 100%;
    }
    .filtros-form {
        grid-template-columns: 1fr;
    }
    .historial-table {
        display: block;
        overflow-x: auto;
    }
    .historial-container-nuevo {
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
    .calendario,
    .reportes-container,
    .historial-container {
        padding:20px;
    }
    .perfil-card p {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
}

/* Animación suave para el logo */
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
</style>
</head>
<body>
<div class="container">
    <!-- Sidebar con efecto de ocultar - CORREGIDO -->
    <div class="sidebar">
        <div class="logo-container">
            <img src="logo1.png" alt="Logo">
            <div class="user-info">
                <div class="user-cargo">Psicóloga</div>

                <div class="user-nombre"><?= htmlspecialchars($nombre . ' ' . $apellido) ?></div>
            </div>
        </div>
        
        <div class="menu">
            <a href="inicio_psicologa.php?seccion=inicio" class="<?= $seccion=='inicio'?'activo':'' ?>">
                <span>Inicio</span>
            </a>
            <a href="inicio_psicologa.php?seccion=perfil" class="<?= $seccion=='perfil'?'activo':'' ?>">
                <span>Perfil</span>
            </a>
            <a href="inicio_psicologa.php?seccion=calendario" class="<?= $seccion=='calendario'?'activo':'' ?>">
                <span>Calendario</span>
            </a>
            <a href="inicio_psicologa.php?seccion=reportes" class="<?= $seccion=='reportes'?'activo':'' ?>">
                <span>Reportes</span>
            </a>
            <a href="inicio_psicologa.php?seccion=alertas" class="<?= $seccion=='alertas'?'activo':'' ?>">
                <span>Alertas Estudiantes</span>
            </a>
            <a href="inicio_psicologa.php?seccion=historial" class="<?= $seccion=='historial'?'activo':'' ?>">
                <span>Historial Estudiantes</span>
            </a>
        </div>
        
        <div class="logout">
            <a href="mensaje_cierre.php?tipo=psicologa">
                <span>Cerrar sesión</span>
            </a>
        </div>
    </div>

    <!-- Main Content -->

    <div class="main-content">
        <header><h1><?= ucfirst($seccion) ?></h1></header>

        <?php if($seccion=='inicio'): ?>
        <div class="cards">
            <div class="card" onclick="window.location.href='estudiantes_P.php'">
                <img src="estudiantespng.png" alt="Estudiantes">
                <h3>Estudiantes</h3>
                <p>Visualiza fichas psicológicas de estudiantes.</p>
            </div>

            <div class="card" onclick="window.location.href='descarga_P.php'">
                <img src="descarga.png" alt="Descargas">
                <h3>Descargas</h3>
                <p>Accede a documentos y archivos importantes.</p>
            </div>
        </div>

        <?php elseif($seccion=='perfil'): ?>
        <div class="perfil-card">
            <h2>Información Personal</h2>
            <p><strong>Nombre:</strong> <span><?= $_SESSION["nombre"] ?></span></p>
            <p><strong>Cargo:</strong> <span><?= $cargo ?></span></p>
            <p><strong>Correo:</strong> <span><?= $email ?></span></p>
            <p><strong>Celular:</strong> <span><?= $celular ?></span></p>
        </div>

        <?php elseif($seccion=='calendario'): ?>
        <div class="calendario">
            <h2>Calendario de Reuniones</h2>
            <form method="POST" id="formReunion">
                <input type="hidden" name="accion" value="guardar">
                <input type="hidden" name="id" value="">
                <input type="datetime-local" name="fecha" required>
                <textarea name="nota" placeholder="Ejemplo: Reunión con la madre de Juan Pérez a las 15:00" required></textarea>
                <div class="botones-form">
                    <button type="submit" id="btnGuardar">Guardar Reunión</button>
                    <button type="button" id="btnCancelar" class="btn-cancelar" style="display: none;">Cancelar</button>
                </div>
            </form>

            <div id="calendar"></div>

            <div id="listaReuniones">
                <h3>Próximas reuniones:</h3>
                <?php 
                if ($reuniones1 && $reuniones1->num_rows > 0):
                    while($fila = $reuniones1->fetch_assoc()):
                        $fecha_edit = date("Y-m-d\TH:i", strtotime($fila['fecha']));
                        $nota_js = addslashes($fila['nota']);
                ?>
                <p id="reunion_<?= $fila['id'] ?>">
                    <strong><?= date("d/m/Y H:i", strtotime($fila['fecha'])) ?></strong> - <?= htmlspecialchars($fila['nota']) ?>
                    <span class="edit-btn" onclick="editarReunion(<?= $fila['id'] ?>, '<?= $fecha_edit ?>', '<?= $nota_js ?>')">✏️</span>
                    <span class="delete-btn" onclick="eliminarReunion(<?= $fila['id'] ?>)">🗑️</span>
                </p>
                <?php 
                    endwhile;
                else:
                ?>
                <p style="text-align:center; color:#666; padding:20px;">
                    No hay reuniones programadas.
                </p>
                <?php endif; ?>
            </div>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var calendarEl = document.getElementById('calendar');
            var calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                locale: 'es',
                height: 600,
                events: [
                    <?php
                    $res = $conexion->query("SELECT * FROM reuniones1");
                    while($f = $res->fetch_assoc()){
                        echo "{ title: '".addslashes($f['nota'])."', start: '".$f['fecha']."' },";
                    }
                    ?>
                ]
            });
            calendar.render();

            // Configurar el botón cancelar
            document.getElementById('btnCancelar').addEventListener('click', function() {
                resetForm();
            });
        });

        function editarReunion(id, fecha, nota) {
            console.log('Editando reunión:', id, fecha, nota);
            
            let form = document.getElementById('formReunion');
            let fechaInput = form.querySelector('input[name="fecha"]');
            let notaInput = form.querySelector('textarea[name="nota"]');
            let idInput = form.querySelector('input[name="id"]');
            let accionInput = form.querySelector('input[name="accion"]');
            let btnGuardar = document.getElementById('btnGuardar');
            let btnCancelar = document.getElementById('btnCancelar');
            
            // Asignar valores
            fechaInput.value = fecha;
            notaInput.value = nota;
            idInput.value = id;
            accionInput.value = 'editar';
            btnGuardar.textContent = "Actualizar Reunión";
            
            // Mostrar botón cancelar
            if (btnCancelar) {
                btnCancelar.style.display = 'inline-block';
            }
            
            // Scroll al formulario
            form.scrollIntoView({behavior: "smooth"});
            
            // Enfocar el textarea
            notaInput.focus();
        }

        function eliminarReunion(id){
            let form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';
            form.innerHTML = `
                <input type="hidden" name="accion" value="eliminar">
                <input type="hidden" name="id" value="${id}">
            `;
            document.body.appendChild(form);
            form.submit();
        }

        function resetForm() {
            let form = document.getElementById('formReunion');
            let btnCancelar = document.getElementById('btnCancelar');
            
            form.reset();
            form.querySelector('input[name="accion"]').value = 'guardar';
            form.querySelector('input[name="id"]').value = '';
            document.getElementById('btnGuardar').textContent = "Guardar Reunión";
            
            if (btnCancelar) {
                btnCancelar.style.display = 'none';
            }
        }
        </script>

        <?php elseif($seccion=='reportes'): ?>
        <!-- SECCIÓN DE REPORTES MEJORADA -->
        <div class="reportes-container">
            <h2>Reportes de Tutores - Psicóloga</h2>

            <div class="info-importante">
                <strong>Información importante:</strong><br>
                Esta sección muestra todos los reportes enviados por los tutores. Como Psicóloga, puedes revisar estos casos para brindar el apoyo necesario a los estudiantes.
            </div>

            <?php if ($mensaje): ?>
                <p class="mensaje <?php echo strpos($mensaje, '❌') !== false ? 'error' : ''; ?>"><?= $mensaje ?></p>
            <?php endif; ?>

            <!-- Filtros simplificados -->
            <div class="filtros">
                <div class="filtro-row">
                    <div class="filtro-group">
                        <label>Filtrar por Grado:</label>
                        <select id="filtroGrado">
                            <option value="">Todos los grados</option>
                            <option value="1">1°</option>
                            <option value="2">2°</option>
                            <option value="3">3°</option>
                            <option value="4">4°</option>
                            <option value="5">5°</option>
                        </select>
                    </div>
                    <div class="filtro-group">
                        <label>Filtrar por Sección:</label>
                        <select id="filtroSeccion">
                            <option value="">Todas las secciones</option>
                            <option value="A">A</option>
                            <option value="B">B</option>
                            <option value="C">C</option>
                            <option value="D">D</option>
                            <option value="E">E</option>
                            <option value="F">F</option>
                        </select>
                    </div>
                    <div class="filtro-group">
                        <label>Buscar por Estudiante:</label>
                        <input type="text" id="filtroEstudiante" placeholder="Nombre del estudiante...">
                    </div>
                </div>
            </div>

            <div class="contador">
                Total de reportes: <strong><?= count($reportes) ?></strong>
            </div>

            <!-- Tabla de reportes MEJORADA -->
            <div class="table-container">
                <?php if (count($reportes) > 0): ?>
                    <table class="reportes-table">
                        <thead>
                            <tr>
                                <th>Estudiante Reportado</th>
                                <th>Grado</th>
                                <th>Sección</th>
                                <th>Tutor</th>
                                <th>Fecha</th>
                                <th>Hora</th>
                                <th>Descripción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reportes as $reporte): ?>
                            <?php 
                            // Extraer grado y sección del campo grado_seccion_estudiante
                            $grado_seccion = $reporte['grado_seccion_estudiante'] ?? '';
                            $grado = substr($grado_seccion, 0, 1); // Primer carácter es el grado
                            $seccion = substr($grado_seccion, 1, 1); // Segundo carácter es la sección
                            ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($reporte['nombre_estudiante']) ?></strong>
                                    <?php if (!empty($reporte['dni_estudiante'])): ?>
                                        <br><small>DNI: <?= htmlspecialchars($reporte['dni_estudiante']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($grado) ?>°</td>
                                <td><?= htmlspecialchars($seccion) ?></td>
                                <td><?= htmlspecialchars($reporte['nombre_tutor']) ?></td>
                                <td><?= date('d/m/Y', strtotime($reporte['fecha'])) ?></td>
                                <td><?= htmlspecialchars($reporte['hora']) ?></td>
                                <td><?= htmlspecialchars($reporte['descripcion']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="sin-reportes">
                        <p>No hay reportes de tutores en este momento.</p>
                        <p>Los reportes enviados por los tutores aparecerán aquí.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <script>
        // Funcionalidad básica de filtros para reportes
        document.addEventListener('DOMContentLoaded', function() {
            const filtroGrado = document.getElementById('filtroGrado');
            const filtroSeccion = document.getElementById('filtroSeccion');
            const filtroEstudiante = document.getElementById('filtroEstudiante');
            const tabla = document.querySelector('.reportes-table tbody');
            const filas = tabla ? Array.from(tabla.getElementsByTagName('tr')) : [];

            function filtrarReportes() {
                if (!tabla) return;

                const valorGrado = filtroGrado.value;
                const valorSeccion = filtroSeccion.value;
                const valorEstudiante = filtroEstudiante.value.toLowerCase();

                filas.forEach(fila => {
                    const celdas = fila.getElementsByTagName('td');
                    const grado = celdas[1].textContent.trim().replace('°', ''); // Quitar el símbolo de grado
                    const seccion = celdas[2].textContent.trim();
                    const estudiante = celdas[0].textContent.toLowerCase();

                    const coincideGrado = !valorGrado || grado === valorGrado;
                    const coincideSeccion = !valorSeccion || seccion === valorSeccion;
                    const coincideEstudiante = !valorEstudiante || estudiante.includes(valorEstudiante);

                    if (coincideGrado && coincideSeccion && coincideEstudiante) {
                        fila.style.display = '';
                    } else {
                        fila.style.display = 'none';
                    }
                });

                // Actualizar contador
                const filasVisibles = filas.filter(fila => fila.style.display !== 'none');
                document.querySelector('.contador strong').textContent = filasVisibles.length;
            }

            // Event listeners para los filtros
            if (filtroGrado) filtroGrado.addEventListener('change', filtrarReportes);
            if (filtroSeccion) filtroSeccion.addEventListener('change', filtrarReportes);
            if (filtroEstudiante) filtroEstudiante.addEventListener('input', filtrarReportes);
        });
        </script>

        <?php elseif($seccion=='alertas'): ?>
        <!-- PANEL DE ALERTAS DE ESTUDIANTES -->
        <div class="alertas-container">
            <h2 style="color: #a30000; margin-bottom: 25px; text-align: center;"> Alertas de Estudiantes</h2>
            
            <!-- Información sobre colores y niveles -->
            <div class="info-colores">
                <h3>Colores de reportes:</h3>
                <div class="lista-colores">
                    <div class="item-color">
                        <div class="color-box color-muy-alto"></div>
                        <span><strong>5+ reportes:</strong> Muy alto (Rojo)</span>
                    </div>
                    <div class="item-color">
                        <div class="color-box color-alto"></div>
                        <span><strong>3-4 reportes:</strong> Alto (Naranja)</span>
                    </div>
                    <div class="item-color">
                        <div class="color-box color-medio"></div>
                        <span><strong>2 reportes:</strong> Medio (Amarillo)</span>
                    </div>
                    <div class="item-color">
                        <div class="color-box color-bajo"></div>
                        <span><strong>1 reporte:</strong> Bajo (Verde)</span>
                    </div>
                </div>
            </div>
            
            <?php if($alertas_query && $alertas_query->num_rows > 0): ?>
                <?php while($alerta = $alertas_query->fetch_assoc()): 
                    // Determinar el nivel de alerta basado en el número de reportes
                    $nivel_alerta = '';
                    $badge_class = '';
                    $badge_text = '';
                    
                    if ($alerta['total_reportes'] >= 5) {
                        $nivel_alerta = 'muy-alto';
                        $badge_class = 'badge-muy-alto';
                        $badge_text = '🔴 MUY ALTO';
                    } elseif ($alerta['total_reportes'] >= 3) {
                        $nivel_alerta = 'alto';
                        $badge_class = 'badge-alto';
                        $badge_text = '🟠 ALTO';
                    } elseif ($alerta['total_reportes'] == 2) {
                        $nivel_alerta = 'medio';
                        $badge_class = 'badge-medio';
                        $badge_text = '🟡 MEDIO';
                    } else {
                        $nivel_alerta = 'bajo';
                        $badge_class = 'badge-bajo';
                        $badge_text = '🟢 BAJO';
                    }
                ?>
                    <div class="alerta-item <?= $nivel_alerta ?>">
                        <div class="alerta-info">
                            <div class="alerta-nombre">
                                <span class="alerta-badge <?= $badge_class ?>">
                                    <?= $badge_text ?>
                                </span>
                                <?= htmlspecialchars($alerta['nombre_completo']) ?>
                            </div>
                            <div class="alerta-detalles">
                                Grado <?= $alerta['grado'] ?> - Sección <?= $alerta['seccion'] ?> 
                                | <?= $alerta['total_reportes'] ?> reporte(s)
                            </div>
                        </div>
                        <a href="estudiantes_P.php?buscar=<?= urlencode($alerta['nombre_completo']) ?>" class="btn-ver-detalles">
                            Ver Detalles
                        </a>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="sin-alertas">
                    <p>No hay alertas activas en este momento.</p>
                    <p style="margin-top: 10px; font-size: 0.9em;">Todos los estudiantes se encuentran en estado normal.</p>
                </div>
            <?php endif; ?>
        </div>

        <?php elseif($seccion=='historial'): ?>
        <!-- NUEVA SECCIÓN: HISTORIAL DE ESTUDIANTES - IGUAL QUE SUBDIRECTORA -->
        <div class="historial-container-nuevo">
            <h2 style="color: #a30000; margin-bottom: 25px; text-align: center;"> Historial de Estudiantes</h2>
            
            <!-- FILTROS -->
            <div class="filtros-container">
                <form method="GET" class="filtros-form">
                    <input type="hidden" name="seccion" value="historial">
                    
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
                        <a href="inicio_psicologa.php?seccion=historial" class="btn-limpiar-historial">Limpiar Filtros</a>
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
                        <?php while($estudiante = $historial_result->fetch_assoc()): 
                            // Determinar nivel de alerta
                            $nivel_alerta = '';
                            $estado_class = '';
                            $estado_text = '';
                            
                            if ($estudiante['estado_alerta'] == 'solucionado') {
                                $estado_class = 'estado-solucionado';
                                $estado_text = '✅ Solucionado';
                            } else {
                                $estado_class = 'estado-alerta';
                                if ($estudiante['total_reportes'] >= 5) {
                                    $nivel_alerta = 'muy-alto';
                                    $estado_text = '🔴 Muy Alto';
                                } elseif ($estudiante['total_reportes'] >= 3) {
                                    $nivel_alerta = 'alto';
                                    $estado_text = '🟠 Alto';
                                } elseif ($estudiante['total_reportes'] == 2) {
                                    $nivel_alerta = 'medio';
                                    $estado_text = '🟡 Medio';
                                } else {
                                    $nivel_alerta = 'bajo';
                                    $estado_text = '🟢 Bajo';
                                }
                            }
                        ?>
                            <tr>
                                <td><?= htmlspecialchars($estudiante['nombre_completo']) ?></td>
                                <td><?= $estudiante['grado'] ?></td>
                                <td><?= $estudiante['seccion'] ?></td>
                                <td><?= $estudiante['total_reportes'] ?></td>
                                <td><span class="<?= $estado_class ?>"><?= $estado_text ?></span></td>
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
        <?php endif; ?>
    </div>
</div>

<script>
// JavaScript adicional para mejorar la experiencia de usuario
document.addEventListener('DOMContentLoaded', function() {
    // Efecto suave en las tarjetas
    const cards = document.querySelectorAll('.card');
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-8px)';
        });
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
    
    // Prevenir que el sidebar se colapse accidentalmente en móvil
    if (window.innerWidth <= 768) {
        document.querySelector('.sidebar').classList.add('mobile-view');
    }
    
    window.addEventListener('resize', function() {
        if (window.innerWidth <= 768) {
            document.querySelector('.sidebar').classList.add('mobile-view');
        } else {
            document.querySelector('.sidebar').classList.remove('mobile-view');
        }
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
});
</script>
</body>
</html>