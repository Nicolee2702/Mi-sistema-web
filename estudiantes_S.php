<?php
// Sesión específica para subdirectora
session_name('Administrador(a)');
session_start();

if (!isset($_SESSION["email"]) || $_SESSION["cargo"] !== 'Administrador(a)') {
    header("Location: login.php");
    exit();
}

$nombre = explode(" ", $_SESSION["nombre"])[0];
$email = $_SESSION["email"];
$cargo = $_SESSION["cargo"];
$gradoSeccion = $_SESSION["grado_seccion"] ?? "";
$celular = $_SESSION["celular"];

require 'conexion.php';

// Variables de búsqueda y filtros
$terminoBusqueda = "";
$filtroGrado = isset($_GET['grado']) ? $_GET['grado'] : '';
$filtroSeccion = isset($_GET['seccion']) ? $_GET['seccion'] : '';
$filtroAlerta = isset($_GET['alerta']) ? $_GET['alerta'] : '';
$resultadosBusqueda = [];
$estudianteEncontrado = null;

// Mostrar mensajes de éxito/error
$mensaje_eliminacion = "";
if(isset($_SESSION['mensaje_eliminacion'])) {
    $mensaje_eliminacion = $_SESSION['mensaje_eliminacion'];
    unset($_SESSION['mensaje_eliminacion']);
}

if(isset($_SESSION['error_eliminacion'])) {
    $error_eliminacion = $_SESSION['error_eliminacion'];
    unset($_SESSION['error_eliminacion']);
}

// Construir consulta base con filtros
$whereConditions = [];
$params = [];
$types = '';

// Procesar búsqueda por término
if(isset($_GET['buscar']) && !empty($_GET['termino'])) {
    $terminoBusqueda = trim($_GET['termino']);
    $whereConditions[] = "(nombre_completo LIKE ? OR dni LIKE ? OR grado LIKE ? OR seccion LIKE ?)";
    $terminoLike = "%" . $terminoBusqueda . "%";
    $params = array_merge($params, [$terminoLike, $terminoLike, $terminoLike, $terminoLike]);
    $types .= 'ssss';
}

// Procesar filtro por grado
if(!empty($filtroGrado)) {
    $whereConditions[] = "grado = ?";
    $params[] = $filtroGrado;
    $types .= 's';
}

// Procesar filtro por sección
if(!empty($filtroSeccion)) {
    $whereConditions[] = "seccion = ?";
    $params[] = $filtroSeccion;
    $types .= 's';
}

// Filtro por nivel de alerta basado en total_reportes
if(!empty($filtroAlerta)) {
    switch($filtroAlerta) {
        case 'muy-alto':
            $whereConditions[] = "total_reportes >= 5";
            break;
        case 'alto':
            $whereConditions[] = "total_reportes BETWEEN 3 AND 4";
            break;
        case 'medio':
            $whereConditions[] = "total_reportes = 2";
            break;
        case 'bajo':
            $whereConditions[] = "total_reportes = 1";
            break;
        case 'normal':
            $whereConditions[] = "total_reportes = 0";
            break;
    }
}

// En la consulta SQL, agrega:
$sql = "SELECT id, dni, nombre_completo, grado, seccion, total_reportes, estado_alerta 
        FROM ficha_estudiante2 
        WHERE (estado = 'activo' OR estado IS NULL)";

if(!empty($whereConditions)) {
    $sql .= " AND " . implode(" AND ", $whereConditions);
}
// Ordenar resultados
if(!empty($terminoBusqueda)) {
    $sql .= " ORDER BY 
             CASE 
                 WHEN dni = ? THEN 1
                 WHEN nombre_completo LIKE ? THEN 2
                 ELSE 3
             END,
             nombre_completo ASC";
    $params[] = $terminoBusqueda;
    $params[] = "%" . $terminoBusqueda . "%";
    $types .= 'ss';
} else {
    $sql .= " ORDER BY 
             total_reportes DESC,
             CASE 
                 WHEN grado = '1' THEN 1
                 WHEN grado = '2' THEN 2
                 WHEN grado = '3' THEN 3
                 WHEN grado = '4' THEN 4
                 WHEN grado = '5' THEN 5
                 ELSE 6
             END,
             CASE 
                 WHEN seccion = 'A' THEN 1
                 WHEN seccion = 'B' THEN 2
                 WHEN seccion = 'C' THEN 3
                 WHEN seccion = 'D' THEN 4
                 WHEN seccion = 'E' THEN 5
                 WHEN seccion = 'F' THEN 6
                 ELSE 7
             END,
             nombre_completo ASC";
}

// Ejecutar consulta
if(!empty($whereConditions) || !empty($terminoBusqueda)) {
    $stmt = $conexion->prepare($sql);
    if(!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    while($row = $result->fetch_assoc()) {
        $resultadosBusqueda[] = $row;
    }
    $stmt->close();
    
    if(!empty($resultadosBusqueda)) {
        $estudianteEncontrado = $resultadosBusqueda[0];
    }
} else {
    // Obtener todos los estudiantes si no hay búsqueda ni filtros
    $result = $conexion->query($sql);
    $estudiantes = [];
    if($result && $result->num_rows > 0){
        while($row = $result->fetch_assoc()){
            $estudiantes[] = $row;
        }
    }
}

// Función: Determinar si debe mostrarse el efecto "ENCONTRADO"
function debeMostrarEncontrado($terminoBusqueda, $resultados) {
    if (empty($terminoBusqueda) || count($resultados) !== 1) {
        return false;
    }
    
    $primerResultado = $resultados[0];
    
    if ($primerResultado['dni'] === $terminoBusqueda) {
        return true;
    }
    
    if (strtolower($primerResultado['nombre_completo']) === strtolower($terminoBusqueda)) {
        return true;
    }
    
    return false;
}

// Función para obtener el nombre del grado en español
function obtenerNombreGrado($grado) {
    $nombresGrados = [
        '1' => 'Primer Grado',
        '2' => 'Segundo Grado', 
        '3' => 'Tercer Grado',
        '4' => 'Cuarto Grado',
        '5' => 'Quinto Grado'
    ];
    return isset($nombresGrados[$grado]) ? $nombresGrados[$grado] : "Grado $grado";
}

// Función: Obtener texto descriptivo del nivel de alerta basado en reportes
function obtenerTextoAlerta($totalReportes) {
    if ($totalReportes >= 5) {
        return '🔴 Muy Alto';
    } elseif ($totalReportes >= 3) {
        return '🟠 Alto';
    } elseif ($totalReportes == 2) {
        return '🟡 Medio';
    } elseif ($totalReportes == 1) {
        return '🟢 Bajo';
    } else {
        return '✅ Normal';
    }
}

// Función: Obtener texto del filtro de alerta
function obtenerTextoFiltroAlerta($filtroAlerta) {
    $textosAlerta = [
        'muy-alto' => '🔴 Muy Alto (5+ reportes)',
        'alto' => '🟠 Alto (3-4 reportes)',
        'medio' => '🟡 Medio (2 reportes)',
        'bajo' => '🟢 Bajo (1 reporte)',
        'normal' => '✅ Normal (0 reportes)'
    ];
    return isset($textosAlerta[$filtroAlerta]) ? $textosAlerta[$filtroAlerta] : 'Estado desconocido';
}

// MODIFICACIÓN: Determinar color del badge según cantidad de reportes
function obtenerColorReportes($totalReportes) {
    if ($totalReportes >= 5) {
        return 'badge-rojo';
    } elseif ($totalReportes >= 3) {
        return 'badge-naranja';
    } elseif ($totalReportes >= 2) {
        return 'badge-amarillo';
    } else {
        return 'badge-verde';
    }
}

// MODIFICACIÓN: Determinar clase de alerta solo cuando estado_alerta no es 'normal'
function obtenerClaseAlerta($totalReportes, $estadoAlerta) {
    if ($estadoAlerta != 'normal') {
        if ($totalReportes >= 5) {
            return 'estado-critico';
        } elseif ($totalReportes >= 3) {
            return 'estado-advertencia';
        }
    }
    return '';
}

// MODIFICACIÓN: Determinar texto de alerta solo cuando estado_alerta no es 'normal'
function obtenerTextoBadgeAlerta($totalReportes, $estadoAlerta) {
    if ($estadoAlerta != 'normal') {
        if ($totalReportes >= 5) {
            return '🔴 ALERTA CRÍTICA';
        } elseif ($totalReportes >= 3) {
            return '🟡 ADVERTENCIA';
        }
    }
    return '';
}

// MODIFICACIÓN: Determinar si mostrar indicador de estudiante reportado
function esEstudianteReportado($totalReportes, $estadoAlerta) {
    return $estadoAlerta != 'normal' && $totalReportes >= 5;
}

$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Estudiantes - Subdirectora</title>
<link rel="icon" type="image/png" href="logo1.png">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
* {margin:0; padding:0; box-sizing:border-box;}
body {
    font-family:'Poppins',sans-serif;
    background:#f8f9fa;
    display:flex;
    flex-direction:column;
    min-height:100vh;
}

/* HEADER COMPACTO CON SEPARACIÓN DE 3CM */
.top-section { 
    display:flex; 
    align-items:center; 
    width:100%; 
    box-shadow:0 3px 10px rgba(0,0,0,0.1); 
    gap:30px;
    padding:0 15px;
    height:90px;
    background: #f8f9fa;
}
.topbar { 
    width:200px; 
    height:75px;
    background-color:#0b1d3a; 
    display:flex; 
    align-items:center; 
    justify-content:center; 
    position:relative; 
    border-radius:8px;
    flex-shrink: 0;
    margin-left: 10px;
}
.topbar img.logo { width:70px; height:auto; }
.x-btn { 
    position:absolute; 
    top:8px; 
    left:8px; 
    width:25px; 
    height:25px; 
    cursor:pointer; 
    transition:transform 0.2s ease; 
}
.x-btn:hover { transform:scale(1.15); }

/* CONTENEDOR PRINCIPAL CON FONDO ROJO */
.header-content {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex: 1;
    background:#a30000;
    height:75px;
    padding:0 25px;
    border-radius:8px;
    margin-right: 10px;
}

.header-title {
    flex-shrink: 0;
}

.header-title h1 {
    font-size: 1.6em;
    font-weight: 600;
    color: white;
    white-space: nowrap;
    font-family:'Poppins',sans-serif;
}

/* CONTENEDOR COMPACTO DE BUSQUEDA Y FILTROS */
.search-filters-container {
    display: flex;
    align-items: center;
    gap: 15px;
    flex: 1;
    max-width: 1000px;
    justify-content: flex-end;
}

/* BUSCADOR COMPACTO */
.form-busqueda {
    display: flex;
    align-items: center;
    gap: 10px;
    background: white;
    border-radius: 8px;
    padding: 8px 15px;
    border: 1px solid #ddd;
    min-width: 250px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    font-family:'Poppins',sans-serif;
}

.form-busqueda input {
    border: none;
    outline: none;
    font-size: 1em;
    width: 200px;
    color: #333;
    background: transparent;
    font-family:'Poppins',sans-serif;
}

.form-busqueda button {
    background: none;
    border: none;
    cursor: pointer;
    padding: 0;
    display: flex;
    align-items: center;
}

.form-busqueda .icon {
    width: 20px;
    height: 20px;
    filter: invert(0);
}

/* FILTROS COMPACTOS */
.filtros-container {
    display: flex;
    align-items: center;
    gap: 12px;
}

.filtro-group {
    display: flex;
    align-items: center;
    gap: 8px;
}

.filtro-label {
    font-size: 0.9em;
    color: white;
    font-weight: 500;
    white-space: nowrap;
    font-family:'Poppins',sans-serif;
}

.filtro-select {
    border: 1px solid #ddd;
    border-radius: 6px;
    padding: 8px 12px;
    font-size: 0.9em;
    background: white;
    color: #333;
    cursor: pointer;
    outline: none;
    transition: border-color 0.3s;
    min-width: 120px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    font-family:'Poppins',sans-serif;
}

.filtro-select:hover {
    border-color: #a30000;
}

.filtro-select:focus {
    border-color: #a30000;
    box-shadow: 0 0 0 2px rgba(163, 0, 0, 0.1);
}

.btn-limpiar-filtros {
    background: white;
    color: #a30000;
    border: 1px solid #a30000;
    padding: 8px 15px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 0.85em;
    transition: 0.3s;
    white-space: nowrap;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    font-weight: 500;
    font-family:'Poppins',sans-serif;
}

.btn-limpiar-filtros:hover {
    background: #a30000;
    color: white;
}

/* CONTENIDO PRINCIPAL */
.content { 
    flex:1; 
    padding:35px; 
    background:#fff; 
    margin:25px auto; 
    width:95%; 
    border-radius:12px; 
    box-shadow:0 4px 10px rgba(0,0,0,0.05); 
}

/* ESTILOS PARA ALERTAS */
.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 25px;
    font-size: 1em;
    font-family:'Poppins',sans-serif;
}

.alert-success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert-error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.estado-critico {
    border: 3px solid #dc3545 !important;
    background: linear-gradient(135deg, #ffe6e6 0%, #ffcccc 100%) !important;
    position: relative;
    animation: alertaCritica 2s infinite;
}

.estado-advertencia {
    border: 3px solid #ffc107 !important;
    background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%) !important;
}

.estado-reportado {
    border: 3px solid #8B0000 !important;
    background: linear-gradient(135deg, #fff0f0 0%, #ffe6e6 100%) !important;
    position: relative;
}

.badge-alerta {
    position: absolute;
    top: -12px;
    left: 50%;
    transform: translateX(-50%);
    padding: 6px 15px;
    border-radius: 15px;
    font-size: 0.85em;
    font-weight: 600;
    z-index: 10;
    color: white;
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
    white-space: nowrap;
    font-family:'Poppins',sans-serif;
}

.badge-critico {
    background: #dc3545;
    animation: palpitar 1.5s infinite;
}

.badge-advertencia {
    background: #ffc107;
    color: #000;
}

.badge-reportado {
    background: #8B0000;
    color: white;
    position: absolute;
    top: -12px;
    right: 15px;
    padding: 6px 15px;
    border-radius: 15px;
    font-size: 0.85em;
    font-weight: 600;
    z-index: 10;
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
    animation: palpitar 2s infinite;
    font-family:'Poppins',sans-serif;
}

@keyframes alertaCritica {
    0% { box-shadow: 0 4px 15px rgba(220, 53, 69, 0.4); }
    50% { box-shadow: 0 4px 25px rgba(220, 53, 69, 0.7); }
    100% { box-shadow: 0 4px 15px rgba(220, 53, 69, 0.4); }
}

@keyframes palpitar {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}

/* BADGES DE REPORTES */
.contador-reportes {
    padding: 4px 10px;
    border-radius: 10px;
    font-size: 0.8em;
    font-weight: 600;
    margin-left: 10px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.2);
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

/* NUEVO: Badge para estudiantes solucionados (estado_alerta = 'normal') */
.badge-solucionado {
    background: #6c757d;
    color: white;
}

/* TARJETA DE ESTUDIANTE */
.estudiante-card { 
    display: flex;
    align-items: center;
    padding: 18px 20px;
    margin-bottom: 15px;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    transition: 0.3s ease;
    position: relative;
    border: 2px solid transparent;
    cursor: pointer;
    min-height: 85px;
    font-family:'Poppins',sans-serif;
}
.estudiante-card:hover { 
    transform: translateY(-3px); 
    box-shadow: 0 8px 20px rgba(0,0,0,0.25); 
}

.estudiante-info-container {
    display: flex;
    flex-direction: column;
    flex: 1;
    gap: 8px;
}

.estudiante-nombre-linea {
    display: flex;
    align-items: center;
    gap: 12px;
    font-weight: 600;
    font-size: 1.2em;
    color: #333;
    font-family:'Poppins',sans-serif;
}

.estudiante-reporte-linea {
    display: flex;
    align-items: center;
    gap: 20px;
    font-size: 1em;
    color: #666;
    font-family:'Poppins',sans-serif;
}

.estudiante-destacado {
    border: 3px solid #a30000;
    background: linear-gradient(135deg, #fff5f5 0%, #ffffff 100%);
    animation: palpitar 2s infinite;
    box-shadow: 0 4px 15px rgba(163, 0, 0, 0.3);
}

.badge-destacado {
    position: absolute;
    top: -12px;
    right: 60px;
    background: #a30000;
    color: white;
    padding: 6px 15px;
    border-radius: 15px;
    font-size: 0.85em;
    font-weight: 600;
    animation: palpitar 2s infinite;
    z-index: 10;
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
    font-family:'Poppins',sans-serif;
}

.estudiante-card img { 
    width: 60px; 
    height: 60px; 
    border-radius: 50%; 
    margin-right: 20px; 
    object-fit: cover;
    flex-shrink: 0;
}

/* CONTENEDOR DE ICONOS */
.icons-container {
    display: flex;
    gap: 12px;
    margin-left: auto;
    flex-shrink: 0;
}

.edit-icon, .delete-icon {
    width: 28px;
    height: 28px;
    transition: transform 0.2s ease;
    cursor: pointer;
}

.edit-icon img, .delete-icon img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.edit-icon {
    filter: invert(18%) sepia(96%) saturate(6241%) hue-rotate(349deg) brightness(93%) contrast(100%);
}

.delete-icon {
    filter: invert(18%) sepia(96%) saturate(6241%) hue-rotate(349deg) brightness(93%) contrast(100%);
}

.edit-icon:hover {
    transform: scale(1.1);
}

.delete-icon:hover {
    transform: scale(1.1);
}

.add-btn { 
    position:fixed; 
    bottom:40px; 
    right:40px; 
    background-color:#a30000; 
    border:none; 
    border-radius:50%; 
    width:75px; 
    height:75px; 
    box-shadow:0 4px 10px rgba(0,0,0,0.3); 
    cursor:pointer; 
    display:flex; 
    align-items:center; 
    justify-content:center; 
    transition:0.3s; 
}
.add-btn:hover { 
    background-color:#7a0000; 
    transform:scale(1.05); 
}
.add-btn img { 
    width:40px; 
    height:40px; 
}
.placeholder { 
    text-align:center; 
    color:#888; 
    font-size:1.2em; 
    margin-top:60px; 
    font-family:'Poppins',sans-serif;
}

.contador-resultados {
    text-align: center;
    color: #666;
    margin-bottom: 25px;
    font-size: 1.05em;
    background: #f8f9fa;
    padding: 12px 20px;
    border-radius: 20px;
    display: inline-block;
    margin: 0 auto 25px auto;
    font-family:'Poppins',sans-serif;
}

.resultados-container {
    width: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
}

.sin-resultados {
    text-align: center;
    color: #888;
    padding: 50px;
    background: #f8f9fa;
    border-radius: 12px;
    margin: 25px 0;
    font-family:'Poppins',sans-serif;
}

.sin-resultados img {
    width: 70px;
    height: 70px;
    margin-bottom: 20px;
    opacity: 0.5;
}

/* Estilos para separadores de grado */
.grupo-grado {
    width: 100%;
    max-width: 900px;
    margin-bottom: 30px;
}

.separador-grado {
    background: linear-gradient(135deg, #a30000, #0b1d3a);
    color: white;
    padding: 15px 25px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-weight: 600;
    font-size: 1.2em;
    text-align: center;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    font-family:'Poppins',sans-serif;
}

.subseccion-seccion {
    margin-left: 25px;
    margin-bottom: 15px;
}

.etiqueta-seccion {
    background: #e9ecef;
    color: #495057;
    padding: 10px 18px;
    border-radius: 6px;
    margin-bottom: 12px;
    font-weight: 500;
    font-size: 1.05em;
    border-left: 4px solid #a30000;
    font-family:'Poppins',sans-serif;
}

/* Indicador de filtros activos */
.filtros-activos {
    background: #fff3cd;
    border: 1px solid #ffeaa7;
    border-radius: 8px;
    padding: 15px 20px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    font-family:'Poppins',sans-serif;
}

.filtro-activo {
    background: #a30000;
    color: white;
    padding: 6px 12px;
    border-radius: 15px;
    font-size: 0.9em;
    display: flex;
    align-items: center;
    gap: 8px;
    font-family:'Poppins',sans-serif;
}

.filtro-activo .cerrar {
    cursor: pointer;
    font-weight: bold;
    margin-left: 8px;
}

/* Leyenda de alertas */
.leyenda-reportes {
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 15px 20px;
    margin-bottom: 25px;
    font-size: 0.95em;
    font-family:'Poppins',sans-serif;
}

.leyenda-titulo {
    color: #a30000;
    font-weight: 600;
    margin-bottom: 10px;
    font-size: 1em;
    font-family:'Poppins',sans-serif;
}

.leyenda-items {
    display: flex;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

.leyenda-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9em;
    font-family:'Poppins',sans-serif;
}

.leyenda-reportados {
    background: #fff0f0;
    border: 1px solid #ffcccc;
    border-radius: 8px;
    padding: 15px 20px;
    margin-bottom: 25px;
    font-size: 0.95em;
    font-family:'Poppins',sans-serif;
}

.leyenda-reportados .leyenda-titulo {
    color: #8B0000;
}

/* Modal de confirmación para eliminar */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.modal-content {
    background-color: white;
    margin: 15% auto;
    padding: 25px;
    border-radius: 12px;
    width: 90%;
    max-width: 450px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.3);
    text-align: center;
    font-family:'Poppins',sans-serif;
}

.modal-buttons {
    display: flex;
    justify-content: center;
    gap: 20px;
    margin-top: 25px;
}

.btn-confirmar {
    background: #dc3545;
    color: white;
    border: none;
    padding: 10px 25px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 500;
    transition: 0.3s;
    font-family:'Poppins',sans-serif;
}

.btn-confirmar:hover {
    background: #c82333;
}

.btn-cancelar {
    background: #6c757d;
    color: white;
    border: none;
    padding: 10px 25px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 500;
    transition: 0.3s;
    font-family:'Poppins',sans-serif;
}

.btn-cancelar:hover {
    background: #5a6268;
}

/* Responsive */
@media (max-width: 768px) {
    .top-section {
        flex-direction: column;
        height: auto;
        gap: 12px;
        padding: 12px;
    }
    
    .topbar {
        width: 100%;
        margin: 0;
    }
    
    .header-content {
        flex-direction: column;
        height: auto;
        padding: 18px;
        gap: 18px;
    }
    
    .search-filters-container {
        flex-direction: column;
        width: 100%;
    }
    
    .filtros-container {
        flex-wrap: wrap;
        justify-content: center;
    }
    
    .form-busqueda {
        width: 100%;
    }
    
    .form-busqueda input {
        width: 100%;
    }
    
    .leyenda-items {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
    }
    
    .estudiante-card {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .estudiante-info-container {
        width: 100%;
        margin-bottom: 12px;
    }
    
    .icons-container {
        align-self: flex-end;
        margin-top: 12px;
    }
    
    .content {
        padding: 20px;
        margin: 15px auto;
    }
}
</style>
</head>
<body>

<div class="top-section">
    <!-- LOGO AZUL SEPARADO -->
    <div class="topbar">
        <img src="cerrar_ventana-.png" class="x-btn" onclick="window.location.href='inicio_subdirectora.php'">
        <img src="logo1.png" class="logo">
    </div>

    <!-- CONTENIDO CON FONDO ROJO -->
    <div class="header-content">
        <div class="header-title">
            <h1>Estudiantes</h1>
        </div>
        
        <!-- CONTENEDOR COMPACTO DE BUSQUEDA Y FILTROS -->
        <div class="search-filters-container">
            <!-- BUSCADOR COMPACTO -->
            <form method="GET" class="form-busqueda" id="formBusqueda">
                <input type="text" name="termino" placeholder="Buscar..." 
                       value="<?= htmlspecialchars($terminoBusqueda) ?>" 
                       id="inputBusqueda">
                <button type="submit" name="buscar">
                    <img src="busqueda.png" class="icon" alt="Buscar">
                </button>
            </form>

            <!-- FILTROS COMPACTOS -->
            <div class="filtros-container">
                <div class="filtro-group">
                    <span class="filtro-label">Grado:</span>
                    <select name="grado" class="filtro-select" onchange="aplicarFiltros()" id="filtroGrado">
                        <option value="">Todos</option>
                        <option value="1" <?= $filtroGrado == '1' ? 'selected' : '' ?>>1°</option>
                        <option value="2" <?= $filtroGrado == '2' ? 'selected' : '' ?>>2°</option>
                        <option value="3" <?= $filtroGrado == '3' ? 'selected' : '' ?>>3°</option>
                        <option value="4" <?= $filtroGrado == '4' ? 'selected' : '' ?>>4°</option>
                        <option value="5" <?= $filtroGrado == '5' ? 'selected' : '' ?>>5°</option>
                    </select>
                </div>

                <div class="filtro-group">
                    <span class="filtro-label">Sección:</span>
                    <select name="seccion" class="filtro-select" onchange="aplicarFiltros()" id="filtroSeccion">
                        <option value="">Todas</option>
                        <option value="A" <?= $filtroSeccion == 'A' ? 'selected' : '' ?>>A</option>
                        <option value="B" <?= $filtroSeccion == 'B' ? 'selected' : '' ?>>B</option>
                        <option value="C" <?= $filtroSeccion == 'C' ? 'selected' : '' ?>>C</option>
                        <option value="D" <?= $filtroSeccion == 'D' ? 'selected' : '' ?>>D</option>
                        <option value="E" <?= $filtroSeccion == 'E' ? 'selected' : '' ?>>E</option>
                        <option value="F" <?= $filtroSeccion == 'F' ? 'selected' : '' ?>>F</option>
                    </select>
                </div>

                <!-- FILTRO: Nivel de Alerta basado en reportes -->
                <div class="filtro-group">
                    <span class="filtro-label">Alerta:</span>
                    <select name="alerta" class="filtro-select" onchange="aplicarFiltros()" id="filtroAlerta">
                        <option value="">Todas</option>
                        <option value="muy-alto" <?= $filtroAlerta == 'muy-alto' ? 'selected' : '' ?>>🔴 Muy Alto (5+)</option>
                        <option value="alto" <?= $filtroAlerta == 'alto' ? 'selected' : '' ?>>🟠 Alto (3-4)</option>
                        <option value="medio" <?= $filtroAlerta == 'medio' ? 'selected' : '' ?>>🟡 Medio (2)</option>
                        <option value="bajo" <?= $filtroAlerta == 'bajo' ? 'selected' : '' ?>>🟢 Bajo (1)</option>
                        <option value="normal" <?= $filtroAlerta == 'normal' ? 'selected' : '' ?>>✅ Normal (0)</option>
                    </select>
                </div>

                <?php if(!empty($terminoBusqueda) || !empty($filtroGrado) || !empty($filtroSeccion) || !empty($filtroAlerta)): ?>
                    <button type="button" class="btn-limpiar-filtros" onclick="limpiarFiltros()">
                        Limpiar
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="content">
    <!-- Mostrar mensajes de éxito/error -->
    <?php if(!empty($mensaje_eliminacion)): ?>
        <div class="alert alert-success">
            <?= $mensaje_eliminacion ?>
        </div>
    <?php endif; ?>

    <?php if(!empty($error_eliminacion)): ?>
        <div class="alert alert-error">
            <?= $error_eliminacion ?>
        </div>
    <?php endif; ?>

    <!-- Leyenda de reportes -->
    <div class="leyenda-reportes">
        <div class="leyenda-titulo"> Colores de reportes:</div>
        <div class="leyenda-items">
            <div class="leyenda-item">
                <span class="contador-reportes badge-rojo">5+</span>
                <span>Muy alto</span>
            </div>
            <div class="leyenda-item">
                <span class="contador-reportes badge-naranja">3-4</span>
                <span>Alto</span>
            </div>
            <div class="leyenda-item">
                <span class="contador-reportes badge-amarillo">2</span>
                <span>Medio</span>
            </div>
            <div class="leyenda-item">
                <span class="contador-reportes badge-verde">1</span>
                <span>Bajo</span>
            </div>
        </div>
    </div>

    <!-- Leyenda para estudiantes reportados -->
    <div class="leyenda-reportados">
        <div class="leyenda-titulo">⚠️ Indicador de estudiantes reportados:</div>
        <div class="leyenda-items">
            <div class="leyenda-item">
                <span>Estudiante con 5+ reportes y estado_alerta != 'normal'</span>
            </div>
        </div>
    </div>

    <!-- Mostrar filtros activos -->
    <?php if(!empty($terminoBusqueda) || !empty($filtroGrado) || !empty($filtroSeccion) || !empty($filtroAlerta)): ?>
        <div class="filtros-activos">
            <strong>Filtros aplicados:</strong>
            <?php if(!empty($terminoBusqueda)): ?>
                <span class="filtro-activo">
                    Búsqueda: "<?= htmlspecialchars($terminoBusqueda) ?>"
                    <span class="cerrar" onclick="removerFiltro('termino')">×</span>
                </span>
            <?php endif; ?>
            <?php if(!empty($filtroGrado)): ?>
                <span class="filtro-activo">
                    Grado: <?= obtenerNombreGrado($filtroGrado) ?>
                    <span class="cerrar" onclick="removerFiltro('grado')">×</span>
                </span>
            <?php endif; ?>
            <?php if(!empty($filtroSeccion)): ?>
                <span class="filtro-activo">
                    Sección: <?= htmlspecialchars($filtroSeccion) ?>
                    <span class="cerrar" onclick="removerFiltro('seccion')">×</span>
                </span>
            <?php endif; ?>
            <?php if(!empty($filtroAlerta)): ?>
                <span class="filtro-activo">
                    Alerta: <?= obtenerTextoFiltroAlerta($filtroAlerta) ?>
                    <span class="cerrar" onclick="removerFiltro('alerta')">×</span>
                </span>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if(!empty($terminoBusqueda) || !empty($filtroGrado) || !empty($filtroSeccion) || !empty($filtroAlerta)): ?>
        <div class="contador-resultados">
            <?= count($resultadosBusqueda) ?> estudiante(s) encontrado(s)
            <?php if(!empty($terminoBusqueda)): ?>
                para "<?= htmlspecialchars($terminoBusqueda) ?>"
            <?php endif; ?>
            <?php if(!empty($filtroGrado) || !empty($filtroSeccion) || !empty($filtroAlerta)): ?>
                en 
                <?= !empty($filtroGrado) ? $filtroGrado . '°' : '' ?>
                <?= !empty($filtroSeccion) ? ' "' . $filtroSeccion . '"' : '' ?>
                <?= !empty($filtroAlerta) ? ' - ' . obtenerTextoFiltroAlerta($filtroAlerta) : '' ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="resultados-container">
    <?php if(!empty($resultadosBusqueda)): ?>
        <?php 
        $mostrarEncontrado = debeMostrarEncontrado($terminoBusqueda, $resultadosBusqueda);
        ?>
        
        <?php foreach($resultadosBusqueda as $index => $estudiante): ?>
            <?php 
            // MODIFICACIÓN: Solo mostrar alertas si estado_alerta no es 'normal'
            $claseAlerta = obtenerClaseAlerta($estudiante['total_reportes'], $estudiante['estado_alerta']);
            $textoBadgeAlerta = obtenerTextoBadgeAlerta($estudiante['total_reportes'], $estudiante['estado_alerta']);
            $esReportado = esEstudianteReportado($estudiante['total_reportes'], $estudiante['estado_alerta']);
            $colorReportes = obtenerColorReportes($estudiante['total_reportes']);
            ?>
            
            <div class="estudiante-card <?= $claseAlerta ?> <?= $index === 0 && $mostrarEncontrado ? 'estudiante-destacado' : '' ?>" style="width: 100%; max-width: 900px;">
                <?php if(!empty($textoBadgeAlerta)): ?>
                    <div class="badge-alerta <?= $estudiante['total_reportes'] >= 5 ? 'badge-critico' : 'badge-advertencia' ?>">
                        <?= $textoBadgeAlerta ?> 
                        <span class="contador-reportes <?= $colorReportes ?>"><?= $estudiante['total_reportes'] ?> reportes</span>
                    </div>
                <?php endif; ?>
                
                <?php if($esReportado): ?>
                    <div class="badge-reportado">🚨 REPORTADO</div>
                <?php endif; ?>
                
                <?php if($index === 0 && $mostrarEncontrado): ?>
                    <div class="badge-destacado">¡ENCONTRADO!</div>
                <?php endif; ?>
                
                <a href="ver_ficha_S.php?id=<?= $estudiante['id'] ?>" style="text-decoration:none; color:inherit; display:flex; align-items:center; flex:1;">
                    <img src="perfil.png" alt="Perfil">
                    
                    <div class="estudiante-info-container">
                        <div class="estudiante-nombre-linea">
                            <?= htmlspecialchars($estudiante['nombre_completo']) ?>
                            <?php if($estudiante['estado_alerta'] == 'normal' && $estudiante['total_reportes'] > 0): ?>
                                <span class="contador-reportes badge-solucionado">
                                    Solucionado (<?= $estudiante['total_reportes'] ?> reportes)
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="estudiante-reporte-linea">
                            <span>Grado: <?= htmlspecialchars($estudiante['grado']) ?> | Sección: <?= htmlspecialchars($estudiante['seccion']) ?></span>
                            <span>DNI: <?= htmlspecialchars($estudiante['dni']) ?></span>
                            <?php if($estudiante['total_reportes'] > 0): ?>
                                <span class="contador-reportes <?= $colorReportes ?>"><?= $estudiante['total_reportes'] ?> reportes</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
                
                <div class="icons-container">
                    <!-- Icono editar - CORREGIDO: usa editar_fichaS.php -->
                    <a href="editar_fichaS.php?id=<?= $estudiante['id'] ?>" class="edit-icon">
                        <img src="editar.png" alt="Editar">
                    </a>
                    <!-- Icono eliminar - CORREGIDO: usa eliminar_estudiante.php -->
                    <a href="#" class="delete-icon" onclick="confirmarEliminacion(<?= $estudiante['id'] ?>, '<?= htmlspecialchars(addslashes($estudiante['nombre_completo'])) ?>')">
                        <img src="eliminar.png" alt="Eliminar">
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    
    <?php elseif(!empty($terminoBusqueda) || !empty($filtroGrado) || !empty($filtroSeccion) || !empty($filtroAlerta)): ?>
        <div class="sin-resultados">
            <img src="no-results.png" alt="Sin resultados" onerror="this.style.display='none'">
            <h3>No se encontraron estudiantes</h3>
            <p>No se encontraron resultados con los filtros aplicados.</p>
            <p>Intenta ajustar los criterios de búsqueda.</p>
        </div>
    
    <?php elseif(!empty($estudiantes)): ?>
        <!-- Mostrar todos los estudiantes agrupados por grado y sección -->
        <?php 
        $estudiantesAgrupados = [];
        foreach($estudiantes as $estudiante) {
            $grado = $estudiante['grado'];
            $seccion = $estudiante['seccion'];
            
            if (!isset($estudiantesAgrupados[$grado])) {
                $estudiantesAgrupados[$grado] = [];
            }
            if (!isset($estudiantesAgrupados[$grado][$seccion])) {
                $estudiantesAgrupados[$grado][$seccion] = [];
            }
            
            $estudiantesAgrupados[$grado][$seccion][] = $estudiante;
        }
        
        $gradosOrdenados = ['1', '2', '3', '4', '5'];
        ?>
        
        <?php foreach($gradosOrdenados as $grado): ?>
            <?php if(isset($estudiantesAgrupados[$grado])): ?>
                <div class="grupo-grado">
                    <div class="separador-grado"><?= obtenerNombreGrado($grado) ?></div>
                    
                    <?php 
                    $secciones = $estudiantesAgrupados[$grado];
                    ksort($secciones);
                    ?>
                    
                    <?php foreach($secciones as $seccion => $estudiantesSeccion): ?>
                        <div class="subseccion-seccion">
                            <div class="etiqueta-seccion">Sección <?= htmlspecialchars($seccion) ?></div>
                            
                            <?php foreach($estudiantesSeccion as $estudiante): ?>
                                <?php 
                                // MODIFICACIÓN: Solo mostrar alertas si estado_alerta no es 'normal'
                                $claseAlerta = obtenerClaseAlerta($estudiante['total_reportes'], $estudiante['estado_alerta']);
                                $textoBadgeAlerta = obtenerTextoBadgeAlerta($estudiante['total_reportes'], $estudiante['estado_alerta']);
                                $esReportado = esEstudianteReportado($estudiante['total_reportes'], $estudiante['estado_alerta']);
                                $colorReportes = obtenerColorReportes($estudiante['total_reportes']);
                                ?>
                                
                                <div class="estudiante-card <?= $claseAlerta ?>">
                                    <?php if(!empty($textoBadgeAlerta)): ?>
                                        <div class="badge-alerta <?= $estudiante['total_reportes'] >= 5 ? 'badge-critico' : 'badge-advertencia' ?>">
                                            <?= $textoBadgeAlerta ?> 
                                            <span class="contador-reportes <?= $colorReportes ?>"><?= $estudiante['total_reportes'] ?> reportes</span>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if($esReportado): ?>
                                        <div class="badge-reportado">🚨 REPORTADO</div>
                                    <?php endif; ?>
                                    
                                    <a href="ver_ficha_S.php?id=<?= $estudiante['id'] ?>" style="text-decoration:none; color:inherit; display:flex; align-items:center; flex:1;">
                                        <img src="perfil.png" alt="Perfil">
                                        
                                        <div class="estudiante-info-container">
                                            <div class="estudiante-nombre-linea">
                                                <?= htmlspecialchars($estudiante['nombre_completo']) ?>
                                                <?php if($estudiante['estado_alerta'] == 'normal' && $estudiante['total_reportes'] > 0): ?>
                                                    <span class="contador-reportes badge-solucionado">
                                                        ✅ Solucionado (<?= $estudiante['total_reportes'] ?> reportes)
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="estudiante-reporte-linea">
                                                <span>Grado: <?= htmlspecialchars($estudiante['grado']) ?> | Sección: <?= htmlspecialchars($estudiante['seccion']) ?></span>
                                                <?php if($estudiante['total_reportes'] > 0): ?>
                                                    <span class="contador-reportes <?= $colorReportes ?>"><?= $estudiante['total_reportes'] ?> reportes</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </a>
                                    
                                    <div class="icons-container">
                                        <!-- Icono editar - CORREGIDO: usa editar_fichaS.php -->
                                        <a href="editar_fichaS.php?id=<?= $estudiante['id'] ?>" class="edit-icon">
                                            <img src="editar.png" alt="Editar">
                                        </a>
                                        <!-- Icono eliminar - CORREGIDO: usa eliminar_estudiante.php -->
                                        <a href="#" class="delete-icon" onclick="confirmarEliminacion(<?= $estudiante['id'] ?>, '<?= htmlspecialchars(addslashes($estudiante['nombre_completo'])) ?>')">
                                            <img src="eliminar.png" alt="Eliminar">
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    
    <?php else: ?>
        <div class="placeholder">
            <p>No hay estudiantes registrados aún.</p>
            <p style="margin-top: 10px; color: #666;">Usa el botón "+" para agregar el primer estudiante.</p>
        </div>
    <?php endif; ?>
    </div>
</div>

<!-- BOTÓN PARA AGREGAR ESTUDIANTE -->
<button class="add-btn" onclick="window.location.href='ficha_estudiante.php'">
    <img src="agregar.png" alt="Agregar">
</button>

<!-- Modal de confirmación para eliminar -->
<div id="modalEliminar" class="modal">
    <div class="modal-content">
        <h3>¿Confirmar eliminación?</h3>
        <p>¿Estás seguro de que deseas eliminar al estudiante: <strong id="nombreEstudianteEliminar"></strong>?</p>
        <p style="color: #dc3545; font-size: 0.9em; margin-top: 10px;">⚠️ Esta acción no se puede deshacer.</p>
        <div class="modal-buttons">
            <button class="btn-confirmar" id="btnConfirmarEliminar">Sí, eliminar</button>
            <button class="btn-cancelar" onclick="cerrarModal()">Cancelar</button>
        </div>
    </div>
</div>

<script>
let estudianteAEliminar = null;

function aplicarFiltros() {
    const form = document.getElementById('formBusqueda');
    const filtroGrado = document.getElementById('filtroGrado').value;
    const filtroSeccion = document.getElementById('filtroSeccion').value;
    const filtroAlerta = document.getElementById('filtroAlerta').value;
    
    let inputGrado = form.querySelector('input[name="grado"]');
    let inputSeccion = form.querySelector('input[name="seccion"]');
    let inputAlerta = form.querySelector('input[name="alerta"]');
    
    if (!inputGrado) {
        inputGrado = document.createElement('input');
        inputGrado.type = 'hidden';
        inputGrado.name = 'grado';
        form.appendChild(inputGrado);
    }
    
    if (!inputSeccion) {
        inputSeccion = document.createElement('input');
        inputSeccion.type = 'hidden';
        inputSeccion.name = 'seccion';
        form.appendChild(inputSeccion);
    }
    
    if (!inputAlerta) {
        inputAlerta = document.createElement('input');
        inputAlerta.type = 'hidden';
        inputAlerta.name = 'alerta';
        form.appendChild(inputAlerta);
    }
    
    inputGrado.value = filtroGrado;
    inputSeccion.value = filtroSeccion;
    inputAlerta.value = filtroAlerta;
    
    form.submit();
}

function limpiarFiltros() {
    window.location.href = '<?= $_SERVER['PHP_SELF'] ?>';
}

function removerFiltro(tipo) {
    const url = new URL(window.location.href);
    
    switch(tipo) {
        case 'termino':
            url.searchParams.delete('termino');
            url.searchParams.delete('buscar');
            break;
        case 'grado':
            url.searchParams.delete('grado');
            break;
        case 'seccion':
            url.searchParams.delete('seccion');
            break;
        case 'alerta':
            url.searchParams.delete('alerta');
            break;
    }
    
    window.location.href = url.toString();
}

// FUNCIONES PARA ELIMINAR ESTUDIANTE
function confirmarEliminacion(id, nombre) {
    estudianteAEliminar = id;
    document.getElementById('nombreEstudianteEliminar').textContent = nombre;
    document.getElementById('modalEliminar').style.display = 'block';
    
    document.getElementById('btnConfirmarEliminar').onclick = function() {
        // Redirigir a eliminar_estudiante.php
        window.location.href = 'estudiante_eliminarS.php?id=' + estudianteAEliminar;
    };
}

function cerrarModal() {
    document.getElementById('modalEliminar').style.display = 'none';
    estudianteAEliminar = null;
}

// Cerrar modal si se hace clic fuera de él
window.onclick = function(event) {
    const modal = document.getElementById('modalEliminar');
    if (event.target === modal) {
        cerrarModal();
    }
}

// Limpiar búsqueda cuando el input esté vacío y se presione Enter
document.getElementById('inputBusqueda').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        if (this.value.trim() === '') {
            e.preventDefault();
            const url = new URL(window.location.href);
            url.searchParams.delete('termino');
            url.searchParams.delete('buscar');
            window.location.href = url.toString();
        }
    }
});

// Opcional: Hacer scroll suave hacia el primer resultado destacado
document.addEventListener('DOMContentLoaded', function() {
    <?php if(!empty($terminoBusqueda)): ?>
        const primerResultado = document.querySelector('.estudiante-destacado');
        if(primerResultado) {
            setTimeout(() => {
                primerResultado.scrollIntoView({ 
                    behavior: 'smooth', 
                    block: 'center' 
                });
            }, 500);
        }
    <?php endif; ?>
});
</script>

</body>
</html>