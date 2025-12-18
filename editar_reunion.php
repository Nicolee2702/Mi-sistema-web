<?php
require 'conexion.php';

if(isset($_POST['id'], $_POST['nota'], $_POST['fecha'])){
    $id = $_POST['id'];
    $nota = $_POST['nota'];
    $fecha = date("Y-m-d H:i:s", strtotime($_POST['fecha']));

    $stmt = $conexion->prepare("UPDATE reuniones SET nota=?, fecha=? WHERE id=?");
    $stmt->bind_param("ssi", $nota, $fecha, $id);
    $stmt->execute();
    $stmt->close();
}
?>
