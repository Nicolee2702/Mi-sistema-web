<?php
// Iniciar sesión solo si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("conexion.php");
$error = "";
$mensaje = "";

// Solo procesar si se envía el formulario
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);

    $stmt = $conexion->prepare("SELECT * FROM datos1 WHERE email = ?");
    if (!$stmt) die("❌ Error en la preparación de la consulta: " . $conexion->error);

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows > 0) {
        $usuario = $resultado->fetch_assoc();

        if (password_verify($password, $usuario['password'])) {

            // 🔹 Si el usuario es Administrador(a) → entra de inmediato
            if ($usuario['cargo'] === 'Administrador(a)') {
                session_unset();
                session_destroy();

                // CORRECCIÓN: Nombre de sesión correcto con paréntesis completo
                session_name('Administrador(a)');
                session_start();
                session_regenerate_id(true);

                $_SESSION["id"] = $usuario["id"];
                $_SESSION["nombre"] = $usuario["nombre_completo"];
                $_SESSION["cargo"] = $usuario["cargo"];
                $_SESSION["email"] = $usuario["email"];
                $_SESSION["celular"] = $usuario["celular"];
                $_SESSION["activo"] = $usuario["activo"];
                $_SESSION["grado_seccion"] = $usuario["grado_seccion"]; // Añadido

                header("Location: inicio_subdirectora.php");
                exit();
            }

            // 🔹 Si es Psicóloga o Tutor y aún no está aprobado
            if ($usuario['activo'] == 0) {
                $_SESSION['email_pendiente'] = $email;
                $_SESSION['id_pendiente'] = $usuario['id'];
                $mensaje = "⏳ Tu cuenta está en espera de aprobación por la Administrador(a).";
            } else {
                // 🔹 Usuario activo → iniciar sesión normal
                session_unset();
                session_destroy();

                if ($usuario["cargo"] == "Psicóloga") {
                    session_name('psicologa_session');
                } elseif ($usuario["cargo"] == "Tutor") {
                    session_name('tutor_session');
                }

                session_start();
                session_regenerate_id(true);

                $_SESSION["id"] = $usuario["id"];
                $_SESSION["nombre"] = $usuario["nombre_completo"];
                $_SESSION["cargo"] = $usuario["cargo"];
                $_SESSION["gradoSeccion"] = $usuario["grado_seccion"];
                $_SESSION["email"] = $usuario["email"];
                $_SESSION["celular"] = $usuario["celular"];
                $_SESSION["activo"] = $usuario["activo"];

                redirigirSegunCargo($usuario["cargo"]);
            }
        } else {
            $error = "❌ Contraseña incorrecta.";
        }
    } else {
        $error = "❌ El correo no está registrado.";
    }

    $stmt->close();
    $conexion->close();
}

// 🔹 Función para redirigir según el cargo
function redirigirSegunCargo($cargo) {
    if ($cargo == "Psicóloga") {
        header("Location: inicio_psicologa.php");
    } elseif ($cargo == "Administrador(a)") {
        header("Location: inicio_subdirectora.php");
    } else {
        header("Location: inicio.php"); // Tutor
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Inicio de Sesión</title>
<link rel="icon" type="image/png" href="logo1.png">
<script src="https://cdn.tailwindcss.com"></script>
<!-- Agregar FontAwesome para el ícono del ojo -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="styles.css">
<style>
    .password-container {
        position: relative;
    }
    .toggle-password {
        position: absolute;
        right: 0;
        top: 0;
        height: 100%;
        width: 40px;
        background: none;
        border: none;
        cursor: pointer;
        color: #6b7280;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 0 0.375rem 0.375rem 0;
    }
    .toggle-password:hover {
        color: #374151;
        background-color: rgba(0, 0, 0, 0.03);
    }
    .toggle-password:focus {
        outline: none;
        box-shadow: 0 0 0 2px rgba(220, 38, 38, 0.2);
    }
</style>
</head>
<body class="min-h-screen flex items-center justify-center relative overflow-hidden">

<!-- Fondo -->
<div class="absolute inset-0 bg-image z-0"></div>

<!-- Contenedor principal -->
<div class="z-10 bg-overlay text-center p-6 rounded-2xl shadow-lg">
    <img src="logo.png" alt="Logo de la institución" class="mx-auto mb-4 h-20 w-auto object-contain drop-shadow-md"/>
    <h1 class="text-2xl font-bold text-gray-900">Inicio de Sesión</h1>
    <p class="text-gray-600 text-sm mt-1 mb-5">Accede con tu correo institucional</p>

    <?php if (!empty($error)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-2 rounded mb-4 text-center text-sm">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($mensaje)): ?>
        <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-2 rounded mb-4 text-center text-sm">
            <?= htmlspecialchars($mensaje) ?>
        </div>
        <div id="status" class="text-gray-700 mt-2 text-sm"></div>

        <div class="bg-blue-50 border border-blue-200 rounded-lg p-3 mt-3 text-xs text-blue-800">
            <p class="font-semibold">📋 Información:</p>
            <p class="mt-1">• Solicitud enviada a Administrador(a)</p>
            <p>• Acceso pendiente de aprobación</p>
            <p>• Página se actualiza automáticamente</p>
        </div>
    <?php endif; ?>

    <form method="POST" action="login.php" class="space-y-4 text-left">
        <div>
            <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Correo Electrónico</label>
            <input type="email" id="email" name="email" placeholder="nombre@ejemplo.com" required
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-red-600 focus:border-red-600"/>
        </div>

        <div class="password-container">
            <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Contraseña</label>
            <div class="relative">
                <input type="password" id="password" name="password" placeholder="Ingresa tu contraseña" required
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-red-600 focus:border-red-600 pr-10"/>
                <button type="button" id="togglePassword" class="toggle-password" aria-label="Mostrar/ocultar contraseña">
                    <i class="fas fa-eye"></i>
                </button>
            </div>
        </div>

        <button type="submit" class="btn-login mt-4 w-full bg-red-600 hover:bg-red-700 text-white font-semibold py-2 rounded-lg transition">
            Iniciar Sesión
        </button>
    </form>
</div>

<script>
// Función para mostrar/ocultar contraseña
document.addEventListener('DOMContentLoaded', function() {
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    const eyeIcon = togglePassword.querySelector('i');
    
    togglePassword.addEventListener('click', function() {
        // Cambiar el tipo de input
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        
        // Cambiar el ícono
        if (type === 'text') {
            eyeIcon.classList.remove('fa-eye');
            eyeIcon.classList.add('fa-eye-slash');
            togglePassword.setAttribute('aria-label', 'Ocultar contraseña');
        } else {
            eyeIcon.classList.remove('fa-eye-slash');
            eyeIcon.classList.add('fa-eye');
            togglePassword.setAttribute('aria-label', 'Mostrar contraseña');
        }
    });
});

<?php if (!empty($mensaje)): ?>
function revisarEstado() {
    fetch('verificar_Datos.php')
    .then(response => response.json())
    .then(data => {
        const status = document.getElementById('status');
        if (data.activo === 1) {
            status.innerHTML = '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-2 rounded mb-4 text-center text-sm">✅ ¡Cuenta aprobada! Redirigiendo...</div>';
            setTimeout(() => {
                if (data.cargo === "Psicóloga") window.location.href = 'inicio_psicologa.php';
                else if (data.cargo === "Administrador(a)") window.location.href = 'inicio_subdirectora.php';
                else window.location.href = 'inicio.php';
            }, 2000);
        } else if (data.activo === 0) {
            status.innerHTML = '<div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-2 rounded mb-4 text-center text-sm">⏳ Esperando aprobación...</div>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
}

setInterval(revisarEstado, 3000);
document.addEventListener('DOMContentLoaded', revisarEstado);
<?php endif; ?>
</script>

</body>
</html>