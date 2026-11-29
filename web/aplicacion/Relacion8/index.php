<?php
// Incluimos la cabecera general para inicializar sesión, clases ACL/Acceso y funciones de plantilla
include_once(dirname(__FILE__) . "/../../cabecera.php");

// --- CONTROLADOR ---
// Comprobamos si existe la instancia global $acceso y si hay un usuario autenticado
$hayUsuario = isset($acceso) && ($acceso instanceof Acceso) && $acceso->hayUsuario();
// Obtenemos el nombre o nick del usuario actual si está autenticado
$nombreUsuario = "";
if ($hayUsuario) {
    $nombre = $acceso->getNombre();
    $nick = $acceso->getNick();
    $nombreUsuario = ($nombre !== false && $nombre !== "") ? $nombre : (string) $nick;
}

// Definimos la barra de ubicación (migas de pan) para navegar a inicio o permanecer en Relación 8
$barra = [
    [
        "TEXTO" => "inicio",
        "ENLACE" => "/index.php",
        "ADICIONAL" => "&gt;&nbsp;"
    ],
    [
        "TEXTO" => "Relación 8",
        "ADICIONAL" => ""
    ],
];

// Dibujamos la cabecera HTML, la estructura común de la plantilla y el cuerpo de la vista
inicioCabecera("Relacion 8");
cabecera();
finCabecera();
inicioCuerpo("Relacion 8", $barra);
cuerpo($hayUsuario, $nombreUsuario);
finCuerpo();
// **********************************************************

// --- VISTA ---
function cabecera()
{
?>
    <!-- Espacio reservado para etiquetas adicionales dentro de <head> -->
<?php
}

function cuerpo(bool $hayUsuario, string $nombreUsuario)
{
?>
    <p>Selecciona una opción de la Relación 8.</p>

    <?php if ($hayUsuario): ?>
        <!-- Mensaje informativo cuando el usuario ya ha iniciado sesión -->
        <p>Sesión activa como <strong><?php echo htmlspecialchars($nombreUsuario, ENT_QUOTES, "UTF-8"); ?></strong>.</p>
    <?php else: ?>
        <!-- Invitación a iniciar sesión si todavía no hay usuario validado -->
        <p>No has iniciado sesión. Puedes entrar desde <a href="/aplicacion/acceso/login.php">Inicio de Sesión</a>.</p>
    <?php endif; ?>

    <!-- Enlaces directos a las secciones de la práctica -->
    <ul>
        <li><a href="/aplicacion/personalizar/index.php">Personalizar (Inicio)</a></li>
        <li><a href="/aplicacion/personalizar/personalizar.php">Personalizar colores</a></li>
        <li><a href="/aplicacion/texto/verTextos.php">Ver textos</a></li>
    </ul>
<?php
}
