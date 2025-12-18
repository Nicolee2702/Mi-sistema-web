<?php
// eliminar_estudiante.php
session_name('Administrador(a)');
session_start();

if (!isset($_SESSION["email"]) || $_SESSION["cargo"] !== 'Administrador(a)') {
    header("Location: login.php");
    exit();
}

require 'conexion.php';

if(isset($_GET['id'])) {
    $id_eliminar = intval($_GET['id']);
    
    if($id_eliminar > 0) {
        try {
            // Iniciar transacción
            $conexion->begin_transaction();
            
            // 1. Eliminar de la tabla principal de estudiantes
            $sql_eliminar_estudiante = "DELETE FROM ficha_estudiante2 WHERE id = ?";
            $stmt_estudiante = $conexion->prepare($sql_eliminar_estudiante);
            $stmt_estudiante->bind_param("i", $id_eliminar);
            $stmt_estudiante->execute();
            
            // 2. Eliminar reportes relacionados (si existe la tabla)
            $sql_check_reportes = "SHOW TABLES LIKE 'reportes_estudiantes'";
            $result_check = $conexion->query($sql_check_reportes);
            if($result_check && $result_check->num_rows > 0) {
                $sql_eliminar_reportes = "DELETE FROM reportes_estudiantes WHERE estudiante_id = ?";
                $stmt_reportes = $conexion->prepare($sql_eliminar_reportes);
                $stmt_reportes->bind_param("i", $id_eliminar);
                $stmt_reportes->execute();
                $stmt_reportes->close();
            }
            
            // 3. Eliminar de tabla de psicóloga (si existe)
            $sql_check_psicologa = "SHOW TABLES LIKE 'seguimientos_psicologa'";
            $result_check_psico = $conexion->query($sql_check_psicologa);
            if($result_check_psico && $result_check_psico->num_rows > 0) {
                $sql_eliminar_psico = "DELETE FROM seguimientos_psicologa WHERE estudiante_id = ?";
                $stmt_psico = $conexion->prepare($sql_eliminar_psico);
                $stmt_psico->bind_param("i", $id_eliminar);
                $stmt_psico->execute();
                $stmt_psico->close();
            }
            
            // 4. Eliminar de tabla de tutores (si existe)
            $sql_check_tutores = "SHOW TABLES LIKE 'seguimientos_tutores'";
            $result_check_tutores = $conexion->query($sql_check_tutores);
            if($result_check_tutores && $result_check_tutores->num_rows > 0) {
                $sql_eliminar_tutores = "DELETE FROM seguimientos_tutores WHERE estudiante_id = ?";
                $stmt_tutores = $conexion->prepare($sql_eliminar_tutores);
                $stmt_tutores->bind_param("i", $id_eliminar);
                $stmt_tutores->execute();
                $stmt_tutores->close();
            }
            
            // Confirmar todas las eliminaciones
            $conexion->commit();
            
            $_SESSION['mensaje_eliminacion'] = "Estudiante eliminado correctamente del sistema";
            
        } catch (Exception $e) {
            // Revertir en caso de error
            $conexion->rollback();
            $_SESSION['error_eliminacion'] = "Error al eliminar el estudiante: " . $e->getMessage();
        }
        
        $stmt_estudiante->close();
    } else {
        $_SESSION['error_eliminacion'] = "ID de estudiante inválido";
    }
} else {
    $_SESSION['error_eliminacion'] = "No se especificó el estudiante a eliminar";
}

$conexion->close();

// Redirigir de vuelta a la página de estudiantes
header("Location: estudiantes_S.php");
exit();
?>