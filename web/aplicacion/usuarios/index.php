<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");

// 1. Control de validación y permiso 2
if (!$acceso->hayUsuario()) {
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

if (!$acceso->puedePermiso(2)) {
    paginaError("No tiene permiso para acceder a la gestión de usuarios.");
    exit;
}

$puedeEditar = $acceso->puedePermiso(3);

// 2. Recogida de filtros y ordenación
$filtroNick      = trim($_GET["nick"] ?? "");
$filtroProvincia = trim($_GET["provincia"] ?? "");
$filtroBorrado   = $_GET["borrado"] ?? ""; // "", "0", "1"

$columnasOrden = [
    "Nick"             => "Nick",
    "nombre"           => "nombre",
    "nif"              => "nif",
    "direccion"        => "direccion",
    "poblacion"        => "poblacion",
    "provincia"        => "provincia",
    "CP"               => "CP",
    "fecha_nacimiento" => "fecha_nacimiento",
    "borrado"          => "borrado",
];

$ordenCampo = $columnasOrden[$_GET["orden"] ?? "Nick"] ?? "Nick";
$ordenSent  = (strtoupper($_GET["sentido"] ?? "ASC") === "DESC") ? "DESC" : "ASC";

// 3. Carga de credenciales de BD y conexión con mysqli
require_once(RUTABASE . "/aplicacion/config/acceso_bd.php");

/** @var string $bd_servidor */
/** @var string $bd_usuario */
/** @var string $bd_clave */
/** @var string $bd_nombre */

mysqli_report(MYSQLI_REPORT_OFF);
$conex = new mysqli($bd_servidor, $bd_usuario, $bd_clave, $bd_nombre);
if ($conex->connect_errno) {
    paginaError("Error de conexión a la base de datos (" . $conex->connect_errno . "): " . $conex->connect_error);
    exit;
}
$conex->set_charset("utf8mb4");

$sql    = "SELECT cod_usuario, Nick, nombre, nif, direccion, poblacion, provincia, CP, fecha_nacimiento, borrado, foto
           FROM usuarios
           WHERE 1=1";
$tipos  = "";
$params = [];

if ($filtroNick !== "") {
    $sql     .= " AND Nick LIKE ?";
    $tipos   .= "s";
    $params[] = "%" . $filtroNick . "%";
}

if ($filtroProvincia !== "") {
    $sql     .= " AND provincia LIKE ?";
    $tipos   .= "s";
    $params[] = "%" . $filtroProvincia . "%";
}

if ($filtroBorrado === "0" || $filtroBorrado === "1") {
    $sql     .= " AND borrado = ?";
    $tipos   .= "i";
    $params[] = (int) $filtroBorrado;
}

$sql .= " ORDER BY `" . $ordenCampo . "` " . $ordenSent;

$stmt = $conex->prepare($sql);
if (!$stmt) {
    paginaError("Error al preparar la consulta: " . $conex->error);
    exit;
}

if ($tipos !== "") {
    $stmt->bind_param($tipos, ...$params);
}

if (!$stmt->execute()) {
    paginaError("Error al ejecutar la consulta: " . $stmt->error);
    exit;
}

$resultado = $stmt->get_result();
$usuarios  = $resultado ? $resultado->fetch_all(MYSQLI_ASSOC) : [];

$stmt->close();
$conex->close();

// 4. Vista con plantilla
inicioCabecera("GESTIÓN DE USUARIOS");
cabecera();
finCabecera();
inicioCuerpo("LISTADO DE USUARIOS");
cuerpo($usuarios, $filtroNick, $filtroProvincia, $filtroBorrado, $ordenCampo, $ordenSent, $puedeEditar);
finCuerpo();

// ******* Vista
function cabecera()
{
    ?>
    <style>
        .filtros-box { margin-bottom: 15px; padding: 10px; border: 1px solid #333; }
        .acciones-fila a { margin-right: 6px; text-decoration: none; }
    </style>
    <?php
}

function cuerpo(
    array $usuarios,
    string $filtroNick,
    string $filtroProvincia,
    string $filtroBorrado,
    string $ordenCampo,
    string $ordenSent,
    bool $puedeEditar
) {
    ?>
    <form class="filtros-box" method="get" action="">
        <label for="nick">Nick:</label>
        <input type="text" id="nick" name="nick" value="<?php echo htmlspecialchars($filtroNick, ENT_QUOTES, 'UTF-8'); ?>">

        <label for="provincia">Provincia:</label>
        <input type="text" id="provincia" name="provincia" value="<?php echo htmlspecialchars($filtroProvincia, ENT_QUOTES, 'UTF-8'); ?>">

        <label for="borrado">Borrado:</label>
        <select id="borrado" name="borrado">
            <option value="" <?php echo ($filtroBorrado === "") ? "selected" : ""; ?>>Todos</option>
            <option value="0" <?php echo ($filtroBorrado === "0") ? "selected" : ""; ?>>No borrados</option>
            <option value="1" <?php echo ($filtroBorrado === "1") ? "selected" : ""; ?>>Borrados</option>
        </select>

        <label for="orden">Ordenar por:</label>
        <select id="orden" name="orden">
            <option value="Nick" <?php echo ($ordenCampo === "Nick") ? "selected" : ""; ?>>Nick</option>
            <option value="nombre" <?php echo ($ordenCampo === "nombre") ? "selected" : ""; ?>>Nombre</option>
            <option value="nif" <?php echo ($ordenCampo === "nif") ? "selected" : ""; ?>>NIF</option>
            <option value="poblacion" <?php echo ($ordenCampo === "poblacion") ? "selected" : ""; ?>>Población</option>
            <option value="provincia" <?php echo ($ordenCampo === "provincia") ? "selected" : ""; ?>>Provincia</option>
            <option value="CP" <?php echo ($ordenCampo === "CP") ? "selected" : ""; ?>>CP</option>
            <option value="fecha_nacimiento" <?php echo ($ordenCampo === "fecha_nacimiento") ? "selected" : ""; ?>>Fecha nacimiento</option>
            <option value="borrado" <?php echo ($ordenCampo === "borrado") ? "selected" : ""; ?>>Borrado</option>
        </select>

        <select name="sentido" aria-label="Sentido de ordenación">
            <option value="ASC" <?php echo ($ordenSent === "ASC") ? "selected" : ""; ?>>Ascendente</option>
            <option value="DESC" <?php echo ($ordenSent === "DESC") ? "selected" : ""; ?>>Descendente</option>
        </select>

        <input type="submit" class="boton" value="Filtrar / Ordenar">
        <a href="index.php">Limpiar</a>
    </form>

    <?php if ($puedeEditar) { ?>
        <p>
            <a class="boton" href="nuevoUsuario.php">Nuevo usuario</a>
        </p>
    <?php } ?>

    <table class="tabla" border="1" cellpadding="5">
        <thead>
            <tr>
                <th>Nick</th>
                <th>Nombre</th>
                <th>NIF</th>
                <th>Dirección</th>
                <th>Población</th>
                <th>Provincia</th>
                <th>CP</th>
                <th>Fecha nacimiento</th>
                <th>Borrado</th>
                <th>Foto</th>
                <th>Operaciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($usuarios)) { ?>
                <tr>
                    <td colspan="11">No hay usuarios que coincidan con los criterios indicados.</td>
                </tr>
            <?php } else { ?>
                <?php foreach ($usuarios as $i => $u) {
                    $id        = (int) $u["cod_usuario"];
                    $claseFila = ($i % 2 === 0) ? "par" : "impar";
                    ?>
                    <tr class="<?php echo $claseFila; ?>">
                        <td><?php echo htmlspecialchars($u["Nick"], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($u["nombre"], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($u["nif"], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($u["direccion"], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($u["poblacion"], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($u["provincia"], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($u["CP"], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($u["fecha_nacimiento"] ?? "", ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo ((int)$u["borrado"] === 1) ? "Sí" : "No"; ?></td>
                        <td><?php echo htmlspecialchars($u["foto"], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="acciones-fila">
                            <a href="verUsuario.php?cod_usuario=<?php echo $id; ?>">Ver</a>
                            <?php if ($puedeEditar) { ?>
                                <a href="modificarUsuario.php?cod_usuario=<?php echo $id; ?>">Modificar</a>
                                <a href="borrarUsuario.php?cod_usuario=<?php echo $id; ?>">Borrar</a>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            <?php } ?>
        </tbody>
    </table>
    <?php
}
