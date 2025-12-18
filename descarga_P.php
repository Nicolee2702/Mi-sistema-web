<?php
// Sesión específica para psicóloga
session_name('psicologa_session');
session_start();
include("Conexion.php");

// Verificar sesión de psicóloga
if (!isset($_SESSION["email"]) || $_SESSION["cargo"] !== 'Psicóloga') {
    header("Location: login.php");
    exit();
}

// Datos de la psicóloga
$usuario_actual = $_SESSION['nombre'];
$usuario_email = $_SESSION['email'];
$cargo_actual = $_SESSION['cargo'];

// Mensajes
$mensaje = "";
if (isset($_GET['descarga'])) {
    if ($_GET['descarga'] == 'ok') {
        $mensaje = "✅ PDF descargado correctamente.";
    } elseif ($_GET['descarga'] == 'error') {
        $mensaje = "❌ Error en la descarga: " . ($_GET['msg'] ?? '');
    }
}

// Paginación
$por_pagina = 20;
$pagina_actual = isset($_GET['pagina']) ? max(1,intval($_GET['pagina'])) : 1;
$offset = ($pagina_actual - 1) * $por_pagina;

// Consulta base CON BÚSQUEDA CORREGIDA
$sql_base = "SELECT * FROM descargas_fichas WHERE email_usuario = ?";
$params = [$usuario_email];
$types = "s";

// Búsqueda - FORMA CORREGIDA
$busqueda = "";
if (isset($_GET['buscar']) && !empty(trim($_GET['buscar']))) {
    $busqueda = trim($_GET['buscar']);
    $sql_base .= " AND nombre_estudiante LIKE ?";
    $params[] = "%" . $busqueda . "%";
    $types .= "s";
}

// Total de registros - CON LA MISMA LÓGICA DE BÚSQUEDA
$sql_count = "SELECT COUNT(*) as total FROM descargas_fichas WHERE email_usuario = ?";
$params_count = [$usuario_email];
$types_count = "s";

if (!empty($busqueda)) {
    $sql_count .= " AND nombre_estudiante LIKE ?";
    $params_count[] = "%" . $busqueda . "%";
    $types_count .= "s";
}

$stmt_count = $conexion->prepare($sql_count);
if ($stmt_count) {
    $stmt_count->bind_param($types_count, ...$params_count);
    $stmt_count->execute();
    $result_count = $stmt_count->get_result();
    $total_descargas = $result_count->fetch_assoc()['total'];
    $total_paginas = ceil($total_descargas / $por_pagina);
} else {
    $total_descargas = 0;
    $total_paginas = 0;
}

// Consulta principal con paginación - USANDO LOS PARÁMETROS CORRECTOS
$sql_principal = $sql_base . " ORDER BY fecha_descarga DESC LIMIT ? OFFSET ?";

// Agregar parámetros de paginación a los parámetros existentes
$params[] = $por_pagina;
$params[] = $offset;
$types .= "ii";

$stmt_principal = $conexion->prepare($sql_principal);
if ($stmt_principal) {
    $stmt_principal->bind_param($types, ...$params);
    $stmt_principal->execute();
    $result_descargas = $stmt_principal->get_result();
} else {
    $result_descargas = false;
}

// Estadísticas (sin búsqueda)
$sql_hoy = "SELECT COUNT(*) as total FROM descargas_fichas 
            WHERE email_usuario = ? AND DATE(fecha_descarga) = CURDATE()";
$stmt_hoy = $conexion->prepare($sql_hoy);
if ($stmt_hoy) {
    $stmt_hoy->bind_param("s", $usuario_email);
    $stmt_hoy->execute();
    $descargas_hoy = $stmt_hoy->get_result()->fetch_assoc()['total'];
} else { $descargas_hoy = 0; }

$sql_semana = "SELECT COUNT(*) as total FROM descargas_fichas 
               WHERE email_usuario = ? AND YEARWEEK(fecha_descarga) = YEARWEEK(NOW())";
$stmt_semana = $conexion->prepare($sql_semana);
if ($stmt_semana) {
    $stmt_semana->bind_param("s", $usuario_email);
    $stmt_semana->execute();
    $descargas_semana = $stmt_semana->get_result()->fetch_assoc()['total'];
} else { $descargas_semana = 0; }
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
/* --- Estilos resumidos para claridad --- */
body{font-family:'Poppins',sans-serif; background:#f8f9fa; margin:0; padding:0;}
.top-section{display:flex; align-items:center; padding:10px; gap:10px;}
.topbar{width:200px; height:85px; background:#0b1d3a; display:flex; justify-content:center; align-items:center; border-radius:8px; position:relative;}
.topbar img.logo{width:75px;}
.x-btn{position:absolute; top:10px; left:10px; cursor:pointer;}
header{background:#a30000; color:#fff; flex:1; display:flex; align-items:center; justify-content:space-between; padding:0 25px; height:75px; border-radius:8px;}
header h1{font-size:1.3em;}
/* BÚSQUEDA PROFESIONAL - COMPACTA Y ELEGANTE */
header .search-bar{display:flex; align-items:center; background:#fff; padding:0; border-radius:30px; width:320px; height:40px; box-shadow:0 2px 10px rgba(0,0,0,0.1); border:1px solid #ddd; overflow:hidden;}
header .search-bar input{flex:1; border:none; outline:none; padding:0 15px; font-size:0.9em; color:#333;}
header .search-bar button{background:#333; color:#fff; border:none; cursor:pointer; width:45px; height:100%; display:flex; align-items:center; justify-content:center; transition:all 0.3s ease;}
header .search-bar button:hover{background:#000;}
header .search-bar button:active{transform:scale(0.95);}
/* Icono de búsqueda más profesional */
header .search-bar button::before{content:"🔍"; font-size:0.9em;}
.content{padding:40px 80px; display:flex; justify-content:center;}
.table-container{background:#fff; padding:25px; border-radius:12px; width:95%; max-width:1400px; box-shadow:0 8px 25px rgba(0,0,0,0.08);}
table{width:100%; border-collapse:collapse;}
th, td{padding:12px 15px; text-align:left; border-bottom:1px solid #ddd;}
th{background:#a30000; color:#fff;}
.estadisticas{display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:20px; margin-bottom:30px;}
.estadistica-card{background:#fff; padding:20px; border-radius:8px; box-shadow:0 4px 12px rgba(0,0,0,0.1); text-align:center; border-left:4px solid #a30000;}
.estadistica-card h3{color:#0b1d3a; font-size:2em;}
.estadistica-card p{color:#666;}
.btn-ver-ficha, .btn-eliminar{padding:8px 12px; border-radius:5px; text-decoration:none; color:#fff; font-size:0.85em; font-weight:500; cursor:pointer; display:inline-block; margin:2px; transition:all 0.3s ease;}
.btn-ver-ficha{background:#007bff;}
.btn-ver-ficha:hover{background:#0056b3; transform:translateY(-1px);}
.btn-eliminar{background:#dc3545;}
.btn-eliminar:hover{background:#c82333; transform:translateY(-1px);}
.vacio{text-align:center;color:#666;padding:40px;font-style:italic;background:#f8f9fa;border-radius:8px;margin:20px 0;}
.paginacion{margin-top:20px;text-align:center;display:flex;gap:5px;flex-wrap:wrap;}
.paginacion a{padding:8px 12px;border:1px solid #ddd;border-radius:4px;text-decoration:none;color:#333;}
.paginacion .activa{background:#a30000;color:#fff;border-color:#a30000;font-weight:bold;}
.mensaje-exito{background:#d4edda;color:#155724;border:1px solid #c3e6cb;padding:12px 15px;border-radius:6px;margin-bottom:20px;text-align:center;animation:fadeOut 4s forwards;}
.mensaje-error{background:#f8d7da;color:#721c24;border:1px solid #f5c6cb;padding:12px 15px;border-radius:6px;margin-bottom:20px;text-align:center;}
.mensaje-eliminado{background:#fff3cd;color:#856404;border:1px solid #ffeaa7;padding:12px 15px;border-radius:6px;margin-bottom:20px;text-align:center;animation:fadeOut 3s forwards;}
.acciones{display:flex;gap:5px;flex-wrap:wrap;}
.fila-eliminada{opacity:0.4;background-color:#f8f9fa;transition:all 0.4s ease;}
.fila-eliminada td{text-decoration:line-through;color:#999;}
@keyframes fadeOut{0%,70%{opacity:1;}100%{opacity:0;display:none;}}
</style>
</head>
<body>

<div class="top-section">
    <div class="topbar">
        <img src="cerrar_ventana-.png" class="x-btn" onclick="window.location.href='inicio_psicologa.php'">
        <img src="logo1.png" class="logo">
    </div>
    <header>
        <h1>Mis Descargas - <?= htmlspecialchars($cargo_actual) ?></h1>
        <div class="search-bar">
            <form method="GET" style="display:flex; width:100%; height:100%;">
                <input type="text" name="buscar" placeholder="Buscar estudiante..." value="<?= htmlspecialchars($busqueda) ?>" style="width:100%;">
                <button type="submit" title="Buscar"></button>
            </form>
        </div>
    </header>
</div>

<div class="content">
    <div class="table-container">
        <?php if($mensaje): ?>
            <div class="<?= strpos($mensaje,'✅')!==false?'mensaje-exito':'mensaje-error' ?>"><?= $mensaje ?></div>
        <?php endif; ?>

       
        <div class="estadisticas">
            <div class="estadistica-card">
                <h3 id="contadorTotal"><?= $total_descargas ?></h3>
                <p>Mis Descargas Totales</p>
            </div>
            <div class="estadistica-card"><h3><?= $descargas_hoy ?></h3><p>Descargas Hoy</p></div>
            <div class="estadistica-card"><h3><?= $descargas_semana ?></h3><p>Esta Semana</p></div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Nombre del Estudiante</th>
                    <th>Fecha</th>
                    <th>Hora</th>
                    <th>Tipo Archivo</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody id="tbodyDescargas">
                <?php if($result_descargas && $result_descargas->num_rows>0): ?>
                    <?php while($d=$result_descargas->fetch_assoc()): ?>
                        <tr id="fila-<?= $d['id'] ?>">
                            <td><?= htmlspecialchars($d['nombre_estudiante']) ?></td>
                            <td><?= date('d/m/Y', strtotime($d['fecha_descarga'])) ?></td>
                            <td><?= date('H:i', strtotime($d['fecha_descarga'])) ?></td>
                            <td><?= htmlspecialchars($d['tipo_archivo']) ?></td>
                            <td>
                                <div class="acciones">
                                    <a href="ver_ficha.php?id=<?= $d['id_estudiante'] ?>" class="btn-ver-ficha" title="Ver ficha del estudiante">👁️ Ver</a>
                                    <button type="button" class="btn-eliminar" 
                                            onclick="eliminarDescarga(<?= $d['id'] ?>)" 
                                            title="Eliminar de la vista (solo interfaz)">🗑️ Eliminar</button>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="vacio">No se encontraron descargas registradas.<?= !empty($busqueda) ? ' (Búsqueda: "' . htmlspecialchars($busqueda) . '")' : '' ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <?php if($total_paginas>1): ?>
            <div class="paginacion">
                <?php for($i=1;$i<=$total_paginas;$i++): ?>
                    <a href="?pagina=<?= $i ?><?= $busqueda?'&buscar='.urlencode($busqueda):'' ?>" class="<?= $i==$pagina_actual?'activa':'' ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Función para eliminar descarga solo de la interfaz (sin confirmación)
function eliminarDescarga(id) {
    const fila = document.getElementById('fila-' + id);
    if (fila) {
        // Aplicar estilo de eliminado
        fila.classList.add('fila-eliminada');
        
        // Mostrar mensaje temporal
        const mensaje = document.createElement('div');
        mensaje.className = 'mensaje-eliminado';
        mensaje.textContent = 'Descarga eliminada de la vista';
        mensaje.id = 'mensajeEliminado';
        document.querySelector('.table-container').insertBefore(mensaje, document.querySelector('.estadisticas'));
        
        // Ocultar mensaje después de 3 segundos
        setTimeout(() => {
            mensaje.style.display = 'none';
        }, 3000);
        
        // Actualizar contador total (solo visual)
        const contador = document.getElementById('contadorTotal');
        let totalActual = parseInt(contador.textContent);
        if (totalActual > 0) {
            contador.textContent = totalActual - 1;
        }
        
        // Eliminar completamente la fila después de la animación
        setTimeout(() => {
            fila.style.display = 'none';
        }, 400);
    }
}

// Auto-ocultar mensajes después de 4 segundos
setTimeout(function() {
    const mensajes = document.querySelectorAll('.mensaje-exito, .mensaje-eliminado');
    mensajes.forEach(mensaje => {
        if (mensaje.style.display !== 'none') {
            mensaje.style.display = 'none';
        }
    });
}, 4000);
</script>
</body>
</html>