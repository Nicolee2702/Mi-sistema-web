<?php
session_start();
include("Conexion.php");

// Verificar sesión
if (!isset($_SESSION["email"])) {
    header("Location: login.php");
    exit();
}

// Datos del tutor
$nombre_tutor = $_SESSION["nombre"];
$gradoSeccion = $_SESSION["gradoSeccion"];

// Procesar eliminaciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['eliminar_individual']) && isset($_POST['id_eliminar'])) {
        $id_eliminar = intval($_POST['id_eliminar']);
        $sql_eliminar = "DELETE FROM descargas_fichas WHERE id = ?";
        $stmt = $conexion->prepare($sql_eliminar);
        $stmt->bind_param("i", $id_eliminar);
        if ($stmt->execute()) {
            header("Location: descarga_P.php?eliminado=1");
        } else {
            header("Location: descarga_P.php?error=1");
        }
        exit();
    }
    
    if (isset($_POST['eliminar_todo'])) {
        $sql_eliminar_todo = "DELETE FROM descargas_fichas";
        if ($conexion->query($sql_eliminar_todo)) {
            header("Location: descarga_P.php?eliminado_todo=1");
        } else {
            header("Location: descarga_P.php?error=1");
        }
        exit();
    }
}

// Mostrar mensajes
$mensaje = "";
if (isset($_GET['eliminado']) && $_GET['eliminado'] == 1) {
    $mensaje = "✅ Descarga eliminada correctamente.";
}
if (isset($_GET['eliminado_todo']) && $_GET['eliminado_todo'] == 1) {
    $mensaje = "✅ Todas las descargas han sido eliminadas.";
}
if (isset($_GET['error']) && $_GET['error'] == 1) {
    $mensaje = "❌ Error al eliminar. Inténtalo nuevamente.";
}

// Obtener descargas de la base de datos
$sql_descargas = "SELECT df.*, fe.grado, fe.seccion 
                  FROM descargas_fichas df 
                  LEFT JOIN ficha_estudiante2 fe ON df.id_estudiante = fe.id 
                  ORDER BY df.fecha_descarga DESC";
$result_descargas = $conexion->query($sql_descargas);

// Búsqueda
$busqueda = "";
if (isset($_GET['buscar']) && !empty($_GET['buscar'])) {
    $busqueda = $conexion->real_escape_string($_GET['buscar']);
    $sql_descargas = "SELECT df.*, fe.grado, fe.seccion 
                      FROM descargas_fichas df 
                      LEFT JOIN ficha_estudiante2 fe ON df.id_estudiante = fe.id 
                      WHERE df.nombre_estudiante LIKE '%$busqueda%' 
                         OR fe.grado LIKE '%$busqueda%' 
                         OR fe.seccion LIKE '%$busqueda%'
                      ORDER BY df.fecha_descarga DESC";
    $result_descargas = $conexion->query($sql_descargas);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Descargas - Tutor</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

<style>
* {
    margin: 0; padding: 0; box-sizing: border-box;
}
body {
    font-family: 'Poppins', sans-serif;
    background: #f8f9fa;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
}

/* --- Contenedor superior --- */
.top-section {
    display: flex;
    align-items: center;
    width: 100%;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
    gap: 12px;
    padding: 0 10px;
    background: #fff;
}

/* --- Panel azul --- */
.topbar {
    width: 200px;
    height: 85px;
    background-color: #0b1d3a;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    border-radius: 8px;
}

.topbar img.logo {
    width: 75px;
    height: auto;
}

.x-btn {
    position: absolute;
    top: 10px;
    left: 10px;
    width: 25px;
    height: 25px;
    cursor: pointer;
    transition: transform 0.2s ease;
}
.x-btn:hover {
    transform: scale(1.15);
}

/* --- Barra roja --- */
header {
    background-color: #a30000;
    color: white;
    height: 75px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex: 1;
    margin: 0 10px;
    border-radius: 8px;
    padding: 0 25px;
}

header h1 {
    font-size: 1.3em;
    font-weight: 600;
}

/* --- Buscador dentro de la barra roja --- */
header .search-bar {
    display: flex;
    align-items: center;
    background: white;
    padding: 5px 12px;
    border-radius: 8px;
    width: 400px;
}
header .search-bar form {
    display: flex;
    align-items: center;
    width: 100%;
}
header .search-bar input {
    flex: 1;
    border: none;
    outline: none;
    font-family: inherit;
    font-size: 0.9em;
    background: transparent;
}
header .search-bar button {
    background: none;
    border: none;
    cursor: pointer;
    padding: 0;
    margin-left: 8px;
}
header .search-bar img {
    width: 22px;
    height: 22px;
}

/* --- Contenido principal --- */
.content {
    flex: 1;
    padding: 40px 80px;
    display: flex;
    justify-content: center;
}

/* --- Tabla --- */
.table-container {
    background: white;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.08);
    padding: 25px;
    border: 1px solid #e9ecef;
    width: 95%;
    max-width: 1400px;
}
table {
    width: 100%;
    border-collapse: collapse;
}
th, td {
    padding: 12px 15px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}
th {
    background: #a30000;
    color: white;
    font-weight: 600;
}
td {
    font-size: 0.95em;
}

/* Ajustar anchos de columnas */
th:nth-child(1), td:nth-child(1) { width: 22%; } /* Nombre */
th:nth-child(2), td:nth-child(2) { width: 12%; } /* Grado y Sección */
th:nth-child(3), td:nth-child(3) { width: 12%; } /* Fecha */
th:nth-child(4), td:nth-child(4) { width: 10%; } /* Hora */
th:nth-child(5), td:nth-child(5) { width: 18%; } /* Usuario */
th:nth-child(6), td:nth-child(6) { width: 16%; } /* Tipo Archivo */
th:nth-child(7), td:nth-child(7) { width: 10%; } /* Acciones */

/* --- Estadísticas --- */
.estadisticas {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.estadistica-card {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    text-align: center;
    border-left: 4px solid #a30000;
}

.estadistica-card h3 {
    color: #0b1d3a;
    font-size: 2em;
    margin-bottom: 5px;
}

.estadistica-card p {
    color: #666;
    font-weight: 500;
}

/* --- Botones --- */
.btn-descargar {
    background: #28a745;
    color: white;
    padding: 8px 12px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    font-weight: 500;
    font-size: 0.85em;
    margin: 2px;
}

.btn-descargar:hover {
    background: #218838;
}

.btn-eliminar {
    background: #dc3545;
    color: white;
    padding: 8px 12px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-weight: 500;
    font-size: 0.85em;
    margin: 2px;
}

.btn-eliminar:hover {
    background: #c82333;
}

.btn-eliminar-todo {
    background: #dc3545;
    color: white;
    padding: 10px 20px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-weight: 500;
    font-size: 0.9em;
    margin-bottom: 20px;
    float: right;
}

.btn-eliminar-todo:hover {
    background: #c82333;
}

/* --- Mensaje vacío --- */
.vacio {
    text-align: center;
    color: #666;
    padding: 40px;
    font-style: italic;
    background: #f8f9fa;
    border-radius: 8px;
    margin: 20px 0;
}

/* --- Información de búsqueda --- */
.info-busqueda {
    background: #e3f2fd;
    padding: 10px 15px;
    border-radius: 5px;
    margin-bottom: 15px;
    border-left: 4px solid #2196f3;
}

.info-busqueda p {
    margin: 0;
    color: #0b1d3a;
    font-weight: 500;
}

/* --- Mensaje de éxito --- */
.mensaje-exito {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
    padding: 12px 15px;
    border-radius: 6px;
    margin-bottom: 20px;
    text-align: center;
    font-weight: 500;
}

.mensaje-error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
    padding: 12px 15px;
    border-radius: 6px;
    margin-bottom: 20px;
    text-align: center;
    font-weight: 500;
}

/* --- Estilo para hora --- */
.hora {
    color: #666;
    font-size: 0.9em;
}

/* --- Contenedor de acciones --- */
.acciones {
    display: flex;
    gap: 5px;
    flex-wrap: wrap;
}

/* --- Header de tabla con botón eliminar todo --- */
.table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.table-header h2 {
    color: #0b1d3a;
    margin: 0;
}
</style>
</head>

<body>

<!-- 🔵🟥 Barras superiores -->
<div class="top-section">
    <div class="topbar">
        <img src="cerrar_ventana-.png" class="x-btn" onclick="window.location.href='inicio_psicologa.php'">
        <img src="logo1.png" class="logo">
    </div>

    <header>
        <h1>Gestión de Descargas</h1>
        <div class="search-bar">
            <form method="GET" action="">
                <input type="text" name="buscar" placeholder="Buscar estudiante, grado o sección..." 
                       value="<?= htmlspecialchars($busqueda) ?>">
                <button type="submit">
                    <img src="busqueda.png" alt="Buscar">
                </button>
            </form>
        </div>
    </header>
</div>

<!-- 📂 Contenido -->
<div class="content">
    <div class="table-container">
        <!-- 🔹 MENSAJE DE ÉXITO/ERROR -->
        <?php if (!empty($mensaje)): ?>
            <div class="<?= strpos($mensaje, '❌') !== false ? 'mensaje-error' : 'mensaje-exito' ?>">
                <?= $mensaje ?>
            </div>
        <?php endif; ?>

        <!-- 🔹 ESTADÍSTICAS -->
        <div class="estadisticas">
            <div class="estadistica-card">
                <h3><?= $result_descargas->num_rows ?></h3>
                <p>Total de Descargas</p>
            </div>
            <div class="estadistica-card">
                <h3>
                    <?php
                    $sql_hoy = "SELECT COUNT(*) as total FROM descargas_fichas 
                               WHERE DATE(fecha_descarga) = CURDATE()";
                    $result_hoy = $conexion->query($sql_hoy);
                    echo $result_hoy->fetch_assoc()['total'];
                    ?>
                </h3>
                <p>Descargas Hoy</p>
            </div>
            <div class="estadistica-card">
                <h3>
                    <?php
                    $sql_semana = "SELECT COUNT(*) as total FROM descargas_fichas 
                                  WHERE WEEK(fecha_descarga) = WEEK(NOW())";
                    $result_semana = $conexion->query($sql_semana);
                    echo $result_semana->fetch_assoc()['total'];
                    ?>
                </h3>
                <p>Esta Semana</p>
            </div>
        </div>

        <!-- 🔹 INFORMACIÓN DE BÚSQUEDA -->
        <?php if (!empty($busqueda)): ?>
        <div class="info-busqueda">
            <p>🔍 Resultados de búsqueda para: "<strong><?= htmlspecialchars($busqueda) ?></strong>"</p>
            <p><a href="descarga_P.php" style="color: #a30000; text-decoration: none;">↶ Ver todas las descargas</a></p>
        </div>
        <?php endif; ?>

        <!-- 🔹 HEADER DE TABLA CON BOTÓN ELIMINAR TODO -->
        <div class="table-header">
            <h2>📥 Historial de Descargas</h2>
            <?php if ($result_descargas->num_rows > 0): ?>
                <button class="btn-eliminar-todo" onclick="confirmarEliminarTodo()">
                    🗑️ Eliminar Todo
                </button>
            <?php endif; ?>
        </div>

        <!-- 🔹 TABLA DE DESCARGAS -->
        <table>
            <thead>
                <tr>
                    <th>Nombre del Estudiante</th>
                    <th>Grado y Sección</th>
                    <th>Fecha</th>
                    <th>Hora</th>
                    <th>Usuario</th>
                    <th>Tipo Archivo</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result_descargas->num_rows > 0): ?>
                    <?php while($descarga = $result_descargas->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($descarga['nombre_estudiante']) ?></td>
                        <td><?= htmlspecialchars($descarga['grado'] ?? 'N/A') ?>° - <?= htmlspecialchars($descarga['seccion'] ?? 'N/A') ?></td>
                        <td><?= date('d/m/Y', strtotime($descarga['fecha_descarga'])) ?></td>
                        <td class="hora"><?= date('H:i', strtotime($descarga['fecha_descarga'])) ?></td>
                        <td><?= htmlspecialchars($descarga['usuario_descarga']) ?></td>
                        <td><?= htmlspecialchars($descarga['tipo_archivo']) ?></td>
                        <td>
                            <div class="acciones">
                                <a href="ficha_pdf.php?id=<?= $descarga['id_estudiante'] ?>" 
                                   class="btn-descargar" 
                                   target="_blank"
                                   onclick="return confirmarDescarga('<?= htmlspecialchars($descarga['nombre_estudiante']) ?>')">
                                   📥 Descargar
                                </a>
                                <button type="button" 
                                        class="btn-eliminar" 
                                        onclick="eliminarIndividual(<?= $descarga['id'] ?>, '<?= htmlspecialchars($descarga['nombre_estudiante']) ?>')">
                                    🗑️ Eliminar
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="vacio">
                            <?php if (!empty($busqueda)): ?>
                                No se encontraron descargas para "<?= htmlspecialchars($busqueda) ?>"
                            <?php else: ?>
                                No hay descargas registradas aún.<br>
                                Las descargas de fichas PDF aparecerán aquí automáticamente.
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- 🔹 FORMULARIO ELIMINAR TODO (oculto) -->
        <?php if ($result_descargas->num_rows > 0): ?>
        <form method="POST" id="formEliminarTodo" style="display: none;">
            <input type="hidden" name="eliminar_todo" value="1">
        </form>
        <?php endif; ?>
    </div>
</div>

<!-- 🔹 FORMULARIO ELIMINAR INDIVIDUAL (oculto) -->
<form method="POST" id="formEliminarIndividual" style="display: none;">
    <input type="hidden" name="eliminar_individual" value="1">
    <input type="hidden" name="id_eliminar" id="idEliminar" value="">
</form>

<script>
// Función para confirmar descarga
function confirmarDescarga(nombreEstudiante) {
    return confirm(`¿Estás seguro de que quieres descargar la ficha de ${nombreEstudiante}?`);
}

// Función para eliminar individual
function eliminarIndividual(id, nombreEstudiante) {
    if (confirm(`¿Estás seguro de que quieres eliminar la descarga de ${nombreEstudiante}?\n\n⚠️ Esta acción no se puede deshacer.`)) {
        document.getElementById('idEliminar').value = id;
        document.getElementById('formEliminarIndividual').submit();
    }
}

// Función para confirmar eliminar todo
function confirmarEliminarTodo() {
    if (confirm('¿Estás seguro de que quieres eliminar TODAS las descargas?\n\n⚠️ Esta acción eliminará permanentemente todo el historial de descargas y no se puede deshacer.')) {
        document.getElementById('formEliminarTodo').submit();
    }
}

// Auto-ocultar mensaje después de 4 segundos
setTimeout(function() {
    const mensaje = document.querySelector('.mensaje-exito, .mensaje-error');
    if (mensaje) {
        mensaje.style.display = 'none';
    }
}, 4000);
</script>

</body>
</html>