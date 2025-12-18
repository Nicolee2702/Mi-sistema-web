<?php
session_start();
include("Conexion.php");

// Inicializar variables
$error = '';
$exito = '';
$email_registrado = '';

// Verificar si hay un usuario recién aprobado
if (isset($_GET['aprobado']) && $_GET['aprobado'] === 'si' && isset($_GET['email'])) {
    $email_aprobado = $_GET['email'];
    $exito = "✅ ¡Tu cuenta ha sido aprobada por la Administrador(a)! Ahora puedes ingresar al sistema.";
    $email_registrado = $email_aprobado;
}

// Procesar el formulario cuando se envía
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $nombre = trim($_POST['nombre']);
    $celular = trim($_POST['celular']);
    $cargo = $_POST['cargo'];
    $gradoSeccion = $_POST['gradoSeccion'];
    
    // Guardar email para posibles actualizaciones
    $email_registrado = $email;
    
    // Determinar si es Administrador
    $es_administrador = ($cargo === "Administrador(a)");

    // CORRECCIÓN IMPORTANTE: Asignar valor por defecto si está vacío
    if (empty($gradoSeccion) || $gradoSeccion === "") {
        // Si el cargo es Administrador(a) o Psicóloga, asignar valor por defecto
        if ($cargo === "Administrador(a)" || $cargo === "Psicóloga") {
            $gradoSeccion = "Todos los grados";
        } else {
            // Para Tutores, mostrar error
            $error = "❌ Debe seleccionar un grado y sección para los tutores.";
        }
    }

    // Solo continuar si no hay error
    if (empty($error)) {
        try {
            // Validar el dominio del correo electrónico
            $dominioPermitido1 = "gmail.com";
            $dominioPermitido2 = "ugelilo.edu.pe";
            
            // Extraer el dominio del correo
            $partesEmail = explode('@', $email);
            if (count($partesEmail) !== 2) {
                $error = "❌ Formato de correo electrónico inválido.";
            } else {
                $dominio = strtolower($partesEmail[1]);
                
                // Verificar si el dominio es permitido
                if ($dominio !== $dominioPermitido1 && $dominio !== $dominioPermitido2) {
                    $error = "❌ Solo se permiten correos @gmail.com o @ugelilo.edu.pe";
                } else {
                    // Verificar si el email ya existe
                    $sql_check = "SELECT id, activo FROM datos1 WHERE email = ?";
                    $stmt_check = $conexion->prepare($sql_check);
                    $stmt_check->bind_param("s", $email);
                    $stmt_check->execute();
                    $result_check = $stmt_check->get_result();

                    if ($result_check->num_rows > 0) {
                        $usuario_existente = $result_check->fetch_assoc();
                        if ($usuario_existente['activo'] == 1) {
                            $error = "✅ Este correo ya está registrado y activo. Puedes <a href='login.php' class='underline font-semibold'>iniciar sesión aquí</a>.";
                        } else {
                            $error = "❌ Este correo ya está registrado pero está pendiente de aprobación.";
                        }
                    } else {
                        // Determinar si estará activo inmediatamente
                        // SOLO Administradores están activos inmediatamente (activo = 1)
                        $activo = $es_administrador ? 1 : 0;
                        
                        // Insertar nuevo usuario
                        $sql_insert = "INSERT INTO datos1 (email, password, nombre_completo, celular, cargo, grado_seccion, activo) 
                                      VALUES (?, ?, ?, ?, ?, ?, ?)";
                        $stmt_insert = $conexion->prepare($sql_insert);
                        $stmt_insert->bind_param("ssssssi", $email, $password, $nombre, $celular, $cargo, $gradoSeccion, $activo);

                        if ($stmt_insert->execute()) {
                            $user_id = $stmt_insert->insert_id;
                            
                            // Si es Administrador, iniciar sesión automáticamente
                            if ($es_administrador) {
                                $_SESSION['usuario_id'] = $user_id;
                                $_SESSION['email'] = $email;
                                $_SESSION['nombre'] = $nombre;
                                $_SESSION['cargo'] = $cargo;
                                $_SESSION['celular'] = $celular;
                                $_SESSION['grado_seccion'] = $gradoSeccion;
                                $_SESSION['activo'] = 1;
                                
                                // ✅ REDIRECCIÓN CON MENSAJE DE ÉXITO
                                header("Location: inicio_subdirectora.php?registro=exitoso&admin=true");
                                exit();
                            } else {
                                // Para Tutores y Psicólogas, mostrar mensaje de éxito
                                $exito = "✅ Docente registrado exitosamente. Espera la aprobación del Administrador(a).";
                                $_POST = array(); // limpiar campos
                            }
                        } else {
                            $error = "❌ Error al registrar el docente: " . $stmt_insert->error;
                        }
                        $stmt_insert->close();
                    }
                    $stmt_check->close();
                }
            }
        } catch (Exception $e) {
            $error = "❌ Error en el registro: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Docentes</title>
    <link rel="icon" type="image/png" href="logo1.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <style>
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .fade-in {
            animation: fadeIn 0.5s ease-in-out;
        }
        
        .pulse-animation {
            animation: pulse 2s infinite;
        }
        
        .approved-message {
            border-left: 4px solid #10b981;
            background-color: #f0fdf4;
        }
        
        /* Estilos para el mensaje de error que desaparece */
        .error-message {
            transition: opacity 0.5s ease-in-out;
        }
    </style>
</head>

<body class="min-h-screen flex items-center justify-center p-4 relative overflow-auto">
    <!-- Fondo -->
    <div class="absolute inset-0 bg-image z-0"></div>

    <!-- Tarjeta -->
    <div class="w-full max-w-lg z-10 bg-overlay rounded-xl shadow-xl border border-gray-200 p-8">
        <div class="text-center mb-6">
            <img 
                src="logo.png" 
                alt="Logo de la institución" 
                class="mx-auto mb-4 h-20 w-auto object-contain drop-shadow-md"
            />
            <h1 class="text-2xl font-bold text-gray-900">Registro de Docentes</h1>
            
            <!-- Mostrar mensajes -->
            <?php if (!empty($exito)): ?>
                <div class="mt-4 p-4 bg-green-50 border border-green-200 rounded-lg fade-in">
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <i class="fas fa-check-circle text-green-500 text-xl"></i>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-green-800">¡Registro exitoso!</h3>
                            <div class="mt-2 text-sm text-green-700">
                                <p><?= $exito ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Información del usuario registrado -->
                    <div class="mt-4 p-3 bg-white border border-green-100 rounded-md">
                        <p class="text-sm font-medium text-gray-700">Información registrada:</p>
                        <p class="text-xs text-gray-600 mt-1">Email: <span class="font-semibold"><?= htmlspecialchars($email_registrado) ?></span></p>
                        <?php if (isset($_POST['nombre'])): ?>
                        <p class="text-xs text-gray-600">Nombre: <span class="font-semibold"><?= htmlspecialchars($_POST['nombre']) ?></span></p>
                        <?php endif; ?>
                        <?php if (isset($_POST['cargo'])): ?>
                        <p class="text-xs text-gray-600">Cargo: <span class="font-semibold"><?= htmlspecialchars($_POST['cargo']) ?></span></p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Contenedor para verificación de aprobación -->
                    <div id="estadoAprobacion" class="mt-4">
                        <div id="statusMessage" class="mb-3"></div>
                        
                        <div class="text-center">
                            <a href="login.php" id="btnLogin" class="inline-block bg-blue-600 text-white py-2 px-6 rounded-md hover:bg-blue-700 transition duration-200 font-semibold">
                                <i class="fas fa-sign-in-alt mr-2"></i> Ir al Login
                            </a>
                            
                            <!-- Botón para verificar estado -->
                            <button onclick="verificarAprobacion()" id="btnVerificar" class="ml-3 inline-block bg-gray-600 text-white py-2 px-4 rounded-md hover:bg-gray-700 transition duration-200 font-semibold text-sm">
                                <i class="fas fa-sync-alt mr-1"></i> Verificar Aprobación
                            </button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="mt-4 p-3 bg-red-100 border border-red-400 text-red-700 rounded fade-in">
                    <?= $error ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- FORMULARIO (solo mostrar si no hay éxito) -->
        <?php if (empty($exito)): ?>
        <form action="index_registro.php" method="POST" class="space-y-4" onsubmit="return validarFormulario()" id="formRegistro">

            <!-- Correo -->
            <div class="space-y-2">
                <label for="email" class="block text-sm font-medium text-gray-700">Correo Electrónico</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="nombre@gmail.com o nombre@ugelilo.edu.pe"
                    required
                    value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500"
                    onblur="validarCorreoEnTiempoReal()"
                />
                <p class="text-xs text-gray-500">Solo se permiten correos @gmail.com o @ugelilo.edu.pe</p>
                <div id="mensajeCorreo" class="text-xs mt-1"></div>
            </div>

            <!-- Contraseña -->
            <div class="space-y-2">
                <label for="password" class="block text-sm font-medium text-gray-700">Crear Contraseña</label>
                <div class="relative">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Ingresa tu contraseña"
                        required
                        minlength="6"
                        class="w-full px-3 py-2 pr-10 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500"
                    />
                    <button 
                        type="button" 
                        id="togglePassword"
                        class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 focus:outline-none"
                    >
                        <i class="far fa-eye"></i>
                    </button>
                </div>
                <p class="text-xs text-gray-500">Mínimo 6 caracteres</p>
            </div>

            <!-- Nombre -->
            <div class="space-y-2">
                <label for="nombre" class="block text-sm font-medium text-gray-700">Nombre y Apellidos</label>
                <input
                    type="text"
                    id="nombre"
                    name="nombre"
                    placeholder="Ej: Juan Pérez García"
                    required
                    value="<?= isset($_POST['nombre']) ? htmlspecialchars($_POST['nombre']) : '' ?>"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500"
                />
            </div>

            <!-- Celular -->
            <div class="space-y-2">
                <label for="celular" class="block text-sm font-medium text-gray-700">Número de Celular</label>
                <input
                    type="tel"
                    id="celular"
                    name="celular"
                    placeholder="Ej: 987654321"
                    pattern="[0-9]{9}"
                    maxlength="9"
                    required
                    value="<?= isset($_POST['celular']) ? htmlspecialchars($_POST['celular']) : '' ?>"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500"
                />
                <p class="text-xs text-gray-500">Debe contener 9 dígitos.</p>
            </div>

            <!-- Cargo -->
            <div class="space-y-2">
                <label for="cargo" class="block text-sm font-medium text-gray-700">Cargo</label>
                <select
                    id="cargo"
                    name="cargo"
                    required
                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500"
                    onchange="mostrarAdvertenciaAdmin(this)"
                >
                    <option value="">Selecciona un cargo</option>
                    <option value="Tutor" <?= (isset($_POST['cargo']) && $_POST['cargo'] == 'Tutor') ? 'selected' : '' ?>>Tutor</option>
                    <option value="Psicóloga" <?= (isset($_POST['cargo']) && $_POST['cargo'] == 'Psicóloga') ? 'selected' : '' ?>>Psicóloga</option>
                    <option value="Administrador(a)" <?= (isset($_POST['cargo']) && $_POST['cargo'] == 'Administrador(a)') ? 'selected' : '' ?>>Administrador(a)</option>
                </select>
                <p class="text-xs text-gray-500" id="infoCargo"></p>
            </div>

            <!-- Grado y Sección (SOLO para Tutores) -->
            <div class="space-y-2" id="gradoSeccionContainer">
                <label for="gradoSeccion" class="block text-sm font-medium text-gray-700">Grado y Sección</label>
                <select
                    id="gradoSeccion"
                    name="gradoSeccion"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500"
                >
                    <option value="">Selecciona grado y sección</option>
                    <optgroup label="1° Grado">
                        <option value="1A" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '1A') ? 'selected' : '' ?>>1A</option>
                        <option value="1B" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '1B') ? 'selected' : '' ?>>1B</option>
                        <option value="1C" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '1C') ? 'selected' : '' ?>>1C</option>
                        <option value="1D" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '1D') ? 'selected' : '' ?>>1D</option>
                        <option value="1E" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '1E') ? 'selected' : '' ?>>1E</option>
                        <option value="1F" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '1F') ? 'selected' : '' ?>>1F</option>
                    </optgroup>
                    <optgroup label="2° Grado">
                        <option value="2A" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '2A') ? 'selected' : '' ?>>2A</option>
                        <option value="2B" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '2B') ? 'selected' : '' ?>>2B</option>
                        <option value="2C" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '2C') ? 'selected' : '' ?>>2C</option>
                        <option value="2D" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '2D') ? 'selected' : '' ?>>2D</option>
                        <option value="2E" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '2E') ? 'selected' : '' ?>>2E</option>
                    </optgroup>
                    <optgroup label="3° Grado">
                        <option value="3A" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '3A') ? 'selected' : '' ?>>3A</option>
                        <option value="3B" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '3B') ? 'selected' : '' ?>>3B</option>
                        <option value="3C" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '3C') ? 'selected' : '' ?>>3C</option>
                        <option value="3D" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '3D') ? 'selected' : '' ?>>3D</option>
                        <option value="3E" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '3E') ? 'selected' : '' ?>>3E</option>
                    </optgroup>
                    <optgroup label="4° Grado">
                        <option value="4A" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '4A') ? 'selected' : '' ?>>4A</option>
                        <option value="4B" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '4B') ? 'selected' : '' ?>>4B</option>
                        <option value="4C" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '4C') ? 'selected' : '' ?>>4C</option>
                        <option value="4D" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '4D') ? 'selected' : '' ?>>4D</option>
                        <option value="4E" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '4E') ? 'selected' : '' ?>>4E</option>
                    </optgroup>
                    <optgroup label="5° Grado">
                        <option value="5A" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '5A') ? 'selected' : '' ?>>5A</option>
                        <option value="5B" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '5B') ? 'selected' : '' ?>>5B</option>
                        <option value="5C" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '5C') ? 'selected' : '' ?>>5C</option>
                        <option value="5D" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '5D') ? 'selected' : '' ?>>5D</option>
                        <option value="5E" <?= (isset($_POST['gradoSeccion']) && $_POST['gradoSeccion'] == '5E') ? 'selected' : '' ?>>5E</option>
                    </optgroup>
                </select>
                <div id="mensajeGradoSeccion" class="text-xs mt-1 text-gray-500">
                    Solo para tutores. Administradores y psicólogas tendrán "Todos los grados" automáticamente.
                </div>
            </div>

            <!-- Botón -->
            <button 
                type="submit" 
                class="w-full bg-red-700 text-white py-2 px-4 rounded-md hover:bg-red-800 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition duration-200 font-semibold">
                Registrar Docente
            </button>
        </form>
        <?php endif; ?>

        <!-- Enlace para ir al login -->
        <div class="mt-6 text-center">
            <p class="text-sm text-gray-600">
                ¿Ya tienes cuenta? 
                <a href="login.php" class="text-red-700 hover:text-red-800 font-medium">
                    Inicia sesión aquí
                </a>
            </p>
        </div>
    </div>

    <!-- SCRIPT -->
    <script>
        const cargoSelect = document.getElementById("cargo");
        const gradoSeccionSelect = document.getElementById("gradoSeccion");
        const gradoSeccionContainer = document.getElementById("gradoSeccionContainer");
        const mensajeGradoSeccion = document.getElementById("mensajeGradoSeccion");
        const infoCargo = document.getElementById("infoCargo");

        // Variable para almacenar el email registrado
        let emailRegistrado = '<?= $email_registrado ?>';
        let verificacionEnProgreso = false;
        let intervaloVerificacion = null;

        // Función para verificar si el usuario ha sido aprobado
        function verificarAprobacion() {
            if (!emailRegistrado || verificacionEnProgreso) {
                return;
            }
            
            verificacionEnProgreso = true;
            const btnVerificar = document.getElementById('btnVerificar');
            const originalText = btnVerificar.innerHTML;
            btnVerificar.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Verificando...';
            btnVerificar.disabled = true;
            
            // Mostrar mensaje de verificación
            const statusMessage = document.getElementById('statusMessage');
            statusMessage.innerHTML = '<div class="p-2 bg-blue-100 text-blue-700 rounded text-sm"><i class="fas fa-spinner fa-spin mr-1"></i> Verificando estado de aprobación...</div>';
            
            // Hacer la solicitud AJAX
            fetch('verificar_estado_registro.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'email=' + encodeURIComponent(emailRegistrado)
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Error en la red');
                }
                return response.json();
            })
            .then(data => {
                const statusMessage = document.getElementById('statusMessage');
                const btnLogin = document.getElementById('btnLogin');
                const btnVerificar = document.getElementById('btnVerificar');
                
                if (data.error) {
                    // Si hay error, eliminar el mensaje después de 3 segundos
                    statusMessage.innerHTML = '<div class="p-2 bg-red-100 text-red-700 rounded text-sm error-message">❌ ' + data.error + '</div>';
                    
                    // Eliminar el mensaje de error después de 3 segundos
                    setTimeout(() => {
                        if (statusMessage) {
                            statusMessage.innerHTML = '';
                        }
                    }, 3000);
                    
                } else if (data.activo === 1) {
                    // Usuario aprobado
                    statusMessage.innerHTML = '<div class="p-3 bg-green-100 border border-green-300 rounded text-sm approved-message fade-in">' +
                        '<div class="flex items-center">' +
                        '<i class="fas fa-check-circle text-green-500 text-lg mr-2"></i>' +
                        '<div>' +
                        '<p class="font-semibold text-green-800">¡Cuenta aprobada!</p>' +
                        '<p class="text-green-700">La Administrador(a) ha aprobado tu cuenta. Ya puedes ingresar al sistema.</p>' +
                        '</div>' +
                        '</div>' +
                        '</div>';
                    
                    // Hacer que el botón de login sea más prominente
                    btnLogin.classList.remove('bg-blue-600');
                    btnLogin.classList.add('bg-green-600', 'pulse-animation');
                    btnLogin.innerHTML = '<i class="fas fa-sign-in-alt mr-2"></i> ¡Ingresar ahora!';
                    
                    // Ocultar botón de verificar
                    if (btnVerificar) {
                        btnVerificar.style.display = 'none';
                    }
                    
                    // Detener la verificación automática
                    if (intervaloVerificacion) {
                        clearInterval(intervaloVerificacion);
                        intervaloVerificacion = null;
                    }
                    
                    // Mostrar notificación automáticamente
                    mostrarNotificacionAprobacion();
                    
                } else if (data.activo === 0) {
                    // Usuario aún pendiente
                    statusMessage.innerHTML = '<div class="p-2 bg-yellow-100 text-yellow-700 rounded text-sm">' +
                        '<i class="fas fa-clock mr-1"></i> Tu cuenta aún está pendiente de aprobación por la Administrador(a).</div>';
                }
                
                // Restaurar botón de verificar
                if (btnVerificar) {
                    btnVerificar.innerHTML = originalText;
                    btnVerificar.disabled = false;
                }
                
                verificacionEnProgreso = false;
            })
            .catch(error => {
                console.error('Error:', error);
                const statusMessage = document.getElementById('statusMessage');
                const btnVerificar = document.getElementById('btnVerificar');
                
                // Mostrar mensaje de error que desaparece automáticamente
                if (statusMessage) {
                    statusMessage.innerHTML = '<div class="p-2 bg-red-100 text-red-700 rounded text-sm error-message">❌ Error de conexión. Verifica tu internet.</div>';
                    
                    // Eliminar el mensaje de error después de 3 segundos
                    setTimeout(() => {
                        if (statusMessage) {
                            statusMessage.innerHTML = '';
                        }
                    }, 3000);
                }
                
                // Restaurar botón de verificar
                if (btnVerificar) {
                    btnVerificar.innerHTML = '<i class="fas fa-sync-alt mr-1"></i> Verificar Aprobación';
                    btnVerificar.disabled = false;
                }
                
                verificacionEnProgreso = false;
            });
        }

        // Función para mostrar notificación de aprobación
        function mostrarNotificacionAprobacion() {
            // Crear elemento de notificación
            const notification = document.createElement('div');
            notification.className = 'fixed top-4 right-4 bg-green-500 text-white p-4 rounded-lg shadow-lg z-50 fade-in';
            notification.innerHTML = `
                <div class="flex items-center">
                    <i class="fas fa-check-circle text-xl mr-3"></i>
                    <div>
                        <p class="font-semibold">¡Cuenta aprobada!</p>
                        <p class="text-sm">Ya puedes ingresar al sistema.</p>
                    </div>
                </div>
            `;
            
            document.body.appendChild(notification);
            
            // Remover notificación después de 5 segundos
            setTimeout(() => {
                notification.classList.add('opacity-0', 'transition-opacity', 'duration-500');
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.parentNode.removeChild(notification);
                    }
                }, 500);
            }, 5000);
        }

        // Función para iniciar verificación automática si hay un email registrado
        function iniciarVerificacionAutomatica() {
            if (emailRegistrado) {
                // Verificar inmediatamente
                setTimeout(verificarAprobacion, 1000);
                
                // Configurar verificación automática cada 15 segundos
                intervaloVerificacion = setInterval(verificarAprobacion, 15000);
            }
        }

        // Función para manejar el cambio de cargo
        function manejarCambioCargo() {
            const cargoSeleccionado = cargoSelect.value;
            
            if (cargoSeleccionado === "Psicóloga" || cargoSeleccionado === "Administrador(a)") {
                // Ocultar el campo de grado/sección
                gradoSeccionContainer.style.display = "none";
                gradoSeccionSelect.required = false;
                gradoSeccionSelect.value = ""; // Limpiar selección
                mensajeGradoSeccion.textContent = "Para " + cargoSeleccionado + " se asignará automáticamente 'Todos los grados'";
                mensajeGradoSeccion.className = "text-xs mt-1 text-green-600";
            } else if (cargoSeleccionado === "Tutor") {
                // Mostrar el campo de grado/sección como requerido
                gradoSeccionContainer.style.display = "block";
                gradoSeccionSelect.required = true;
                mensajeGradoSeccion.textContent = "Selecciona el grado y sección asignada al tutor";
                mensajeGradoSeccion.className = "text-xs mt-1 text-gray-500";
            } else {
                // Si no hay cargo seleccionado, ocultar el campo
                gradoSeccionContainer.style.display = "none";
                gradoSeccionSelect.required = false;
                mensajeGradoSeccion.textContent = "Selecciona un cargo primero";
                mensajeGradoSeccion.className = "text-xs mt-1 text-gray-500";
            }
        }

        // Event listener para el cambio de cargo
        if (cargoSelect) {
            cargoSelect.addEventListener("change", manejarCambioCargo);
        }

        // Inicializar al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            if (cargoSelect) {
                manejarCambioCargo();
                
                // Si ya hay un cargo seleccionado (en caso de recarga de página)
                if (cargoSelect.value) {
                    manejarCambioCargo();
                }
            }
            
            // Iniciar verificación automática si hay éxito
            if (emailRegistrado) {
                iniciarVerificacionAutomatica();
            }
        });

        // Función para validar todo el formulario
        function validarFormulario() {
            const cargo = cargoSelect.value;
            const gradoSeccion = gradoSeccionSelect.value;
            const password = document.getElementById('password').value;
            
            // Validar correo primero
            if (!validarCorreo()) {
                return false;
            }
            
            // Validar contraseña
            if (password.length < 6) {
                alert("❌ La contraseña debe tener al menos 6 caracteres.");
                return false;
            }
            
            // Validar que si es Tutor, tenga grado/sección seleccionado
            if (cargo === "Tutor" && (gradoSeccion === "" || gradoSeccion === null)) {
                alert("❌ Debe seleccionar un grado y sección para el tutor.");
                return false;
            }
            
            // Confirmación especial para Administradores
            if (cargo === "Administrador(a)") {
                const confirmacion = confirm("⚠️ ATENCIÓN: Estás registrando un Administrador.\n\n• Acceso inmediato al sistema\n• Privilegios completos\n\n¿Estás seguro de continuar?");
                if (!confirmacion) {
                    return false;
                }
            } else {
                const confirmacion = confirm("¿Estás seguro de registrar este docente?\n\nEl docente deberá esperar la aprobación del Administrador(a) para poder acceder al sistema.");
                if (!confirmacion) {
                    return false;
                }
            }
            
            return true;
        }

        // Función para validar el correo en tiempo real
        function validarCorreoEnTiempoReal() {
            const email = document.getElementById('email').value;
            const mensajeCorreo = document.getElementById('mensajeCorreo');
            
            if (email === '') {
                mensajeCorreo.textContent = '';
                mensajeCorreo.className = 'text-xs mt-1';
                return;
            }
            
            const dominiosPermitidos = ['gmail.com', 'ugelilo.edu.pe'];
            const partes = email.split('@');
            
            if (partes.length !== 2) {
                mensajeCorreo.textContent = '❌ Formato de correo inválido';
                mensajeCorreo.className = 'text-xs mt-1 text-red-600';
                return false;
            }
            
            const dominio = partes[1].toLowerCase();
            
            if (!dominiosPermitidos.includes(dominio)) {
                mensajeCorreo.textContent = '❌ Solo se permiten correos @gmail.com o @ugelilo.edu.pe';
                mensajeCorreo.className = 'text-xs mt-1 text-red-600';
                return false;
            } else {
                mensajeCorreo.textContent = '✅ Correo válido';
                mensajeCorreo.className = 'text-xs mt-1 text-green-600';
                return true;
            }
        }

        // Función para validar antes de enviar el formulario
        function validarCorreo() {
            const email = document.getElementById('email').value;
            const dominiosPermitidos = ['gmail.com', 'ugelilo.edu.pe'];
            const partes = email.split('@');
            
            if (partes.length !== 2) {
                alert('❌ Formato de correo electrónico inválido.');
                return false;
            }
            
            const dominio = partes[1].toLowerCase();
            
            if (!dominiosPermitidos.includes(dominio)) {
                alert('❌ Solo se permiten correos @gmail.com o @ugelilo.edu.pe');
                return false;
            }
            
            return true;
        }

        // Función para mostrar/ocultar contraseña
        document.addEventListener('DOMContentLoaded', function() {
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            
            if (togglePassword && passwordInput) {
                const eyeIcon = togglePassword.querySelector('i');
                
                togglePassword.addEventListener('click', function() {
                    // Cambiar el tipo de input
                    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordInput.setAttribute('type', type);
                    
                    // Cambiar el ícono
                    if (type === 'text') {
                        eyeIcon.classList.remove('fa-eye');
                        eyeIcon.classList.add('fa-eye-slash');
                        togglePassword.classList.remove('text-gray-400');
                        togglePassword.classList.add('text-red-600');
                    } else {
                        eyeIcon.classList.remove('fa-eye-slash');
                        eyeIcon.classList.add('fa-eye');
                        togglePassword.classList.remove('text-red-600');
                        togglePassword.classList.add('text-gray-400');
                    }
                });
            }
        });
    </script>
</body>
</html>