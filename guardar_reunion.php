<?php
require 'conexion.php';
if(isset($_POST['fecha']) && isset($_POST['nota'])){
    $fecha = $_POST['fecha'];
    $nota = $_POST['nota'];
    $stmt = $conexion->prepare("INSERT INTO reuniones (fecha, nota, vista) VALUES (?, ?, 0)");
    $stmt->bind_param("ss", $fecha, $nota);
    $stmt->execute();
    $stmt->close();
    echo json_encode(['success'=>true, 'fecha'=>$fecha, 'nota'=>$nota]);
} else {
    echo json_encode(['success'=>false]);
}
?>
