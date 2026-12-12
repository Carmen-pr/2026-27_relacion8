<?php
// Cargo variables desde .env si existe y aún no están en el entorno para no subir credenciales al repo
$ficheroEnv = dirname(RUTABASE) . "/.env";
if (file_exists($ficheroEnv) && is_readable($ficheroEnv)) {
    $lineas = file($ficheroEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (is_array($lineas)) {
        foreach ($lineas as$linea) {
            $linea = trim($linea);
           if ($linea === "" || str_starts_with($linea, "#") || !str_contains($linea, "=")) {
                continue;
            }
            [$clave, $valor] = explode("=", $linea, 2);
            $clave = trim($clave);
            $valor = trim($valor, " \t\n\r\0\x0B\"'");
            if (getenv($clave) === false && !isset($_ENV[$clave])) {
                putenv("$clave=$valor");
                $_ENV[$clave] =$valor;
            }
        }
    }
}

$servidor_bd =$_ENV["BD_SERVIDOR"] ?? (getenv("BD_SERVIDOR") ?: "localhost");
$usuario_bd  =$_ENV["BD_USUARIO"] ?? (getenv("BD_USUARIO") ?: "");
$contra_bd   =$_ENV["BD_CONTRA"] ?? (getenv("BD_CONTRA") ?: "");
$nombre_bd   =$_ENV["BD_NOMBRE"] ?? (getenv("BD_NOMBRE") ?: "practica9");

// Control manual de errores en mysqli según apuntes
mysqli_report(MYSQLI_REPORT_OFF);

$conexion_bd = new mysqli($servidor_bd,$usuario_bd, $contra_bd,$nombre_bd);

if ($conexion_bd->connect_errno !== 0) {
    if (defined("MODO_TRABAJO") && MODO_TRABAJO === "desarrollo") {
        die("Error de conexión a la BD ({$conexion_bd->connect_errno}): {$conexion_bd->connect_error}");
    } else {
        die("Error de conexión a la base de datos.");
    }
}

$conexion_bd->set_charset("utf8mb4");
