<?php
// --------------------------------------------
// SESIÓN DEL TUTOR
// --------------------------------------------
session_name('tutor_session');
session_start();

// Verificar sesión activa y rol
if (!isset($_SESSION["email"]) || $_SESSION["cargo"] !== 'Tutor') {
    header("Location: login.php");
    exit();
}

require 'conexion.php';

// --------------------------------------------
// VALIDAR ID DEL ESTUDIANTE
// --------------------------------------------
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    exit("ID de estudiante no válido.");
}
$id = intval($_GET['id']);

$tutor_nombre = $_SESSION["nombre"];
$tutor_email = $_SESSION["email"];

// --------------------------------------------
// OBTENER DATOS DEL ESTUDIANTE
// --------------------------------------------
$sql = "SELECT * FROM ficha_estudiante2 WHERE id = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$estudiante = $result->fetch_assoc();

if (!$estudiante) {
    exit("⚠️ Estudiante no encontrado.");
}

// --------------------------------------------
// GENERAR PDF SI SE SOLICITA
// --------------------------------------------
if (isset($_GET['pdf']) && $_GET['pdf'] == '1') {
    require 'vendor/autoload.php';
    
    $mpdf = new \Mpdf\Mpdf(['mode' => 'utf-8', 'format' => 'A4']);
    $mpdf->SetTitle('Ficha de Caracterización - ' . $estudiante['nombre_completo']);
    $mpdf->SetAuthor($tutor_nombre);

    // Contenido HTML
    $html = '
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        h2, h3 { text-align: center; margin-bottom: 5px; }
        p { margin: 3px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #000; padding: 6px; text-align: left; }
        th { background-color: #f0f0f0; }
        .section { margin-bottom: 20px; }
        .titulo-seccion { background-color: #e6e6e6; font-weight: bold; text-align: center; }
        .footer { text-align: center; margin-top: 30px; font-style: italic; font-size: 11px; }
        .header { text-align: center; margin-bottom: 20px; }
        .colegio { font-size: 16px; font-weight: bold; color: #333; }
        .fecha-hora { text-align: right; font-size: 12px; color: #666; }
    </style>

    <div class="header">
        <div class="colegio">I.E.E. MIGUEL GRAU SEMINARIO</div>
        <div class="fecha-hora">Fecha: ' . date("d/m/Y") . ' - Hora: ' . date("H:i:s") . '</div>
    </div>

    <h2>Ficha de Caracterización del Estudiante 2025</h2>

    <!-- I. Datos Generales -->
    <div class="section">
        <h3>I. Datos Generales</h3>
        <table>
            <tr><th>Campo</th><th>Información</th></tr>
            <tr><td>DNI</td><td>' . htmlspecialchars($estudiante['dni']) . '</td></tr>
            <tr><td>Apellidos y Nombres</td><td>' . htmlspecialchars($estudiante['nombre_completo']) . '</td></tr>
            <tr><td>Edad</td><td>' . htmlspecialchars($estudiante['edad']) . '</td></tr>
            <tr><td>Grado</td><td>' . htmlspecialchars($estudiante['grado']) . '</td></tr>
            <tr><td>Sección</td><td>' . htmlspecialchars($estudiante['seccion']) . '</td></tr>
            <tr><td>Sexo</td><td>' . htmlspecialchars($estudiante['sexo']) . '</td></tr>
            <tr><td>Fecha de Nacimiento</td><td>' . htmlspecialchars($estudiante['fecha_nacimiento']) . '</td></tr>
            <tr><td>Lugar de Nacimiento</td><td>' . htmlspecialchars($estudiante['lugar_nacimiento']) . '</td></tr>
            <tr><td>Domicilio</td><td>' . htmlspecialchars($estudiante['domicilio']) . '</td></tr>
            <tr><td>Teléfono</td><td>' . htmlspecialchars($estudiante['celular']) . '</td></tr>
            <tr><td>Contacto de Emergencia</td><td>' . htmlspecialchars($estudiante['contacto_emergencia']) . '</td></tr>
        </table>
    </div>

    <!-- II. Aspecto Familiar -->
    <div class="section">
        <h3>II. Aspecto Familiar</h3>

        <!-- Padre -->
        <table>
            <tr class="titulo-seccion"><td colspan="5">Padre</td></tr>
            <tr>
                <th>Nombre</th><th>Edad</th><th>Grado de Instrucción</th><th>Ocupación</th><th>Teléfono</th>
            </tr>
            <tr>
                <td>' . htmlspecialchars($estudiante['padre_nombre']) . '</td>
                <td>' . htmlspecialchars($estudiante['padre_edad']) . '</td>
                <td>' . htmlspecialchars($estudiante['padre_instruccion']) . '</td>
                <td>' . htmlspecialchars($estudiante['padre_ocupacion']) . '</td>
                <td>' . htmlspecialchars($estudiante['padre_celular']) . '</td>
            </tr>
        </table>

        <!-- Madre -->
        <table style="margin-top:15px;">
            <tr class="titulo-seccion"><td colspan="5">Madre</td></tr>
            <tr>
                <th>Nombre</th><th>Edad</th><th>Grado de Instrucción</th><th>Ocupación</th><th>Teléfono</th>
            </tr>
            <tr>
                <td>' . htmlspecialchars($estudiante['madre_nombre']) . '</td>
                <td>' . htmlspecialchars($estudiante['madre_edad']) . '</td>
                <td>' . htmlspecialchars($estudiante['madre_instruccion']) . '</td>
                <td>' . htmlspecialchars($estudiante['madre_ocupacion']) . '</td>
                <td>' . htmlspecialchars($estudiante['madre_celular']) . '</td>
            </tr>
        </table>

        <table style="margin-top:15px;">
            <tr class="titulo-seccion"><td colspan="2">Otros Aspectos Familiares</td></tr>
            <tr><td>Convivencia</td><td>' . htmlspecialchars($estudiante['convivencia']) . '</td></tr>
            <tr><td>Situación del Entorno Familiar</td><td>' . htmlspecialchars($estudiante['situacion_entorno_familiar']) . '</td></tr>
            <tr><td>Problemas en el Hogar</td><td>' . htmlspecialchars($estudiante['problemas']) . '</td></tr>
            <tr><td>Dificultad de Comunicación</td><td>' . htmlspecialchars($estudiante['deficiencia_comunicacion_hogar']) . '</td></tr>
            <tr><td>Apoyo en Tareas</td><td>' . htmlspecialchars($estudiante['apoyo_tareas']) . '</td></tr>
            <tr><td>Comentario Psicóloga</td><td>' . htmlspecialchars($estudiante['comentario_psicologa']) . '</td></tr>
            <tr><td>Diagnóstico</td><td>' . htmlspecialchars($estudiante['diagnostico']) . '</td></tr>
        </table>
    </div>

    <p class="footer">
        Documento generado por: <strong>' . htmlspecialchars($tutor_nombre) . '</strong> (Tutor)<br>
        Fecha de generación: ' . date("d/m/Y H:i:s") . '
    </p>
    ';

    // Escribir el HTML en el PDF
    $mpdf->WriteHTML($html);

    // --------------------------------------------
    // REGISTRAR DESCARGA EN LA BASE DE DATOS
    // --------------------------------------------
    $sql_descarga = "INSERT INTO descargas_fichas 
        (id_estudiante, nombre_estudiante, fecha_descarga, usuario_descarga, tipo_archivo, email_usuario)
        VALUES (?, ?, NOW(), ?, 'PDF', ?)";
    $stmt_descarga = $conexion->prepare($sql_descarga);
    $stmt_descarga->bind_param("isss", $id, $estudiante['nombre_completo'], $tutor_nombre, $tutor_email);
    $stmt_descarga->execute();

    // Descargar PDF
    $nombre_archivo = str_replace(" ", "_", $estudiante['nombre_completo']) . "_ficha.pdf";
    $mpdf->Output($nombre_archivo, 'D'); // 'D' = download
    exit;
}

// Guardar los datos del estudiante en variables para usar en el HTML
$dni = htmlspecialchars($estudiante['dni']);
$nombre_completo = htmlspecialchars($estudiante['nombre_completo']);
$edad = htmlspecialchars($estudiante['edad']);
$grado = htmlspecialchars($estudiante['grado']);
$seccion = htmlspecialchars($estudiante['seccion']);
$sexo = htmlspecialchars($estudiante['sexo']);
$fecha_nacimiento = htmlspecialchars($estudiante['fecha_nacimiento']);
$lugar_nacimiento = htmlspecialchars($estudiante['lugar_nacimiento']);
$celular = htmlspecialchars($estudiante['celular']);
$domicilio = htmlspecialchars($estudiante['domicilio']);
$contacto_emergencia = htmlspecialchars($estudiante['contacto_emergencia']);
$padre_nombre = htmlspecialchars($estudiante['padre_nombre']);
$padre_edad = htmlspecialchars($estudiante['padre_edad']);
$padre_instruccion = htmlspecialchars($estudiante['padre_instruccion']);
$padre_ocupacion = htmlspecialchars($estudiante['padre_ocupacion']);
$padre_celular = htmlspecialchars($estudiante['padre_celular']);
$madre_nombre = htmlspecialchars($estudiante['madre_nombre']);
$madre_edad = htmlspecialchars($estudiante['madre_edad']);
$madre_instruccion = htmlspecialchars($estudiante['madre_instruccion']);
$madre_ocupacion = htmlspecialchars($estudiante['madre_ocupacion']);
$madre_celular = htmlspecialchars($estudiante['madre_celular']);
$convivencia = htmlspecialchars($estudiante['convivencia']);
$situacion_entorno_familiar = htmlspecialchars($estudiante['situacion_entorno_familiar']);
$problemas = htmlspecialchars($estudiante['problemas']);
$deficiencia_comunicacion_hogar = htmlspecialchars($estudiante['deficiencia_comunicacion_hogar']);
$apoyo_tareas = htmlspecialchars($estudiante['apoyo_tareas']);
$comentario_psicologa = htmlspecialchars($estudiante['comentario_psicologa']);
$diagnostico = htmlspecialchars($estudiante['diagnostico']);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ficha del Estudiante</title>
    <link rel="icon" type="image/png" href="logo1.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Poppins',sans-serif;background:#f8f9fa;}
        .top-section{display:flex;align-items:center;width:100%;box-shadow:0 3px 10px rgba(0,0,0,0.1);gap:12px;padding:0 10px;}
        .topbar{width:200px;height:85px;background-color:#0b1d3a;display:flex;align-items:center;justify-content:center;position:relative;border-radius:8px;}
        .topbar img.logo{width:75px;}
        .x-btn{position:absolute;top:10px;left:10px;width:25px;cursor:pointer;}
        header{background-color:#a30000;color:white;height:75px;display:flex;align-items:center;padding-left:40px;flex:1;margin:0 10px;border-radius:8px;}
        header h1{font-size:1.3em;font-weight:600;}

        /* Estilos del contenido */
        .container {
            max-width: 1000px;
            margin: 30px auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
        h2, h3 { 
            text-align: center; 
            color: #333;
        }
        h2 {
            color: #a30000;
            margin-bottom: 10px;
            font-size: 1.4em;
        }
        h3 {
            background: #0b1d3a;
            color: white;
            padding: 12px;
            border-radius: 6px;
            margin: 20px 0 15px 0;
            font-size: 1.1em;
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 10px; 
            margin-bottom: 25px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        table th, table td { 
            border: 1px solid #ddd; 
            padding: 12px; 
            text-align: left; 
        }
        table th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: #0b1d3a;
        }
        .table-title { 
            background: #e9ecef !important; 
            font-weight: 600; 
            color: #a30000 !important;
            font-size: 1em;
        }
        .section { 
            margin-bottom: 35px; 
        }
        .btn-container {
            text-align: center;
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #e9ecef;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 25px;
            margin: 0 8px;
            background: #a30000;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
        }
        .btn:hover {
            background: #7a0000;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(163,0,0,0.3);
        }
        .btn-secondary {
            background: #6c757d;
        }
        .btn-secondary:hover {
            background: #545b62;
            box-shadow: 0 4px 12px rgba(108,117,125,0.3);
        }
        .btn-danger {
            background: #dc3545;
        }
        .btn-danger:hover {
            background: #c82333;
            box-shadow: 0 4px 12px rgba(220,53,69,0.3);
        }
        .fecha {
            text-align: right;
            color: #666;
            font-weight: 500;
            margin-bottom: 20px;
        }
        
        /* ENCABEZADO DE IMPRESIÓN - VISIBLE SOLO AL IMPRIMIR */
        .print-header {
            display: none;
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        .colegio {
            font-size: 18px;
            font-weight: bold;
            color: #333;
        }
        .fecha-impresion {
            text-align: right;
            font-size: 12px;
            color: #666;
            margin-bottom: 10px;
        }
        
        /* Estilos para impresión */
        @media print {
            /* Ocultar elementos que no se deben imprimir */
            .top-section, .btn-container, .x-btn, .fecha { 
                display: none !important; 
            }
            
            /* Mostrar encabezado de impresión */
            .print-header {
                display: block !important;
            }
            
            /* Estilos generales para impresión */
            body { 
                background: white !important; 
                margin: 0 !important;
                padding: 20px !important;
                font-size: 14px;
                color: black !important;
            }
            
            .container {
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                border: none !important;
                background: white !important;
            }
            
            h2 {
                color: #a30000 !important;
                margin: 10px 0;
                font-size: 20px;
            }
            
            h3 {
                background: #0b1d3a !important;
                color: white !important;
                padding: 10px !important;
                margin: 15px 0 10px 0 !important;
                font-size: 16px !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            table {
                box-shadow: none !important;
                font-size: 12px;
                border: 1px solid #000 !important;
            }
            
            table th, table td {
                padding: 8px !important;
                border: 1px solid #000 !important;
            }
            
            table th {
                background-color: #f0f0f0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .table-title {
                background: #e0e0e0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
        
        @media (max-width: 768px) {
            .top-section{flex-direction:column;height:auto;padding:10px;}
            .topbar{width:100%;height:70px;}
            header{width:100%;height:60px;margin:10px 0;padding-left:20px;}
            .container{margin:15px;padding:20px;}
            .btn{display:block;margin:10px auto;width:200px;}
        }
    </style>
</head>
<body>

<div class="top-section">
    <div class="topbar">
        <img src="cerrar_ventana-.png" class="x-btn" onclick="window.location.href='estudiantes_T.php'">
        <img src="logo1.png" class="logo">
    </div>
    <header>
        <h1>Ficha de Caracterización del Estudiante</h1>
    </header>
</div>

<div class="container">
    <!-- ENCABEZADO QUE SOLO SE VE AL IMPRIMIR -->
    <div class="print-header">
        <div class="colegio">I.E.E. MIGUEL GRAU SEMINARIO</div>
        <div class="fecha-impresion">Fecha: <?= date("d/m/Y") ?> - Hora: <?= date("H:i:s") ?></div>
        <h2>Ficha de Caracterización del Estudiante 2025</h2>
    </div>

    <!-- CONTENIDO NORMAL (se oculta al imprimir) -->
    <h2 style="color: #a30000;">Ficha de Caracterización del Estudiante 2025</h2>
    <p class="fecha"><strong>Fecha:</strong> <?= date("d/m/Y H:i:s") ?></p>

    <!-- I. Datos Generales -->
    <div class="section">
        <h3>I. Datos Generales</h3>
        <table>
            <tr><th>Campo</th><th>Información</th></tr>
            <tr><td>DNI</td><td><?= $dni ?></td></tr>
            <tr><td>Apellidos y Nombres</td><td><?= $nombre_completo ?></td></tr>
            <tr><td>Edad</td><td><?= $edad ?></td></tr>
            <tr><td>Grado</td><td><?= $grado ?></td></tr>
            <tr><td>Sección</td><td><?= $seccion ?></td></tr>
            <tr><td>Sexo</td><td><?= $sexo ?></td></tr>
            <tr><td>Fecha de Nacimiento</td><td><?= $fecha_nacimiento ?></td></tr>
            <tr><td>Lugar de Nacimiento</td><td><?= $lugar_nacimiento ?></td></tr>
            <tr><td>Domicilio</td><td><?= $domicilio ?></td></tr>
            <tr><td>Teléfono</td><td><?= $celular ?></td></tr>
            <tr><td>Contacto de Emergencia</td><td><?= $contacto_emergencia ?></td></tr>
        </table>
    </div>

    <!-- II. Aspecto Familiar -->
    <div class="section">
        <h3>II. Aspecto Familiar</h3>

        <!-- Padre -->
        <table>
            <tr class="table-title"><td colspan="5">Padre</td></tr>
            <tr>
                <th>Nombre</th><th>Edad</th><th>Grado de Instrucción</th><th>Ocupación</th><th>Teléfono</th>
            </tr>
            <tr>
                <td><?= $padre_nombre ?></td>
                <td><?= $padre_edad ?></td>
                <td><?= $padre_instruccion ?></td>
                <td><?= $padre_ocupacion ?></td>
                <td><?= $padre_celular ?></td>
            </tr>
        </table>

        <!-- Madre -->
        <table style="margin-top:15px;">
            <tr class="table-title"><td colspan="5">Madre</td></tr>
            <tr>
                <th>Nombre</th><th>Edad</th><th>Grado de Instrucción</th><th>Ocupación</th><th>Teléfono</th>
            </tr>
            <tr>
                <td><?= $madre_nombre ?></td>
                <td><?= $madre_edad ?></td>
                <td><?= $madre_instruccion ?></td>
                <td><?= $madre_ocupacion ?></td>
                <td><?= $madre_celular ?></td>
            </tr>
        </table>

        <table style="margin-top:15px;">
            <tr class="table-title"><td colspan="2">Otros Aspectos Familiares</td></tr>
            <tr><td>Convivencia</td><td><?= $convivencia ?></td></tr>
            <tr><td>Situación del Entorno Familiar</td><td><?= $situacion_entorno_familiar ?></td></tr>
            <tr><td>Problemas en el Hogar</td><td><?= $problemas ?></td></tr>
            <tr><td>Dificultad de Comunicación</td><td><?= $deficiencia_comunicacion_hogar ?></td></tr>
            <tr><td>Apoyo en Tareas</td><td><?= $apoyo_tareas ?></td></tr>
            <tr><td>Comentario Psicóloga</td><td><?= $comentario_psicologa ?></td></tr>
            <tr><td>Diagnóstico</td><td><?= $diagnostico ?></td></tr>
        </table>
    </div>

    <div class="btn-container">
        <button onclick="window.print()" class="btn btn-secondary">🖨️ Imprimir</button>
        <a href="ver_fichaT.php?id=<?= $id ?>&pdf=1" class="btn btn-danger">📄 Descargar PDF</a>
    </div>
</div>

<script>
// Función simple para imprimir
function imprimirFicha() {
    window.print();
}

// Mostrar el encabezado antes de imprimir
window.addEventListener('beforeprint', function() {
    document.querySelector('.print-header').style.display = 'block';
});

// Ocultar el encabezado después de imprimir
window.addEventListener('afterprint', function() {
    document.querySelector('.print-header').style.display = 'none';
});
</script>

</body>
</html>