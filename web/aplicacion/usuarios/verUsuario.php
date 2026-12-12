<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");

// --- CONTROLADOR ---
if (!isset($acceso) || !($acceso instanceof Acceso) || !$acceso->hayUsuario()) {
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

if (!$acceso->puedePermiso(2)) {
    if (function_exists("paginaError")) {
        paginaError("No tienes permiso para ver este usuario.");
    } else {
        echo "<div class='error'>Acceso no permitido.</div>";
    }
    exit;
}

$puedeEditar = $acceso->puedePermiso(3);
$error       = "";
$usuario     = null;
$nombreRol   = "";

$idParam   = isset($_GET["id"]) ? intval($_GET["id"]) : 0;
$nickParam = isset($_GET["nick"]) ? mb_strtolower(trim($_GET["nick"])) : "";

if (!isset($conexion_bd) || !($conexion_bd instanceof mysqli)) {
    $error = "No hay conexión disponible con la base de datos.";
} elseif ($idParam <= 0 && $nickParam === "") {
    $error = "No se ha indicado un usuario válido.";
} else {
    if ($idParam > 0) {
        $stmt = $conexion_bd->prepare("SELECT cod_usuario, nick, nombre, nif, direccion, poblacion, provincia, CP, fecha_nacimiento, borrado, foto FROM usuarios WHERE cod_usuario = ?");
        if ($stmt) {
            $stmt->bind_param("i", $idParam);
        }
    } else {
        $stmt = $conexion_bd->prepare("SELECT cod_usuario, nick, nombre, nif, direccion, poblacion, provincia, CP, fecha_nacimiento, borrado, foto FROM usuarios WHERE nick = ?");
        if ($stmt) {
            $stmt->bind_param("s", $nickParam);
        }
    }

    if (!$stmt) {
        $error = "Error al consultar el usuario: " . $conexion_bd->error;
    } else {
        $stmt->execute();
        $res = $stmt->get_result();
        $usuario = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if (!$usuario) {
            $error = "El usuario indicado no existe.";
        } elseif (isset($acl) && ($acl instanceof ACLBD)) {
            $codAcl = $acl->getCodUsuario($usuario["nick"]);
            if ($codAcl !== false) {
                $codRol = $acl->getUsuarioRole($codAcl);
                $roles  = $acl->dameRoles();
                if ($codRol !== false && isset($roles[$codRol])) {
                    $nombreRol = $roles[$codRol];
                }
            }
        }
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
    ],
    [
        "TEXTO"     => "Ver usuario",
        "ENLACE"    => "",
        "ADICIONAL" => ""
    ]
];

inicioCabecera("Detalle de Usuario");
cabecera();
finCabecera();
inicioCuerpo("Detalle de Usuario", $barra);
cuerpo($usuario, $nombreRol, $puedeEditar, $error);
finCuerpo();
// **********************************************************

// --- VISTA ---
function cabecera()
{
?>
<?php
}

function cuerpo(?array $usuario, string $nombreRol, bool $puedeEditar, string $error)
{
    if ($error !== "" || !$usuario) {
        echo "<div class='error'>" . htmlspecialchars($error !== "" ? $error : "Usuario no encontrado.", ENT_QUOTES, "UTF-8") . "</div>";
        echo "<p><a href='/aplicacion/usuarios/index.php' class='boton'>Volver al listado</a></p>";
        return;
    }

    $codUsuario = (int)$usuario["cod_usuario"];
    $rutaFoto   = "/imagenes/fotos/" . ($usuario["foto"] !== "" ? $usuario["foto"] : "defecto.png");
    $esBorrado  = !empty($usuario["borrado"]);
?>
    <h2>Datos del usuario</h2>

    <p>
        <a href="/aplicacion/usuarios/index.php" class="boton">Volver al listado</a>
        <?php if ($puedeEditar): ?>
            <a href="/aplicacion/usuarios/modificarUsuario.php?id=<?php echo $codUsuario; ?>" class="boton">Modificar</a>
            <a href="/aplicacion/usuarios/borrarUsuario.php?id=<?php echo $codUsuario; ?>" class="boton">Borrar</a>
        <?php endif; ?>
    </p>

    <div>
        <img src="<?php echo htmlspecialchars($rutaFoto, ENT_QUOTES, "UTF-8"); ?>"
             alt="Foto de <?php echo htmlspecialchars($usuario["nick"], ENT_QUOTES, "UTF-8"); ?>"
             width="100" height="100">
    </div>

    <form action="" method="post">
        <div>
            <label for="nick">Nick:</label>
            <input type="text" id="nick" class="for_texto" readonly
                   value="<?php echo htmlspecialchars($usuario["nick"], ENT_QUOTES, "UTF-8"); ?>">
        </div>

        <div>
            <label for="nombre">Nombre:</label>
            <input type="text" id="nombre" class="for_texto" readonly
                   value="<?php echo htmlspecialchars($usuario["nombre"], ENT_QUOTES, "UTF-8"); ?>">
        </div>

        <div>
            <label for="rol">Rol (ACL):</label>
            <input type="text" id="rol" class="for_texto" readonly
                   value="<?php echo htmlspecialchars($nombreRol, ENT_QUOTES, "UTF-8"); ?>">
        </div>

        <div>
            <label for="nif">NIF:</label>
            <input type="text" id="nif" class="for_texto" readonly
                   value="<?php echo htmlspecialchars($usuario["nif"], ENT_QUOTES, "UTF-8"); ?>">
        </div>

        <div>
            <label for="direccion">Dirección:</label>
            <input type="text" id="direccion" class="for_texto" readonly
                   value="<?php echo htmlspecialchars((string)($usuario["direccion"] ?? ""), ENT_QUOTES, "UTF-8"); ?>">
        </div>

        <div>
            <label for="poblacion">Población:</label>
            <input type="text" id="poblacion" class="for_texto" readonly
                   value="<?php echo htmlspecialchars($usuario["poblacion"], ENT_QUOTES, "UTF-8"); ?>">
        </div>

        <div>
            <label for="provincia">Provincia:</label>
            <input type="text" id="provincia" class="for_texto" readonly
                   value="<?php echo htmlspecialchars($usuario["provincia"], ENT_QUOTES, "UTF-8"); ?>">
        </div>

        <div>
            <label for="CP">CP:</label>
            <input type="text" id="CP" class="for_texto" readonly
                   value="<?php echo htmlspecialchars($usuario["CP"], ENT_QUOTES, "UTF-8"); ?>">
        </div>

        <div>
            <label for="fecha_nacimiento">Fecha de nacimiento:</label>
            <input type="text" id="fecha_nacimiento" class="for_texto" readonly
                   value="<?php echo htmlspecialchars((string)($usuario["fecha_nacimiento"] ?? ""), ENT_QUOTES, "UTF-8"); ?>">
        </div>

        <div>
            <label for="borrado">Borrado:</label>
            <input type="text" id="borrado" class="for_texto" readonly
                   value="<?php echo $esBorrado ? "Sí" : "No"; ?>">
        </div>
    </form>
<?php
}
