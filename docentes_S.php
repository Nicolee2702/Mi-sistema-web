<?php
session_start();
if (!isset($_SESSION["email"])) {
    header("Location: login.php");
    exit();
}

require 'conexion.php';

$nombre = explode(" ", $_SESSION["nombre"])[0];
$email = $_SESSION["email"];
$cargo = $_SESSION["cargo"];
$gradoSeccion = $_SESSION["gradoSeccion"];
$celular = $_SESSION["celular"];
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Docentes</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
* {margin:0; padding:0; box-sizing:border-box;}
body {font-family:'Poppins',sans-serif; background:#f8f9fa; display:flex; flex-direction:column; min-height:100vh;}
.top-section {display:flex; align-items:center; width:100%; box-shadow:0 3px 10px rgba(0,0,0,0.1); gap:12px; padding:0 10px;}
.topbar {width:200px; height:85px; background-color:#0b1d3a; display:flex; align-items:center; justify-content:center; position:relative; border-radius:8px;}
.topbar img.logo {width:75px; height:auto;}
.x-btn {position:absolute; top:10px; left:10px; width:25px; height:25px; cursor:pointer; transition:transform 0.2s ease;}
.x-btn:hover { transform:scale(1.15); }
header {background-color:#a30000; color:white; height:75px; display:flex; align-items:center; justify-content:space-between; padding:0 60px; flex:1; margin:0 10px; border-radius:8px;}
header h1 {font-size:1.3em; font-weight:600;}
.search-bar {display:flex; align-items:center; background:white; border-radius:8px; padding:6px 12px; gap:10px;}
.search-bar input {border:none; outline:none; font-size:0.95em; width:300px; color:#333;}
.search-bar .icon {width:20px; height:20px; filter:invert(0); cursor:pointer;}
.content {flex:1; padding:40px; background:#fff; margin:20px auto; width:95%; border-radius:12px; box-shadow:0 4px 10px rgba(0,0,0,0.05);}
.docente-card {background:#f9f9f9; border-radius:10px; padding:20px; margin-bottom:15px; border:1px solid #e0e0e0; transition:all 0.3s;}
.docente-card:hover {box-shadow:0 6px 15px rgba(0,0,0,0.1);}
.docente-card p {margin:5px 0;}
</style>
</head>
<body>

<div class="top-section">
    <div class="topbar">
        <img src="cerrar_ventana-.png" class="x-btn" onclick="window.location.href='inicio_subdirectora.php'">
        <img src="logo1.png" class="logo">
    </div>

    <header>
        <h1>Docentes</h1>
        <div class="search-bar">
            <input type="text" id="buscarDocente" placeholder="Buscar docente...">
            <img src="busqueda.png" class="icon">
        </div>
    </header>
</div>

<div class="content" id="docentes-container">
<?php
// Traer docentes y psicólogas aceptados
$result = $conexion->query("SELECT nombre, cargo, gradoSeccion, email, celular FROM datos WHERE estado='aceptado' AND (cargo='Tutor' OR cargo='Psicóloga')");

if ($result->num_rows > 0) {
    while ($docente = $result->fetch_assoc()) {
        echo '<div class="docente-card">';
        echo '<p><strong>Nombre:</strong> '.htmlspecialchars($docente['nombre']).'</p>';
        echo '<p><strong>Cargo:</strong> '.htmlspecialchars($docente['cargo']).'</p>';
        echo '<p><strong>Grado/Sección:</strong> '.htmlspecialchars($docente['gradoSeccion']).'</p>';
        echo '<p><strong>Email:</strong> '.htmlspecialchars($docente['email']).'</p>';
        echo '<p><strong>Celular:</strong> '.htmlspecialchars($docente['celular']).'</p>';
        echo '</div>';
    }
} else {
    echo '<p style="text-align:center; color:#888;">No hay docentes registrados aún.</p>';
}
?>
</div>

<script>
// Filtro rápido de búsqueda
const input = document.getElementById('buscarDocente');
input.addEventListener('keyup', () => {
    const filtro = input.value.toLowerCase();
    document.querySelectorAll('.docente-card').forEach(card => {
        const nombre = card.querySelector('p').textContent.toLowerCase();
        card.style.display = nombre.includes(filtro) ? 'block' : 'none';
    });
});
</script>

</body>
</html>
