<?php
// Sesión específica para tutor
session_name('tutor_session');
session_start();
include("Conexion.php");

// Verificar sesión de tutor
if (!isset($_SESSION["email"]) || $_SESSION["cargo"] !== 'Tutor') {
    header("Location: login.php");
    exit();
}

// Obtener datos del tutor actual
$usuario_actual = $_SESSION['nombre'];
$usuario_email = $_SESSION['email'];
$cargo_actual = $_SESSION['cargo'];

// Mostrar mensajes si existen
$mensaje = "";
if (isset($_GET['descarga'])) {
    if ($_GET['descarga'] == 'ok') {
        $mensaje = "✅ PDF descargado correctamente.";
    } elseif ($_GET['descarga'] == 'error') {
        $mensaje = "❌ Error en la descarga: " . ($_GET['msg'] ?? '');
    }
}

// Configuración de paginación
$por_pagina = 20;
$pagina_actual = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$offset = ($pagina_actual - 1) * $por_pagina;

// CONSULTA SOLO PARA TUTOR - Buscar por EMAIL del tutor
$sql_base = "SELECT df.*, fe.grado, fe.seccion 
             FROM descargas_fichas df 
             LEFT JOIN ficha_estudiante2 fe ON df.id_estudiante = fe.id 
             WHERE df.email_usuario = ?";

$params = [$usuario_email];
$types = "s";

// Búsqueda
$busqueda = "";
if (isset($_GET['buscar']) && !empty(trim($_GET['buscar']))) {
    $busqueda = trim($_GET['buscar']);
    $sql_base .= " AND (df.nombre_estudiante LIKE ? OR fe.grado LIKE ? OR fe.seccion LIKE ?)";
    $params = array_merge($params, ["%$busqueda%", "%$busqueda%", "%$busqueda%"]);
    $types .= "sss";
}

// Consulta para total de registros
$sql_count = "SELECT COUNT(*) as total " . substr($sql_base, strpos($sql_base, "FROM"));
$stmt_count = $conexion->prepare($sql_count);
if ($stmt_count) {
    $stmt_count->bind_param($types, ...$params);
    $stmt_count->execute();
    $result_count = $stmt_count->get_result();
    $total_descargas = $result_count->fetch_assoc()['total'];
    $total_paginas = ceil($total_descargas / $por_pagina);
} else {
    $total_descargas = 0;
    $total_paginas = 0;
}

// Consulta principal con paginación
$sql_principal = $sql_base . " ORDER BY df.fecha_descarga DESC LIMIT ? OFFSET ?";
$params_paginacion = array_merge($params, [$por_pagina, $offset]);
$types_paginacion = $types . "ii";

$stmt_principal = $conexion->prepare($sql_principal);
if ($stmt_principal) {
    $stmt_principal->bind_param($types_paginacion, ...$params_paginacion);
    $stmt_principal->execute();
    $result_descargas = $stmt_principal->get_result();
} else {
    $result_descargas = false;
}

// Obtener estadísticas del tutor actual
$sql_hoy = "SELECT COUNT(*) as total FROM descargas_fichas 
            WHERE email_usuario = ? AND DATE(fecha_descarga) = CURDATE()";
$stmt_hoy = $conexion->prepare($sql_hoy);
if ($stmt_hoy) {
    $stmt_hoy->bind_param("s", $usuario_email);
    $stmt_hoy->execute();
    $result_hoy = $stmt_hoy->get_result();
    $descargas_hoy = $result_hoy->fetch_assoc()['total'];
} else {
    $descargas_hoy = 0;
}

$sql_semana = "SELECT COUNT(*) as total FROM descargas_fichas 
               WHERE email_usuario = ? AND YEARWEEK(fecha_descarga) = YEARWEEK(NOW())";
$stmt_semana = $conexion->prepare($sql_semana);
if ($stmt_semana) {
    $stmt_semana->bind_param("s", $usuario_email);
    $stmt_semana->execute();
    $result_semana = $stmt_semana->get_result();
    $descargas_semana = $result_semana->fetch_assoc()['total'];
} else {
    $descargas_semana = 0;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Descargas - <?= htmlspecialchars($cargo_actual) ?></title>
<link rel="icon" type="image/png" href="logo1.png">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

<style>
* {margin: 0; padding: 0; box-sizing: border-box;}
body {font-family: 'Poppins', sans-serif; background: #f8f9fa; display: flex; flex-direction: column; min-height: 100vh;}
.top-section {display: flex; align-items: center; width: 100%; box-shadow: 0 3px 10px rgba(0,0,0,0.1); gap: 12px; padding: 0 10px; background: #fff;}
.topbar {width: 200px; height: 85px; background-color: #0b1d3a; display: flex; align-items: center; justify-content: center; position: relative; border-radius: 8px;}
.topbar img.logo {width: 75px; height: auto;}
.x-btn {position: absolute; top: 10px; left: 10px; width: 25px; height: 25px; cursor: pointer; transition: transform 0.2s ease;}
.x-btn:hover {transform: scale(1.15);}
header {background-color: #a30000; color: white; height: 75px; display: flex; align-items: center; justify-content: space-between; flex: 1; margin: 0 10px; border-radius: 8px; padding: 0 25px;}
header h1 {font-size: 1.3em; font-weight: 600;}
header .search-bar {display: flex; align-items: center; background: white; padding: 5px 12px; border-radius: 8px; width: 400px;}
header .search-bar form {display: flex; align-items: center; width: 100%;}
header .search-bar input {flex: 1; border: none; outline: none; font-family: inherit; font-size: 0.9em; background: transparent;}
header .search-bar button {background: none; border: none; cursor: pointer; padding: 0; margin-left: 8px;}
header .search-bar img {width: 22px; height: 22px;}
.content {flex: 1; padding: 40px 80px; display: flex; justify-content: center;}
.table-container {background: white; border-radius: 12px; box-shadow: 0 8px 25px rgba(0,0,0,0.08); padding: 25px; border: 1px solid #e9ecef; width: 95%; max-width: 1400px;}
table {width: 100%; border-collapse: collapse;}
th, td {padding: 12px 15px; text-align: left; border-bottom: 1px solid #ddd;}
th {background: #a30000; color: white; font-weight: 600;}
td {font-size: 0.95em;}
th:nth-child(1), td:nth-child(1) {width: 22%;}
th:nth-child(2), td:nth-child(2) {width: 13%;}
th:nth-child(3), td:nth-child(3) {width: 13%;}
th:nth-child(4), td:nth-child(4) {width: 10%;}
th:nth-child(5), td:nth-child(5) {width: 15%;}
th:nth-child(6), td:nth-child(6) {width: 27%;}
.estadisticas {display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;}
.estadistica-card {background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); text-align: center; border-left: 4px solid #a30000;}
.estadistica-card h3 {color: #0b1d3a; font-size: 2em; margin-bottom: 5px;}
.estadistica-card p {color: #666; font-weight: 500;}
.btn-ver-ficha {background: #007bff; color: white; padding: 8px 12px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; font-weight: 500; font-size: 0.85em; margin: 2px; transition: all 0.3s ease;}
.btn-ver-ficha:hover {background: #0056b3; transform: translateY(-1px);}
.btn-descargar {background: #28a745; color: white; padding: 8px 12px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; font-weight: 500; font-size: 0.85em; margin: 2px; transition: all 0.3s ease;}
.btn-descargar:hover {background: #218838; transform: translateY(-1px);}
.btn-eliminar {background: #dc3545; color: white; padding: 8px 12px; border: none; border-radius: 5px; cursor: pointer; font-weight: 500; font-size: 0.85em; margin: 2px; transition: all 0.3s ease;}
.btn-eliminar:hover {background: #c82333; transform: translateY(-1px);}
.vacio {text-align: center; color: #666; padding: 40px; font-style: italic; background: #f8f9fa; border-radius: 8px; margin: 20px 0;}
.info-busqueda {background: #e3f2fd; padding: 10px 15px; border-radius: 5px; margin-bottom: 15px; border-left: 4px solid #2196f3;}
.info-busqueda p {margin: 0; color: #0b1d3a; font-weight: 500;}
.hora {color: #666; font-size: 0.9em;}
.acciones {display: flex; gap: 5px; flex-wrap: wrap;}
.table-header {display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;}
.table-header h2 {color: #0b1d3a; margin: 0;}
.info-tutor {background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px; padding: 15px; margin-bottom: 20px; text-align: center;}
.info-tutor p {margin: 0; color: #856404; font-weight: 500;}
.mensaje-exito {background: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 12px 15px; border-radius: 6px; margin-bottom: 20px; text-align: center; font-weight: 500; animation: fadeOut 4s forwards;}
.paginacion {margin-top: 20px; text-align: center; display: flex; justify-content: center; gap: 5px; flex-wrap: wrap;}
.paginacion a {padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; text-decoration: none; color: #333; font-weight: normal; transition: all 0.3s ease;}
.paginacion a:hover {background: #f8f9fa; border-color: #a30000;}
.paginacion .activa {background: #a30000; color: white; border-color: #a30000; font-weight: bold;}
.mensaje-error {background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; padding: 12px 15px; border-radius: 6px; margin-bottom: 20px; text-align: center; font-weight: 500;}
@keyframes fadeOut {0%, 80% {opacity: 1;} 100% {opacity: 0; display: none;}}
</style>
</head>

<body>

<div class="top-section">
    <div class="topbar">
        <img src="cerrar_ventana-.png" class="x-btn" onclick="window.location.href='inicio.php'">
        <img src="logo1.png" class="logo">
    </div>

    <header>
        <h1>Mis Descargas - <?= htmlspecialchars($cargo_actual) ?></h1>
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

<div class="content">
    <div class="table-container">
        <?php if (!empty($mensaje)): ?>
            <div class="<?= strpos($mensaje, '✅') !== false ? 'mensaje-exito' : 'mensaje-error' ?>">
                <?= $mensaje ?>
            </div>
        <?php endif; ?>

        <div class="info-tutor">
            <p>📋 Mostrando solo tus descargas realizadas como: 
               <strong><?= htmlspecialchars($usuario_actual) ?></strong> 
               (<?= htmlspecialchars($cargo_actual) ?>)
            </p>
            <p style="color: #0b1d3a; margin-top: 8px; font-size: 0.9em;">
                Email: <?= htmlspecialchars($usuario_email) ?>
            </p>
            <?php if ($total_descargas === 0): ?>
            <p style="color: #a30000; margin-top: 10px;">
                ℹ️ Cuando descargues fichas PDF, se registrarán aquí automáticamente.
            </p>
            <?php endif; ?>
        </div>

        <div class="estadisticas">
            <div class="estadistica-card">
                <h3 id="contadorTotal"><?= $total_descargas ?></h3>
                <p>Mis Descargas Totales</p>
            </div>
            <div class="estadistica-card">
                <h3><?= $descargas_hoy ?></h3>
                <p>Descargas Hoy</p>
            </div>
            <div class="estadistica-card">
                <h3><?= $descargas_semana ?></h3>
                <p>Esta Semana</p>
            </div>
        </div>

        <?php if (!empty($busqueda)): ?>
        <div class="info-busqueda">
            <p>🔍 Resultados de búsqueda para: "<strong><?= htmlspecialchars($busqueda) ?></strong>"</p>
            <p><a href="descarga_T.php" style="color: #a30000; text-decoration: none;">↶ Ver todas mis descargas</a></p>
        </div>
        <?php endif; ?>

        <div class="table-header">
            <h2>📥 Mi Historial de Descargas</h2>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Nombre del Estudiante</th>
                    <th>Grado y Sección</th>
                    <th>Fecha</th>
                    <th>Hora</th>
                    <th>Tipo Archivo</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result_descargas && $result_descargas->num_rows > 0): ?>
                    <?php while($descarga = $result_descargas->fetch_assoc()): ?>
                    <tr id="descarga-<?= $descarga['id'] ?>">
                        <td><?= htmlspecialchars($descarga['nombre_estudiante']) ?></td>
                        <td><?= htmlspecialchars($descarga['grado'] ?? 'N/A') ?>° - <?= htmlspecialchars($descarga['seccion'] ?? 'N/A') ?></td>
                        <td><?= date('d/m/Y', strtotime($descarga['fecha_descarga'])) ?></td>
                        <td class="hora"><?= date('H:i', strtotime($descarga['fecha_descarga'])) ?></td>
                        <td><?= htmlspecialchars($descarga['tipo_archivo']) ?></td>
                        <td>
                            <div class="acciones">
                                <a href="ver_fichaT.php?id=<?= $descarga['id_estudiante'] ?>" 
                                   class="btn-ver-ficha" title="Ver ficha del estudiante">👁️ Ver</a>
                        
                                <button type="button" class="btn-eliminar" 
                                        onclick="eliminarDescarga(<?= $descarga['id'] ?>)" 
                                        title="Eliminar de la vista">🗑️ Eliminar</button>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="vacio">
                            <?php if (!empty($busqueda)): ?>
                                No se encontraron descargas para "<?= htmlspecialchars($busqueda) ?>"
                            <?php else: ?>
                                No has realizado descargas aún.<br>
                                Cuando descargues fichas PDF, aparecerán aquí.
                                <br><br>
                                <small>Usuario: <?= htmlspecialchars($usuario_actual) ?> (<?= htmlspecialchars($usuario_email) ?>)</small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <?php if ($total_paginas > 1): ?>
        <div class="paginacion">
            <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                <a href="?pagina=<?= $i ?><?= !empty($busqueda) ? '&buscar=' . urlencode($busqueda) : '' ?>" 
                   class="<?= $i == $pagina_actual ? 'activa' : '' ?>">
                   <?= $i ?>
                </a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Eliminar visualmente sin tocar base de datos
function eliminarDescarga(id) {
    if (confirm('¿Estás seguro de que quieres eliminar esta descarga de la vista?\n\nNota: Solo se eliminará de la interfaz, no de la base de datos.')) {
        const fila = document.getElementById('descarga-' + id);
        if (fila) {
            fila.style.transition = "opacity 0.4s ease";
            fila.style.opacity = 0;
            setTimeout(() => fila.remove(), 400);

            // Mostrar mensaje temporal
            const mensajeDiv = document.createElement('div');
            mensajeDiv.className = 'mensaje-exito';
            mensajeDiv.textContent = '🗑️ Descarga eliminada de la vista (solo interfaz)';
            const contenedor = document.querySelector('.table-container');
            const infoTutor = document.querySelector('.info-tutor');
            contenedor.insertBefore(mensajeDiv, infoTutor.nextSibling);

            setTimeout(() => mensajeDiv.remove(), 4000);

            // Actualizar contador total
            const contador = document.getElementById('contadorTotal');
            let total = parseInt(contador.textContent);
            if (total > 0) contador.textContent = total - 1;
        }
    }
}
</script>

</body>
</html>
