<?php
// Incluimos la cabecera general de la aplicación para cargar constantes, sesión, autocarga y plantilla
include_once(dirname(__FILE__) . "/../../cabecera.php");

// --- CONTROLADOR ---
// Comprobamos que exista $acceso y que haya un usuario validado; si no, redirigimos a login.php
if (!isset($acceso) || !($acceso instanceof Acceso) || !$acceso->hayUsuario()) {
    // Redirigimos al formulario de inicio de sesión
    header("Location: /aplicacion/acceso/login.php");
    // Detenemos la ejecución del script tras enviar la redirección
    exit;
}

// Colores por defecto según el enunciado: fondo blanco y texto negro
$colorFondo = "white";
$colorTexto = "black";

// Si existe la cookie color_fondo y es válida dentro de COLORESFONDO, la aplicamos
if (isset($_COOKIE["color_fondo"]) && array_key_exists($_COOKIE["color_fondo"], COLORESFONDO)) {
    // Asignamos el color de fondo guardado en la cookie
    $colorFondo = $_COOKIE["color_fondo"];
}

// Si existe la cookie color_texto y es válida dentro de COLORESTEXTO, la aplicamos
if (isset($_COOKIE["color_texto"]) && array_key_exists($_COOKIE["color_texto"], COLORESTEXTO)) {
    // Asignamos el color de texto guardado en la cookie
    $colorTexto = $_COOKIE["color_texto"];
}

// Calculamos el número de visitas usando una cookie de contador
$visitas = 1;
if (isset($_COOKIE["contador_personalizar"])) {
    // Incrementamos en 1 el valor numérico almacenado en la cookie
    $visitas = (int) $_COOKIE["contador_personalizar"] + 1;
}

// Actualizamos la cookie del contador (vigente 30 días en toda la ruta "/")
setcookie("contador_personalizar", (string) $visitas, time() + 60 * 60 * 24 * 30, "/");

// Barra de navegación superior de la plantilla
$barra = [
    [
        "TEXTO" => "inicio",
        "ENLACE" => "/index.php",
        "ADICIONAL" => "&gt;&nbsp;"
    ],
    [
        "TEXTO" => "Relacion 8",
        "ENLACE" => "/aplicacion/Relacion8/index.php",
        "ADICIONAL" => "&gt;&nbsp;"
    ],
    [
        "TEXTO" => "Personalizar",
        "ADICIONAL" => ""
    ],
];

// Dibujamos la página usando las funciones de la plantilla
inicioCabecera("Personalizar - Inicio");
cabecera($colorFondo, $colorTexto);
finCabecera();
inicioCuerpo("Personalizar - Inicio", $barra);
cuerpo($visitas);
finCuerpo();
// **********************************************************

// --- VISTA ---
function cabecera(string $colorFondo, string $colorTexto)
{
?>
    <!-- Aplicamos los colores configurados al elemento con id="documento" -->
    <style>
        #documento {
            background-color: <?php echo htmlspecialchars($colorFondo, ENT_QUOTES, "UTF-8"); ?>;
            color: <?php echo htmlspecialchars($colorTexto, ENT_QUOTES, "UTF-8"); ?>;
        }
    </style>
<?php
}

function cuerpo(int $visitas)
{
?>
    <h2 class="subtitulo-seccion">Página de inicio de Personalizar</h2>

    <!-- Información de ejemplo mostrada en la página -->
    <p>Esta es la página principal de la sección de personalización de la Relación 8.</p>

    <!-- Contador de accesos almacenado mediante cookie -->
    <p>Número de veces que has accedido a esta página: <strong><?php echo $visitas; ?></strong></p>

    <!-- Enlace para ir a cambiar los colores -->
    <p><a href="/aplicacion/personalizar/personalizar.php">Ir a personalizar colores</a></p>
<?php
}
