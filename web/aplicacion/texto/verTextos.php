<?php
// Incluimos la cabecera general de la aplicación (inicia sesión y carga clases/plantilla)
include_once(dirname(__FILE__) . "/../../cabecera.php");

// --- CONTROLADOR ---
// Comprobamos que exista $acceso y que haya un usuario autenticado; si no, redirigimos a login.php
if (!isset($acceso) || !($acceso instanceof Acceso) || !$acceso->hayUsuario()) {
    // Redirigimos al formulario de inicio de sesión
    header("Location: /aplicacion/acceso/login.php");
    // Detenemos la ejecución del script tras enviar la redirección
    exit;
}

// Clave utilizada dentro de $_SESSION para almacenar la copia del array $textos
$claveSesionTextos = "relacion8_textos";

// Al inicio del script, recogemos de la sesión los textos guardados y los pasamos al array $textos
$textos = [];
if (isset($_SESSION[$claveSesionTextos]) && is_array($_SESSION[$claveSesionTextos])) {
    // Recorremos cada elemento almacenado en sesión
    foreach ($_SESSION[$claveSesionTextos] as $item) {
        // Añadimos únicamente instancias válidas de RegistroTexto
        if ($item instanceof RegistroTexto) {
            $textos[] = $item;
        }
    }
}

// Variable para mostrar mensajes de error o validación en la vista
$error = "";

// Comprobamos si se ha enviado el formulario mediante POST para registrar o limpiar
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Si se pulsó el botón "Registrar"
    if (isset($_POST["registrar"])) {
        // Recogemos el texto introducido y eliminamos espacios sobrantes a los lados
        $textoIntroducido = trim($_POST["texto"] ?? "");

        // Validamos que el texto no esté vacío
        if ($textoIntroducido === "") {
            $error = "Debes escribir un texto antes de registrar.";
        } else {
            // Creamos un nuevo objeto RegistroTexto (asigna fecha/hora actual en su constructor)
            $textos[] = new RegistroTexto($textoIntroducido);
            // Actualizamos la sesión con el array $textos actualizado
            $_SESSION[$claveSesionTextos] = $textos;
        }
    // Si se pulsó el botón "Limpiar"
    } elseif (isset($_POST["limpiar"])) {
        // Vaciamos el array de trabajo $textos
        $textos = [];
        // Actualizamos la sesión borrando los textos sin destruir la sesión completa
        $_SESSION[$claveSesionTextos] = $textos;
    }
}

// Preparamos el contenido del textarea con todos los textos registrados y su fecha/hora
$lineasTextarea = [];
foreach ($textos as $registro) {
    // Formateamos cada línea como "[dd/mm/aaaa hh:mm:ss] texto"
    $lineasTextarea[] = "[" . $registro->getFechaHoraFormateada("d/m/Y H:i:s") . "] " . $registro->getTexto();
}
// Unimos todas las líneas separadas por salto de línea
$contenidoTextarea = implode("\n", $lineasTextarea);

// Barra de ubicación para navegar al inicio, a Relación 8 o permanecer en Ver Textos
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
        "TEXTO" => "Ver textos",
        "ADICIONAL" => ""
    ],
];

// Dibujamos la estructura general de la página usando las funciones de la plantilla
inicioCabecera("Ver Textos");
cabecera();
finCabecera();

inicioCuerpo("Ver Textos", $barra);
cuerpo($contenidoTextarea, $error); // Llamamos a la vista del contenido principal
finCuerpo();
// **********************************************************

// --- VISTA ---
function cabecera()
{
?>
    <!-- Aquí irían etiquetas extra para el <head> si hicieran falta -->
<?php
}

function cuerpo(string $contenidoTextarea, string $error)
{
?>
    <h2 class="subtitulo-seccion">Registro de textos</h2>

    <?php if ($error !== ""): ?>
        <!-- Mostramos mensaje de error si se intenta registrar un texto vacío -->
        <div class="error"><?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?></div>
    <?php endif; ?>

    <!-- Formulario para introducir y registrar un nuevo texto -->
    <form action="" method="post">
        <div class="campo-form">
            <label for="texto">Texto a registrar:</label>
            <input type="text" id="texto" name="texto" class="for_texto" size="50" autocomplete="off">
            <button type="submit" name="registrar" value="1" class="boton">Registrar</button>
        </div>
    </form>

    <!-- Área de texto con el historial de textos registrados y botón para limpiar -->
    <form action="" method="post">
        <div class="campo-form">
            <label for="historial_textos">Textos registrados:</label><br>
            <textarea id="historial_textos" name="historial_textos" rows="10" cols="80" class="for_texto" readonly><?php echo htmlspecialchars($contenidoTextarea, ENT_QUOTES, "UTF-8"); ?></textarea>
        </div>

        <div class="campo-form">
            <button type="submit" name="limpiar" value="1" class="boton">Limpiar</button>
        </div>
    </form>
<?php
}
