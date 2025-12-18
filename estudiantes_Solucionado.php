<?php
// estudiante_eliminarS.php - VERSIÓN CON CAMPO ESTADO
session_name('subdirectora_session');
session_start();

require 'conexion.php';

// Verificar sesión
if (!isset($_SESSION["email"]) || $_SESSION["cargo"] !== 'Subdirectora') {
    $_SESSION['error_eliminacion'] = 'No autorizado';
    header("Location: estudiantes_S.php");
    exit;
}

// Obtener ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error_eliminacion'] = 'ID de estudiante no proporcionado';
    header("Location: estudiantes_S.php");
    exit;
}

$estudianteId = intval($_GET['id']);
$esSolucionado = isset($_GET['solucionado']);

try {
    if ($esSolucionado) {
        // SOLO MARCAR COMO SOLUCIONADO (NO ELIMINAR)
        $sql = "UPDATE ficha_estudiante2 
                SET estado = 'solucionado', 
                    fecha_solucionado = NOW(),
                    solucionado_por = ?
                WHERE id = ?";
        
        $stmt = $conexion->prepare($sql);
        $solucionado_por = $_SESSION["nombre"] . " (" . $_SESSION["email"] . ")";
        $stmt->bind_param("si", $solucionado_por, $estudianteId);
        
    } else {
        // ELIMINACIÓN NORMAL
        $sql = "DELETE FROM ficha_estudiante2 WHERE id = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("i", $estudianteId);
    }
    
    $stmt->execute();
    
    if ($stmt->affected_rows > 0) {
        if ($esSolucionado) {
            $_SESSION['mensaje_eliminacion'] = '✅ Caso marcado como SOLUCIONADO';
        } else {
            $_SESSION['mensaje_eliminacion'] = 'Estudiante eliminado correctamente';
        }
    } else {
        $_SESSION['error_eliminacion'] = 'No se pudo realizar la acción';
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    $_SESSION['error_eliminacion'] = 'Error: ' . $e->getMessage();
}

$conexion->close();
header("Location: estudiantes_S.php");
exit;
?>