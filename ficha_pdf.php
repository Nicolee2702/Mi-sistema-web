<?php
// Sesión específica para psicóloga - DEBE SER IGUAL QUE inicio_psicologa.php
session_name('psicologa_session');
session_start();
require_once('vendor/tecnickcom/tcpdf/tcpdf.php');
require 'conexion.php';

class MYPDF extends TCPDF {
    public function Header() {
        // Fecha en la parte superior derecha
        $this->SetFont('helvetica', '', 9);
        $this->SetTextColor(100, 100, 100);
        $this->SetXY(120, 10);
        $this->Cell(0, 8, 'Fecha: ' . date('d/m/Y'), 0, 1, 'R');
        
        // Logo en la esquina superior izquierda (si existe)
        $logo_path = 'logo2.jpg'; // Cambia por el nombre de tu logo
        if (file_exists($logo_path)) {
            try {
                $this->Image($logo_path, 15, 10, 25, '', 'PNG', '', 'T', false, 300, '', false, false, 0, false, false, false);
            } catch (Exception $e) {
                // Si falla la imagen, mostrar texto
                $this->showTextLogo();
            }
        } else {
            $this->showTextLogo();
        }
        
        // Nombre del colegio
        $this->SetY(35);
        $this->SetFont('helvetica', 'B', 14);
        $this->SetTextColor(11, 29, 58); // Azul #0b1d3a
        $this->Cell(0, 8, 'INSTITUCIÓN EDUCATIVA EMBLEMÁTICO', 0, 1, 'C');
        $this->Cell(0, 8, 'MIGUEL GRAU SEMINARIO', 0, 1, 'C');
        
        // Línea separadora
        $this->SetLineStyle(array('width' => 0.8, 'color' => array(163, 0, 0)));
        $this->Line(15, 50, 195, 50);
        
        // Título del documento
        $this->SetY(55);
        $this->SetFont('helvetica', 'B', 16);
        $this->SetTextColor(163, 0, 0); // Rojo #a30000
        $this->Cell(0, 10, 'FICHA PSICOLÓGICA DEL ESTUDIANTE', 0, 1, 'C');
        $this->Ln(5);
    }
    
    private function showTextLogo() {
        // Logo alternativo como texto
        $this->SetFont('helvetica', 'B', 10);
        $this->SetTextColor(11, 29, 58);
        $this->SetXY(15, 12);
        $this->Cell(25, 4, 'I.E.E.', 0, 1, 'L');
        $this->SetXY(15, 16);
        $this->Cell(25, 4, 'MIGUEL', 0, 1, 'L');
        $this->SetXY(15, 20);
        $this->Cell(25, 4, 'GRAU', 0, 1, 'L');
    }

    public function Footer() {
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        $this->SetTextColor(128, 128, 128);
        $this->Cell(0, 10, 'Página '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C');
    }
    
    // Función para secciones
    public function addSection($title, $data) {
        $this->SetFillColor(11, 29, 58);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('helvetica', 'B', 12);
        $this->Cell(0, 8, $title, 0, 1, 'L', true);
        $this->SetTextColor(0, 0, 0);
        $this->Ln(3);
        
        foreach ($data as $label => $value) {
            $this->SetFont('helvetica', 'B', 10);
            $this->Cell(70, 6, $label, 0, 0, 'L');
            $this->SetFont('helvetica', '', 10);
            
            if (empty($value) || $value == '') {
                $value = 'No especificado';
            }
            
            // Manejar texto largo
            $text_width = $this->GetStringWidth($value);
            if ($text_width > 110) {
                $this->MultiCell(0, 6, $value, 0, 'L');
                $this->Ln(1);
            } else {
                $this->Cell(0, 6, $value, 0, 1, 'L');
            }
        }
        $this->Ln(5);
    }
}

try {
    // Obtener ID del estudiante
    $id = intval($_GET['id']);

    // Consultar datos del estudiante
    $sql = "SELECT * FROM ficha_estudiante2 WHERE id = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $estudiante = $result->fetch_assoc();

    if (!$estudiante) {
        die("
        <div style='text-align:center; padding:50px; font-family:Arial;'>
            <h2 style='color:#a30000;'>⚠️ Estudiante no encontrado</h2>
            <p>El ID del estudiante no existe en la base de datos.</p>
            <p><a href='javascript:history.back()'>← Volver</a></p>
        </div>
        ");
    }

    // 🔥 CORREGIDO: Obtener el usuario de la sesión correctamente
    $usuario_descarga = 'Usuario no identificado';
    
    // Verificar si la sesión existe y tiene los datos necesarios
    if (isset($_SESSION["nombre"]) && !empty($_SESSION["nombre"])) {
        $usuario_descarga = $_SESSION["nombre"];
    } elseif (isset($_SESSION["email"]) && !empty($_SESSION["email"])) {
        $usuario_descarga = $_SESSION["email"];
    }
    
    // Debug: Verificar datos de sesión (puedes eliminar esto después)
    error_log("Datos de sesión en PDF: " . print_r($_SESSION, true));

    // 🔥 REGISTRAR LA DESCARGA EN LA BASE DE DATOS
    $sql_descarga = "INSERT INTO descargas_fichas (id_estudiante, nombre_estudiante, usuario_descarga, tipo_archivo) 
                     VALUES (?, ?, ?, 'PDF')";
    $stmt_descarga = $conexion->prepare($sql_descarga);
    
    $stmt_descarga->bind_param("iss", $id, $estudiante['nombre_completo'], $usuario_descarga);
    $stmt_descarga->execute();
    $stmt_descarga->close();

    // Crear PDF
    $pdf = new MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    
    // Configurar documento
    $pdf->SetCreator('I.E.E. Miguel Grau Seminario');
    $pdf->SetAuthor('Departamento de Psicología');
    $pdf->SetTitle('Ficha Psicológica - ' . $estudiante['nombre_completo']);
    $pdf->SetMargins(15, 65, 15);
    $pdf->SetHeaderMargin(10);
    $pdf->SetFooterMargin(10);
    $pdf->SetAutoPageBreak(TRUE, 15);

    $pdf->AddPage();

    // INFORMACIÓN PERSONAL
    $pdf->addSection('📋 INFORMACIÓN PERSONAL', [
        'Nombre completo:' => $estudiante['nombre_completo'],
        'DNI:' => $estudiante['dni'],
        'Edad:' => $estudiante['edad'] . ' años',
        'Grado y Sección:' => $estudiante['grado'] . '° - ' . $estudiante['seccion'],
        'Sexo:' => $estudiante['sexo'],
        'Fecha de nacimiento:' => $estudiante['fecha_nacimiento'],
        'Lugar de nacimiento:' => $estudiante['lugar_nacimiento'],
        'Celular:' => $estudiante['celular'],
        'Domicilio:' => $estudiante['domicilio'],
        'Contacto de emergencia:' => $estudiante['contacto_emergencia']
    ]);

    // DATOS DEL PADRE
    $pdf->addSection('👨 DATOS DEL PADRE', [
        'Nombre completo:' => $estudiante['padre_nombre'],
        'Edad:' => $estudiante['padre_edad'] . ' años',
        'Nivel de instrucción:' => $estudiante['padre_instruccion'],
        'Ocupación:' => $estudiante['padre_ocupacion'],
        'Celular:' => $estudiante['padre_celular']
    ]);

    // DATOS DE LA MADRE
    $pdf->addSection('👩 DATOS DE LA MADRE', [
        'Nombre completo:' => $estudiante['madre_nombre'],
        'Edad:' => $estudiante['madre_edad'] . ' años',
        'Nivel de instrucción:' => $estudiante['madre_instruccion'],
        'Ocupación:' => $estudiante['madre_ocupacion'],
        'Celular:' => $estudiante['madre_celular']
    ]);

    // ENTORNO FAMILIAR
    $pdf->addSection('🏠 ENTORNO FAMILIAR', [
        'Convivencia familiar:' => $estudiante['convivencia'],
        'Situación del entorno familiar:' => $estudiante['situacion_entorno_familiar'],
        'Problemas identificados:' => $estudiante['problemas'],
        'Comunicación en el hogar:' => $estudiante['deficiencia_comunicacion_hogar'],
        'Apoyo en tareas:' => $estudiante['apoyo_tareas']
    ]);

    // EVALUACIÓN PSICOLÓGICA
    $pdf->addSection('📊 EVALUACIÓN PSICOLÓGICA', [
        'Observaciones:' => $estudiante['comentario_psicologa'],
        'Diagnóstico:' => $estudiante['diagnostico'],
        'Fecha de registro:' => $estudiante['fecha_registro']
    ]);

    // 🔥 AGREGAR INFORMACIÓN DEL USUARIO QUE GENERÓ EL PDF
    $pdf->Ln(10);
    $pdf->SetFont('helvetica', 'I', 9);
    $pdf->SetTextColor(128, 128, 128);
    $pdf->Cell(0, 6, 'Documento generado por: ' . $usuario_descarga, 0, 1, 'C');
    $pdf->Cell(0, 6, 'Departamento de Psicología - Institución Educativa Emblemático Miguel Grau Seminario', 0, 1, 'C');

    // Salida del PDF
    $pdf->Output('Ficha_Psicologica_' . $estudiante['nombre_completo'] . '.pdf', 'I');

} catch (Exception $e) {
    die("
    <div style='text-align:center; padding:50px; font-family:Arial;'>
        <h2 style='color:#a30000;'>❌ Error al generar PDF</h2>
        <p>" . $e->getMessage() . "</p>
        <p><a href='javascript:history.back()'>← Volver</a></p>
    </div>
    ");
}
?>