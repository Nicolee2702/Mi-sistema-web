<?php
// Usar la misma sesión que inicio.php
session_name('Administrador(a)');
session_start();
include("Conexion.php");

// Verificar sesión
if (!isset($_SESSION["email"]) || $_SESSION["cargo"] !== 'Administrador(a)') {
    header("Location: login.php");
    exit();
}

// Variables de sesión - con verificación para evitar errores
$nombre_subdirectora = $_SESSION["nombre"] ?? '';
$gradoSeccion = $_SESSION["gradoSeccion"] ?? ''; // Valor por defecto si no existe
$mensaje = "";

// Definir los grados y secciones permitidos
$grados_permitidos = [
    '1' => ['A', 'B', 'C', 'D', 'E', 'F'],  // 1° A hasta F
    '2' => ['A', 'B', 'C', 'D', 'E', 'F'],  // 2° A hasta F
    '3' => ['A', 'B', 'C', 'D', 'E'],       // 3° A hasta E
    '4' => ['A', 'B', 'C', 'D', 'E'],       // 4° A hasta E
    '5' => ['A', 'B', 'C', 'D', 'E']        // 5° A hasta E
];

// Obtener filtros del formulario
$filtro_grado = $_GET['filtroGrado'] ?? $_POST['filtroGrado'] ?? '';
$filtro_seccion = $_GET['filtroSeccion'] ?? $_POST['filtroSeccion'] ?? '';
$filtro_estudiante = $_GET['filtroEstudiante'] ?? $_POST['filtroEstudiante'] ?? '';

// Procesar exportación a Excel
if (isset($_POST['exportar_excel'])) {
    // Construir consulta SQL con filtros
    $sql = "SELECT * FROM reportes_tutores1 WHERE 1=1";
    $params = [];
    $types = "";
    
    // Aplicar filtro de grado
    if (!empty($filtro_grado)) {
        $sql .= " AND grado_seccion_estudiante LIKE ?";
        $params[] = $filtro_grado . "%";
        $types .= "s";
    }
    
    // Aplicar filtro de sección
    if (!empty($filtro_seccion)) {
        if (empty($filtro_grado)) {
            $sql .= " AND grado_seccion_estudiante LIKE ?";
            $params[] = "%" . $filtro_seccion;
            $types .= "s";
        } else {
            // Si ya hay filtro de grado, ajustamos el LIKE
            $sql .= " AND grado_seccion_estudiante LIKE ?";
            $params[] = $filtro_grado . $filtro_seccion;
            $types .= "s";
        }
    }
    
    // Aplicar filtro de estudiante
    if (!empty($filtro_estudiante)) {
        $sql .= " AND nombre_estudiante LIKE ?";
        $params[] = "%" . $filtro_estudiante . "%";
        $types .= "s";
    }
    
    $sql .= " ORDER BY fecha DESC, hora DESC";
    
    // Obtener reportes filtrados para exportar
    try {
        $stmt = $conexion->prepare($sql);
        
        // Bind parameters si hay filtros
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $reportes_exportar = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        if (count($reportes_exportar) > 0) {
            // Crear nombre del archivo con filtros
            $nombre_archivo = "reportes_tutores";
            
            if (!empty($filtro_grado)) {
                $nombre_archivo .= "_" . $filtro_grado . "grado";
            }
            
            if (!empty($filtro_seccion)) {
                $nombre_archivo .= "_" . $filtro_seccion;
            }
            
            if (!empty($filtro_estudiante)) {
                $nombre_archivo .= "_" . substr($filtro_estudiante, 0, 10);
            }
            
            $nombre_archivo .= "_" . date('Y-m-d') . ".xls";
            
            // Encabezados para Excel
            header('Content-Type: application/vnd.ms-excel; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $nombre_archivo . '"');
            header('Pragma: no-cache');
            header('Expires: 0');
            
            echo "<html>";
            echo "<head>";
            echo "<meta charset='UTF-8'>";
            echo "<style>";
            echo "table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; }";
            echo "th { background-color: #a30000; color: white; font-weight: bold; padding: 12px; border: 1px solid #ddd; text-align: left; font-size: 12px; }";
            echo "td { padding: 10px; border: 1px solid #ddd; font-size: 11px; }";
            echo "tr:nth-child(even) { background-color: #f9f9f9; }";
            echo ".header { background-color: #0b1d3a; color: white; padding: 15px; text-align: center; font-size: 16px; font-weight: bold; }";
            echo ".subheader { background-color: #f0f0f0; padding: 10px; margin-bottom: 20px; }";
            echo ".footer { margin-top: 30px; font-size: 10px; color: #666; border-top: 1px solid #ccc; padding-top: 10px; }";
            echo "</style>";
            echo "</head>";
            echo "<body>";
            
            // Título y encabezado
            echo "<div class='header'>REPORTES DE TUTORES - SISTEMA DE GESTIÓN</div>";
            echo "<div class='subheader'>";
            echo "<strong>Fecha de exportación:</strong> " . date('d/m/Y H:i:s') . "<br>";
            echo "<strong>Total de reportes exportados:</strong> " . count($reportes_exportar);
            
            // Mostrar filtros aplicados
            if (!empty($filtro_grado) || !empty($filtro_seccion) || !empty($filtro_estudiante)) {
                echo "<br><strong>Filtros aplicados:</strong> ";
                $filtros = [];
                if (!empty($filtro_grado)) $filtros[] = "Grado: " . $filtro_grado . "°";
                if (!empty($filtro_seccion)) $filtros[] = "Sección: " . $filtro_seccion;
                if (!empty($filtro_estudiante)) $filtros[] = "Estudiante: " . $filtro_estudiante;
                echo implode(" | ", $filtros);
            }
            echo "</div>";
            
            echo "<table border='1'>";
            echo "<thead>";
            echo "<tr>";
            echo "<th>#</th>";
            echo "<th>ESTUDIANTE REPORTADO</th>";
            echo "<th>DNI ESTUDIANTE</th>";
            echo "<th>GRADO</th>";
            echo "<th>SECCIÓN</th>";
            echo "<th>TUTOR RESPONSABLE</th>";
            echo "<th>FECHA DEL HECHO</th>";
            echo "<th>HORA DEL HECHO</th>";
            echo "<th>DESCRIPCIÓN DEL REPORTE</th>";
            echo "<th>FECHA DE REGISTRO</th>";
            echo "</tr>";
            echo "</thead>";
            echo "<tbody>";
            
            $contador = 1;
            foreach ($reportes_exportar as $reporte) {
                // Extraer grado y sección del campo grado_seccion_estudiante
                $grado_seccion = $reporte['grado_seccion_estudiante'] ?? '';
                $grado = substr($grado_seccion, 0, 1); // Primer carácter es el grado
                $seccion = substr($grado_seccion, 1, 1); // Segundo carácter es la sección
                
                echo "<tr>";
                echo "<td style='text-align: center;'>" . $contador . "</td>";
                echo "<td>" . htmlspecialchars($reporte['nombre_estudiante']) . "</td>";
                echo "<td style='text-align: center;'>" . htmlspecialchars($reporte['dni_estudiante'] ?? 'SIN DNI') . "</td>";
                echo "<td style='text-align: center;'>" . htmlspecialchars($grado) . "°</td>";
                echo "<td style='text-align: center;'>" . htmlspecialchars($seccion) . "</td>";
                echo "<td>" . htmlspecialchars($reporte['nombre_tutor']) . "</td>";
                echo "<td style='text-align: center;'>" . date('d/m/Y', strtotime($reporte['fecha'])) . "</td>";
                echo "<td style='text-align: center;'>" . htmlspecialchars($reporte['hora']) . "</td>";
                echo "<td>" . htmlspecialchars($reporte['descripcion']) . "</td>";
                echo "<td style='text-align: center;'>" . date('d/m/Y H:i', strtotime($reporte['fecha_registro'] ?? $reporte['fecha'])) . "</td>";
                echo "</tr>";
                $contador++;
            }
            
            echo "</tbody>";
            echo "</table>";
            
            // Pie de página
            echo "<div class='footer'>";
            echo "<p><strong>NOTAS IMPORTANTES:</strong></p>";
            echo "<p>1. Este documento fue generado automáticamente por el Sistema de Gestión de Reportes Escolares.</p>";
            echo "<p>2. La información contenida es confidencial y para uso exclusivo de la institución educativa.</p>";
            echo "<p>3. Los datos deben ser manejados según las políticas de privacidad institucionales.</p>";
            echo "<p>4. Fecha de generación: " . date('d/m/Y H:i:s') . "</p>";
            echo "</div>";
            
            echo "</body>";
            echo "</html>";
            
            exit();
        } else {
            $mensaje = "❌ No hay reportes que coincidan con los filtros seleccionados.";
        }
        
    } catch (Exception $e) {
        $mensaje = "❌ Error al exportar a Excel: " . $e->getMessage();
    }
}

// Construir consulta SQL para mostrar en la página (con filtros)
$sql_pagina = "SELECT * FROM reportes_tutores1 WHERE 1=1";
$params_pagina = [];
$types_pagina = "";

// Aplicar filtro de grado (si viene por GET)
if (!empty($filtro_grado)) {
    $sql_pagina .= " AND grado_seccion_estudiante LIKE ?";
    $params_pagina[] = $filtro_grado . "%";
    $types_pagina .= "s";
}

// Aplicar filtro de sección (si viene por GET)
if (!empty($filtro_seccion)) {
    if (empty($filtro_grado)) {
        $sql_pagina .= " AND grado_seccion_estudiante LIKE ?";
        $params_pagina[] = "%" . $filtro_seccion;
        $types_pagina .= "s";
    } else {
        // Si ya hay filtro de grado, ajustamos el LIKE
        $sql_pagina .= " AND grado_seccion_estudiante LIKE ?";
        $params_pagina[] = $filtro_grado . $filtro_seccion;
        $types_pagina .= "s";
    }
}

// Aplicar filtro de estudiante (si viene por GET)
if (!empty($filtro_estudiante)) {
    $sql_pagina .= " AND nombre_estudiante LIKE ?";
    $params_pagina[] = "%" . $filtro_estudiante . "%";
    $types_pagina .= "s";
}

$sql_pagina .= " ORDER BY fecha DESC, hora DESC";

// Obtener reportes para mostrar en la página
$reportes = [];
try {
    $stmt = $conexion->prepare($sql_pagina);
    
    // Bind parameters si hay filtros
    if (!empty($params_pagina)) {
        $stmt->bind_param($types_pagina, ...$params_pagina);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $reportes = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (Exception $e) {
    $mensaje = "❌ Error al cargar los reportes: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reportes de Tutores - Administrador(a)</title>
<link rel="icon" type="image/png" href="logo1.png">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
* {margin:0; padding:0; box-sizing:border-box;}
body {
    font-family:'Poppins',sans-serif;
    background:#f8f9fa;
    display:flex;
    flex-direction:column;
    min-height:100vh;
}

.top-section {
    display:flex;
    align-items:center;
    width:100%;
    box-shadow:0 3px 10px rgba(0,0,0,0.1);
    gap:12px;
    padding:0 10px;
}

.topbar {
    width:200px;
    height:85px;
    background-color:#0b1d3a;
    display:flex;
    align-items:center;
    justify-content:center;
    position:relative;
    border-radius:8px;
}

.topbar img.logo {
    width:75px;
    height:auto;
}

.x-btn {
    position:absolute;
    top:10px;
    left:10px;
    width:25px;
    height:25px;
    cursor:pointer;
    transition:transform 0.2s ease;
}
.x-btn:hover { transform:scale(1.15); }

header {
    background-color:#a30000;
    color:white;
    height:75px;
    display:flex;
    align-items:center;
    justify-content:flex-start;
    flex:1;
    margin:0 10px;
    border-radius:8px;
    padding-left:30px;
}

header h1 {
    font-size:1.3em;
    font-weight:600;
}

.content {
    flex:1;
    display:flex;
    justify-content:center;
    align-items:flex-start;
    padding:20px 0;
}

.container {
    width:95%;
    max-width:1200px;
    background:white;
    border-radius:12px;
    box-shadow:0 8px 25px rgba(0,0,0,0.08);
    padding:30px;
    border:1px solid #e9ecef;
    position:relative;
}

.container::before {
    content:'';
    position:absolute;
    top:0;
    left:0;
    right:0;
    height:4px;
    background-color:#a30000;
}

h2 {
    color:#a30000;
    text-align:center;
    margin-bottom:20px;
    font-size:1.5em;
}

.info-importante {
    background-color: #e3f2fd;
    border: 1px solid #2196f3;
    border-radius: 8px;
    padding: 12px;
    margin-bottom: 20px;
    font-size: 0.9em;
}

.info-importante strong {
    color: #1976d2;
}

.mensaje {
    text-align:center;
    margin-bottom:15px;
    font-weight:500;
    color:#155724;
    font-size:0.9em;
}

.mensaje.error {
    color:#721c24;
    background-color:#f8d7da;
    padding:10px;
    border-radius:5px;
    border:1px solid #f5c6cb;
}

/* Estilos para la tabla de reportes */
.table-container {
    width:100%;
    overflow-x:auto;
    margin-top:20px;
}

.reportes-table {
    width:100%;
    border-collapse:collapse;
    background:white;
}

.reportes-table th {
    background-color:#a30000;
    color:white;
    padding:12px 8px;
    text-align:left;
    font-weight:600;
    font-size:0.9em;
}

.reportes-table th:first-child {
    border-radius:8px 0 0 0;
}

.reportes-table th:last-child {
    border-radius:0 8px 0 0;
}

.reportes-table td {
    padding:12px 8px;
    border-bottom:1px solid #eee;
    font-size:0.85em;
}

.reportes-table tr:hover td {
    background-color:#f8f9fa;
}

.sin-reportes {
    text-align:center;
    padding:40px;
    color:#666;
    font-style:italic;
    background:#f8f9fa;
    border-radius:8px;
    margin-top:20px;
}

.filtros {
    background:#f8f9fa;
    padding:15px;
    border-radius:8px;
    margin-bottom:20px;
    border:1px solid #e9ecef;
}

.filtro-row {
    display:flex;
    gap:15px;
    align-items:end;
    flex-wrap:wrap;
}

.filtro-group {
    flex:1;
    min-width:150px;
}

.filtro-group label {
    display:block;
    margin-bottom:5px;
    font-weight:500;
    font-size:0.9em;
}

.filtro-group select,
.filtro-group input {
    width:100%;
    padding:8px;
    border:1px solid #ccc;
    border-radius:6px;
    font-size:0.9em;
}

.btn-buscar {
    background:#0b1d3a;
    color:white;
    border:none;
    padding:8px 15px;
    border-radius:6px;
    cursor:pointer;
    font-weight:500;
}

.btn-buscar:hover {
    background:#1a2d4f;
}

.btn-limpiar {
    background:#6c757d;
    color:white;
    border:none;
    padding:8px 15px;
    border-radius:6px;
    cursor:pointer;
    font-weight:500;
}

.btn-limpiar:hover {
    background:#5a6268;
}

.contador {
    background:#e9ecef;
    padding:10px 15px;
    border-radius:6px;
    font-size:0.9em;
    margin-bottom:15px;
    text-align:center;
}

/* Estilos para botones de acción */
.acciones-container {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:20px;
    flex-wrap:wrap;
    gap:15px;
}

.btn-exportar {
    background-color:#28a745;
    color:white;
    border:none;
    padding:12px 25px;
    border-radius:6px;
    cursor:pointer;
    font-weight:500;
    font-size:0.95em;
    display:flex;
    align-items:center;
    gap:10px;
    transition:all 0.3s ease;
    box-shadow:0 3px 6px rgba(0,0,0,0.1);
}

.btn-exportar:hover {
    background-color:#218838;
    transform:translateY(-2px);
    box-shadow:0 5px 10px rgba(0,0,0,0.15);
}

.btn-exportar i {
    font-size:1.2em;
}

.filtros-activos {
    background:#fff3cd;
    border:1px solid #ffeaa7;
    border-radius:6px;
    padding:10px 15px;
    margin-bottom:15px;
    font-size:0.9em;
}

.filtros-activos strong {
    color:#856404;
}

.filtro-activo {
    display:inline-block;
    background:#f8d7da;
    color:#721c24;
    padding:3px 8px;
    border-radius:4px;
    margin-right:5px;
    font-size:0.85em;
}

@media (max-width: 768px) {
    .container {
        padding:15px;
    }
    
    .filtro-row {
        flex-direction:column;
    }
    
    .filtro-group {
        min-width:100%;
    }
    
    .reportes-table {
        font-size:0.8em;
    }
    
    .reportes-table th,
    .reportes-table td {
        padding:8px 4px;
    }
    
    .acciones-container {
        flex-direction:column;
        align-items:stretch;
    }
    
    .btn-exportar {
        width:100%;
        justify-content:center;
    }
}
</style>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<div class="top-section">
    <div class="topbar">
        <img src="cerrar_ventana-.png" class="x-btn" onclick="window.location.href='inicio_subdirectora.php'">
        <img src="logo1.png" class="logo">
    </div>

    <header>
        <h1>Reportes de Tutores - Administrador(a)</h1>
    </header>
</div>

<div class="content">
    <div class="container">
        <h2>Reportes Recibidos de Tutores</h2>

        <div class="info-importante">
            <strong>Información importante:</strong><br>
            Esta sección muestra todos los reportes enviados por los tutores. Puedes filtrar por grado, sección o estudiante, y exportar los resultados a Excel con los filtros aplicados.
        </div>

        <?php if ($mensaje): ?>
            <p class="mensaje <?php echo strpos($mensaje, '❌') !== false ? 'error' : ''; ?>"><?= $mensaje ?></p>
        <?php endif; ?>

        <!-- Mostrar filtros activos -->
        <?php if (!empty($filtro_grado) || !empty($filtro_seccion) || !empty($filtro_estudiante)): ?>
        <div class="filtros-activos">
            <strong>Filtros activos:</strong>
            <?php if (!empty($filtro_grado)): ?>
                <span class="filtro-activo">Grado: <?= htmlspecialchars($filtro_grado) ?>°</span>
            <?php endif; ?>
            <?php if (!empty($filtro_seccion)): ?>
                <span class="filtro-activo">Sección: <?= htmlspecialchars($filtro_seccion) ?></span>
            <?php endif; ?>
            <?php if (!empty($filtro_estudiante)): ?>
                <span class="filtro-activo">Estudiante: <?= htmlspecialchars($filtro_estudiante) ?></span>
            <?php endif; ?>
            <a href="?" style="margin-left: 10px; font-size: 0.85em; color: #dc3545;">[Limpiar filtros]</a>
        </div>
        <?php endif; ?>

        <!-- Contenedor de acciones -->
        <div class="acciones-container">
            <div class="contador">
                Total de reportes encontrados: <strong><?= count($reportes) ?></strong>
            </div>
            
            <form method="POST" style="margin:0;">
                <!-- Campos ocultos para mantener los filtros -->
                <input type="hidden" name="filtroGrado" value="<?= htmlspecialchars($filtro_grado) ?>">
                <input type="hidden" name="filtroSeccion" value="<?= htmlspecialchars($filtro_seccion) ?>">
                <input type="hidden" name="filtroEstudiante" value="<?= htmlspecialchars($filtro_estudiante) ?>">
                
                <button type="submit" name="exportar_excel" class="btn-exportar">
                    <i class="fas fa-file-excel"></i> Exportar a Excel con Filtros
                </button>
            </form>
        </div>

        <!-- Formulario de filtros -->
        <div class="filtros">
            <form method="GET" action="" id="filtroForm">
                <div class="filtro-row">
                    <div class="filtro-group">
                        <label>Filtrar por Grado:</label>
                        <select name="filtroGrado" id="filtroGrado" onchange="actualizarSecciones()">
                            <option value="">Todos los grados</option>
                            <option value="1" <?= $filtro_grado == '1' ? 'selected' : '' ?>>1°</option>
                            <option value="2" <?= $filtro_grado == '2' ? 'selected' : '' ?>>2°</option>
                            <option value="3" <?= $filtro_grado == '3' ? 'selected' : '' ?>>3°</option>
                            <option value="4" <?= $filtro_grado == '4' ? 'selected' : '' ?>>4°</option>
                            <option value="5" <?= $filtro_grado == '5' ? 'selected' : '' ?>>5°</option>
                        </select>
                    </div>
                    <div class="filtro-group">
                        <label>Filtrar por Sección:</label>
                        <select name="filtroSeccion" id="filtroSeccion">
                            <option value="">Todas las secciones</option>
                            <!-- Las opciones se cargarán dinámicamente con JavaScript -->
                        </select>
                    </div>
                    <div class="filtro-group">
                        <label>Buscar por Estudiante:</label>
                        <input type="text" name="filtroEstudiante" id="filtroEstudiante" 
                               placeholder="Nombre del estudiante..." 
                               value="<?= htmlspecialchars($filtro_estudiante) ?>">
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <button type="submit" class="btn-buscar">
                            <i class="fas fa-search"></i> Aplicar Filtros
                        </button>
                        <button type="button" class="btn-limpiar" onclick="limpiarFiltros()">
                            <i class="fas fa-times"></i> Limpiar
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Tabla de reportes -->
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
                    <p>No hay reportes que coincidan con los filtros seleccionados.</p>
                    <p>Intenta con otros filtros o limpia los filtros para ver todos los reportes.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Definir las secciones permitidas por grado
const gradosSecciones = {
    '1': ['A', 'B', 'C', 'D', 'E', 'F'],  // 1° A hasta F
    '2': ['A', 'B', 'C', 'D', 'E', 'F'],  // 2° A hasta F
    '3': ['A', 'B', 'C', 'D', 'E'],       // 3° A hasta E
    '4': ['A', 'B', 'C', 'D', 'E'],       // 4° A hasta E
    '5': ['A', 'B', 'C', 'D', 'E']        // 5° A hasta E
};

// Función para actualizar las opciones de sección según el grado seleccionado
function actualizarSecciones() {
    const gradoSelect = document.getElementById('filtroGrado');
    const seccionSelect = document.getElementById('filtroSeccion');
    const gradoSeleccionado = gradoSelect.value;
    
    // Limpiar opciones actuales (excepto la primera)
    while (seccionSelect.options.length > 1) {
        seccionSelect.remove(1);
    }
    
    // Si hay un grado seleccionado, agregar las secciones correspondientes
    if (gradoSeleccionado && gradosSecciones[gradoSeleccionado]) {
        gradosSecciones[gradoSeleccionado].forEach(seccion => {
            const option = document.createElement('option');
            option.value = seccion;
            option.textContent = seccion;
            seccionSelect.appendChild(option);
        });
    }
}

// Función para limpiar todos los filtros
function limpiarFiltros() {
    window.location.href = window.location.pathname;
}

// Función para filtrar la tabla
function filtrarReportes() {
    const filtroGrado = document.getElementById('filtroGrado');
    const filtroSeccion = document.getElementById('filtroSeccion');
    const filtroEstudiante = document.getElementById('filtroEstudiante');
    const tabla = document.querySelector('.reportes-table tbody');
    const filas = tabla ? Array.from(tabla.getElementsByTagName('tr')) : [];

    if (!tabla) return;

    const valorGrado = filtroGrado.value;
    const valorSeccion = filtroSeccion.value;
    const valorEstudiante = filtroEstudiante.value.toLowerCase();

    filas.forEach(fila => {
        const celdas = fila.getElementsByTagName('td');
        const grado = celdas[1].textContent.trim().replace('°', '');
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

// Inicializar las secciones según el grado seleccionado (si hay uno)
document.addEventListener('DOMContentLoaded', function() {
    actualizarSecciones();
    
    // Establecer la sección seleccionada si hay filtro aplicado
    const filtroSeccion = "<?= $filtro_seccion ?>";
    if (filtroSeccion) {
        const seccionSelect = document.getElementById('filtroSeccion');
        seccionSelect.value = filtroSeccion;
    }
    
    // Confirmación antes de exportar
    const btnExportar = document.querySelector('.btn-exportar');
    if (btnExportar) {
        btnExportar.addEventListener('click', function(e) {
            const totalReportes = <?= count($reportes) ?>;
            if (totalReportes === 0) {
                e.preventDefault();
                alert('No hay reportes para exportar con los filtros actuales.');
                return false;
            }
            
            const filtroGrado = document.getElementById('filtroGrado').value;
            const filtroSeccion = document.getElementById('filtroSeccion').value;
            const filtroEstudiante = document.getElementById('filtroEstudiante').value;
            
            let mensaje = `¿Está segura de exportar ${totalReportes} reportes a Excel?`;
            
            if (filtroGrado || filtroSeccion || filtroEstudiante) {
                mensaje += "\n\nFiltros aplicados:";
                if (filtroGrado) mensaje += `\n• Grado: ${filtroGrado}°`;
                if (filtroSeccion) mensaje += `\n• Sección: ${filtroSeccion}`;
                if (filtroEstudiante) mensaje += `\n• Estudiante: ${filtroEstudiante}`;
            }
            
            return confirm(mensaje);
        });
    }
});
</script>

</body>
</html>