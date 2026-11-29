<?php
// Incluimos cabecera.php para cargar sesión, autocarga de clases y la instancia global $acceso
include_once(dirname(__FILE__) . "/../../cabecera.php");

// --- CONTROLADOR ---
// Comprobamos que exista la instancia global $acceso y sea de tipo Acceso
if (isset($acceso) && ($acceso instanceof Acceso)) {
    // Eliminamos el registro del usuario autenticado (actualiza propiedades y $_SESSION["acceso"])
    $acceso->quitarRegistroUsuario();
}

// Redirigimos al usuario a la página principal tras cerrar sesión
header("Location: /index.php");

// Detenemos la ejecución del script para asegurar la redirección inmediata sin salida adicional
exit;
