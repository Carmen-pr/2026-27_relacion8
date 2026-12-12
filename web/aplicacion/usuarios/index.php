<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");

// --- CONTROLADOR ---
// Requiere usuario validado y permiso 2 (acceso tablas administración)
if (!isset($acceso) || !($acceso instanceof Acceso) || !$acceso->hayUsuario()) {
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

if (!$acceso->puedePermiso(2)) {
    if (function_exists("paginaError")) {
        paginaError("No tienes permiso para acceder a la gestión de usuarios.");
    } else {
        echo "<div class='error'>Acceso no permitido.</div>";
    }
    exit;
}

// Permiso 3: edición de tablas de administración
$puedeEditar = $acceso->puedePermiso(3);

$filtroNick      = trim($_GET["nick"] ?? "");
$filtroProvincia = trim($_GET["provincia"] ?? "");
$filtroBorrado   = $_GET["borrado"] ?? "";
$ordenCampo      = $_GET["orden"] ?? "nick";
$ordenDir        = strtoupper($_GET["dir"] ?? "ASC");

$camposOrdenPermitidos = ["nick", "nombre", "provincia", "fecha_nacimiento", "borrado"];
if (!in_array($ordenCampo, $camposOrdenPermitidos, true)) {
    $ordenCampo = "nick";
}

if ($ordenDir !== "ASC" && $ordenDir !== "DESC") {
    $ordenDir = "ASC";
}

$usuarios = [];
$errorBd  = "";

if (!isset($conexion_bd) || !($conexion_bd instanceof mysqli) || $conexion_bd->connect_errno !== 0) {
    $errorBd = "No hay conexión disponible con la base de datos.";
} else {
    $condiciones = [];
    $tipos       = "";
    $parametros  = [];

    if ($filtroNick !== "") {
        $condiciones[] = "nick LIKE ?";
        $tipos        .= "s";
        $parametros[]  = "%" . $filtroNick . "%";
    }

    if ($filtroProvincia !== "") {
        $condiciones[] = "provincia LIKE ?";
        $tipos        .= "s";
        $parametros[]  = "%" . $filtroProvincia . "%";
    }

    if ($filtroBorrado === "0" || $filtroBorrado === "1") {
        $condiciones[] = "borrado = ?";
        $tipos        .= "i";
        $parametros[]  = intval($filtroBorrado);
    }

    // No se muestra cod_usuario según el enunciado
    $sql = "SELECT nick, nombre, nif, direccion, poblacion, provincia, CP, fecha_nacimiento, borrado, foto FROM usuarios";
    if (count($condiciones) > 0) {
        $sql .= " WHERE " . implode(" AND ", $condiciones);
    }
    $sql .= " ORDER BY {$ordenCampo} {$ordenDir}";

    $stmt = $conexion_bd->prepare($sql);
    if (!$stmt) {
        $errorBd = "Error al preparar la consulta de usuarios: " . $conexion_bd->error;
    } else {
        if ($tipos !== "") {
            $stmt->bind_param($tipos, ...$parametros);
        }

        if (!$stmt->execute()) {
            $errorBd = "Error al consultar los usuarios: " . $stmt->error;
        } else {
            $resultado = $stmt->get_result();
            if ($resultado) {
                while ($fila = $resultado->fetch_assoc()) {
                    $usuarios[] = $fila;
                }
                $resultado->free();
            }
        }
        $stmt->close();
    }
}

$barra = [
    [
        "TEXTO"     => "Inicio",
        "ENLACE"    => "/index.php",
        "ADICIONAL" => ""
    ],
    [
        "TEXTO"     => "Usuarios",
        "ENLACE"    => "/aplicacion/usuarios/index.php",
        "ADICIONAL" => ""
    ]
];

inicioCabecera("Gestión de Usuarios");
cabecera();
finCabecera();
inicioCuerpo("Listado de Usuarios", $barra);
cuerpo($usuarios, $filtroNick, $filtroProvincia, $filtroBorrado, $ordenCampo, $ordenDir, $puedeEditar, $errorBd);
finCuerpo();
// **********************************************************

// --- VISTA ---
function cabecera()
{
?>
<?php
}

function cuerpo(
    array $usuarios,
    string $filtroNick,
    string $filtroProvincia,
    string $filtroBorrado,
    string $ordenCampo,
    string $ordenDir,
    bool $puedeEditar,
    string $errorBd
) {
?>
    <h2>Listado de usuarios</h2>

    <?php if ($errorBd !== ""): ?>
        <div class="error"><?php echo htmlspecialchars($errorBd, ENT_QUOTES, "UTF-8"); ?></div>
    <?php endif; ?>

    <form action="" method="get">
        <label for="nick">Nick:</label>
        <input type="text" id="nick" name="nick" class="for_texto"
               value="<?php echo htmlspecialchars($filtroNick, ENT_QUOTES, "UTF-8"); ?>">

        <label for="provincia">Provincia:</label>
        <input type="text" id="provincia" name="provincia" class="for_texto"
               value="<?php echo htmlspecialchars($filtroProvincia, ENT_QUOTES, "UTF-8"); ?>">

        <label for="borrado">Estado:</label>
        <select id="borrado" name="borrado" class="for_texto">
            <option value="" <?php echo ($filtroBorrado === "") ? "selected" : ""; ?>>Todos</option>
            <option value="0" <?php echo ($filtroBorrado === "0") ? "selected" : ""; ?>>Activos</option>
            <option value="1" <?php echo ($filtroBorrado === "1") ? "selected" : ""; ?>>Borrados</option>
        </select>

        <label for="orden">Ordenar por:</label>
        <select id="orden" name="orden" class="for_texto">
            <option value="nick" <?php echo ($ordenCampo === "nick") ? "selected" : ""; ?>>Nick</option>
            <option value="nombre" <?php echo ($ordenCampo === "nombre") ? "selected" : ""; ?>>Nombre</option>
            <option value="provincia" <?php echo ($ordenCampo === "provincia") ? "selected" : ""; ?>>Provincia</option>
            <option value="fecha_nacimiento" <?php echo ($ordenCampo === "fecha_nacimiento") ? "selected" : ""; ?>>Fecha nacimiento</option>
            <option value="borrado" <?php echo ($ordenCampo === "borrado") ? "selected" : ""; ?>>Borrado</option>
        </select>

        <select id="dir" name="dir" class="for_texto">
            <option value="ASC" <?php echo ($ordenDir === "ASC") ? "selected" : ""; ?>>Ascendente</option>
            <option value="DESC" <?php echo ($ordenDir === "DESC") ? "selected" : ""; ?>>Descendente</option>
        </select>

        <button type="submit" class="boton">Filtrar</button>
        <a href="/aplicacion/usuarios/index.php" class="boton">Limpiar</a>
    </form>

    <br>

    <?php if ($puedeEditar): ?>
        <p>
            <a href="/aplicacion/usuarios/nuevoUsuario.php" class="boton">Nuevo usuario</a>
        </p>
    <?php endif; ?>

    <table class="tabla" border="1">
        <thead>
            <tr>
                <th>Foto</th>
                <th>Nick</th>
                <th>Nombre</th>
                <th>NIF</th>
                <th>Población</th>
                <th>Provincia</th>
                <th>CP</th>
                <th>Fecha nacimiento</th>
                <th>Borrado</th>
                <th>Operaciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($usuarios) === 0): ?>
                <tr>
                    <td colspan="10">No hay usuarios que coincidan con el criterio.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($usuarios as $fila): ?>
                    <?php
                    $paramNick = urlencode($fila["nick"]);
                    $rutaFoto  = "/imagenes/fotos/" . ($fila["foto"] !== "" ? $fila["foto"] : "defecto.png");
                    $esBorrado = !empty($fila["borrado"]);
                    ?>
                    <tr>
                        <td>
                            <img src="<?php echo htmlspecialchars($rutaFoto, ENT_QUOTES, "UTF-8"); ?>"
                                 alt="Foto de <?php echo htmlspecialchars($fila["nick"], ENT_QUOTES, "UTF-8"); ?>"
                                 width="40" height="40">
                        </td>
                        <td><?php echo htmlspecialchars($fila["nick"], ENT_QUOTES, "UTF-8"); ?></td>
                        <td><?php echo htmlspecialchars($fila["nombre"], ENT_QUOTES, "UTF-8"); ?></td>
                        <td><?php echo htmlspecialchars($fila["nif"], ENT_QUOTES, "UTF-8"); ?></td>
                        <td><?php echo htmlspecialchars($fila["poblacion"], ENT_QUOTES, "UTF-8"); ?></td>
                        <td><?php echo htmlspecialchars($fila["provincia"], ENT_QUOTES, "UTF-8"); ?></td>
                        <td><?php echo htmlspecialchars($fila["CP"], ENT_QUOTES, "UTF-8"); ?></td>
                        <td><?php echo htmlspecialchars((string)($fila["fecha_nacimiento"] ?? ""), ENT_QUOTES, "UTF-8"); ?></td>
                        <td><?php echo $esBorrado ? "Sí" : "No"; ?></td>
                        <td>
                            <a href="/aplicacion/usuarios/verUsuario.php?nick=<?php echo $paramNick; ?>">Ver</a>
                            <?php if ($puedeEditar): ?>
                                | <a href="/aplicacion/usuarios/modificarUsuario.php?nick=<?php echo $paramNick; ?>">Modificar</a>
                                | <a href="/aplicacion/usuarios/borrarUsuario.php?nick=<?php echo $paramNick; ?>">Borrar</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
<?php
}
