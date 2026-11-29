<?php
// Incluimos la cabecera general de la aplicación para cargar constantes, sesión, autocarga y plantilla
include_once(dirname(__FILE__) . "/../../cabecera.php");

// --- CONTROLADOR ---
// Comprobamos que exista $acceso y que haya un usuario autenticado; si no, redirigimos a login.php
if (!isset($acceso) || !($acceso instanceof Acceso) || !$acceso->hayUsuario()) {
    // Redirigimos al formulario de inicio de sesión
    header("Location: /aplicacion/acceso/login.php");
    // Detenemos la ejecución del script tras enviar la redirección
    exit;
}

// Verificamos que el usuario autenticado tenga el permiso 1 requerido para personalizar colores
if (!$acceso->puedePermiso(1)) {
    // Mostramos página de error HTTP 404 con mensaje descriptivo y detenemos la ejecución
    paginaError("No tienes permiso (permiso 1) para acceder a la página de personalización de colores.");
}

// Valores por defecto según el enunciado: fondo blanco y texto negro
$colorFondo = "white";
$colorTexto = "black";

// Recuperamos el color de fondo desde la cookie si existe y es válido en COLORESFONDO
if (isset($_COOKIE["color_fondo"]) && array_key_exists($_COOKIE["color_fondo"], COLORESFONDO)) {
    // Asignamos el valor guardado en la cookie
    $colorFondo = $_COOKIE["color_fondo"];
}

// Recuperamos el color de texto desde la cookie si existe y es válido en COLORESTEXTO
if (isset($_COOKIE["color_texto"]) && array_key_exists($_COOKIE["color_texto"], COLORESTEXTO)) {
    // Asignamos el valor guardado en la cookie
    $colorTexto = $_COOKIE["color_texto"];
}

// Variables para el mensaje de confirmación y posibles errores de validación
$mensajeGuardado = "";
$errores = [];

// Si se envía el formulario, validamos las opciones seleccionadas y guardamos las cookies
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["guardar"])) {
    // Recogemos los valores enviados por POST desde ambos <select>
    $fondoSeleccionado = $_POST["color_fondo"] ?? "";
    $textoSeleccionado = $_POST["color_texto"] ?? "";

    // Validamos que el color de fondo exista en COLORESFONDO
    if (!array_key_exists($fondoSeleccionado, COLORESFONDO)) {
        // Registramos error si el valor no está permitido
        $errores[] = "El color de fondo seleccionado no es válido.";
    } else {
        // Actualizamos la variable local y guardamos la cookie por 30 días
        $colorFondo = $fondoSeleccionado;
        setcookie("color_fondo", $colorFondo, time() + 60 * 60 * 24 * 30, "/");
    }

    // Validamos que el color de texto exista en COLORESTEXTO
    if (!array_key_exists($textoSeleccionado, COLORESTEXTO)) {
        // Registramos error si el valor no está permitido
        $errores[] = "El color de texto seleccionado no es válido.";
    } else {
        // Actualizamos la variable local y guardamos la cookie por 30 días
        $colorTexto = $textoSeleccionado;
        setcookie("color_texto", $colorTexto, time() + 60 * 60 * 24 * 30, "/");
    }

    // Si no hubo errores en ninguno de los dos campos, mostramos mensaje de éxito
    if (empty($errores)) {
        $mensajeGuardado = "Preferencias de color actualizadas correctamente.";
    }
}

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
        "ENLACE" => "/aplicacion/personalizar/index.php",
        "ADICIONAL" => "&gt;&nbsp;"
    ],
    [
        "TEXTO" => "Colores",
        "ADICIONAL" => ""
    ],
];

// Dibujamos la página usando las funciones de la plantilla
inicioCabecera("Personalizar Colores");
cabecera($colorFondo, $colorTexto);
finCabecera();
inicioCuerpo("Personalizar Colores", $barra);
cuerpo($colorFondo, $colorTexto, $mensajeGuardado, $errores);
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

function cuerpo(string $colorFondo, string $colorTexto, string $mensajeGuardado, array $errores)
{
?>
    <h2 class="subtitulo-seccion">Configurar color de fondo y de texto</h2>

    <?php if (!empty($errores)): ?>
        <!-- Mostramos errores de validación si se envían valores no permitidos -->
        <div class="error">
            <?php foreach ($errores as $error): ?>
                <div><?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($mensajeGuardado !== ""): ?>
        <!-- Confirmación de que las cookies se han guardado -->
        <p><strong><?php echo htmlspecialchars($mensajeGuardado, ENT_QUOTES, "UTF-8"); ?></strong></p>
    <?php endif; ?>

    <!-- Formulario con combos para seleccionar color de fondo y color de texto -->
    <form action="" method="post">
        <div class="campo-form">
            <label for="color_fondo">Color de fondo:</label>
            <select id="color_fondo" name="color_fondo" class="for_texto">
                <?php foreach (COLORESFONDO as $clave => $etiqueta): ?>
                    <option value="<?php echo htmlspecialchars($clave, ENT_QUOTES, "UTF-8"); ?>"
                        <?php echo ($colorFondo === $clave) ? "selected" : ""; ?>>
                        <?php echo htmlspecialchars($etiqueta, ENT_QUOTES, "UTF-8"); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo-form">
            <label for="color_texto">Color de texto:</label>
            <select id="color_texto" name="color_texto" class="for_texto">
                <?php foreach (COLORESTEXTO as $clave => $etiqueta): ?>
                    <option value="<?php echo htmlspecialchars($clave, ENT_QUOTES, "UTF-8"); ?>"
                        <?php echo ($colorTexto === $clave) ? "selected" : ""; ?>>
                        <?php echo htmlspecialchars($etiqueta, ENT_QUOTES, "UTF-8"); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo-form">
            <button type="submit" name="guardar" value="1" class="boton">Guardar colores</button>
        </div>
    </form>

    <p><a href="/aplicacion/personalizar/index.php">Volver a Personalizar - Inicio</a></p>
<?php
}
