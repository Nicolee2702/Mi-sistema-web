<?php
session_start();
require 'conexion.php';

$email = $_SESSION['email'];
$res = $conexion->query("SELECT nombre, estado FROM datos WHERE email='$email'");
if($res->num_rows>0){
    while($fila=$res->fetch_assoc()){
        echo "<p>{$fila['nombre']} - Estado: <strong>{$fila['estado']}</strong></p>";
    }
} else {
    echo "<p>No hay actualizaciones.</p>";
}
?>
