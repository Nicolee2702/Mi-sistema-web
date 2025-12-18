<?php
session_start();
require 'conexion.php';

$result = $conexion->query("SELECT id, nombre_completo, grado, seccion FROM ficha_estudiante1 ORDER BY id DESC");
$estudiantes = [];
while($row = $result->fetch_assoc()){
    $estudiantes[] = $row;
}
echo json_encode($estudiantes);
?>
