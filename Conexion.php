<?php
$host = "localhost";
$usuario = "root";
$clave = "";
$bd = "login";
$puerto = 3307;

$conexion = new mysqli($host, $usuario, $clave, $bd, $puerto);

if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
?>