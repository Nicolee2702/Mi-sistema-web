<?php
require 'conexion.php';

// Simular una eliminación de prueba
$_POST = ['id' => 2]; // Usar un ID que exista

$estudianteId = intval($_POST['id']);

try {
    // Verificar que el estudiante existe
    $sql = "SELECT id, nombre_completo FROM ficha_estudiante2 WHERE id = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $estudianteId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $estudiante = $result->fetch_assoc();
        echo "✅ Estudiante encontrado: " . $estudiante['nombre_completo'] . "<br>";
        
        // Intentar eliminar (pero no ejecutar realmente)
        echo "🔧 Listo para eliminar estudiante ID: $estudianteId<br>";
        echo "📋 La consulta sería: DELETE FROM ficha_estudiante2 WHERE id = $estudianteId<br>";
        echo "🚨 <strong>NOTA:</strong> Esta es solo una prueba, no se eliminó nada.";
        
    } else {
        echo "❌ Estudiante no encontrado con ID: $estudianteId";
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}

$conexion->close();
?>