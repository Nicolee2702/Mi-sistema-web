<?php
// dashboard_tutor.php - Dashboard de Estadísticas para Tutores
// USAR LA MISMA SESIÓN QUE EL TUTOR
session_name('tutor_session');
session_start();
include("Conexion.php");

// Verificar sesión de tutor (DEBE COINCIDIR CON inicio.php)
if (!isset($_SESSION["email"]) || $_SESSION["cargo"] !== 'Tutor') {
    header("Location: login.php");
    exit();
}

// Obtener datos del tutor desde la sesión (MISMO QUE inicio.php)
$email_tutor = $_SESSION["email"];
$nombre_tutor = $_SESSION["nombre"] ?? '';
$grado_seccion_tutor = $_SESSION["gradoSeccion"] ?? '';

// Verificar que el tutor tenga un salón asignado
if (empty($grado_seccion_tutor)) {
    die("Error: No tienes un salón asignado. Contacta al administrador.");
}

// Extraer grado y sección
$grado = substr($grado_seccion_tutor, 0, 1);
$seccion = substr($grado_seccion_tutor, 1, 1);

// Obtener estadísticas del salón del tutor
$estadisticas = [];

// 1. Total de reportes del salón
$sql_total = "SELECT COUNT(*) as total FROM reportes_tutores1 
              WHERE grado_seccion_estudiante LIKE ?";
$stmt = $conexion->prepare($sql_total);
$grado_buscar = $grado . $seccion . "%";
$stmt->bind_param("s", $grado_buscar);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$estadisticas['total_reportes'] = $row['total'] ?? 0;
$stmt->close();

// 2. Reportes del mes actual
$sql_mes_actual = "SELECT COUNT(*) as total FROM reportes_tutores1 
                   WHERE grado_seccion_estudiante LIKE ? 
                   AND MONTH(fecha) = MONTH(CURRENT_DATE()) 
                   AND YEAR(fecha) = YEAR(CURRENT_DATE())";
$stmt = $conexion->prepare($sql_mes_actual);
$stmt->bind_param("s", $grado_buscar);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$estadisticas['reportes_mes_actual'] = $row['total'] ?? 0;
$stmt->close();

// 3. Estudiantes únicos reportados
$sql_estudiantes = "SELECT COUNT(DISTINCT nombre_estudiante) as total 
                    FROM reportes_tutores1 
                    WHERE grado_seccion_estudiante LIKE ?";
$stmt = $conexion->prepare($sql_estudiantes);
$stmt->bind_param("s", $grado_buscar);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$estadisticas['estudiantes_reportados'] = $row['total'] ?? 0;
$stmt->close();

// 4. Reportes por mes (para gráfico de barras)
$sql_por_mes = "SELECT 
                MONTH(fecha) as mes,
                MONTHNAME(fecha) as nombre_mes,
                COUNT(*) as cantidad
                FROM reportes_tutores1 
                WHERE grado_seccion_estudiante LIKE ? 
                AND fecha >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH)
                GROUP BY MONTH(fecha), MONTHNAME(fecha)
                ORDER BY fecha DESC
                LIMIT 6";
$stmt = $conexion->prepare($sql_por_mes);
$stmt->bind_param("s", $grado_buscar);
$stmt->execute();
$result = $stmt->get_result();
$reportes_por_mes = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// 5. Top 5 estudiantes con más reportes
$sql_top_estudiantes = "SELECT 
                        nombre_estudiante,
                        COUNT(*) as total_reportes
                        FROM reportes_tutores1 
                        WHERE grado_seccion_estudiante LIKE ? 
                        GROUP BY nombre_estudiante
                        ORDER BY total_reportes DESC
                        LIMIT 5";
$stmt = $conexion->prepare($sql_top_estudiantes);
$stmt->bind_param("s", $grado_buscar);
$stmt->execute();
$result = $stmt->get_result();
$top_estudiantes = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// 6. Últimos 5 reportes
$sql_ultimos_reportes = "SELECT * FROM reportes_tutores1 
                         WHERE grado_seccion_estudiante LIKE ? 
                         ORDER BY fecha DESC, hora DESC 
                         LIMIT 5";
$stmt = $conexion->prepare($sql_ultimos_reportes);
$stmt->bind_param("s", $grado_buscar);
$stmt->execute();
$result = $stmt->get_result();
$ultimos_reportes = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// 7. Obtener el nombre completo del tutor (como en inicio.php)
$nombre_completo_tutor = $nombre_tutor;
$nombre_corto_tutor = explode(" ", $nombre_completo_tutor)[0] . ' ' . (explode(" ", $nombre_completo_tutor)[1] ?? "");
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard - <?= htmlspecialchars($grado_seccion_tutor) ?> - Tutor</title>
<link rel="icon" type="image/png" href="logo1.png">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<!-- Chart.js para gráficos -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
* {margin:0; padding:0; box-sizing:border-box;}
body {
    font-family:'Poppins',sans-serif;
    background:#f8f9fa;
    min-height:100vh;
}

/* Header */
.header-dashboard {
    background: linear-gradient(135deg, #0b1d3a 0%, #1a365d 100%);
    color: white;
    padding: 20px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.header-content {
    max-width:1200px;
    margin:0 auto;
    display:flex;
    justify-content:space-between;
    align-items:center;
    flex-wrap:wrap;
    gap:20px;
}

.tutor-info h1 {
    font-size:1.8em;
    font-weight:600;
    margin-bottom:5px;
}

.tutor-info p {
    opacity:0.9;
    font-size:0.95em;
}

.salon-badge {
    background:#a30000;
    color:white;
    padding:12px 25px;
    border-radius:50px;
    font-size:1.4em;
    font-weight:600;
    box-shadow:0 4px 8px rgba(163,0,0,0.2);
}

/* Contenedor principal */
.container {
    max-width:1200px;
    margin:30px auto;
    padding:0 20px;
}

/* Tarjetas de estadísticas */
.stats-cards {
    display:grid;
    grid-template-columns:repeat(auto-fit, minmax(250px, 1fr));
    gap:20px;
    margin-bottom:30px;
}

.stat-card {
    background:white;
    border-radius:12px;
    padding:25px;
    box-shadow:0 5px 15px rgba(0,0,0,0.05);
    border-top:4px solid #a30000;
    transition:transform 0.3s ease;
}

.stat-card:hover {
    transform:translateY(-5px);
}

.stat-card h3 {
    color:#666;
    font-size:0.9em;
    text-transform:uppercase;
    letter-spacing:1px;
    margin-bottom:10px;
}

.stat-number {
    font-size:2.5em;
    font-weight:700;
    color:#0b1d3a;
    margin-bottom:5px;
}

.stat-trend {
    font-size:0.85em;
    color:#28a745;
    display:flex;
    align-items:center;
    gap:5px;
}

.stat-trend.negative {
    color:#dc3545;
}

/* Sección de gráficos */
.charts-section {
    display:grid;
    grid-template-columns:repeat(auto-fit, minmax(500px, 1fr));
    gap:30px;
    margin-bottom:30px;
}

@media (max-width: 768px) {
    .charts-section {
        grid-template-columns:1fr;
    }
}

.chart-container {
    background:white;
    border-radius:12px;
    padding:25px;
    box-shadow:0 5px 15px rgba(0,0,0,0.05);
}

.chart-container h2 {
    color:#0b1d3a;
    font-size:1.3em;
    margin-bottom:20px;
    padding-bottom:10px;
    border-bottom:2px solid #f0f0f0;
}

.chart-box {
    height:300px;
    position:relative;
}

/* Tablas */
.tables-section {
    display:grid;
    grid-template-columns:repeat(auto-fit, minmax(500px, 1fr));
    gap:30px;
    margin-bottom:40px;
}

.table-container {
    background:white;
    border-radius:12px;
    padding:25px;
    box-shadow:0 5px 15px rgba(0,0,0,0.05);
}

.table-container h2 {
    color:#0b1d3a;
    font-size:1.3em;
    margin-bottom:20px;
    padding-bottom:10px;
    border-bottom:2px solid #f0f0f0;
}

.data-table {
    width:100%;
    border-collapse:collapse;
}

.data-table th {
    background:#f8f9fa;
    color:#0b1d3a;
    padding:12px 15px;
    text-align:left;
    font-weight:600;
    font-size:0.9em;
    border-bottom:2px solid #e9ecef;
}

.data-table td {
    padding:12px 15px;
    border-bottom:1px solid #f0f0f0;
    font-size:0.9em;
}

.data-table tr:hover {
    background:#f8f9fa;
}

.badge {
    display:inline-block;
    padding:4px 10px;
    border-radius:20px;
    font-size:0.8em;
    font-weight:500;
}

.badge-warning {
    background:#fff3cd;
    color:#856404;
}

.badge-success {
    background:#d4edda;
    color:#155724;
}

/* Botones de acción */
.action-buttons {
    display:flex;
    gap:15px;
    margin-top:30px;
    flex-wrap:wrap;
}

.btn {
    padding:12px 25px;
    border-radius:8px;
    text-decoration:none;
    font-weight:500;
    display:inline-flex;
    align-items:center;
    gap:8px;
    transition:all 0.3s ease;
    border:none;
    cursor:pointer;
    font-family:'Poppins',sans-serif;
}

.btn-primary {
    background:#0b1d3a;
    color:white;
}

.btn-primary:hover {
    background:#1a2d4f;
    transform:translateY(-2px);
}

.btn-secondary {
    background:#6c757d;
    color:white;
}

.btn-secondary:hover {
    background:#5a6268;
    transform:translateY(-2px);
}

.btn-danger {
    background:#a30000;
    color:white;
}

.btn-danger:hover {
    background:#c20000;
    transform:translateY(-2px);
}

.btn i {
    font-size:1.1em;
}

/* Footer */
.footer-dashboard {
    text-align:center;
    padding:20px;
    color:#666;
    font-size:0.9em;
    border-top:1px solid #e9ecef;
    margin-top:40px;
}

/* Responsive */
@media (max-width: 768px) {
    .header-content {
        flex-direction:column;
        text-align:center;
    }
    
    .salon-badge {
        width:100%;
        justify-content:center;
    }
    
    .tables-section {
        grid-template-columns:1fr;
    }
    
    .action-buttons {
        justify-content:center;
    }
    
    .btn {
        width:100%;
        justify-content:center;
    }
}
</style>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<!-- Header -->
<div class="header-dashboard">
    <div class="header-content">
        <div class="tutor-info">
            <h1>Dashboard de Tutor</h1>
            <p><i class="fas fa-user"></i> <?= htmlspecialchars($nombre_corto_tutor) ?> | 
               <i class="fas fa-envelope"></i> <?= htmlspecialchars($email_tutor) ?></p>
        </div>
        <div class="salon-badge">
            <i class="fas fa-chalkboard-teacher"></i> Salón <?= htmlspecialchars($grado_seccion_tutor) ?>
        </div>
    </div>
</div>

<!-- Contenedor principal -->
<div class="container">
    
    <!-- Tarjetas de estadísticas -->
    <div class="stats-cards">
        <div class="stat-card">
            <h3>Total de Reportes</h3>
            <div class="stat-number"><?= $estadisticas['total_reportes'] ?></div>
            <div class="stat-trend">
                <i class="fas fa-chart-line"></i>
                <?= $estadisticas['reportes_mes_actual'] ?> este mes
            </div>
        </div>
        
        <div class="stat-card">
            <h3>Reportes del Mes</h3>
            <div class="stat-number"><?= $estadisticas['reportes_mes_actual'] ?></div>
            <div class="stat-trend <?= $estadisticas['reportes_mes_actual'] > 5 ? 'negative' : '' ?>">
                <i class="fas fa-<?= $estadisticas['reportes_mes_actual'] > 5 ? 'exclamation-triangle' : 'check-circle' ?>"></i>
                <?= $estadisticas['reportes_mes_actual'] > 5 ? 'Alerta' : 'Estable' ?>
            </div>
        </div>
        
        <div class="stat-card">
            <h3>Estudiantes Reportados</h3>
            <div class="stat-number"><?= $estadisticas['estudiantes_reportados'] ?></div>
            <div class="stat-trend">
                <i class="fas fa-users"></i>
                Únicos en el sistema
            </div>
        </div>
        
        <div class="stat-card">
            <h3>Salón Asignado</h3>
            <div class="stat-number"><?= htmlspecialchars($grado) ?>°<?= htmlspecialchars($seccion) ?></div>
            <div class="stat-trend">
                <i class="fas fa-school"></i>
                A cargo completo
            </div>
        </div>
    </div>
    
    <!-- Sección de gráficos -->
    <div class="charts-section">
        <!-- Gráfico de barras: Reportes por mes -->
        <div class="chart-container">
            <h2><i class="fas fa-chart-bar"></i> Reportes por Mes (Últimos 6 meses)</h2>
            <div class="chart-box">
                <canvas id="chartMeses"></canvas>
            </div>
        </div>
        
        <!-- Gráfico circular: Top estudiantes -->
        <div class="chart-container">
            <h2><i class="fas fa-chart-pie"></i> Top 5 Estudiantes con más Reportes</h2>
            <div class="chart-box">
                <canvas id="chartTopEstudiantes"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Sección de tablas -->
    <div class="tables-section">
        <!-- Tabla: Top estudiantes -->
        <div class="table-container">
            <h2><i class="fas fa-list-ol"></i> Ranking de Estudiantes</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Estudiante</th>
                        <th>Total Reportes</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($top_estudiantes) > 0): ?>
                        <?php foreach ($top_estudiantes as $index => $estudiante): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><strong><?= htmlspecialchars($estudiante['nombre_estudiante']) ?></strong></td>
                            <td>
                                <span class="badge <?= $estudiante['total_reportes'] > 3 ? 'badge-warning' : 'badge-success' ?>">
                                    <?= $estudiante['total_reportes'] ?> reporte(s)
                                </span>
                            </td>
                            <td>
                                <?php if ($estudiante['total_reportes'] > 5): ?>
                                    <span style="color:#dc3545;"><i class="fas fa-exclamation-circle"></i> Crítico</span>
                                <?php elseif ($estudiante['total_reportes'] > 2): ?>
                                    <span style="color:#ffc107;"><i class="fas fa-exclamation-triangle"></i> Alerta</span>
                                <?php else: ?>
                                    <span style="color:#28a745;"><i class="fas fa-check-circle"></i> Normal</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align:center; padding:30px; color:#666;">
                                No hay estudiantes reportados en este salón.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Tabla: Últimos reportes -->
        <div class="table-container">
            <h2><i class="fas fa-history"></i> Últimos Reportes Registrados</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Estudiante</th>
                        <th>Descripción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($ultimos_reportes) > 0): ?>
                        <?php foreach ($ultimos_reportes as $reporte): ?>
                        <tr>
                            <td style="white-space:nowrap;">
                                <?= date('d/m/Y', strtotime($reporte['fecha'])) ?><br>
                                <small><?= htmlspecialchars($reporte['hora']) ?></small>
                            </td>
                            <td><strong><?= htmlspecialchars($reporte['nombre_estudiante']) ?></strong></td>
                            <td>
                                <?= strlen($reporte['descripcion']) > 50 ? 
                                    htmlspecialchars(substr($reporte['descripcion'], 0, 50)) . '...' : 
                                    htmlspecialchars($reporte['descripcion']) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" style="text-align:center; padding:30px; color:#666;">
                                No hay reportes registrados en este salón.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Botones de acción -->
    <div class="action-buttons">
        <a href="reporte_tutor.php" class="btn btn-primary">
            <i class="fas fa-plus-circle"></i> Nuevo Reporte
        </a>
        <a href="inicio.php" class="btn btn-secondary">
            <i class="fas fa-home"></i> Volver al Inicio
        </a>
        <a href="mensaje_cierre.php?tipo=tutor" class="btn btn-danger">
            <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
        </a>
    </div>
    
</div>

<!-- Footer -->
<div class="footer-dashboard">
    <p>Sistema de Gestión de Reportes Escolares | <?= date('Y') ?></p>
    <p><small>Dashboard generado el <?= date('d/m/Y H:i:s') ?></small></p>
</div>

<script>
// Datos para los gráficos
const mesesData = {
    labels: [<?php 
        $labels = [];
        foreach ($reportes_por_mes as $mes) {
            $labels[] = "'" . $mes['nombre_mes'] . "'";
        }
        echo implode(', ', $labels);
    ?>],
    datasets: [{
        label: 'Reportes por Mes',
        data: [<?php 
            $data = [];
            foreach ($reportes_por_mes as $mes) {
                $data[] = $mes['cantidad'];
            }
            echo implode(', ', $data);
        ?>],
        backgroundColor: [
            '#a30000', '#0b1d3a', '#28a745', '#ffc107', '#17a2b8', '#6610f2'
        ],
        borderColor: '#ffffff',
        borderWidth: 2
    }]
};

// Gráfico de barras - Reportes por mes
const ctxMeses = document.getElementById('chartMeses').getContext('2d');
const chartMeses = new Chart(ctxMeses, {
    type: 'bar',
    data: mesesData,
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'top',
            },
            title: {
                display: true,
                text: 'Evolución de Reportes'
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                title: {
                    display: true,
                    text: 'Cantidad de Reportes'
                }
            }
        }
    }
});

// Datos para gráfico circular - Top estudiantes
const topEstudiantesData = {
    labels: [<?php 
        $labels = [];
        foreach ($top_estudiantes as $est) {
            $labels[] = "'" . addslashes($est['nombre_estudiante']) . "'";
        }
        echo implode(', ', $labels);
    ?>],
    datasets: [{
        data: [<?php 
            $data = [];
            foreach ($top_estudiantes as $est) {
                $data[] = $est['total_reportes'];
            }
            echo implode(', ', $data);
        ?>],
        backgroundColor: [
            '#ff6b6b', '#4ecdc4', '#45b7d1', '#96ceb4', '#feca57',
            '#ff9ff3', '#54a0ff', '#5f27cd', '#00d2d3', '#ff9f43'
        ],
        borderColor: '#ffffff',
        borderWidth: 2
    }]
};

// Gráfico circular - Top estudiantes
const ctxTop = document.getElementById('chartTopEstudiantes').getContext('2d');
const chartTop = new Chart(ctxTop, {
    type: 'pie',
    data: topEstudiantesData,
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'right',
                labels: {
                    boxWidth: 12,
                    padding: 15
                }
            },
            title: {
                display: true,
                text: 'Distribución de Reportes'
            }
        }
    }
});

// Actualizar automáticamente cada 60 segundos (opcional)
setTimeout(() => {
    window.location.reload();
}, 60000);
</script>

</body>
</html>