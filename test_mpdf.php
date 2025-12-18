<?php
require __DIR__ . '/vendor/autoload.php';

use Mpdf\Mpdf;

try {
    $mpdf = new Mpdf();
    echo "<h2 style='color:green;'>✅ mPDF está cargando correctamente.</h2>";
} catch (Throwable $e) {
    echo "<h2 style='color:red;'>❌ Error al cargar mPDF:</h2>";
    echo "<pre>" . $e->getMessage() . "</pre>";
}
?>
