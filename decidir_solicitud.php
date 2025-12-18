<?php
session_start();
require 'conexion.php';

$id = $_POST['id'] ?? '';
$estado = $_POST['estado'] ?? '';

if(!empty($id) && in_array($estado, ['aceptada','rechazada'])){
    $stmt = $conexion->prepare("UPDATE solicitudes SET estado=? WHERE id=?");
    $stmt->bind_param("si", $estado, $id);
    $stmt->execute();
    $stmt->close();
    echo 'ok';
}else{
    echo 'error';
}
?>

?>
