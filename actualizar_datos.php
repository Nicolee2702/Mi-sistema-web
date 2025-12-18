<?php
include("conexion.php");

if(isset($_POST['id'], $_POST['estado'])) {
    $id = intval($_POST['id']);
    $estado = $_POST['estado'];

    $stmt = $conexion->prepare("UPDATE datos SET estado=? WHERE id=?");
    $stmt->bind_param("si", $estado, $id);
    if($stmt->execute()) {
        echo "ok";
    } else {
        echo "error";
    }
    $stmt->close();
}
?>
