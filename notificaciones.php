<?php
include("conexion.php");
session_start();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre_tutor = $_SESSION["nombre"];
    $cargo = $_SESSION["cargo"];
    $gradoSeccion = $_SESSION["gradoSeccion"];
    $email_tutor = $_SESSION["email"];

    // Verificar si ya existe una solicitud pendiente
    $check_sql = "SELECT id FROM notificaciones1 WHERE email_tutor = '$email_tutor' AND estado = 'pendiente'";
    $result = mysqli_query($conn, $check_sql);
    
    if (mysqli_num_rows($result) > 0) {
        echo "⚠️ Ya tienes una solicitud pendiente.";
    } else {
        $sql = "INSERT INTO notificaciones1 (nombre_tutor, cargo, gradoSeccion, email_tutor, estado)
                VALUES ('$nombre_tutor', '$cargo', '$gradoSeccion', '$email_tutor', 'pendiente')";

        if (mysqli_query($conn, $sql)) {
            echo "✅ Notificación enviada. Espera la aprobación de la subdirectora.";
        } else {
            echo "❌ Error al enviar: " . mysqli_error($conn);
        }
    }
}
?>