<?php
// Sesión específica para tutor
session_name('tutor_session');
session_start();

if (!isset($_SESSION["email"]) || $_SESSION["cargo"] !== 'Tutor') {
    header("Location: login.php");
    exit();
}

require 'conexion.php';

$nombre = $_SESSION['nombre'];
$apellido = explode(" ", $_SESSION["nombre"])[1] ?? "";
$email = $_SESSION['email'];
$cargo = $_SESSION['cargo'];
$gradoSeccion = $_SESSION['gradoSeccion'];
$celular = $_SESSION['celular'];
$seccion = isset($_GET['seccion']) ? $_GET['seccion'] : 'inicio';

// Función para verificar si un archivo existe
function file_exists_safe($path, $default='img/default.png'){
    return file_exists($path) ? $path : $default;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= ucfirst($seccion) ?> - Panel Tutor</title>
<link rel="icon" type="image/png" href="logo1.png">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
* {margin:0;padding:0;box-sizing:border-box;}
body {font-family:'Poppins',sans-serif;background:#f8f9fa;color:#333;min-height:100vh;}
.container {display:flex;min-height:100vh;}

/* SIDEBAR CON EFECTO DE OCULTAR */
.sidebar {
    width: 250px;
    background:#0b1d3a;
    color:white;
    display:flex;
    flex-direction:column;
    padding:20px 0;
    transition: all 0.3s ease;
    position: relative;
    min-height: 100vh;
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

/* CONTENIDO PRINCIPAL */
.main-content {
    flex:1;
    padding:25px;
    display:flex;
    flex-direction:column;
    align-items:center;
    background:#fff;
    transition: all 0.3s ease;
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

/* Estilos específicos para la tarjeta del dashboard */
.card-dashboard {
    border-color: #0b1d3a;
}

.card-dashboard::before {
    background: #0b1d3a;
}

.card-dashboard:hover {
    border-color: #0b1d3a;
}

.card-dashboard h3 {
    color: #0b1d3a;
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

/* RESPONSIVE */
@media(max-width:768px){
    .container{
        flex-direction:column;
    }
    .sidebar{
        width:100%;
        height:auto;
        min-height: auto;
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
    }
    .perfil-card{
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
    .perfil-card {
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
    <!-- Sidebar con efecto de ocultar -->
    <div class="sidebar">
        <div class="logo-container">
            <img src="<?= file_exists_safe('logo1.png') ?>" alt="Logo">
            <div class="user-info">
                <div class="user-cargo">Tutor</div>
                <div class="user-nombre"><?= htmlspecialchars(explode(" ", $nombre)[0] . ' ' . $apellido) ?></div>
            </div>
        </div>
        
        <div class="menu">
            <a href="inicio.php?seccion=inicio" class="<?= $seccion=='inicio'?'activo':'' ?>">
                <span>Inicio</span>
            </a>
            <a href="inicio.php?seccion=perfil" class="<?= $seccion=='perfil'?'activo':'' ?>">
                <span>Perfil</span>
            </a>
        </div>
        
        <div class="logout">
            <a href="mensaje_cierre.php?tipo=tutor">
                <span>Cerrar sesión</span>
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <header><h1><?= ucfirst($seccion) ?></h1></header>

        <?php if($seccion=='inicio'): ?>
        <div class="cards">
            <div class="card" onclick="window.location.href='estudiantes_T.php'">
                <img src="<?= file_exists_safe('estudiantespng.png') ?>" alt="Estudiantes">
                <h3>Estudiantes</h3>
                <p>Historial estudiantil</p>
            </div>
            <div class="card" onclick="window.location.href='descarga_T.php'">
                <img src="<?= file_exists_safe('descarga.png') ?>" alt="Descargas">
                <h3>Descargas</h3>
                <p>Historial de descargas</p>
            </div>
            <div class="card" onclick="window.location.href='reporte_tutor.php'">
                <img src="<?= file_exists_safe('reporte.png') ?>" alt="Reportes">
                <h3>Reportes</h3>
                <p>Enviar reporte a psicóloga</p>
            </div>
            <!-- NUEVA TARJETA: DASHBOARD DE ESTADÍSTICAS -->
            <div class="card card-dashboard" onclick="window.location.href='dashboard_tutor.php'">
                <img src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0iIzBiMWQzYSI+PHBhdGggZD0iTTEwIDIwSDRhMiAyIDAgMCAxLTItMlY2YTIgMiAwIDAgMSAyLTJoMTZhMiAyIDAgMCAxIDIgMnY0Ii8+PHBhdGggZD0iTTIgNmgxOC4xOSBNMTMgMTQuODVWMTFhMSAxIDAgMCAxIDEtMUgyMGExIDEgMCAwIDEgMSAxdjMuODVhMi4xNSAyLjE1IDAgMCAxLTIuMTUgMi4xNWgtNS43QTIuMTUgMi4xNSAwIDAgMSAxMyAxNC44NVpNMTMgMjF2LTlNNS41IDEwLjVhMS41IDEuNSAwIDEgMCAwLTMgMS41IDEuNSAwIDAgMCAwIDNaTTkuNSAxMWEyLjUgMi41IDAgMSAwIDAtNSAyLjUgMi41IDAgMCAwIDAgNVpNMTkuNSAxMWEyLjUgMi41IDAgMSAwIDAtNSAyLjUgMi41IDAgMCAwIDAgNVoiLz48L3N2Zz4=" alt="Dashboard">
                <h3>Estadísticas</h3>
                <p>Dashboard de mi salón</p>
            </div>
        </div>
        <?php elseif($seccion=='perfil'): ?>
        <div class="perfil-card">
            <h2>Información del Tutor</h2>
            <p><strong>Nombre:</strong> <span><?= htmlspecialchars($nombre) ?></span></p>
            <p><strong>Cargo:</strong> <span><?= htmlspecialchars($cargo) ?></span></p>
            <p><strong>Correo:</strong> <span><?= htmlspecialchars($email) ?></span></p>
            <p><strong>Celular:</strong> <span><?= htmlspecialchars($celular) ?></span></p>
            <p><strong>Grado y Sección:</strong> <span><?= htmlspecialchars($gradoSeccion) ?></span></p>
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
    
    // Crear icono SVG para dashboard si no existe la imagen
    const dashboardIcon = document.querySelector('.card-dashboard img');
    if (!dashboardIcon.src.includes('.png') && !dashboardIcon.src.includes('.jpg')) {
        // El icono ya está en base64 SVG
        console.log("Icono SVG cargado correctamente");
    }
});
</script>
</body>
</html>