<?php
session_name('tutor_session');
session_start();

// Headers para JSON PRIMERO
header('Content-Type: application/json; charset=utf-8');

// Incluir conexión
include("Conexion.php");

// Verificar si hay error de conexión
if ($conexion->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Error de conexión a la base de datos: ' . $conexion->connect_error]);
    exit();
}

// Verificar sesión
if (!isset($_SESSION["email"]) || $_SESSION["cargo"] !== 'Tutor') {
    http_response_code(403);
    echo json_encode(['error' => 'No autorizado - Sesión inválida']);
    exit();
}

// Obtener parámetros de filtro
$grado = isset($_GET['grado']) ? $_GET['grado'] : '';
$seccion = isset($_GET['seccion']) ? $_GET['seccion'] : '';

if (empty($grado) || empty($seccion)) {
    http_response_code(400);
    echo json_encode(['error' => 'Grado y sección son requeridos']);
    exit();
}

try {
    // Consultar estudiantes filtrados por grado y sección
    $sql = "SELECT dni, nombre_completo, grado, seccion FROM ficha_estudiante2 WHERE grado = ? AND seccion = ? ORDER BY nombre_completo";
    $stmt = $conexion->prepare($sql);
    
    if (!$stmt) {
        throw new Exception('Error preparando consulta: ' . $conexion->error);
    }
    
    $stmt->bind_param("ss", $grado, $seccion);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $estudiantes = [];
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $estudiantes[] = [
                'dni' => $row['dni'],
                'nombre_completo' => $row['nombre_completo'],
                'grado' => $row['grado'],
                'seccion' => $row['seccion']
            ];
        }
    }
    
    // Devolver datos en formato JSON
    echo json_encode($estudiantes);
    
    $stmt->close();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error en el servidor: ' . $e->getMessage()]);
}

$conexion->close();
exit();
?>