<?php
function checkSession($requiredRole = null) {
    // Determinar el nombre de sesión según el rol
    if ($requiredRole === 'Subdirectora') {
        session_name('subdirectora_session');
    } elseif ($requiredRole === 'Tutor') {
        session_name('tutor_session');
    } elseif ($requiredRole === 'Psicologa') {
        session_name('psicologa_session');
    }
    // Agregar más roles según necesites
    
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION["email"])) {
        header("Location: login.php");
        exit();
    }
    
    if ($requiredRole && $_SESSION["cargo"] !== $requiredRole) {
        header("Location: acceso_denegado.php");
        exit();
    }
    
    return $_SESSION;
}
?>