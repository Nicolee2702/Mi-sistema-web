<?php
// test_descarga.php
session_name('tutor_session');
session_start();

// Simular sesión de prueba
$_SESSION['email'] = 'test@test.com';
$_SESSION['cargo'] = 'Tutor';
$_SESSION['nombre'] = 'Tutor de Prueba';

// Redirigir a registrar_descarga con un ID de prueba
header("Location: registrar_descarga.php?id=9"); // Usa un ID que exista en tu BD
exit();
?>