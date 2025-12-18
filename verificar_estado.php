<?php
session_start();
include("conexion.php");

header('Content-Type: application/json');

// Verificar si hay un email pendiente en sesión
if (!isset($_SESSION['email_pendiente'])) {
    echo json_encode(['activo' => -1, 'error' => 'no_sesion']);
    exit();
}

$email = $_SESSION['email_pendiente'];

// Buscar usuario
$stmt = $conexion->prepare("SELECT * FROM datos1 WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows > 0) {
    $usuario = $resultado->fetch_assoc();

    // ✅ Si es Subdirectora, entra directamente (sin aprobación)
    if ($usuario['cargo'] === 'Subdirectora') {
        session_regenerate_id(true);
        session_name('subdirectora_session');
        session_start();

        $_SESSION["id"] = $usuario["id"];
        $_SESSION["nombre"] = $usuario["nombre_completo"];
        $_SESSION["cargo"] = $usuario["cargo"];
        $_SESSION["gradoSeccion"] = $usuario["grado_seccion"];
        $_SESSION["email"] = $usuario["email"];
        $_SESSION["celular"] = $usuario["celular"];
        $_SESSION["activo"] = $usuario["activo"];

        // Limpiar pendientes
        unset($_SESSION['email_pendiente']);
        unset($_SESSION['id_pendiente']);

        echo json_encode(['activo' => 1, 'cargo' => 'Subdirectora']);
        exit();
    }

    // 🚫 Si es Tutor o Psicóloga y aún NO ha sido aprobado
    if ($usuario['activo'] == 0) {
        echo json_encode([
            'activo' => 0,
            'cargo' => $usuario['cargo'],
            'mensaje' => 'Tu cuenta aún no ha sido aprobada por la Subdirectora.'
        ]);
        exit();
    }

    // ✅ Si es Tutor o Psicóloga y está activo
    if ($usuario['activo'] == 1) {
        session_regenerate_id(true);

        if ($usuario["cargo"] == "Psicóloga") {
            session_name('psicologa_session');
        } else if ($usuario["cargo"] == "Tutor") {
            session_name('tutor_session');
        }

        session_start();

        $_SESSION["id"] = $usuario["id"];
        $_SESSION["nombre"] = $usuario["nombre_completo"];
        $_SESSION["cargo"] = $usuario["cargo"];
        $_SESSION["gradoSeccion"] = $usuario["grado_seccion"];
        $_SESSION["email"] = $usuario["email"];
        $_SESSION["celular"] = $usuario["celular"];
        $_SESSION["activo"] = $usuario["activo"];

        // Limpiar pendientes
        unset($_SESSION['email_pendiente']);
        unset($_SESSION['id_pendiente']);

        echo json_encode([
            'activo' => 1,
            'cargo' => $usuario['cargo']
        ]);
        exit();
    }

} else {
    echo json_encode(['activo' => -1, 'error' => 'no_encontrado']);
}

$stmt->close();
$conexion->close();
?>
