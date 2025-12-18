<?php
// Sesión específica para subdirectora
session_name('Administrador(a)');
session_start();

if (!isset($_SESSION["email"]) || $_SESSION["cargo"] !== 'Administrador(a)') {
    header("Location: login.php");
    exit();
}

require 'conexion.php';
require __DIR__ . '/vendor/autoload.php';
use Mpdf\Mpdf;

$id = intval($_GET['id']);
$sql = "SELECT * FROM ficha_estudiante2 WHERE id=?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$estudiante = $result->fetch_assoc();

if (!$estudiante) {
    exit("⚠️ Estudiante no encontrado");
}

// REGISTRAR DESCARGA EN LA BASE DE DATOS
$usuario_descarga = $_SESSION["nombre"];
$email_usuario = $_SESSION["email"];
$nombre_estudiante = $estudiante['nombre_completo'];

$sql_descarga = "INSERT INTO descargas_fichas (id_estudiante, nombre_estudiante, usuario_descarga, email_usuario, fecha_descarga) 
                 VALUES (?, ?, ?, ?, NOW())";
$stmt_descarga = $conexion->prepare($sql_descarga);
$stmt_descarga->bind_param("isss", $id, $nombre_estudiante, $usuario_descarga, $email_usuario);
$stmt_descarga->execute();

if (isset($_GET['pdf']) && $_GET['pdf'] == '1') {
    $mpdf = new Mpdf();

    $html = '
    <style>
        body { font-family: Arial, sans-serif; }
        h2, h3 { text-align:center; }
        table { width:100%; border-collapse:collapse; margin-top:10px; }
        table th, table td { border:1px solid #000; padding:8px; text-align:left; }
        .table-title { background:#f0f0f0; font-weight:600; }
        .section { margin-bottom:25px; }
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
            <tr class="table-title"><td colspan="5">Padre</td></tr>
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
            <tr class="table-title"><td colspan="5">Madre</td></tr>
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
            <tr class="table-title"><td colspan="2">Otros Aspectos Familiares</td></tr>
            <tr><td>Convivencia</td><td>' . htmlspecialchars($estudiante['convivencia']) . '</td></tr>
            <tr><td>Situación del Entorno Familiar</td><td>' . htmlspecialchars($estudiante['situacion_entorno_familiar']) . '</td></tr>
            <tr><td>Problemas en el Hogar</td><td>' . htmlspecialchars($estudiante['problemas']) . '</td></tr>
            <tr><td>Dificultad de Comunicación</td><td>' . htmlspecialchars($estudiante['deficiencia_comunicacion_hogar']) . '</td></tr>
            <tr><td>Apoyo en Tareas</td><td>' . htmlspecialchars($estudiante['apoyo_tareas']) . '</td></tr>
            <tr><td>Comentario Psicóloga</td><td>' . htmlspecialchars($estudiante['comentario_psicologa']) . '</td></tr>
            <tr><td>Diagnóstico</td><td>' . htmlspecialchars($estudiante['diagnostico']) . '</td></tr>
        </table>
    </div>

    <p style="text-align:center; margin-top:30px; font-style:italic;">
        Documento generado automáticamente - ' . date("d/m/Y H:i:s") . '
    </p>
    ';

    $mpdf->WriteHTML($html);
    $mpdf->Output($estudiante['nombre_completo'] . '_ficha.pdf', 'D');
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ficha del Estudiante - Administrador(a)</title>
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
        
        /* Estilos para impresión */
        @media print {
            .top-section, .btn-container, .x-btn { 
                display: none !important; 
            }
            body { 
                background: white !important; 
                margin: 0 !important;
                padding: 0 !important;
            }
            .container {
                max-width: 100% !important;
                margin: 0 !important;
                padding: 20px !important;
                box-shadow: none !important;
                border: none !important;
            }
            .print-header {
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
            h2 {
                color: #a30000;
                margin: 10px 0;
            }
            table {
                box-shadow: none !important;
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
        <!-- CAMBIO IMPORTANTE: Redirige a estudiantes_S.php -->
        <img src="cerrar_ventana-.png" class="x-btn" onclick="window.location.href='estudiantes_S.php'">
        <img src="logo1.png" class="logo">
    </div>
    <header>
        <h1>Ficha de Caracterización del Estudiante -Administrador(a)</h1>
    </header>
</div>

<div class="container">
    <!-- Encabezado para impresión -->
    <div class="print-header" style="display: none;">
        <div class="colegio">I.E.E. MIGUEL GRAU SEMINARIO</div>
        <div class="fecha-impresion">Fecha: <?= date("d/m/Y") ?> - Hora: <?= date("H:i:s") ?></div>
    </div>

    <h2>Ficha de Caracterización del Estudiante 2025</h2>
    <p class="fecha"><strong>Fecha:</strong> <?= date("d/m/Y H:i:s") ?></p>

    <!-- I. Datos Generales -->
    <div class="section">
        <h3>I. Datos Generales</h3>
        <table>
            <tr><th>Campo</th><th>Información</th></tr>
            <tr><td>DNI</td><td><?= htmlspecialchars($estudiante['dni']) ?></td></tr>
            <tr><td>Apellidos y Nombres</td><td><?= htmlspecialchars($estudiante['nombre_completo']) ?></td></tr>
            <tr><td>Edad</td><td><?= htmlspecialchars($estudiante['edad']) ?></td></tr>
            <tr><td>Grado</td><td><?= htmlspecialchars($estudiante['grado']) ?></td></tr>
            <tr><td>Sección</td><td><?= htmlspecialchars($estudiante['seccion']) ?></td></tr>
            <tr><td>Sexo</td><td><?= htmlspecialchars($estudiante['sexo']) ?></td></tr>
            <tr><td>Fecha de Nacimiento</td><td><?= htmlspecialchars($estudiante['fecha_nacimiento']) ?></td></tr>
            <tr><td>Lugar de Nacimiento</td><td><?= htmlspecialchars($estudiante['lugar_nacimiento']) ?></td></tr>
            <tr><td>Domicilio</td><td><?= htmlspecialchars($estudiante['domicilio']) ?></td></tr>
            <tr><td>Teléfono</td><td><?= htmlspecialchars($estudiante['celular']) ?></td></tr>
            <tr><td>Contacto de Emergencia</td><td><?= htmlspecialchars($estudiante['contacto_emergencia']) ?></td></tr>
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
                <td><?= htmlspecialchars($estudiante['padre_nombre']) ?></td>
                <td><?= htmlspecialchars($estudiante['padre_edad']) ?></td>
                <td><?= htmlspecialchars($estudiante['padre_instruccion']) ?></td>
                <td><?= htmlspecialchars($estudiante['padre_ocupacion']) ?></td>
                <td><?= htmlspecialchars($estudiante['padre_celular']) ?></td>
            </tr>
        </table>

        <!-- Madre -->
        <table style="margin-top:15px;">
            <tr class="table-title"><td colspan="5">Madre</td></tr>
            <tr>
                <th>Nombre</th><th>Edad</th><th>Grado de Instrucción</th><th>Ocupación</th><th>Teléfono</th>
            </tr>
            <tr>
                <td><?= htmlspecialchars($estudiante['madre_nombre']) ?></td>
                <td><?= htmlspecialchars($estudiante['madre_edad']) ?></td>
                <td><?= htmlspecialchars($estudiante['madre_instruccion']) ?></td>
                <td><?= htmlspecialchars($estudiante['madre_ocupacion']) ?></td>
                <td><?= htmlspecialchars($estudiante['madre_celular']) ?></td>
            </tr>
        </table>

        <table style="margin-top:15px;">
            <tr class="table-title"><td colspan="2">Otros Aspectos Familiares</td></tr>
            <tr><td>Convivencia</td><td><?= htmlspecialchars($estudiante['convivencia']) ?></td></tr>
            <tr><td>Situación del Entorno Familiar</td><td><?= htmlspecialchars($estudiante['situacion_entorno_familiar']) ?></td></tr>
            <tr><td>Problemas en el Hogar</td><td><?= htmlspecialchars($estudiante['problemas']) ?></td></tr>
            <tr><td>Dificultad de Comunicación</td><td><?= htmlspecialchars($estudiante['deficiencia_comunicacion_hogar']) ?></td></tr>
            <tr><td>Apoyo en Tareas</td><td><?= htmlspecialchars($estudiante['apoyo_tareas']) ?></td></tr>
            <tr><td>Comentario Psicóloga</td><td><?= htmlspecialchars($estudiante['comentario_psicologa']) ?></td></tr>
            <tr><td>Diagnóstico</td><td><?= htmlspecialchars($estudiante['diagnostico']) ?></td></tr>
        </table>
    </div>

    <div class="btn-container">
        <button onclick="imprimirFicha()" class="btn btn-secondary">🖨️ Imprimir</button>
        <a href="ver_ficha_S.php?id=<?= $estudiante['id'] ?>&pdf=1" class="btn btn-danger">📄 Descargar PDF</a>
        <a href="editar_ficha.php?id=<?= $estudiante['id'] ?>" class="btn">✏️ Editar</a>
    </div>
</div>

<script>
function imprimirFicha() {
    document.querySelector('.print-header').style.display = 'block';
    const elementosOcultar = document.querySelectorAll('.top-section, .btn-container, .x-btn');
    elementosOcultar.forEach(el => el.style.display = 'none');
    window.print();
    setTimeout(() => {
        document.querySelector('.print-header').style.display = 'none';
        elementosOcultar.forEach(el => el.style.display = '');
    }, 500);
}

window.addEventListener('beforeprint', function() {
    document.querySelector('.print-header').style.display = 'block';
    document.querySelectorAll('.top-section, .btn-container, .x-btn').forEach(el => el.style.display = 'none');
});

window.addEventListener('afterprint', function() {
    document.querySelector('.print-header').style.display = 'none';
    document.querySelectorAll('.top-section, .btn-container, .x-btn').forEach(el => el.style.display = '');
});
</script>

</body>
</html>