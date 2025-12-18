<?php
// Sesión específica para subdirectora
session_name('Administrador(a)');
session_start();
include("Conexion.php");

// Verificar sesión de subdirectora
if (!isset($_SESSION["email"]) || $_SESSION["cargo"] !== 'Administrador(a)') {
    header("Location: login.php");
    exit();
}

// Obtener datos de la subdirectora actual
$usuario_actual = $_SESSION['nombre'];
$usuario_email = $_SESSION['email'];
$cargo_actual = $_SESSION['cargo'];

// Procesar eliminación si se solicita
if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
    $id_eliminar = $_GET['eliminar'];
    
    // Eliminar el registro de descargas
    $sql_eliminar = "DELETE FROM descargas_fichas WHERE id = ?";
    $stmt_eliminar = $conexion->prepare($sql_eliminar);
    
    if ($stmt_eliminar) {
        $stmt_eliminar->bind_param("i", $id_eliminar);
        if ($stmt_eliminar->execute()) {
            header("Location: descarga_S.php?eliminacion=ok");
            exit();
        } else {
            header("Location: descarga_S.php?eliminacion=error&msg=" . urlencode($conexion->error));
            exit();
        }
    }
}

// Mostrar mensajes de eliminación
$mensaje = "";
if (isset($_GET['eliminacion'])) {
    if ($_GET['eliminacion'] == 'ok') {
        $mensaje = "✅ Registro de descarga eliminado correctamente.";
    } elseif ($_GET['eliminacion'] == 'error') {
        $mensaje = "❌ Error al eliminar: " . ($_GET['msg'] ?? '');
    }
}

// Obtener lista de usuarios únicos que han realizado descargas directamente desde descargas_fichas
$sql_usuarios = "SELECT DISTINCT usuario_descarga, email_usuario FROM descargas_fichas WHERE usuario_descarga IS NOT NULL AND email_usuario IS NOT NULL ORDER BY usuario_descarga";
$result_usuarios = $conexion->query($sql_usuarios);
$usuarios = [];

// Agregar automáticamente a la subdirectora actual a la lista de usuarios
$usuarios[] = [
    'usuario_descarga' => $usuario_actual,
    'email_usuario' => $usuario_email
];

if ($result_usuarios && $result_usuarios->num_rows > 0) {
    while($usuario = $result_usuarios->fetch_assoc()) {
        // Evitar duplicados
        $existe = false;
        foreach($usuarios as $usr) {
            if ($usr['email_usuario'] === $usuario['email_usuario']) {
                $existe = true;
                break;
            }
        }
        if (!$existe) {
            $usuarios[] = $usuario;
        }
    }
}

// Ordenar usuarios alfabéticamente
usort($usuarios, function($a, $b) {
    return strcmp($a['usuario_descarga'], $b['usuario_descarga']);
});

// Configuración de paginación
$por_pagina = 20;
$pagina_actual = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$offset = ($pagina_actual - 1) * $por_pagina;

// CONSULTA BASE PARA SUBDIRECTORA - TODAS LAS DESCARGAS
$sql_base = "SELECT df.*, fe.grado, fe.seccion 
             FROM descargas_fichas df 
             LEFT JOIN ficha_estudiante2 fe ON df.id_estudiante = fe.id 
             WHERE 1=1";

$params = [];
$types = "";

// Filtros
$filtro_usuario = isset($_GET['usuario']) ? $_GET['usuario'] : '';
$filtro_tipo = isset($_GET['tipo']) ? $_GET['tipo'] : '';
$busqueda = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';

// Aplicar filtro por tipo de usuario
if (!empty($filtro_tipo)) {
    if ($filtro_tipo === 'tutor') {
        $sql_base .= " AND (df.email_usuario LIKE '%tutor%' OR df.usuario_descarga LIKE '%tutor%')";
    } elseif ($filtro_tipo === 'psicologa') {
        $sql_base .= " AND (df.email_usuario LIKE '%psic%' OR df.usuario_descarga LIKE '%psic%' OR df.email_usuario LIKE '%psi%' OR df.usuario_descarga LIKE '%psi%')";
    } elseif ($filtro_tipo === 'subdirectora') {
        $sql_base .= " AND df.email_usuario = ?";
        $params[] = $usuario_email;
        $types .= "s";
    }
}

// Aplicar filtro por usuario específico
if (!empty($filtro_usuario)) {
    $sql_base .= " AND df.email_usuario = ?";
    $params[] = $filtro_usuario;
    $types .= "s";
}

// Aplicar búsqueda
if (!empty($busqueda)) {
    $sql_base .= " AND (df.nombre_estudiante LIKE ? OR fe.grado LIKE ? OR fe.seccion LIKE ? OR df.usuario_descarga LIKE ?)";
    $params = array_merge($params, ["%$busqueda%", "%$busqueda%", "%$busqueda%", "%$busqueda%"]);
    $types .= "ssss";
}

// Consulta para total de registros
$sql_count = "SELECT COUNT(*) as total " . substr($sql_base, strpos($sql_base, "FROM"));
$stmt_count = $conexion->prepare($sql_count);
if ($stmt_count && !empty($params)) {
    $stmt_count->bind_param($types, ...$params);
    $stmt_count->execute();
    $result_count = $stmt_count->get_result();
    $total_descargas = $result_count->fetch_assoc()['total'];
} elseif ($stmt_count) {
    $stmt_count->execute();
    $result_count = $stmt_count->get_result();
    $total_descargas = $result_count->fetch_assoc()['total'];
} else {
    $total_descargas = 0;
}
$total_paginas = ceil($total_descargas / $por_pagina);

// Consulta principal con paginación
$sql_principal = $sql_base . " ORDER BY df.fecha_descarga DESC LIMIT ? OFFSET ?";
$params_paginacion = array_merge($params, [$por_pagina, $offset]);
$types_paginacion = $types . "ii";

$stmt_principal = $conexion->prepare($sql_principal);
if ($stmt_principal) {
    if (!empty($params_paginacion)) {
        $stmt_principal->bind_param($types_paginacion, ...$params_paginacion);
    }
    $stmt_principal->execute();
    $result_descargas = $stmt_principal->get_result();
} else {
    $result_descargas = false;
}

// Obtener estadísticas generales
$sql_total = "SELECT COUNT(*) as total FROM descargas_fichas";
$result_total = $conexion->query($sql_total);
$descargas_totales = $result_total ? $result_total->fetch_assoc()['total'] : 0;

$sql_hoy = "SELECT COUNT(*) as total FROM descargas_fichas WHERE DATE(fecha_descarga) = CURDATE()";
$result_hoy = $conexion->query($sql_hoy);
$descargas_hoy = $result_hoy ? $result_hoy->fetch_assoc()['total'] : 0;

$sql_semana = "SELECT COUNT(*) as total FROM descargas_fichas WHERE YEARWEEK(fecha_descarga) = YEARWEEK(NOW())";
$result_semana = $conexion->query($sql_semana);
$descargas_semana = $result_semana ? $result_semana->fetch_assoc()['total'] : 0;

// Obtener estadísticas por tipo de usuario
$sql_tutores = "SELECT COUNT(*) as total FROM descargas_fichas WHERE email_usuario LIKE '%tutor%' OR usuario_descarga LIKE '%tutor%'";
$result_tutores = $conexion->query($sql_tutores);
$descargas_tutores = $result_tutores ? $result_tutores->fetch_assoc()['total'] : 0;

$sql_psicologas = "SELECT COUNT(*) as total FROM descargas_fichas WHERE email_usuario LIKE '%psic%' OR usuario_descarga LIKE '%psic%' OR email_usuario LIKE '%psi%' OR usuario_descarga LIKE '%psi%'";
$result_psicologas = $conexion->query($sql_psicologas);
$descargas_psicologas = $result_psicologas ? $result_psicologas->fetch_assoc()['total'] : 0;

$sql_subdirectoras = "SELECT COUNT(*) as total FROM descargas_fichas WHERE email_usuario = ?";
$stmt_subdirectoras = $conexion->prepare($sql_subdirectoras);
$descargas_subdirectoras = 0;
if ($stmt_subdirectoras) {
    $stmt_subdirectoras->bind_param("s", $usuario_email);
    $stmt_subdirectoras->execute();
    $result_subdirectoras = $stmt_subdirectoras->get_result();
    $descargas_subdirectoras = $result_subdirectoras->fetch_assoc()['total'];
}

// Obtener número de usuarios únicos
$usuarios_activos = count($usuarios);
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Registros de Descargas - <?= htmlspecialchars($cargo_actual) ?></title>
<link rel="icon" type="image/png" href="logo1.png">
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

.top-section {
    display: flex;
    align-items: center;
    width: 100%;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
    gap: 12px;
    padding: 0 10px;
    background: #fff;
}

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

.content {
    flex: 1;
    padding: 40px 80px;
    display: flex;
    justify-content: center;
}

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

th:nth-child(1), td:nth-child(1) { width: 20%; }
th:nth-child(2), td:nth-child(2) { width: 12%; }
th:nth-child(3), td:nth-child(3) { width: 15%; }
th:nth-child(4), td:nth-child(4) { width: 10%; }
th:nth-child(5), td:nth-child(5) { width: 10%; }
th:nth-child(6), td:nth-child(6) { width: 15%; }
th:nth-child(7), td:nth-child(7) { width: 18%; }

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

.btn-ver-ficha {
    background: #007bff;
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
    transition: all 0.3s ease;
}

.btn-ver-ficha:hover {
    background: #0056b3;
    transform: translateY(-1px);
}

.btn-eliminar {
    background: #dc3545;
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
    transition: all 0.3s ease;
}

.btn-eliminar:hover {
    background: #c82333;
    transform: translateY(-1px);
}

.vacio {
    text-align: center;
    color: #666;
    padding: 40px;
    font-style: italic;
    background: #f8f9fa;
    border-radius: 8px;
    margin: 20px 0;
}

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

.hora {
    color: #666;
    font-size: 0.9em;
}

.acciones {
    display: flex;
    gap: 5px;
    flex-wrap: wrap;
}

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

.mensaje-exito {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
    padding: 12px 15px;
    border-radius: 6px;
    margin-bottom: 20px;
    text-align: center;
    font-weight: 500;
    animation: fadeOut 4s forwards;
}

.paginacion {
    margin-top: 20px;
    text-align: center;
    display: flex;
    justify-content: center;
    gap: 5px;
    flex-wrap: wrap;
}

.paginacion a {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    text-decoration: none;
    color: #333;
    font-weight: normal;
    transition: all 0.3s ease;
}

.paginacion a:hover {
    background: #f8f9fa;
    border-color: #a30000;
}

.paginacion .activa {
    background: #a30000;
    color: white;
    border-color: #a30000;
    font-weight: bold;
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

.filtros-container {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
    margin-bottom: 25px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 10px;
    border: 1px solid #e9ecef;
}

.filtro-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.filtro-group label {
    font-weight: 600;
    color: #0b1d3a;
    font-size: 0.9em;
}

.filtro-select {
    padding: 10px 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-family: inherit;
    font-size: 0.9em;
    background: white;
    cursor: pointer;
    transition: all 0.3s ease;
}

.filtro-select:hover {
    border-color: #a30000;
}

.filtro-select:focus {
    outline: none;
    border-color: #a30000;
    box-shadow: 0 0 0 3px rgba(163, 0, 0, 0.1);
}

.badge-usuario {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 12px;
    font-size: 0.75em;
    font-weight: 600;
    margin-left: 5px;
}

.badge-tutor {
    background: #007bff;
    color: white;
}

.badge-psicologa {
    background: #6f42c1;
    color: white;
}

.badge-subdirectora {
    background: #28a745;
    color: white;
}

.badge-otro {
    background: #6c757d;
    color: white;
}

.btn-limpiar {
    background: #6c757d;
    color: white;
    padding: 10px 20px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 500;
    font-size: 0.9em;
    transition: all 0.3s ease;
    align-self: end;
    text-decoration: none;
    display: inline-block;
    text-align: center;
}

.btn-limpiar:hover {
    background: #5a6268;
    transform: translateY(-1px);
}

.filtro-info {
    background: #e3f2fd;
    padding: 10px 15px;
    border-radius: 6px;
    margin-bottom: 15px;
    border-left: 4px solid #2196f3;
}

.filtro-info p {
    margin: 0;
    color: #0b1d3a;
    font-weight: 500;
}

@keyframes fadeOut {
    0%, 80% { opacity: 1; }
    100% { opacity: 0; display: none; }
}

@media (max-width: 768px) {
    .filtros-container {
        grid-template-columns: 1fr;
    }
    
    .content {
        padding: 20px;
    }
    
    header .search-bar {
        width: 300px;
    }
}
</style>
</head>

<body>

<div class="top-section">
    <div class="topbar">
        <img src="cerrar_ventana-.png" class="x-btn" onclick="window.location.href='inicio_subdirectora.php'">
        <img src="logo1.png" class="logo">
    </div>

    <header>
        <h1>Registros de Descargas - <?= htmlspecialchars($cargo_actual) ?></h1>
        <div class="search-bar">
            <form method="GET" action="">
                <input type="text" name="buscar" placeholder="Buscar estudiante, grado, sección..." 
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

        <div class="estadisticas">
            <div class="estadistica-card">
                <h3><?= $descargas_totales ?></h3>
                <p>Total de Registros</p>
            </div>
            <div class="estadistica-card">
                <h3><?= $descargas_tutores ?></h3>
                <p>Registros de Tutores</p>
            </div>
            <div class="estadistica-card">
                <h3><?= $descargas_psicologas ?></h3>
                <p>Registros de Psicólogas</p>
            </div>
            <div class="estadistica-card">
                <h3><?= $descargas_subdirectoras ?></h3>
                <p>Mis Registros</p>
            </div>
        </div>

        <!-- Filtros profesionales mejorados -->
        <form method="GET" action="">
            <div class="filtros-container">
                <div class="filtro-group">
                    <label for="tipo"> Filtrar por Tipo de Usuario</label>
                    <select name="tipo" id="tipo" class="filtro-select" onchange="this.form.submit()">
                        <option value="">Todos los tipos</option>
                        <option value="tutor" <?= $filtro_tipo === 'tutor' ? 'selected' : '' ?>>Solo Tutores</option>
                        <option value="psicologa" <?= $filtro_tipo === 'psicologa' ? 'selected' : '' ?>>Solo Psicólogas</option>
                        <option value="subdirectora" <?= $filtro_tipo === 'subdirectora' ? 'selected' : '' ?>>Solo Mis Registros</option>
                    </select>
                </div>

                <div class="filtro-group">
                    <label for="usuario">Filtrar por Usuario Específico</label>
                    <select name="usuario" id="usuario" class="filtro-select" onchange="this.form.submit()">
                        <option value="">Todos los usuarios</option>
                        <?php foreach($usuarios as $usuario): ?>
                            <option value="<?= $usuario['email_usuario'] ?>" <?= $filtro_usuario === $usuario['email_usuario'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($usuario['usuario_descarga']) ?> 
                                <?php if ($usuario['email_usuario'] === $usuario_email): ?>
                                    (Yo)
                                <?php else: ?>
                                    (<?= htmlspecialchars($usuario['email_usuario']) ?>)
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filtro-group">
                    <label>&nbsp;</label>
                    <a href="descarga_S.php" class="btn-limpiar"> Limpiar </a>
                </div>
            </div>

            <!-- Campos ocultos para mantener filtros -->
            <?php if (!empty($busqueda)): ?>
                <input type="hidden" name="buscar" value="<?= htmlspecialchars($busqueda) ?>">
            <?php endif; ?>
            <?php if (!empty($filtro_tipo) && empty($filtro_usuario)): ?>
                <input type="hidden" name="tipo" value="<?= $filtro_tipo ?>">
            <?php endif; ?>
            <?php if (!empty($filtro_usuario) && empty($filtro_tipo)): ?>
                <input type="hidden" name="usuario" value="<?= $filtro_usuario ?>">
            <?php endif; ?>
        </form>

        <?php if (!empty($filtro_usuario) || !empty($filtro_tipo) || !empty($busqueda)): ?>
        <div class="filtro-info">
            <p>
                 Filtros aplicados: 
                <?php if (!empty($filtro_tipo)): ?>
                    <strong>
                        <?php 
                        if ($filtro_tipo === 'subdirectora') {
                            echo 'Subdirectora';
                        } else {
                            echo ucfirst($filtro_tipo) . 's';
                        }
                        ?>
                    </strong>
                <?php endif; ?>
                <?php if (!empty($filtro_usuario)): ?>
                    <?php 
                    $nombre_usuario_filtro = '';
                    foreach($usuarios as $usuario) {
                        if ($usuario['email_usuario'] === $filtro_usuario) {
                            $nombre_usuario_filtro = $usuario['usuario_descarga'];
                            break;
                        }
                    }
                    ?>
                    | Usuario: <strong><?= htmlspecialchars($nombre_usuario_filtro) ?></strong>
                <?php endif; ?>
                <?php if (!empty($busqueda)): ?>
                    | Búsqueda: "<strong><?= htmlspecialchars($busqueda) ?></strong>"
                <?php endif; ?>
            </p>
            <p style="margin-top: 5px; font-size: 0.9em;">
                <a href="descarga_S.php" style="color: #a30000; text-decoration: none;">↶ Ver todos los registros sin filtros</a>
            </p>
        </div>
        <?php endif; ?>

        <div class="table-header">
            <h2>Historial General de Registros de Descargas</h2>
            <span style="color: #666; font-size: 0.9em;">
                Mostrando <?= $total_descargas ?> registro(s)
            </span>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Nombre del Estudiante</th>
                    <th>Grado y Sección</th>
                    <th>Usuario</th>
                    <th>Email</th>
                    <th>Fecha</th>
                    <th>Hora</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result_descargas && $result_descargas->num_rows > 0): ?>
                    <?php while($descarga = $result_descargas->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($descarga['nombre_estudiante']) ?></td>
                        <td><?= htmlspecialchars($descarga['grado'] ?? 'N/A') ?>° - <?= htmlspecialchars($descarga['seccion'] ?? 'N/A') ?></td>
                        <td>
                            <?= htmlspecialchars($descarga['usuario_descarga']) ?>
                            <?php 
                            $email = $descarga['email_usuario'] ?? '';
                            $nombre_usuario = $descarga['usuario_descarga'] ?? '';
                            
                            if ($email === $usuario_email): ?>
                                <span class="badge-usuario badge-subdirectora">Yo</span>
                            <?php elseif (stripos($email, 'tutor') !== false || stripos($nombre_usuario, 'tutor') !== false): ?>
                                <span class="badge-usuario badge-tutor">Tutor</span>
                            <?php elseif (stripos($email, 'psic') !== false || stripos($nombre_usuario, 'psic') !== false || stripos($email, 'psi') !== false || stripos($nombre_usuario, 'psi') !== false): ?>
                                <span class="badge-usuario badge-psicologa">Psicóloga</span>
                            <?php else: ?>
                                <span class="badge-usuario badge-otro">Usuario</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($descarga['email_usuario'] ?? 'N/A') ?></td>
                        <td><?= date('d/m/Y', strtotime($descarga['fecha_descarga'])) ?></td>
                        <td class="hora"><?= date('H:i', strtotime($descarga['fecha_descarga'])) ?></td>
                        <td>
                            <div class="acciones">
                                <a href="ver_ficha.php?id=<?= $descarga['id_estudiante'] ?>" 
                                   class="btn-ver-ficha" title="Ver ficha del estudiante">
                                    Ver
                                </a>
                                <a href="descarga_S.php?eliminar=<?= $descarga['id'] ?><?= !empty($busqueda) ? '&buscar=' . urlencode($busqueda) : '' ?><?= !empty($filtro_usuario) ? '&usuario=' . urlencode($filtro_usuario) : '' ?><?= !empty($filtro_tipo) ? '&tipo=' . $filtro_tipo : '' ?><?= !empty($_GET['pagina']) ? '&pagina=' . $_GET['pagina'] : '' ?>" 
                                   class="btn-eliminar" title="Eliminar registro de descarga">
                                    Eliminar
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="vacio">
                            <?php if (!empty($filtro_usuario) || !empty($filtro_tipo) || !empty($busqueda)): ?>
                                No se encontraron registros para los filtros aplicados.
                            <?php else: ?>
                                No hay registros de descargas en el sistema aún.
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <?php if ($total_paginas > 1): ?>
        <div class="paginacion">
            <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                <a href="?pagina=<?= $i ?><?= !empty($busqueda) ? '&buscar=' . urlencode($busqueda) : '' ?><?= !empty($filtro_usuario) ? '&usuario=' . urlencode($filtro_usuario) : '' ?><?= !empty($filtro_tipo) ? '&tipo=' . $filtro_tipo : '' ?>" 
                   class="<?= $i == $pagina_actual ? 'activa' : '' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Auto-ocultar mensaje después de 4 segundos
setTimeout(function() {
    const mensaje = document.querySelector('.mensaje-exito');
    if (mensaje) {
        mensaje.style.display = 'none';
    }
}, 4000);

// Mejorar la experiencia de filtrado
document.addEventListener('DOMContentLoaded', function() {
    const selectTipo = document.getElementById('tipo');
    const selectUsuario = document.getElementById('usuario');
    
    // Cuando se selecciona un tipo específico, limpiar el usuario específico
    selectTipo.addEventListener('change', function() {
        if (this.value !== '') {
            selectUsuario.value = '';
        }
    });
    
    // Cuando se selecciona un usuario específico, limpiar el tipo
    selectUsuario.addEventListener('change', function() {
        if (this.value !== '') {
            selectTipo.value = '';
        }
    });
});
</script>

</body>
</html>