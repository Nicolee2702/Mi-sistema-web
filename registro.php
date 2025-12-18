<?php
session_start();
include("conexion.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre_completo = $_POST['nombre_completo'];
    $email = $_POST['email'];
    $cargo = $_POST['cargo'];
    $grado_seccion = $_POST['grado_seccion'];
    $celular = $_POST['celular'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    // Insertar usuario como inactivo (pendiente de aprobación)
    $sql = "INSERT INTO datos1 (nombre_completo, email, cargo, grado_seccion, celular, password, activo, fecha_registro) 
            VALUES (?, ?, ?, ?, ?, ?, 0, NOW())";
    
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("ssssss", $nombre_completo, $email, $cargo, $grado_seccion, $celular, $password);
    
    if ($stmt->execute()) {
        // Enviar notificación a la subdirectora
        $sql_notificacion = "INSERT INTO notificaciones2 (nombre_tutor, cargo, gradoSeccion, email_tutor, estado, fecha_creacion) 
                            VALUES (?, ?, ?, ?, 'pendiente', NOW())";
        $stmt_notificacion = $conexion->prepare($sql_notificacion);
        $stmt_notificacion->bind_param("ssss", $nombre_completo, $cargo, $grado_seccion, $email);
        $stmt_notificacion->execute();
        $stmt_notificacion->close();
        
        $_SESSION['mensaje'] = "✅ Registro exitoso. Espera la aprobación de la subdirectora.";
        header("Location: login.php");
    } else {
        $_SESSION['error'] = "Error en el registro: " . $conexion->error;
        header("Location: registro.php");
    }
    $stmt->close();
}
?>