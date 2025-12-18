<?php
include("Conexion.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST["email"];
    $password = $_POST["password"];
    $nombre_completo = $_POST["nombre"];
    $celular = $_POST["celular"];
    $cargo = $_POST["cargo"];

    // Si el campo gradoSeccion no existe, le asignamos un valor por defecto
    $grado_seccion = isset($_POST["gradoSeccion"]) && $_POST["gradoSeccion"] !== "" 
        ? $_POST["gradoSeccion"] 
        : "Todos los estudiantes";

    // Encriptar la contraseña
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Preparar la consulta - AHORA CON datos1
    $stmt = $conexion->prepare("INSERT INTO datos1 (email, password, nombre_completo, celular, cargo, grado_seccion) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $email, $hashed_password, $nombre_completo, $celular, $cargo, $grado_seccion);

    if ($stmt->execute()) {
        // Si es Psicóloga, redirigir a su inicio
        if ($cargo === "Psicóloga") {
            header("Location: inicio_psicologa.php");
        } else {
            header("Location: login.php");
        }
        exit();
    } else {
        echo "<script>alert('Error al registrar: " . $stmt->error . "');</script>";
    }

    $stmt->close();
    $conexion->close();
}
?>