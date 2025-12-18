<?php
include("Conexion.php");

if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

echo "Conexión exitosa<br>";

// Verificar si la tabla estudiantes existe
$result = $conexion->query("SHOW TABLES LIKE 'estudiantes'");
if ($result->num_rows > 0) {
    echo "Tabla 'estudiantes' existe<br>";
    
    // Contar estudiantes
    $count = $conexion->query("SELECT COUNT(*) as total FROM estudiantes");
    $row = $count->fetch_assoc();
    echo "Total de estudiantes: " . $row['total'] . "<br>";
    
    // Mostrar algunos estudiantes
    $estudiantes = $conexion->query("SELECT dni, nombre_completo, grado, seccion FROM estudiantes LIMIT 5");
    echo "<br>Primeros 5 estudiantes:<br>";
    while ($est = $estudiantes->fetch_assoc()) {
        echo "- " . $est['nombre_completo'] . " (" . $est['grado'] . $est['seccion'] . ")<br>";
    }
} else {
    echo "Tabla 'estudiantes' NO existe<br>";
}

$conexion->close();
?>