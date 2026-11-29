<?php
// Desactivamos el reporte de errores si se descomenta esta línea
//error_reporting(0);

// Configuramos la zona horaria del servidor para funciones de fecha y hora
date_default_timezone_set('Europe/Berlin');

// Iniciamos o reanudamos la sesión antes de leer o escribir $_SESSION y crear Acceso
session_start();

// Definimos RUTABASE con la ruta absoluta del directorio donde reside cabecera.php
define("RUTABASE", dirname(__FILE__));

// Definimos el modo de trabajo de la aplicación ("produccion" o "desarrollo")
//define("MODO_TRABAJO", "produccion");
define("MODO_TRABAJO", "desarrollo");

// Configuramos el nivel de errores según el entorno activo
if (MODO_TRABAJO === "produccion") {
    // Ocultamos errores en producción
    error_reporting(0);
    ini_set("display_errors", "0");
} else {
    // Mostramos todos los errores y avisos en desarrollo
    error_reporting(E_ALL);
    ini_set("display_errors", "1");
}

// Constantes de colores disponibles para la personalización (clave CSS => texto visible)
define("COLORESTEXTO", [
    "black" => "Negro",
    "blue"  => "Azul",
    "white" => "Blanco",
    "red"   => "Rojo"
]);

define("COLORESFONDO", [
    "white"     => "Blanco",
    "red"       => "Rojo",
    "green"     => "Verde",
    "yellow"    => "Amarillo",
    "lightgray" => "Gris claro"
]);

// Registramos la función de autocarga para localizar clases automáticamente
spl_autoload_register(function ($clase) {
    // Normalizamos separadores por si la clase incluye namespace
    $rutaClase = str_replace("\\", "/", $clase) . ".php";

    // Ruta para clases reutilizables (ACLBase, ACLArray, Acceso, etc.)
    $ficheroScripts = RUTABASE . "/scripts/clases/" . $rutaClase;
    // Ruta para clases propias de la aplicación
    $ficheroApp = RUTABASE . "/aplicacion/clases/" . $rutaClase;

    // Cargamos desde scripts/clases si existe el archivo
    if (file_exists($ficheroScripts)) {
        require_once($ficheroScripts);
    // Si no está ahí, probamos en aplicacion/clases
    } elseif (file_exists($ficheroApp)) {
        require_once($ficheroApp);
    // Si no aparece en ninguna de las rutas, lanzamos excepción
    } else {
        throw new Exception("La clase $clase no se ha encontrado.");
    }
});

// Instanciamos los objetos globales principales de control de acceso y sesión
$acl = new ACLArray();
$acceso = new Acceso();

// Incluimos el archivo de plantilla tras tener disponibles las clases y objetos globales
require_once(RUTABASE . "/aplicacion/plantilla/plantilla.php");
