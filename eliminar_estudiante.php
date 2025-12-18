<?php
// eliminar_estudiante.php
session_name('psicologa_session');
session_start();

require 'conexion.php';

header('Content-Type: application/json');

// SOLUCIÓN: Permitir tanto POST como GET para mayor flexibilidad
$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'POST' && $method !== 'GET') {
    http_response_code(405);
    echo json_encode(['éxito' => false, 'mensaje' => 'Método no permitido']);
    exit;
}

// Verificar sesión
if (!isset($_SESSION["email"]) || $_SESSION["cargo"] !== 'Psicóloga') {
    http_response_code(401);
    echo json_encode(['éxito' => false, 'mensaje' => 'No autorizado']);
    exit;
}

// Obtener ID según el método HTTP
if ($method === 'POST') {
    if (!isset($_POST['id']) || empty($_POST['id'])) {
        http_response_code(400);
        echo json_encode(['éxito' => false, 'mensaje' => 'ID de estudiante no proporcionado']);
        exit;
    }
    $estudianteId = intval($_POST['id']);
} else {
    // Método GET
    if (!isset($_GET['id']) || empty($_GET['id'])) {
        http_response_code(400);
        echo json_encode(['éxito' => false, 'mensaje' => 'ID de estudiante no proporcionado']);
        exit;
    }
    $estudianteId = intval($_GET['id']);
}

try {
    // Iniciar transacción
    $conexion->begin_transaction();
    
    // 1. Primero verificar que el estudiante existe
    $sqlInfo = "SELECT id, nombre_completo, dni FROM ficha_estudiante2 WHERE id = ?";
    $stmtInfo = $conexion->prepare($sqlInfo);
    
    if (!$stmtInfo) {
        throw new Exception("Error en la preparación de la consulta: " . $conexion->error);
    }
    
    $stmtInfo->bind_param("i", $estudianteId);
    $stmtInfo->execute();
    $resultInfo = $stmtInfo->get_result();
    
    if ($resultInfo->num_rows === 0) {
        $conexion->rollback();
        $stmtInfo->close();
        http_response_code(404);
        echo json_encode(['éxito' => false, 'mensaje' => 'Estudiante no encontrado']);
        exit;
    }
    
    $estudiante = $resultInfo->fetch_assoc();
    $stmtInfo->close();
    
    // 2. Eliminar reportes relacionados (si la tabla existe)
    $checkTable = $conexion->query("SHOW TABLES LIKE 'reportes_estudiante'");
    if ($checkTable && $checkTable->num_rows > 0) {
        $sqlReportes = "DELETE FROM reportes_estudiante WHERE estudiante_id = ?";
        $stmtReportes = $conexion->prepare($sqlReportes);
        
        if ($stmtReportes) {
            $stmtReportes->bind_param("i", $estudianteId);
            $stmtReportes->execute();
            $stmtReportes->close();
        }
    }
    
    // 3. Eliminar el estudiante de la tabla principal
    $sqlEstudiante = "DELETE FROM ficha_estudiante2 WHERE id = ?";
    $stmtEstudiante = $conexion->prepare($sqlEstudiante);
    
    if (!$stmtEstudiante) {
        throw new Exception("Error en la preparación de la consulta de eliminación: " . $conexion->error);
    }
    
    $stmtEstudiante->bind_param("i", $estudianteId);
    $stmtEstudiante->execute();
    
    $filasAfectadas = $stmtEstudiante->affected_rows;
    $stmtEstudiante->close();
    
    if ($filasAfectadas > 0) {
        $conexion->commit();
        echo json_encode([
            'éxito' => true, 
            'mensaje' => 'Estudiante eliminado correctamente',
            'estudiante' => $estudiante['nombre_completo']
        ]);
    } else {
        $conexion->rollback();
        echo json_encode(['éxito' => false, 'mensaje' => 'No se pudo eliminar el estudiante']);
    }
    
} catch (Exception $e) {
    // Revertir transacción en caso de error
    if (isset($conexion) && method_exists($conexion, 'rollback')) {
        $conexion->rollback();
    }
    
    http_response_code(500);
    echo json_encode([
        'éxito' => false, 
        'mensaje' => 'Error en el servidor: ' . $e->getMessage()
    ]);
}

// Cerrar conexión
if (isset($conexion)) {
    $conexion->close();
}
?>