<?php
// Usar la misma sesión que inicio.php
session_name('tutor_session');
session_start();
include("Conexion.php");

// Verificar sesión
if (!isset($_SESSION["email"]) || $_SESSION["cargo"] !== 'Tutor') {
    header("Location: login.php");
    exit();
}

// Variables de sesión
$nombre_tutor = $_SESSION["nombre"];
$gradoSeccion = $_SESSION["gradoSeccion"];
$mensaje = "";

// Extraer grado y sección del formato (ej: "1A" -> grado="1", seccion="A")
$grado = substr($gradoSeccion, 0, 1);
$seccion = substr($gradoSeccion, 1);

// FUNCIÓN PARA ACTUALIZAR CONTADOR DE REPORTES DEL ESTUDIANTE
function actualizarContadorReportes($conexion, $dni_estudiante) {
    // Contar reportes actuales del estudiante
    $stmt_count = $conexion->prepare("SELECT COUNT(*) as total FROM reportes_tutores1 WHERE dni_estudiante = ?");
    $stmt_count->bind_param("s", $dni_estudiante);
    $stmt_count->execute();
    $result_count = $stmt_count->get_result();
    $total_reportes = $result_count->fetch_assoc()['total'];
    $stmt_count->close();

    // Determinar estado de alerta
    $estado_alerta = 'normal';
    if ($total_reportes >= 5) {
        $estado_alerta = 'critico';
    } elseif ($total_reportes >= 3) {
        $estado_alerta = 'advertencia';
    }

    // Actualizar ficha del estudiante
    $stmt_update = $conexion->prepare("UPDATE ficha_estudiante2 SET total_reportes = ?, estado_alerta = ? WHERE dni = ?");
    $stmt_update->bind_param("iss", $total_reportes, $estado_alerta, $dni_estudiante);
    $stmt_update->execute();
    $stmt_update->close();
}

// Configurar zona horaria de Perú
date_default_timezone_set('America/Lima');

// Guardar reporte
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Usar isset() para verificar que las variables POST existen
    $fecha = isset($_POST["fecha"]) ? $_POST["fecha"] : '';
    $hora = isset($_POST["hora"]) ? $_POST["hora"] : date('H:i');
    $descripcion = isset($_POST["descripcion"]) ? $_POST["descripcion"] : '';
    $estudiante_dni = isset($_POST["estudiante_dni"]) ? $_POST["estudiante_dni"] : '';
    $nombre_estudiante = isset($_POST["nombre_estudiante"]) ? $_POST["nombre_estudiante"] : '';
    $grado_estudiante = isset($_POST["grado_estudiante"]) ? $_POST["grado_estudiante"] : '';
    $seccion_estudiante = isset($_POST["seccion_estudiante"]) ? $_POST["seccion_estudiante"] : '';

    // Validar que todos los campos requeridos estén presentes
    if (empty($fecha) || empty($hora) || empty($descripcion) || empty($estudiante_dni) || empty($nombre_estudiante)) {
        $mensaje = "❌ Error: Todos los campos son requeridos.";
    } else {
        try {
            // Insertar en la tabla reportes_tutores1 con hora
            $stmt = $conexion->prepare("INSERT INTO reportes_tutores1 (nombre_tutor, gradoSeccion, fecha, hora, descripcion, nombre_estudiante, dni_estudiante, grado_seccion_estudiante) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $grado_seccion_estudiante = $grado_estudiante . $seccion_estudiante;
            $stmt->bind_param("ssssssss", $nombre_tutor, $gradoSeccion, $fecha, $hora, $descripcion, $nombre_estudiante, $estudiante_dni, $grado_seccion_estudiante);

            if ($stmt->execute()) {
                $mensaje = "✅ Reporte enviado correctamente a la Subdirectora y Psicologa.";
                
                // ACTUALIZAR CONTADOR DE REPORTES DEL ESTUDIANTE
                actualizarContadorReportes($conexion, $estudiante_dni);
                
                // Limpiar el formulario después de enviar
                echo '<script>
                    document.addEventListener("DOMContentLoaded", function() {
                        document.getElementById("estudianteSeleccionado").classList.add("hidden");
                        document.getElementById("btnEnviar").disabled = true;
                        document.getElementById("buscarEstudiante").value = "";
                        document.getElementById("buscarEstudiante").placeholder = "Primero selecciona grado y seccion...";
                        document.getElementById("buscarEstudiante").disabled = true;
                        document.querySelector("textarea[name=\"descripcion\"]").value = "";
                    });
                </script>';
            } else {
                $mensaje = "❌ Error al enviar el reporte. Intenta nuevamente.";
            }
            $stmt->close();
        } catch (Exception $e) {
            $mensaje = "❌ Error: " . $e->getMessage();
        }
    }
}

// Obtener fecha y hora actual de Perú
$fecha_actual = date('Y-m-d');
$hora_actual = date('H:i');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reporte del Tutor</title>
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
    padding:40px 0;
}

.container {
    width:480px;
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
    font-size:1.1em;
}

.info-importante {
    background-color: #e3f2fd;
    border: 1px solid #2196f3;
    border-radius: 8px;
    padding: 12px;
    margin-bottom: 15px;
    font-size: 0.85em;
}

.info-importante strong {
    color: #1976d2;
}

form {
    display:flex;
    flex-direction:column;
    gap:12px;
}

label {
    font-weight:500;
    font-size:0.9em;
}

input[type="text"],
input[type="date"],
input[type="time"],
textarea,
select {
    width:100%;
    padding:8px;
    border:1px solid #ccc;
    border-radius:8px;
    font-family:inherit;
    font-size:0.9em;
    resize:none;
}

.datetime-row {
    display: flex;
    gap: 10px;
}

.datetime-group {
    flex: 1;
}

button {
    background-color:#a30000;
    color:white;
    font-weight:600;
    padding:10px;
    border:none;
    border-radius:8px;
    cursor:pointer;
    transition:0.3s;
    font-size:0.9em;
}
button:hover {
    background-color:#7a0000;
}

.mensaje {
    text-align:center;
    margin-bottom:10px;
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

.search-container {
    position: relative;
}

.search-input {
    width: 100%;
    padding: 8px 35px 8px 8px;
    border: 1px solid #ccc;
    border-radius: 8px;
    font-size: 0.9em;
}

.search-icon {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    width: 16px;
    height: 16px;
    opacity: 0.5;
}

.search-results {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border: 1px solid #ccc;
    border-radius: 8px;
    max-height: 200px;
    overflow-y: auto;
    z-index: 1000;
    display: none;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.search-result-item {
    padding: 10px;
    cursor: pointer;
    border-bottom: 1px solid #eee;
}

.search-result-item:hover {
    background-color: #f5f5f5;
}

.search-result-item:last-child {
    border-bottom: none;
}

.estudiante-seleccionado {
    background-color: #e8f5e8;
    padding: 10px;
    border-radius: 8px;
    border: 1px solid #4caf50;
    margin-top: 5px;
}

.estudiante-info {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.estudiante-nombre {
    font-weight: 600;
    color: #333;
}

.estudiante-detalles {
    font-size: 0.85em;
    color: #666;
}

.hidden {
    display: none;
}

.loading {
    color: #666;
    font-style: italic;
}

.error-message {
    color: #d32f2f;
    background-color: #ffebee;
    padding: 10px;
    border-radius: 5px;
    border: 1px solid #ffcdd2;
    font-size: 0.85em;
}

.success-message {
    color: #155724;
    background-color: #d4edda;
    padding: 10px;
    border-radius: 5px;
    border: 1px solid #c3e6cb;
    font-size: 0.85em;
}

.debug-info {
    background-color: #e9ecef;
    padding: 10px;
    border-radius: 5px;
    border: 1px solid #ced4da;
    font-size: 0.8em;
    font-family: monospace;
    margin-top: 10px;
}

.filter-section {
    background-color: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    border: 1px solid #e9ecef;
    margin-bottom: 10px;
}

.filter-row {
    display: flex;
    gap: 10px;
    align-items: end;
}

.filter-group {
    flex: 1;
}

.filter-group label {
    display: block;
    margin-bottom: 5px;
    font-size: 0.85em;
}
</style>
</head>
<body>

<div class="top-section">
    <div class="topbar">
        <img src="cerrar_ventana-.png" class="x-btn" onclick="window.location.href='inicio.php'">
        <img src="logo1.png" class="logo">
    </div>

    <header>
        <h1>Reporte del Tutor</h1>
    </header>
</div>

<div class="content">
    <div class="container">
        <h2>Enviar Reporte</h2>

        <div class="info-importante">
            <strong>Informacion importante:</strong><br>
            Este reporte sera enviado a la <strong>Administradora</strong> y <strong>Psicologa</strong> para su revision y seguimiento.
        </div>

        <?php if ($mensaje): ?>
            <p class="mensaje <?php echo strpos($mensaje, '❌') !== false ? 'error' : ''; ?>"><?= $mensaje ?></p>
        <?php endif; ?>

        <div id="estadoCarga" class="debug-info">
            Selecciona grado y seccion para cargar estudiantes...
        </div>

        <form method="POST" action="" id="reporteForm">
            <label>Nombre del Tutor:</label>
            <input type="text" value="<?= htmlspecialchars($nombre_tutor) ?>" readonly>

            <label>Grado y Seccion del Tutor:</label>
            <input type="text" value="<?= htmlspecialchars($gradoSeccion) ?>" readonly>

            <!-- FILTROS CORREGIDOS - SIN CARACTERES ESPECIALES -->
            <div class="filter-section">
                <label>Seleccionar estudiantes de:</label>
                <div class="filter-row">
                    <div class="filter-group">
                        <label>Grado</label>
                        <select id="filtroGrado" class="search-input">
                            <option value="">Seleccionar grado</option>
                            <option value="1">1</option>
                            <option value="2">2</option>
                            <option value="3">3</option>
                            <option value="4">4</option>
                            <option value="5">5</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Seccion</label>
                        <select id="filtroSeccion" class="search-input">
                            <option value="">Seleccionar seccion</option>
                            <option value="A">A</option>
                            <option value="B">B</option>
                            <option value="C">C</option>
                            <option value="D">D</option>
                            <option value="E">E</option>
                            <option value="F">F</option>
                        </select>
                    </div>
                </div>
            </div>

            <label>Buscar Estudiante:</label>
            <div class="search-container">
                <input type="text" id="buscarEstudiante" class="search-input" placeholder="Primero selecciona grado y seccion..." autocomplete="off" disabled>
                <img src="busqueda.png" class="search-icon" alt="Buscar">
                <div id="resultadosBusqueda" class="search-results"></div>
            </div>

            <input type="hidden" id="estudiante_dni" name="estudiante_dni">
            <input type="hidden" id="nombre_estudiante" name="nombre_estudiante">
            <input type="hidden" id="grado_estudiante" name="grado_estudiante">
            <input type="hidden" id="seccion_estudiante" name="seccion_estudiante">

            <div id="estudianteSeleccionado" class="estudiante-seleccionado hidden">
                <div class="estudiante-info">
                    <div class="estudiante-nombre" id="nombreEstudianteDisplay"></div>
                    <div class="estudiante-detalles">
                        Grado: <span id="gradoEstudianteDisplay"></span> | 
                        Seccion: <span id="seccionEstudianteDisplay"></span> |
                        DNI: <span id="dniEstudianteDisplay"></span>
                    </div>
                </div>
            </div>

            <label>Fecha y Hora del Reporte:</label>
            <div class="datetime-row">
                <div class="datetime-group">
                    <label>Fecha</label>
                    <input type="date" name="fecha" required max="<?= date('Y-m-d') ?>" value="<?= $fecha_actual ?>">
                </div>
                <div class="datetime-group">
                    <label>Hora (Formato 24h)</label>
                    <input type="time" name="hora" required value="<?= $hora_actual ?>" step="1">
                </div>
            </div>

            <label>Descripcion del Reporte:</label>
            <textarea name="descripcion" rows="4" placeholder="Describe detalladamente la situacion o conducta observada..." required></textarea>

            <button type="submit" id="btnEnviar" disabled>Enviar Reporte a Administradora y Psicologa</button>
        </form>
    </div>
</div>

<script>
let estudiantesFiltrados = [];
let estudiantesCargados = false;

function actualizarEstadoCarga(mensaje, tipo = 'info') {
    const estadoDiv = document.getElementById('estadoCarga');
    if (tipo === 'success') {
        estadoDiv.innerHTML = mensaje;
        estadoDiv.className = 'success-message';
    } else if (tipo === 'error') {
        estadoDiv.innerHTML = mensaje;
        estadoDiv.className = 'error-message';
    } else {
        estadoDiv.innerHTML = mensaje;
        estadoDiv.className = 'debug-info';
    }
}

function cargarEstudiantesFiltrados() {
    const grado = document.getElementById('filtroGrado').value;
    const seccion = document.getElementById('filtroSeccion').value;
    
    if (!grado || !seccion) {
        actualizarEstadoCarga('Por favor, selecciona grado y seccion', 'error');
        estudiantesCargados = false;
        document.getElementById('buscarEstudiante').disabled = true;
        document.getElementById('buscarEstudiante').placeholder = 'Primero selecciona grado y seccion...';
        return;
    }
    
    actualizarEstadoCarga('Cargando estudiantes de ' + grado + ' ' + seccion + '...');
    
    document.getElementById('buscarEstudiante').disabled = true;
    document.getElementById('buscarEstudiante').placeholder = 'Cargando estudiantes...';
    
    const url = 'buscar_estudiantes.php?grado=' + grado + '&seccion=' + seccion + '&t=' + new Date().getTime();
    
    fetch(url)
        .then(response => {
            if (!response.ok) {
                throw new Error('Error HTTP ' + response.status);
            }
            return response.text();
        })
        .then(text => {
            text = text.trim();
            if (!text) {
                throw new Error('El servidor devolvio una respuesta vacia');
            }
            try {
                const data = JSON.parse(text);
                return data;
            } catch (e) {
                throw new Error('Formato de respuesta invalido');
            }
        })
        .then(data => {
            if (data.error) {
                throw new Error(data.error);
            }
            if (!Array.isArray(data)) {
                throw new Error('Se esperaba un array de estudiantes');
            }
            
            estudiantesFiltrados = data;
            estudiantesCargados = true;
            
            if (data.length === 0) {
                actualizarEstadoCarga('No hay estudiantes registrados en ' + grado + ' ' + seccion, 'error');
                document.getElementById('buscarEstudiante').placeholder = 'No hay estudiantes en esta seccion';
                document.getElementById('buscarEstudiante').disabled = true;
            } else {
                actualizarEstadoCarga(data.length + ' estudiantes cargados de ' + grado + ' ' + seccion, 'success');
                document.getElementById('buscarEstudiante').disabled = false;
                document.getElementById('buscarEstudiante').placeholder = 'Buscar entre ' + data.length + ' estudiantes...';
                document.getElementById('buscarEstudiante').focus();
            }
        })
        .catch(error => {
            estudiantesCargados = false;
            actualizarEstadoCarga('Error: ' + error.message, 'error');
            document.getElementById('buscarEstudiante').placeholder = 'Error al cargar estudiantes';
            document.getElementById('buscarEstudiante').disabled = true;
        });
}

document.getElementById('buscarEstudiante').addEventListener('input', function(e) {
    const termino = e.target.value.trim();
    const resultadosDiv = document.getElementById('resultadosBusqueda');
    
    if (termino.length === 0) {
        resultadosDiv.style.display = 'none';
        return;
    }
    
    if (!estudiantesCargados) {
        resultadosDiv.innerHTML = '<div class="error-message">Primero selecciona grado y seccion</div>';
        resultadosDiv.style.display = 'block';
        return;
    }
    
    if (estudiantesFiltrados.length === 0) {
        resultadosDiv.innerHTML = '<div class="error-message">No hay estudiantes disponibles para buscar</div>';
        resultadosDiv.style.display = 'block';
        return;
    }
    
    resultadosDiv.innerHTML = '<div class="search-result-item loading">Buscando...</div>';
    resultadosDiv.style.display = 'block';
    
    setTimeout(() => {
        const resultados = estudiantesFiltrados.filter(estudiante => {
            const busqueda = termino.toLowerCase();
            return (
                estudiante.nombre_completo.toLowerCase().includes(busqueda) ||
                estudiante.dni.includes(termino)
            );
        });
        
        mostrarResultados(resultados);
    }, 150);
});

function mostrarResultados(resultados) {
    const resultadosDiv = document.getElementById('resultadosBusqueda');
    
    if (resultados.length === 0) {
        resultadosDiv.innerHTML = '<div class="search-result-item">No se encontraron estudiantes</div>';
        resultadosDiv.style.display = 'block';
        return;
    }
    
    resultados.sort((a, b) => a.nombre_completo.localeCompare(b.nombre_completo));
    
    resultadosDiv.innerHTML = resultados.map(estudiante => `
        <div class="search-result-item" onclick="seleccionarEstudiante(
            '${estudiante.dni.replace(/'/g, "\\'")}', 
            '${estudiante.nombre_completo.replace(/'/g, "\\'")}', 
            '${estudiante.grado.replace(/'/g, "\\'")}', 
            '${estudiante.seccion.replace(/'/g, "\\'")}'
        )">
            <strong>${estudiante.nombre_completo}</strong><br>
            <small>DNI: ${estudiante.dni}</small>
        </div>
    `).join('');
    
    resultadosDiv.style.display = 'block';
}

function seleccionarEstudiante(dni, nombre, grado, seccion) {
    document.getElementById('resultadosBusqueda').style.display = 'none';
    document.getElementById('buscarEstudiante').value = '';
    
    document.getElementById('estudiante_dni').value = dni;
    document.getElementById('nombre_estudiante').value = nombre;
    document.getElementById('grado_estudiante').value = grado;
    document.getElementById('seccion_estudiante').value = seccion;
    
    document.getElementById('nombreEstudianteDisplay').textContent = nombre;
    document.getElementById('gradoEstudianteDisplay').textContent = grado;
    document.getElementById('seccionEstudianteDisplay').textContent = seccion;
    document.getElementById('dniEstudianteDisplay').textContent = dni;
    document.getElementById('estudianteSeleccionado').classList.remove('hidden');
    
    document.getElementById('btnEnviar').disabled = false;
}

document.getElementById('filtroGrado').addEventListener('change', cargarEstudiantesFiltrados);
document.getElementById('filtroSeccion').addEventListener('change', cargarEstudiantesFiltrados);

document.addEventListener('click', function(e) {
    if (!e.target.closest('.search-container')) {
        document.getElementById('resultadosBusqueda').style.display = 'none';
    }
});

document.getElementById('reporteForm').addEventListener('submit', function(e) {
    if (document.getElementById('btnEnviar').disabled) {
        e.preventDefault();
        alert('Por favor, selecciona un estudiante primero.');
    }
});
</script>

</body>
</html>