<?php
// Usar la misma sesión que inicio.php
session_name('tutor_session');
session_start();

if (!isset($_SESSION["email"]) || $_SESSION["cargo"] !== 'Tutor') {
    header("Location: login.php");
    exit();
}

require 'conexion.php';

$nombre = explode(" ", $_SESSION["nombre"])[0];
$email = $_SESSION["email"];
$cargo = $_SESSION["cargo"];
$gradoSeccion = $_SESSION["gradoSeccion"];
$celular = $_SESSION["celular"];

// Extraer grado y sección del tutor (ejemplo: "4E" -> grado="4", seccion="E")
$gradoTutor = substr($gradoSeccion, 0, 1); // Primera letra = grado
$seccionTutor = substr($gradoSeccion, 1, 1); // Segunda letra = sección

// Variables de búsqueda
$terminoBusqueda = "";
$resultadosBusqueda = [];
$estudianteEncontrado = null;
$estudiantes = [];

// Procesar búsqueda (FILTRADO POR GRADO Y SECCIÓN DEL TUTOR)
if(isset($_GET['buscar']) && !empty($_GET['termino'])) {
    $terminoBusqueda = trim($_GET['termino']);
    
    // Buscar estudiantes por nombre_completo, grado, sección O DNI, pero SOLO del grado y sección del tutor
    $stmt = $conexion->prepare("SELECT id, dni, nombre_completo, grado, seccion, total_reportes, estado_alerta FROM ficha_estudiante2 
                               WHERE (nombre_completo LIKE ? OR dni LIKE ?) 
                               AND grado = ? AND seccion = ?
                               ORDER BY 
                               CASE 
                                   WHEN dni = ? THEN 1
                                   WHEN nombre_completo LIKE ? THEN 2
                                   ELSE 3
                               END,
                               nombre_completo ASC");
    $terminoLike = "%" . $terminoBusqueda . "%";
    $terminoExacto = $terminoBusqueda;
    $stmt->bind_param("ssssss", $terminoLike, $terminoLike, $gradoTutor, $seccionTutor, $terminoExacto, $terminoLike);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while($row = $result->fetch_assoc()) {
        $resultadosBusqueda[] = $row;
    }
    $stmt->close();
    
    // Si hay resultados, tomar el primero como "encontrado" para destacar
    if(!empty($resultadosBusqueda)) {
        $estudianteEncontrado = $resultadosBusqueda[0];
    }
} else {
    // Obtener SOLO los estudiantes del grado y sección del tutor - ORDENADO POR NOMBRE
    $stmt = $conexion->prepare("SELECT id, dni, nombre_completo, grado, seccion, total_reportes, estado_alerta FROM ficha_estudiante2 
                               WHERE grado = ? AND seccion = ?
                               ORDER BY nombre_completo ASC");
    $stmt->bind_param("ss", $gradoTutor, $seccionTutor);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if($result && $result->num_rows > 0){
        while($row = $result->fetch_assoc()){
            $estudiantes[] = $row;
        }
    }
    $stmt->close();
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

// Función para determinar el nivel basado en la cantidad de reportes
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

// MODIFICACIÓN: Determinar clase de alerta según cantidad de reportes Y estado_alerta
function obtenerClaseAlerta($totalReportes, $estadoAlerta) {
    if ($estadoAlerta != 'normal' && $totalReportes >= 5) {
        return 'estado-critico';
    } elseif ($estadoAlerta != 'normal' && $totalReportes >= 3) {
        return 'estado-advertencia';
    } else {
        return '';
    }
}

// MODIFICACIÓN: Determinar texto de alerta según cantidad de reportes Y estado_alerta
function obtenerTextoBadgeAlerta($totalReportes, $estadoAlerta) {
    if ($estadoAlerta != 'normal' && $totalReportes >= 5) {
        return '🔴 ALERTA CRÍTICA';
    } elseif ($estadoAlerta != 'normal' && $totalReportes >= 3) {
        return '🟡 ADVERTENCIA';
    } else {
        return '';
    }
}

// MODIFICACIÓN: Determinar si mostrar indicador de estudiante reportado
function esEstudianteReportado($totalReportes, $estadoAlerta) {
    return $estadoAlerta != 'normal' && $totalReportes >= 5;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Estudiantes</title>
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

/* Leyenda de reportes */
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

.grado-seccion-info {
    background: rgba(255,255,255,0.2);
    padding: 8px 15px;
    border-radius: 6px;
    font-size: 1em;
    font-weight: 500;
    margin-left: 20px;
    font-family:'Poppins',sans-serif;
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
    
    .content {
        padding: 20px;
        margin: 15px auto;
    }
    
    .grado-seccion-info {
        margin-left: 0;
        margin-top: 10px;
    }
}
</style>
</head>
<body>

<div class="top-section">
    <!-- LOGO AZUL SEPARADO -->
    <div class="topbar">
        <img src="cerrar_ventana-.png" class="x-btn" onclick="window.location.href='inicio.php'">
        <img src="logo1.png" class="logo">
    </div>

    <!-- CONTENIDO CON FONDO ROJO -->
    <div class="header-content">
        <div class="header-title">
            <h1>Estudiantes</h1>
            <div class="grado-seccion-info">
                Grado <?= $gradoTutor ?> - Sección <?= $seccionTutor ?>
            </div>
        </div>
        
        <!-- CONTENEDOR COMPACTO DE BUSQUEDA -->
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

            <?php if(!empty($terminoBusqueda)): ?>
                <button type="button" class="btn-limpiar-filtros" onclick="limpiarBusqueda()">
                    Limpiar
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="content">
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

    <?php if(!empty($terminoBusqueda)): ?>
        <div class="contador-resultados">
            <?= count($resultadosBusqueda) ?> estudiante(s) encontrado(s) para "<?= htmlspecialchars($terminoBusqueda) ?>"
            en <?= $gradoTutor ?>° "<?= $seccionTutor ?>"
        </div>
    <?php endif; ?>

    <div class="resultados-container">
    <?php if(!empty($resultadosBusqueda)): ?>
        <?php 
        $mostrarEncontrado = debeMostrarEncontrado($terminoBusqueda, $resultadosBusqueda);
        ?>
        
        <?php foreach($resultadosBusqueda as $index => $estudiante): ?>
            <?php 
            // MODIFICACIÓN: Pasar también el estado_alerta a las funciones
            $claseAlerta = obtenerClaseAlerta($estudiante['total_reportes'], $estudiante['estado_alerta']);
            $textoBadgeAlerta = obtenerTextoBadgeAlerta($estudiante['total_reportes'], $estudiante['estado_alerta']);
            $esReportado = esEstudianteReportado($estudiante['total_reportes'], $estudiante['estado_alerta']);
            $colorReportes = obtenerColorReportes($estudiante['total_reportes']);
            ?>
            
            <div class="estudiante-card <?= $claseAlerta ?> <?= $index === 0 && $mostrarEncontrado ? 'estudiante-destacado' : '' ?>" onclick="verFicha(<?= $estudiante['id'] ?>)" style="width: 100%; max-width: 900px;">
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
            </div>
        <?php endforeach; ?>
    
    <?php elseif(!empty($terminoBusqueda)): ?>
        <div class="sin-resultados">
            <img src="no-results.png" alt="Sin resultados" onerror="this.style.display='none'">
            <h3>No se encontraron estudiantes</h3>
            <p>No se encontraron resultados para "<?= htmlspecialchars($terminoBusqueda) ?>"</p>
            <p>Intenta ajustar los criterios de búsqueda.</p>
        </div>
    
    <?php elseif(!empty($estudiantes)): ?>
        <!-- Mostrar solo los estudiantes del grado y sección del tutor -->
        <div class="grupo-grado">
            <div class="separador-grado"><?= obtenerNombreGrado($gradoTutor) ?> - Sección <?= $seccionTutor ?></div>
            
            <?php foreach($estudiantes as $estudiante): ?>
                <?php 
                // MODIFICACIÓN: Pasar también el estado_alerta a las funciones
                $claseAlerta = obtenerClaseAlerta($estudiante['total_reportes'], $estudiante['estado_alerta']);
                $textoBadgeAlerta = obtenerTextoBadgeAlerta($estudiante['total_reportes'], $estudiante['estado_alerta']);
                $esReportado = esEstudianteReportado($estudiante['total_reportes'], $estudiante['estado_alerta']);
                $colorReportes = obtenerColorReportes($estudiante['total_reportes']);
                ?>
                
                <div class="estudiante-card <?= $claseAlerta ?>" onclick="verFicha(<?= $estudiante['id'] ?>)">
                    <?php if(!empty($textoBadgeAlerta)): ?>
                        <div class="badge-alerta <?= $estudiante['total_reportes'] >= 5 ? 'badge-critico' : 'badge-advertencia' ?>">
                            <?= $textoBadgeAlerta ?> 
                            <span class="contador-reportes <?= $colorReportes ?>"><?= $estudiante['total_reportes'] ?> reportes</span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if($esReportado): ?>
                        <div class="badge-reportado">🚨 REPORTADO</div>
                    <?php endif; ?>
                    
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
                </div>
            <?php endforeach; ?>
        </div>
    
    <?php else: ?>
        <div class="placeholder">
            <p>No hay estudiantes registrados en <?= $gradoTutor ?>° "<?= $seccionTutor ?>" aún.</p>
        </div>
    <?php endif; ?>
    </div>
</div>

<script>
function limpiarBusqueda() {
    window.location.href = '<?= $_SERVER['PHP_SELF'] ?>';
}

// Limpiar búsqueda cuando el input esté vacío y se presione Enter
document.getElementById('inputBusqueda').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        if (this.value.trim() === '') {
            e.preventDefault();
            limpiarBusqueda();
        }
    }
});

// Función para ver la ficha completa - MISMA PESTAÑA
function verFicha(id) {
    window.location.href = 'ver_fichaT.php?id=' + id;
}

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