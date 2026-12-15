<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");

// --- CONTROLADOR ---
if (!isset($acceso) || !($acceso instanceof Acceso) || !$acceso->hayUsuario()) {
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

if (!$acceso->puedePermiso(2) || !$acceso->puedePermiso(3)) {
    if (function_exists("paginaError")) {
        paginaError("No tienes permisos para borrar usuarios.");
    } else {
        echo "<div class='error'>Acceso no permitido.</div>";
    }
    exit;
}

require_once(RUTABASE . "/aplicacion/config/acceso_bd.php");

/** @var string $bd_servidor */
/** @var string $bd_usuario */
/** @var string $bd_clave */
/** @var string $bd_nombre */

mysqli_report(MYSQLI_REPORT_OFF);
$conexion_bd = new mysqli($bd_servidor, $bd_usuario, $bd_clave, $bd_nombre);
if ($conexion_bd->connect_errno) {
    $conexion_bd = null;
} else {
    $conexion_bd->set_charset("utf8mb4");
}

$error   = "";
$usuario = null;

$idParam   = isset($_GET["cod_usuario"]) ? intval($_GET["cod_usuario"]) : (isset($_GET["id"]) ? intval($_GET["id"]) : 0);
$nickParam = isset($_GET["nick"]) ? mb_strtolower(trim($_GET["nick"])) : "";

if (!($conexion_bd instanceof mysqli) || $conexion_bd->connect_errno) {
    $error = "No hay conexión disponible con la base de datos.";
} elseif ($idParam <= 0 && $nickParam === "") {
    $error = "No se ha indicado un usuario válido.";
} else {
    if ($idParam > 0) {
        $stmt = $conexion_bd->prepare("SELECT cod_usuario, Nick, nombre, nif, direccion, poblacion, provincia, CP, fecha_nacimiento, borrado, foto FROM usuarios WHERE cod_usuario = ?");
        if ($stmt) {
            $stmt->bind_param("i", $idParam);
        }
    } else {
        $stmt = $conexion_bd->prepare("SELECT cod_usuario, Nick, nombre, nif, direccion, poblacion, provincia, CP, fecha_nacimiento, borrado, foto FROM usuarios WHERE Nick = ?");
        if ($stmt) {
            $stmt->bind_param("s", $nickParam);
        }
    }

    if (!$stmt) {
        $error = "Error al buscar el usuario: " . $conexion_bd->error;
    } else {
        $stmt->execute();
        $res = $stmt->get_result();
        $usuario = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if (!$usuario) {
            $error = "El usuario indicado no existe.";
        }
    }
}

// Borrado lógico en usuarios y en ACLBD (nunca borrado físico)
if ($usuario && $_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["confirmar_borrar"])) {
    $codUsuario    = (int)$usuario["cod_usuario"];
    $borradoLogico = 1;

    $stmt = $conexion_bd->prepare("UPDATE usuarios SET borrado = ? WHERE cod_usuario = ?");
    if (!$stmt) {
        $error = "Error al preparar el borrado lógico: " . $conexion_bd->error;
    } else {
        $stmt->bind_param("ii", $borradoLogico, $codUsuario);
        if (!$stmt->execute()) {
            $error = "No se ha podido borrar lógicamente el usuario: " . $stmt->error;
            $stmt->close();
        } else {
            $stmt->close();

            if (isset($acl) && ($acl instanceof ACLBD)) {
                $codAcl = $acl->getCodUsuario($usuario["Nick"]);
                if ($codAcl !== false) {
                    $acl->setBorrado((int)$codAcl, true);
                }
            }

            $conexion_bd->close();
            header("Location: /aplicacion/usuarios/index.php");
            exit;
        }
    }
}

if ($conexion_bd instanceof mysqli && !$conexion_bd->connect_errno) {
    $conexion_bd->close();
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
        "TEXTO"     => "Borrar usuario",
        "ENLACE"    => "",
        "ADICIONAL" => ""
    ]
];

inicioCabecera("Borrar Usuario");
cabecera();
finCabecera();
inicioCuerpo("Borrar Usuario", $barra);
cuerpo($usuario, $error);
finCuerpo();
// **********************************************************

// --- VISTA ---
function cabecera()
{
?>
<?php
}

function cuerpo(?array $usuario, string $error)
{
    if ($error !== "" || !$usuario) {
        echo "<div class='error'>" . htmlspecialchars($error !== "" ? $error : "Usuario no encontrado.", ENT_QUOTES, "UTF-8") . "</div>";
        echo "<p><a href='/aplicacion/usuarios/index.php' class='boton'>Volver al listado</a></p>";
        return;
    }

    $codUsuario = (int)$usuario["cod_usuario"];
?>
    <h2>Confirmar borrado lógico</h2>

    <?php if ($error !== ""): ?>
        <div class="error"><?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?></div>
    <?php endif; ?>

    <p>¿Seguro que deseas marcar como borrado al siguiente usuario? (No se eliminará físicamente de la base de datos).</p>

    <ul>
        <li><strong>Nick:</strong> <?php echo htmlspecialchars($usuario["Nick"], ENT_QUOTES, "UTF-8"); ?></li>
        <li><strong>Nombre:</strong> <?php echo htmlspecialchars($usuario["nombre"], ENT_QUOTES, "UTF-8"); ?></li>
        <li><strong>NIF:</strong> <?php echo htmlspecialchars($usuario["nif"], ENT_QUOTES, "UTF-8"); ?></li>
        <li><strong>Población:</strong> <?php echo htmlspecialchars($usuario["poblacion"], ENT_QUOTES, "UTF-8"); ?></li>
        <li><strong>Provincia:</strong> <?php echo htmlspecialchars($usuario["provincia"], ENT_QUOTES, "UTF-8"); ?></li>
        <li><strong>Estado actual borrado:</strong> <?php echo !empty($usuario["borrado"]) ? "Sí" : "No"; ?></li>
    </ul>

    <form action="" method="post">
        <button type="submit" name="confirmar_borrar" value="1" class="boton">Confirmar borrado</button>
        <a href="/aplicacion/usuarios/verUsuario.php?cod_usuario=<?php echo $codUsuario; ?>" class="boton">Cancelar (Ver usuario)</a>
        <a href="/aplicacion/usuarios/index.php" class="boton">Cancelar (Listado)</a>
    </form>
<?php
}
