<?php
session_start();
require 'conexion.php';

// Verificar sesión
if (!isset($_SESSION["email"])) {
    header("Location: login.php");
    exit();
}

// Procesar formulario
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
    $deficiencia_comunicacion_hogar = $_POST['deficiencia_comunicacion_hogar'];
    $apoyo_tareas = $_POST['apoyo_tareas'];
    $comentario_psicologa = $_POST['comentario_psicologa'];
    $diagnostico = $_POST['diagnostico'];

    $sql = "INSERT INTO ficha_estudiante1 
    (dni, nombre_completo, edad, grado, seccion, sexo, fecha_nacimiento, lugar_nacimiento, celular, domicilio, contacto_emergencia,
    padre_nombre, padre_edad, padre_instruccion, padre_ocupacion, padre_celular,
    madre_nombre, madre_edad, madre_instruccion, madre_ocupacion, madre_celular,
    convivencia, situacion_entorno_familiar, problemas, deficiencia_comunicacion_hogar, apoyo_tareas, comentario_psicologa, diagnostico)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param(
        "ssissssssssssissssssssssssss",
        $dni, $nombre, $edad, $grado, $seccion, $sexo, $fecha_nacimiento, $lugar_nacimiento, $celular, $domicilio, $contacto_emergencia,
        $padre_nombre, $padre_edad, $padre_instruccion, $padre_ocupacion, $padre_celular,
        $madre_nombre, $madre_edad, $madre_instruccion, $madre_ocupacion, $madre_celular,
        $convivencia, $situacion_entorno_familiar, $problemas, $deficiencia_comunicacion_hogar, $apoyo_tareas, $comentario_psicologa, $diagnostico
    );

    if ($stmt->execute()) {
        echo "
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Crear contenedor de mensaje superior
            const mensaje = document.createElement('div');
            mensaje.textContent = '✅ Ficha guardada correctamente';
            mensaje.style.position = 'fixed';
            mensaje.style.top = '0';
            mensaje.style.left = '0';
            mensaje.style.width = '100%';
            mensaje.style.background = '#4CAF50';
            mensaje.style.color = 'white';
            mensaje.style.fontFamily = 'Poppins, sans-serif';
            mensaje.style.fontWeight = '500';
            mensaje.style.textAlign = 'center';
            mensaje.style.padding = '15px 0';
            mensaje.style.zIndex = '9999';
            mensaje.style.boxShadow = '0 2px 10px rgba(0,0,0,0.2)';
            mensaje.style.transition = 'top 0.3s ease';
            document.body.prepend(mensaje);

            // Desaparece después de 2.5s
            setTimeout(() => {
                mensaje.style.top = '-70px';
                setTimeout(() => mensaje.remove(), 500);
            }, 2500);

            // Limpiar el formulario
            const form = document.querySelector('form');
            if (form) form.reset();
        });
        </script>
        ";
    } else {
        echo "
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const mensaje = document.createElement('div');
            mensaje.textContent = '❌ Error al guardar la ficha';
            mensaje.style.position = 'fixed';
            mensaje.style.top = '0';
            mensaje.style.left = '0';
            mensaje.style.width = '100%';
            mensaje.style.background = '#f44336';
            mensaje.style.color = 'white';
            mensaje.style.fontFamily = 'Poppins, sans-serif';
            mensaje.style.textAlign = 'center';
            mensaje.style.padding = '15px 0';
            mensaje.style.zIndex = '9999';
            mensaje.style.boxShadow = '0 2px 10px rgba(0,0,0,0.2)';
            document.body.prepend(mensaje);

            setTimeout(() => {
                mensaje.style.top = '-70px';
                setTimeout(() => mensaje.remove(), 500);
            }, 2500);
        });
        </script>
        ";
    }

    $stmt->close();
    $conexion->close();
}
?>
