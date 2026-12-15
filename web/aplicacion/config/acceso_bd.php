<?php
// Carga de variables de entorno desde .env si existe y no están ya cargadas
$rutaEnv = dirname(__DIR__, 2) . '/.env';
if (is_readable($rutaEnv)) {
    $lineas = file($rutaEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lineas as $linea) {
        $linea = trim($linea);
        if ($linea === '' || str_starts_with($linea, '#')) {
            continue;
        }
        $partes = explode('=', $linea, 2);
        if (count($partes) === 2) {
            $clave = trim($partes[0]);
            $valor = trim($partes[1], " \t\n\r\0\x0B\"'");
            if (!isset($_ENV[$clave]) && getenv($clave) === false) {
                $_ENV[$clave] = $valor;
                putenv("$clave=$valor");
            }
        }
    }
}

$bd_servidor = $_ENV['BD_SERVIDOR'] ?? (getenv('BD_SERVIDOR') ?: 'localhost');
$bd_usuario  = $_ENV['BD_USUARIO']  ?? (getenv('BD_USUARIO')  ?: '');
$bd_clave    = $_ENV['BD_CLAVE']    ?? (getenv('BD_CLAVE')    ?: '');
$bd_nombre   = $_ENV['BD_NOMBRE']   ?? (getenv('BD_NOMBRE')   ?: 'practica9');

