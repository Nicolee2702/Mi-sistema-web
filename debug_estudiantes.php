<?php
session_name('tutor_session');
session_start();
include("Conexion.php");

echo "<h2>Debug de Estudiantes</h2>";

// Verificar conexión
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
echo "✅ Conexión a BD exitosa<br>";

// Verificar tabla estudiantes
$result = $conexion->query("SHOW TABLES LIKE 'estudiantes'");
if ($result->num_rows > 0) {
    echo "✅ Tabla 'estudiantes' existe<br>";
} else {
    die("❌ Tabla 'estudiantes' NO existe");
}

// Contar estudiantes
$count = $conexion->query("SELECT COUNT(*) as total FROM estudiantes");
$row = $count->fetch_assoc();
echo "📊 Total de estudiantes: " . $row['total'] . "<br>";

// Mostrar todos los estudiantes
$estudiantes = $conexion->query("SELECT dni, nombre_completo, grado, seccion FROM estudiantes ORDER BY nombre_completo");
echo "<h3>Lista completa de estudiantes:</h3>";
echo "<table border='1'>";
echo "<tr><th>DNI</th><th>Nombre</th><th>Grado</th><th>Sección</th></tr>";

while ($est = $estudiantes->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $est['dni'] . "</td>";
    echo "<td>" . $est['nombre_completo'] . "</td>";
    echo "<td>" . $est['grado'] . "</td>";
    echo "<td>" . $est['seccion'] . "</td>";
    echo "</tr>";
}
echo "</table>";

$conexion->close();
?>