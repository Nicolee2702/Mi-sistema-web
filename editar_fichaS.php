<?php
// Sesión específica para subdirectora
session_name('Administrador(a)');
session_start();

if (!isset($_SESSION["email"]) || $_SESSION["cargo"] !== 'Administrador(a)') {
    header("Location: login.php");
    exit();
}

$nombre = explode(" ", $_SESSION["nombre"])[0];
$email = $_SESSION["email"];
$cargo = $_SESSION["cargo"];
$gradoSeccion = $_SESSION["grado_seccion"] ?? "";
$celular = $_SESSION["celular"];

require 'conexion.php';

$mensaje = "";
$error = "";

// Verificar si se está editando un estudiante existente
$id_estudiante = isset($_GET['id']) ? intval($_GET['id']) : 0;
$estudiante = null;

if ($id_estudiante > 0) {
    // Obtener datos del estudiante existente
    $sql = "SELECT * FROM ficha_estudiante2 WHERE id = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id_estudiante);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $estudiante = $result->fetch_assoc();
    } else {
        $error = "Estudiante no encontrado.";
    }
    $stmt->close();
}

// Procesar el formulario cuando se envía
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Recoger y sanitizar datos del formulario
    $dni = trim($_POST['dni']);
    $nombre_completo = trim($_POST['nombre_completo']);
    $grado = $_POST['grado'];
    $seccion = $_POST['seccion'];
    $fecha_nacimiento = $_POST['fecha_nacimiento'];
    $edad = intval($_POST['edad']);
    $sexo = $_POST['sexo'];
    $lugar_nacimiento = trim($_POST['lugar_nacimiento']);
    $celular_est = trim($_POST['celular']);
    $domicilio = trim($_POST['domicilio']);
    $contacto_emergencia = trim($_POST['contacto_emergencia']);
    
    // Datos del padre
    $padre_nombre = trim($_POST['padre_nombre']);
    $padre_edad = intval($_POST['padre_edad']);
    $padre_instruccion = trim($_POST['padre_instruccion']);
    $padre_ocupacion = trim($_POST['padre_ocupacion']);
    $padre_celular = trim($_POST['padre_celular']);
    
    // Datos de la madre
    $madre_nombre = trim($_POST['madre_nombre']);
    $madre_edad = intval($_POST['madre_edad']);
    $madre_instruccion = trim($_POST['madre_instruccion']);
    $madre_ocupacion = trim($_POST['madre_ocupacion']);
    $madre_celular = trim($_POST['madre_celular']);
    
    // Entorno familiar
    $convivencia = trim($_POST['convivencia']);
    $situacion_entorno_familiar = trim($_POST['situacion_entorno_familiar']);
    $problemas = trim($_POST['problemas']);
    $deficiencia_comunicacion_hogar = trim($_POST['deficiencia_comunicacion_hogar']);
    $apoyo_tareas = trim($_POST['apoyo_tareas']);
    
    // Comentarios y diagnóstico
    $comentario_psicologa = trim($_POST['comentario_psicologa']);
    $diagnostico = trim($_POST['diagnostico']);
    
    // Validaciones básicas
    if (empty($dni) || empty($nombre_completo) || empty($grado) || empty($seccion)) {
        $error = "Los campos DNI, Nombre Completo, Grado y Sección son obligatorios.";
    } elseif (!preg_match('/^[0-9]{8}$/', $dni)) {
        $error = "El DNI debe tener 8 dígitos numéricos.";
    } else {
        try {
            if ($id_estudiante > 0) {
                // ACTUALIZAR estudiante existente
                $sql = "UPDATE ficha_estudiante2 SET 
                        dni = ?, nombre_completo = ?, edad = ?, grado = ?, seccion = ?, 
                        sexo = ?, fecha_nacimiento = ?, lugar_nacimiento = ?, celular = ?, 
                        domicilio = ?, contacto_emergencia = ?, padre_nombre = ?, 
                        padre_edad = ?, padre_instruccion = ?, padre_ocupacion = ?, 
                        padre_celular = ?, madre_nombre = ?, madre_edad = ?, 
                        madre_instruccion = ?, madre_ocupacion = ?, madre_celular = ?, 
                        convivencia = ?, situacion_entorno_familiar = ?, problemas = ?, 
                        deficiencia_comunicacion_hogar = ?, apoyo_tareas = ?, 
                        comentario_psicologa = ?, diagnostico = ?, fecha_actualizacion = NOW()
                        WHERE id = ?";
                
                $stmt = $conexion->prepare($sql);
                $stmt->bind_param("ssisssssssssissssisissssssssi", 
                    $dni, $nombre_completo, $edad, $grado, $seccion,
                    $sexo, $fecha_nacimiento, $lugar_nacimiento, $celular_est,
                    $domicilio, $contacto_emergencia, $padre_nombre,
                    $padre_edad, $padre_instruccion, $padre_ocupacion,
                    $padre_celular, $madre_nombre, $madre_edad,
                    $madre_instruccion, $madre_ocupacion, $madre_celular,
                    $convivencia, $situacion_entorno_familiar, $problemas,
                    $deficiencia_comunicacion_hogar, $apoyo_tareas,
                    $comentario_psicologa, $diagnostico, $id_estudiante
                );
            } else {
                // INSERTAR nuevo estudiante
                $sql = "INSERT INTO ficha_estudiante2 (
                        dni, nombre_completo, edad, grado, seccion, sexo, 
                        fecha_nacimiento, lugar_nacimiento, celular, domicilio, 
                        contacto_emergencia, padre_nombre, padre_edad, padre_instruccion, 
                        padre_ocupacion, padre_celular, madre_nombre, madre_edad, 
                        madre_instruccion, madre_ocupacion, madre_celular, convivencia, 
                        situacion_entorno_familiar, problemas, deficiencia_comunicacion_hogar, 
                        apoyo_tareas, comentario_psicologa, diagnostico, fecha_registro
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                
                $stmt = $conexion->prepare($sql);
                $stmt->bind_param("ssisssssssssissssisissssssss", 
                    $dni, $nombre_completo, $edad, $grado, $seccion,
                    $sexo, $fecha_nacimiento, $lugar_nacimiento, $celular_est,
                    $domicilio, $contacto_emergencia, $padre_nombre,
                    $padre_edad, $padre_instruccion, $padre_ocupacion,
                    $padre_celular, $madre_nombre, $madre_edad,
                    $madre_instruccion, $madre_ocupacion, $madre_celular,
                    $convivencia, $situacion_entorno_familiar, $problemas,
                    $deficiencia_comunicacion_hogar, $apoyo_tareas,
                    $comentario_psicologa, $diagnostico
                );
            }
            
            if ($stmt->execute()) {
                $mensaje = $id_estudiante > 0 ? "Estudiante actualizado correctamente." : "Estudiante registrado correctamente.";
                
                // Redirigir después de 2 segundos si es nuevo registro
                if ($id_estudiante == 0) {
                    echo "<script>
                        setTimeout(function() {
                            window.location.href = 'estudiantes_S.php';
                        }, 2000);
                    </script>";
                }
            } else {
                $error = "Error al " . ($id_estudiante > 0 ? "actualizar" : "registrar") . " el estudiante: " . $stmt->error;
            }
            
            $stmt->close();
            
        } catch (Exception $e) {
            $error = "Error en la operación: " . $e->getMessage();
        }
    }
}

$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $id_estudiante > 0 ? 'Editar' : 'Agregar'; ?> Estudiante - Psicóloga</title>
    <link rel="icon" type="image/png" href="logo1.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f8f9fa;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* HEADER COMPACTO CON SEPARACIÓN DE 3CM */
        .top-section { 
            display: flex; 
            align-items: center; 
            width: 100%; 
            box-shadow: 0 3px 10px rgba(0,0,0,0.1); 
            gap: 30px; /* 3CM DE SEPARACIÓN ENTRE LOGO Y CONTENIDO */
            padding: 0 15px; /* PADDING GENERAL */
            height: 80px;
            background: #f8f9fa; /* FONDO GENERAL DEL HEADER */
        }
        .topbar { 
            width: 180px; 
            height: 65px; /* ALTURA REDUCIDA PARA MEJOR PROPORCIÓN */
            background-color: #0b1d3a; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            position: relative; 
            border-radius: 8px; /* BORDE REDONDEADO */
            flex-shrink: 0;
            margin-left: 10px; /* ESPACIO ADICIONAL DEL LADO IZQUIERDO */
        }
        .topbar img.logo { width: 60px; height: auto; }
        .x-btn { 
            position: absolute; 
            top: 8px; 
            left: 8px; 
            width: 20px; 
            height: 20px; 
            cursor: pointer; 
            transition: transform 0.2s ease; 
        }
        .x-btn:hover { transform: scale(1.15); }

        /* CONTENEDOR PRINCIPAL CON FONDO ROJO */
        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex: 1;
            background: #a30000; /* FONDO ROJO SOLO AQUÍ */
            height: 65px; /* MISMA ALTURA QUE EL LOGO */
            padding: 0 20px; /* PADDING SOLO EN ESTE CONTENEDOR */
            border-radius: 8px; /* BORDE REDONDEADO */
            margin-right: 10px; /* ESPACIO ADICIONAL DEL LADO DERECHO */
        }

        .header-title {
            flex-shrink: 0;
        }

        .header-title h1 {
            font-size: 1.4em;
            font-weight: 600;
            color: white; /* TEXTO BLANCO SOBRE FONDO ROJO */
            white-space: nowrap;
        }

        /* CONTENIDO PRINCIPAL */
        .content { 
            flex: 1; 
            padding: 30px; 
            background: #fff; 
            margin: 20px auto; 
            width: 95%; 
            border-radius: 12px; 
            box-shadow: 0 4px 10px rgba(0,0,0,0.05); 
        }

        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.9em;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .form-section {
            margin-bottom: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #a30000;
        }

        .section-title {
            color: #a30000;
            font-size: 1.2em;
            font-weight: 600;
            margin-bottom: 15px;
            padding-bottom: 8px;
            border-bottom: 2px solid #a30000;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #333;
            font-size: 0.9em;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #e9ecef;
            border-radius: 6px;
            font-size: 0.9em;
            transition: border-color 0.3s;
            background: white;
            font-family: 'Poppins', sans-serif;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #a30000;
            box-shadow: 0 0 0 2px rgba(163, 0, 0, 0.1);
        }

        .form-group input:required {
            border-left: 3px solid #a30000;
        }

        .btn-group {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 6px;
            font-size: 0.95em;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #a30000;
            color: white;
        }

        .btn-primary:hover {
            background: #7a0000;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .top-section {
                flex-direction: column;
                height: auto;
                gap: 10px;
                padding: 10px;
            }
            
            .topbar {
                width: 100%;
                margin: 0;
            }
            
            .header-content {
                flex-direction: column;
                height: auto;
                padding: 15px;
                gap: 15px;
            }
            
            .content {
                padding: 15px;
                width: 100%;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .btn-group {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- HEADER CON LAS DOS BARRAS (AZUL Y ROJO) -->
    <div class="top-section">
        <!-- LOGO AZUL SEPARADO -->
        <div class="topbar">
            <img src="cerrar_ventana-.png" class="x-btn" onclick="window.location.href='estudiantes_S.php'">
            <img src="logo1.png" class="logo">
        </div>

        <!-- CONTENIDO CON FONDO ROJO -->
        <div class="header-content">
            <div class="header-title">
                <h1><?php echo $id_estudiante > 0 ? 'Editar Estudiante' : 'Agregar Nuevo Estudiante'; ?></h1>
            </div>
        </div>
    </div>

    <div class="content">
        <?php if (!empty($mensaje)): ?>
            <div class="alert alert-success">
                <?php echo $mensaje; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <!-- Datos Personales del Estudiante -->
            <div class="form-section">
                <h2 class="section-title">Datos Personales del Estudiante</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="dni">DNI *</label>
                        <input type="text" id="dni" name="dni" required 
                               value="<?php echo htmlspecialchars($estudiante['dni'] ?? ''); ?>"
                               maxlength="8" pattern="[0-9]{8}">
                    </div>

                    <div class="form-group">
                        <label for="nombre_completo">Nombre Completo *</label>
                        <input type="text" id="nombre_completo" name="nombre_completo" required
                               value="<?php echo htmlspecialchars($estudiante['nombre_completo'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="edad">Edad</label>
                        <input type="number" id="edad" name="edad" min="5" max="18"
                               value="<?php echo $estudiante['edad'] ?? ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="grado">Grado *</label>
                        <select id="grado" name="grado" required>
                            <option value="">Seleccionar Grado</option>
                            <option value="1" <?php echo ($estudiante['grado'] ?? '') == '1' ? 'selected' : ''; ?>>1°</option>
                            <option value="2" <?php echo ($estudiante['grado'] ?? '') == '2' ? 'selected' : ''; ?>>2°</option>
                            <option value="3" <?php echo ($estudiante['grado'] ?? '') == '3' ? 'selected' : ''; ?>>3°</option>
                            <option value="4" <?php echo ($estudiante['grado'] ?? '') == '4' ? 'selected' : ''; ?>>4°</option>
                            <option value="5" <?php echo ($estudiante['grado'] ?? '') == '5' ? 'selected' : ''; ?>>5°</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="seccion">Sección *</label>
                        <select id="seccion" name="seccion" required>
                            <option value="">Seleccionar Sección</option>
                            <option value="A" <?php echo ($estudiante['seccion'] ?? '') == 'A' ? 'selected' : ''; ?>>A</option>
                            <option value="B" <?php echo ($estudiante['seccion'] ?? '') == 'B' ? 'selected' : ''; ?>>B</option>
                            <option value="C" <?php echo ($estudiante['seccion'] ?? '') == 'C' ? 'selected' : ''; ?>>C</option>
                            <option value="D" <?php echo ($estudiante['seccion'] ?? '') == 'D' ? 'selected' : ''; ?>>D</option>
                            <option value="E" <?php echo ($estudiante['seccion'] ?? '') == 'E' ? 'selected' : ''; ?>>E</option>
                            <option value="F" <?php echo ($estudiante['seccion'] ?? '') == 'F' ? 'selected' : ''; ?>>F</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="sexo">Sexo</label>
                        <select id="sexo" name="sexo">
                            <option value="">Seleccionar</option>
                            <option value="Masculino" <?php echo ($estudiante['sexo'] ?? '') == 'Masculino' ? 'selected' : ''; ?>>Masculino</option>
                            <option value="Femenino" <?php echo ($estudiante['sexo'] ?? '') == 'Femenino' ? 'selected' : ''; ?>>Femenino</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="fecha_nacimiento">Fecha de Nacimiento</label>
                        <input type="date" id="fecha_nacimiento" name="fecha_nacimiento"
                               value="<?php echo $estudiante['fecha_nacimiento'] ?? ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="lugar_nacimiento">Lugar de Nacimiento</label>
                        <input type="text" id="lugar_nacimiento" name="lugar_nacimiento"
                               value="<?php echo htmlspecialchars($estudiante['lugar_nacimiento'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="celular">Celular</label>
                        <input type="tel" id="celular" name="celular"
                               value="<?php echo htmlspecialchars($estudiante['celular'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="domicilio">Domicilio</label>
                        <input type="text" id="domicilio" name="domicilio"
                               value="<?php echo htmlspecialchars($estudiante['domicilio'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="contacto_emergencia">Contacto de Emergencia</label>
                        <input type="text" id="contacto_emergencia" name="contacto_emergencia"
                               value="<?php echo htmlspecialchars($estudiante['contacto_emergencia'] ?? ''); ?>">
                    </div>
                </div>
            </div>

            <!-- Datos del Padre -->
            <div class="form-section">
                <h2 class="section-title">Datos del Padre</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="padre_nombre">Nombre Completo</label>
                        <input type="text" id="padre_nombre" name="padre_nombre"
                               value="<?php echo htmlspecialchars($estudiante['padre_nombre'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="padre_edad">Edad</label>
                        <input type="number" id="padre_edad" name="padre_edad" min="18" max="80"
                               value="<?php echo $estudiante['padre_edad'] ?? ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="padre_instruccion">Instrucción</label>
                        <input type="text" id="padre_instruccion" name="padre_instruccion"
                               value="<?php echo htmlspecialchars($estudiante['padre_instruccion'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="padre_ocupacion">Ocupación</label>
                        <input type="text" id="padre_ocupacion" name="padre_ocupacion"
                               value="<?php echo htmlspecialchars($estudiante['padre_ocupacion'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="padre_celular">Celular</label>
                        <input type="tel" id="padre_celular" name="padre_celular"
                               value="<?php echo htmlspecialchars($estudiante['padre_celular'] ?? ''); ?>">
                    </div>
                </div>
            </div>

            <!-- Datos de la Madre -->
            <div class="form-section">
                <h2 class="section-title">Datos de la Madre</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="madre_nombre">Nombre Completo</label>
                        <input type="text" id="madre_nombre" name="madre_nombre"
                               value="<?php echo htmlspecialchars($estudiante['madre_nombre'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="madre_edad">Edad</label>
                        <input type="number" id="madre_edad" name="madre_edad" min="18" max="80"
                               value="<?php echo $estudiante['madre_edad'] ?? ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="madre_instruccion">Instrucción</label>
                        <input type="text" id="madre_instruccion" name="madre_instruccion"
                               value="<?php echo htmlspecialchars($estudiante['madre_instruccion'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="madre_ocupacion">Ocupación</label>
                        <input type="text" id="madre_ocupacion" name="madre_ocupacion"
                               value="<?php echo htmlspecialchars($estudiante['madre_ocupacion'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="madre_celular">Celular</label>
                        <input type="tel" id="madre_celular" name="madre_celular"
                               value="<?php echo htmlspecialchars($estudiante['madre_celular'] ?? ''); ?>">
                    </div>
                </div>
            </div>

            <!-- Entorno Familiar -->
            <div class="form-section">
                <h2 class="section-title">Entorno Familiar</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="convivencia">Convivencia</label>
                        <textarea id="convivencia" name="convivencia"><?php echo htmlspecialchars($estudiante['convivencia'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="situacion_entorno_familiar">Situación del Entorno Familiar</label>
                        <textarea id="situacion_entorno_familiar" name="situacion_entorno_familiar"><?php echo htmlspecialchars($estudiante['situacion_entorno_familiar'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="problemas">Problemas</label>
                        <textarea id="problemas" name="problemas"><?php echo htmlspecialchars($estudiante['problemas'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="deficiencia_comunicacion_hogar">Deficiencia de Comunicación en el Hogar</label>
                        <textarea id="deficiencia_comunicacion_hogar" name="deficiencia_comunicacion_hogar"><?php echo htmlspecialchars($estudiante['deficiencia_comunicacion_hogar'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="apoyo_tareas">Apoyo en Tareas</label>
                        <textarea id="apoyo_tareas" name="apoyo_tareas"><?php echo htmlspecialchars($estudiante['apoyo_tareas'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Comentarios y Diagnóstico -->
            <div class="form-section">
                <h2 class="section-title">Comentarios y Diagnóstico</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="comentario_psicologa">Comentario de la Psicóloga</label>
                        <textarea id="comentario_psicologa" name="comentario_psicologa"><?php echo htmlspecialchars($estudiante['comentario_psicologa'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="diagnostico">Diagnóstico</label>
                        <textarea id="diagnostico" name="diagnostico"><?php echo htmlspecialchars($estudiante['diagnostico'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>

            <div class="btn-group">
                <button type="button" class="btn btn-secondary" onclick="window.location.href='estudiantes_ p.php'">
                    Cancelar
                </button>
                <button type="submit" class="btn btn-primary">
                    <?php echo $id_estudiante > 0 ? 'Actualizar Estudiante' : 'Registrar Estudiante'; ?>
                </button>
            </div>
        </form>
    </div>

    <script>
        // Calcular edad automáticamente cuando se cambia la fecha de nacimiento
        document.getElementById('fecha_nacimiento').addEventListener('change', function() {
            const fechaNacimiento = new Date(this.value);
            const hoy = new Date();
            let edad = hoy.getFullYear() - fechaNacimiento.getFullYear();
            
            const mes = hoy.getMonth() - fechaNacimiento.getMonth();
            if (mes < 0 || (mes === 0 && hoy.getDate() < fechaNacimiento.getDate())) {
                edad--;
            }
            
            if (edad >= 5 && edad <= 18) {
                document.getElementById('edad').value = edad;
            }
        });

        // Validar DNI (solo números, 8 dígitos)
        document.getElementById('dni').addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
            if (this.value.length > 8) {
                this.value = this.value.slice(0, 8);
            }
        });

        // Mostrar confirmación antes de salir si hay cambios sin guardar
        let formChanged = false;
        const form = document.querySelector('form');
        const inputs = form.querySelectorAll('input, select, textarea');
        
        inputs.forEach(input => {
            input.addEventListener('change', () => {
                formChanged = true;
            });
        });

        window.addEventListener('beforeunload', (e) => {
            if (formChanged) {
                e.preventDefault();
                e.returnValue = '';
            }
        });

        form.addEventListener('submit', () => {
            formChanged = false;
        });
    </script>
</body>
</html>