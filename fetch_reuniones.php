<?php
require 'conexion.php';
$consulta = $conexion->query("SELECT id, fecha as start, nota as title, vista FROM reuniones ORDER BY fecha ASC");
$reuniones = [];
while($fila = $consulta->fetch_assoc()){
    $reuniones[] = $fila;
}
echo json_encode($reuniones);
?>
