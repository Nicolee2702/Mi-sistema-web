<?php
// Sesión específica para subdirectora
session_name('Administrador(a)');
session_start();
require 'conexion.php';

if (!isset($_SESSION["email"]) || $_SESSION["cargo"] !== 'Administrador(a)') {
    header("Location: login.php");
    exit();
}

$mensaje = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $dni = $_POST['dni'];
    $nombre = $_POST['nombre_completo'];
    $edad = $_POST['edad'];
    $grado = $_POST['grado'];
    $seccion = $_POST['seccion'];
    $sexo = $_POST['sexo'];
    $fecha_nacimiento = $_POST['fecha_nacimiento'];
    $lugar_nacimiento = $_POST['lugar_nacimiento'];
    $celular = $_POST['celular'];
    $domicilio = $_POST['domicilio'];
    $contacto_emergencia = $_POST['contacto_emergencia'];
    $padre_nombre = $_POST['padre_nombre'];
    $padre_edad = $_POST['padre_edad'];
    $padre_instruccion = $_POST['padre_instruccion'];
    $padre_ocupacion = $_POST['padre_ocupacion'];
    $padre_celular = $_POST['padre_celular'];
    $madre_nombre = $_POST['madre_nombre'];
    $madre_edad = $_POST['madre_edad'];
    $madre_instruccion = $_POST['madre_instruccion'];
    $madre_ocupacion = $_POST['madre_ocupacion'];
    $madre_celular = $_POST['madre_celular'];
    $convivencia = $_POST['convivencia'];
    $situacion_entorno_familiar = $_POST['situacion_entorno_familiar'];
    $problemas = $_POST['problemas'];
    $deficiencia = $_POST['deficiencia_comunicacion_hogar'];
    $apoyo_tareas = $_POST['apoyo_tareas'];
    $comentario_psicologa = $_POST['comentario_psicologa'];
    $diagnostico = $_POST['diagnostico'];

    $sql = "INSERT INTO ficha_estudiante2 
    (dni, nombre_completo, edad, grado, seccion, sexo, fecha_nacimiento, lugar_nacimiento, celular, domicilio, contacto_emergencia,
    padre_nombre, padre_edad, padre_instruccion, padre_ocupacion, padre_celular,
    madre_nombre, madre_edad, madre_instruccion, madre_ocupacion, madre_celular,
    convivencia, situacion_entorno_familiar, problemas, deficiencia_comunicacion_hogar, apoyo_tareas, comentario_psicologa, diagnostico)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("ssissssssssssissssssssssssss", 
        $dni, $nombre, $edad, $grado, $seccion, $sexo, $fecha_nacimiento, $lugar_nacimiento, 
        $celular, $domicilio, $contacto_emergencia,
        $padre_nombre, $padre_edad, $padre_instruccion, $padre_ocupacion, $padre_celular,
        $madre_nombre, $madre_edad, $madre_instruccion, $madre_ocupacion, $madre_celular,
        $convivencia, $situacion_entorno_familiar, $problemas, $deficiencia, $apoyo_tareas, 
        $comentario_psicologa, $diagnostico
    );

    if ($stmt->execute()) {
        $mensaje = "✅ Ficha guardada correctamente.";
    } else {
        $mensaje = "❌ Error al guardar: " . $stmt->error;
    }

    $stmt->close();
    $conexion->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ficha del Estudiante - Subdirectora</title>
<link rel="icon" type="image/png" href="logo1.png">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Poppins',sans-serif;background:#f8f9fa;}
.top-section{display:flex;align-items:center;width:100%;box-shadow:0 3px 10px rgba(0,0,0,0.1);gap:12px;padding:0 10px;}
.topbar{width:200px;height:85px;background-color:#0b1d3a;display:flex;align-items:center;justify-content:center;position:relative;border-radius:8px;}
.topbar img.logo{width:75px;}
.x-btn{position:absolute;top:10px;left:10px;width:25px;cursor:pointer;transition:transform 0.2s ease;}
.x-btn:hover{transform:scale(1.15);}
header{background-color:#a30000;color:white;height:75px;display:flex;align-items:center;padding-left:40px;flex:1;margin:0 10px;border-radius:8px;}
header h1{font-size:1.3em;font-weight:600;}
form{max-width:950px;margin:40px auto;background:white;padding:30px;border-radius:10px;box-shadow:0 4px 15px rgba(0,0,0,0.08);}
h2{color:#a30000;margin-bottom:15px;font-size:1.1em;}
fieldset{border:1px solid #ccc;padding:15px;border-radius:8px;margin-bottom:20px;}
legend{font-weight:600;color:#0b1d3a;padding:0 10px;}
label{display:block;margin-top:10px;font-weight:500;}
input,textarea,select{width:100%;padding:7px;border:1px solid #ccc;border-radius:6px;font-family:inherit;margin-top:3px;font-size:0.9em;}
textarea{resize:none;}
button{background-color:#a30000;color:white;font-weight:600;padding:10px 18px;border:none;border-radius:8px;cursor:pointer;transition:0.3s;}
button:hover{background-color:#7a0000;}
.mensaje{max-width:950px;margin:20px auto -20px;text-align:center;font-weight:600;color:white;padding:10px;border-radius:8px;}
.ok{background:#4CAF50;}
.error{background:#f44336;}
.grado-seccion-container {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
    margin-bottom: 15px;
}

/* Información de sesión */
.info-sesion {
    background: #e3f2fd;
    padding: 15px;
    border-radius: 8px;
    margin: 20px auto;
    max-width: 950px;
    border-left: 4px solid #2196f3;
    text-align: center;
}

.info-sesion p {
    margin: 5px 0;
    color: #0b1d3a;
    font-weight: 500;
}

@media (max-width: 768px) {
    .grado-seccion-container {
        grid-template-columns: 1fr;
    }
}
</style>
</head>
<body>

<div class="top-section">
    <div class="topbar">
        <img src="cerrar_ventana-.png" class="x-btn" onclick="window.location.href='estudiantes_S.php'">
        <img src="logo1.png" class="logo">
    </div>
    <header><h1>Ficha de Caracterización del Estudiante - Subdirectora</h1></header>
</div>

<!-- Información de sesión -->
<div class="info-sesion">
    <p><strong>Usuario:</strong> <?= htmlspecialchars($_SESSION["nombre"]) ?> | <strong>Cargo:</strong> <?= htmlspecialchars($_SESSION["cargo"]) ?></p>
    <p><strong>Email:</strong> <?= htmlspecialchars($_SESSION["email"]) ?></p>
</div>

<!-- Mensaje arriba -->
<?php if ($mensaje): ?>
<div class="mensaje <?= strpos($mensaje, '✅') !== false ? 'ok' : 'error' ?>">
    <?= $mensaje ?>
</div>
<script>
    // Ocultar mensaje después de 3 segundos
    setTimeout(()=>{document.querySelector('.mensaje').style.display='none';},3000);
</script>
<?php endif; ?>

<form method="POST" id="fichaForm">
    <fieldset>
        <legend>I. DATOS GENERALES</legend>
        <label>DNI</label><input type="text" name="dni" required>
        <label>Apellidos y Nombres</label><input type="text" name="nombre_completo" required>
        <label>Edad</label><input type="number" name="edad">
        
        <div class="grado-seccion-container">
            <div>
                <label>Grado</label>
                <select name="grado" required>
                    <option value="">Seleccione el grado</option>
                    <option value="1">1° Grado</option>
                    <option value="2">2° Grado</option>
                    <option value="3">3° Grado</option>
                    <option value="4">4° Grado</option>
                    <option value="5">5° Grado</option>
                </select>
            </div>
            <div>
                <label>Sección</label>
                <select name="seccion" required>
                    <option value="">Seleccione la sección</option>
                    <option value="A">Sección A</option>
                    <option value="B">Sección B</option>
                    <option value="C">Sección C</option>
                    <option value="D">Sección D</option>
                    <option value="E">Sección E</option>
                    <option value="F">Sección F</option>
                </select>
            </div>
        </div>
        
        <label>Sexo</label>
        <select name="sexo"><option value="">Seleccione</option><option>Femenino</option><option>Masculino</option></select>
        <label>Fecha de Nacimiento</label><input type="date" name="fecha_nacimiento">
        <label>Lugar de Nacimiento</label><input type="text" name="lugar_nacimiento">
        <label>Celular</label><input type="text" name="celular">
        <label>Domicilio</label><input type="text" name="domicilio">
        <label>Contacto de Emergencia</label><input type="text" name="contacto_emergencia">
    </fieldset>

    <fieldset>
        <legend>II. DATOS FAMILIARES</legend>
        <h2>Padre</h2>
        <label>Nombre</label><input type="text" name="padre_nombre">
        <label>Edad</label><input type="number" name="padre_edad">
        <label>Grado de Instrucción</label><input type="text" name="padre_instruccion">
        <label>Ocupación</label><input type="text" name="padre_ocupacion">
        <label>Celular</label><input type="text" name="padre_celular">

        <h2>Madre</h2>
        <label>Nombre</label><input type="text" name="madre_nombre">
        <label>Edad</label><input type="number" name="madre_edad">
        <label>Grado de Instrucción</label><input type="text" name="madre_instruccion">
        <label>Ocupación</label><input type="text" name="madre_ocupacion">
        <label>Celular</label><input type="text" name="madre_celular">
    </fieldset>

    <fieldset>
        <legend>III. ENTORNO Y SITUACIÓN FAMILIAR</legend>
        <label>Convivencia</label><input type="text" name="convivencia">
        <label>Situación del entorno familiar</label><input type="text" name="situacion_entorno_familiar">
        <label>Problemas del hogar</label><input type="text" name="problemas">
        <label>Deficiencia en la comunicación del hogar</label><input type="text" name="deficiencia_comunicacion_hogar">
        <label>Apoyo en tareas</label><input type="text" name="apoyo_tareas">
    </fieldset>

    <fieldset>
        <legend>IV. OBSERVACIONES DE LA PSICÓLOGA</legend>
        <label>Comentario</label><textarea name="comentario_psicologa" rows="4"></textarea>
        <label>Diagnóstico</label><textarea name="diagnostico" rows="4"></textarea>
    </fieldset>

    <div style="text-align:center;">
        <button type="submit">Guardar Ficha</button>
    </div>
</form>

<script>
// Limpia los campos después de guardar
document.getElementById('fichaForm').addEventListener('submit', function(){
    setTimeout(() => {
        this.reset();
    }, 100);
});

// Prevenir el envío del formulario si no se ha seleccionado grado y sección
document.getElementById('fichaForm').addEventListener('submit', function(e) {
    const grado = document.querySelector('select[name="grado"]').value;
    const seccion = document.querySelector('select[name="seccion"]').value;
    
    if (!grado || !seccion) {
        e.preventDefault();
        alert('Por favor, seleccione tanto el grado como la sección.');
    }
});

// Enfocar el primer campo al cargar la página
document.addEventListener('DOMContentLoaded', function() {
    document.querySelector('input[name="dni"]').focus();
});
</script>

</body>
</html>