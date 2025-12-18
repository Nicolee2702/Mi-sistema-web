<?php
require 'conexion.php';
if(isset($_POST['id'], $_POST['nota'], $_POST['fecha'])){
    $stmt = $conexion->prepare("UPDATE reuniones SET nota=?, fecha=? WHERE id=?");
    $stmt->bind_param("ssi", $_POST['nota'], $_POST['fecha'], $_POST['id']);
    $stmt->execute();
    $stmt->close();
}
?>
