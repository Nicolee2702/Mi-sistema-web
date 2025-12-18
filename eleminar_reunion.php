<?php
require 'conexion.php';
if(isset($_POST['id'])){
    $stmt = $conexion->prepare("DELETE FROM reuniones WHERE id=?");
    $stmt->bind_param("i", $_POST['id']);
    $stmt->execute();
    $stmt->close();
}
?>
