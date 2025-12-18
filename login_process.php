<?php
session_start();
include("Conexion.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Limpiamos los datos
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    // Usamos consulta preparada (más seguro que concatenar variables)
    $stmt = $conexion->prepare("SELECT * FROM datos WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows === 1) {
        $usuario = $resultado->fetch_assoc();

        // Verificamos la contraseña con hash
        if (password_verify($password, $usuario["password"])) {
            // Guardamos los datos del usuario en variables de sesión
            $_SESSION["id"] = $usuario["id"];
            $_SESSION["nombre"] = $usuario["nombre"];
            $_SESSION["email"] = $usuario["email"];
            $_SESSION["celular"] = isset($usuario["celular"]) && !empty($usuario["celular"]) ? $usuario["celular"] : "No registrado";
            $_SESSION["cargo"] = $usuario["cargo"];
            $_SESSION["gradoSeccion"] = $usuario["gradoSeccion"];

            // Redirigir al inicio con el perfil del usuario
            header("Location: inicio.php");
            exit();
        } else {
            echo "<script>
                    alert('❌ Contraseña incorrecta');
                    window.location='login.php';
                  </script>";
        }
    } else {
        echo "<script>
                alert('❌ El correo no está registrado');
                window.location='login.php';
              </script>";
    }

    $stmt->close();
    $conexion->close();
}
?>
