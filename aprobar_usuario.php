<?php
session_start();
include("conexion.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST['id'];
    $accion = $_POST['accion'];
    
    // Obtener información de la notificación
    $sql_info = "SELECT nombre_tutor, email_tutor, cargo FROM notificaciones2 WHERE id = ?";
    $stmt_info = $conexion->prepare($sql_info);
    $stmt_info->bind_param("i", $id);
    $stmt_info->execute();
    $result_info = $stmt_info->get_result();
    $notificacion = $result_info->fetch_assoc();
    
    if ($notificacion) {
        if ($accion == 'aceptado') {
            // Activar el usuario en datos1
            $sql_activar = "UPDATE datos1 SET activo = 1 WHERE email = ?";
            $stmt_activar = $conexion->prepare($sql_activar);
            $stmt_activar->bind_param("s", $notificacion['email_tutor']);
            $stmt_activar->execute();
            $stmt_activar->close();
            
            // Actualizar estado de la notificación
            $sql_update = "UPDATE notificaciones2 SET estado = 'aceptado', fecha_respuesta = NOW() WHERE id = ?";
        } else {
            // Rechazar usuario (eliminar de datos1)
            $sql_eliminar = "DELETE FROM datos1 WHERE email = ?";
            $stmt_eliminar = $conexion->prepare($sql_eliminar);
            $stmt_eliminar->bind_param("s", $notificacion['email_tutor']);
            $stmt_eliminar->execute();
            $stmt_eliminar->close();
            
            // Actualizar estado de la notificación
            $sql_update = "UPDATE notificaciones2 SET estado = 'rechazado', fecha_respuesta = NOW() WHERE id = ?";
        }
        
        $stmt_update = $conexion->prepare($sql_update);
        $stmt_update->bind_param("i", $id);
        $stmt_update->execute();
        $stmt_update->close();
        
        echo json_encode(['status' => 'ok']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Notificación no encontrada']);
    }
    
    $stmt_info->close();
}
?>