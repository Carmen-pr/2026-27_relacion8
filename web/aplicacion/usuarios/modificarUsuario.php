<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");

// --- CONTROLADOR ---
if (!isset($acceso) || !($acceso instanceof Acceso) || !$acceso->hayUsuario()) {
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

if (!$acceso->puedePermiso(2) || !$acceso->puedePermiso(3)) {
    if (function_exists("paginaError")) {
        paginaError("No tienes permisos para modificar usuarios.");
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

$roles      = (isset($acl) && ($acl instanceof ACLBD)) ? $acl->dameRoles() : [];
$errorCarga = "";
$errores    = [];
$exitoClave = "";

$idParam   = isset($_GET["cod_usuario"]) ? intval($_GET["cod_usuario"]) : (isset($_GET["id"]) ? intval($_GET["id"]) : 0);
$nickParam = isset($_GET["nick"]) ? mb_strtolower(trim($_GET["nick"])) : "";

$usuarioActual = null;
if (!($conexion_bd instanceof mysqli) || $conexion_bd->connect_errno) {
    $errorCarga = "No hay conexión disponible con la base de datos.";
} elseif ($idParam <= 0 && $nickParam === "") {
    $errorCarga = "No se ha indicado un usuario válido.";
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
        $errorCarga = "Error al consultar el usuario: " . $conexion_bd->error;
    } else {
        $stmt->execute();
        $res = $stmt->get_result();
        $usuarioActual = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if (!$usuarioActual) {
            $errorCarga = "El usuario indicado no existe.";
        }
    }
}

$codUsuario = $usuarioActual ? (int)$usuarioActual["cod_usuario"] : 0;
$codAcl     = ($usuarioActual && isset($acl)) ? $acl->getCodUsuario($usuarioActual["Nick"]) : false;
$rolActual  = ($codAcl !== false && isset($acl)) ? (int)$acl->getUsuarioRole($codAcl) : 0;

$datos = [
    "Nick"             => $usuarioActual["Nick"] ?? "",
    "nombre"           => $usuarioActual["nombre"] ?? "",
    "nif"              => $usuarioActual["nif"] ?? "",
    "direccion"        => (string)($usuarioActual["direccion"] ?? ""),
    "poblacion"        => $usuarioActual["poblacion"] ?? "",
    "provincia"        => $usuarioActual["provincia"] ?? "",
    "CP"               => $usuarioActual["CP"] ?? "00000",
    "fecha_nacimiento" => (string)($usuarioActual["fecha_nacimiento"] ?? ""),
    "borrado"          => !empty($usuarioActual["borrado"]),
    "rol"              => $rolActual,
    "foto"             => $usuarioActual["foto"] ?? ""
];

if ($usuarioActual && $_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["cambiar_clave"])) {
        $nuevaClave = $_POST["nueva_contrasena"] ?? "";
        $repClave   = $_POST["repetir_contrasena"] ?? "";

        if ($nuevaClave === "" || mb_strlen($nuevaClave) < 4) {
            $errores["contrasena"][] = "La nueva contraseña debe tener al menos 4 caracteres.";
        } elseif ($nuevaClave !== $repClave) {
            $errores["contrasena"][] = "La repetición de contraseña no coincide.";
        } elseif ($codAcl === false) {
            $errores["acl"][] = "No se encontró el usuario en la ACL.";
        } else {
            if ($acl->setContrasenia((int)$codAcl, $nuevaClave)) {
                $exitoClave = "Contraseña actualizada correctamente en la ACL.";
            } else {
                $errores["acl"][] = "No se ha podido actualizar la contraseña en la ACL.";
            }
        }
    }

    if (isset($_POST["guardar"])) {
        // Nick no modificable
        $datos["nombre"]           = trim($_POST["nombre"] ?? "");
        $datos["nif"]              = mb_strtoupper(trim($_POST["nif"] ?? ""));
        $datos["direccion"]        = trim($_POST["direccion"] ?? "");
        $datos["poblacion"]        = trim($_POST["poblacion"] ?? "");
        $datos["provincia"]        = trim($_POST["provincia"] ?? "");
        $datos["CP"]               = trim($_POST["CP"] ?? "00000");
        $datos["fecha_nacimiento"] = trim($_POST["fecha_nacimiento"] ?? "");
        $datos["borrado"]          = isset($_POST["borrado"]);
        $datos["rol"]              = intval($_POST["rol"] ?? 0);

        if ($datos["nombre"] === "") {
            $errores["nombre"][] = "El nombre es obligatorio.";
        } elseif (mb_strlen($datos["nombre"]) > 50) {
            $errores["nombre"][] = "El nombre no puede superar los 50 caracteres.";
        }

        if (!isset($roles[$datos["rol"]])) {
            $errores["rol"][] = "Debes seleccionar un rol válido.";
        }

        if (mb_strlen($datos["nif"]) > 10) {
            $errores["nif"][] = "El NIF no puede superar los 10 caracteres.";
        }
        if (mb_strlen($datos["direccion"]) > 50) {
            $errores["direccion"][] = "La dirección no puede superar los 50 caracteres.";
        }
        if (mb_strlen($datos["poblacion"]) > 30) {
            $errores["poblacion"][] = "La población no puede superar los 30 caracteres.";
        }
        if (mb_strlen($datos["provincia"]) > 30) {
            $errores["provincia"][] = "La provincia no puede superar los 30 caracteres.";
        }
        if ($datos["CP"] === "") {
            $datos["CP"] = "00000";
        } elseif (!preg_match('/^\d{5}$/', $datos["CP"])) {
            $errores["CP"][] = "El CP debe tener 5 dígitos.";
        }

        if ($datos["fecha_nacimiento"] !== "") {
            $partesFecha = explode("-", $datos["fecha_nacimiento"]);
            if (count($partesFecha) !== 3 || !checkdate((int)$partesFecha[1], (int)$partesFecha[2], (int)$partesFecha[0])) {
                $errores["fecha_nacimiento"][] = "La fecha de nacimiento no es válida.";
            }
        }

        if (isset($_FILES["foto"]) && is_array($_FILES["foto"]) && ($_FILES["foto"]["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES["foto"]["error"] !== UPLOAD_ERR_OK) {
                $errores["foto"][] = "Error al subir la nueva foto.";
            } else {
                $ext        = mb_strtolower(pathinfo($_FILES["foto"]["name"], PATHINFO_EXTENSION));
                $extsPermit = ["jpg", "jpeg", "png", "gif", "webp"];
                if (!in_array($ext, $extsPermit, true)) {
                    $errores["foto"][] = "Formato de imagen no permitido.";
                } else {
                    $carpetaFotos = RUTABASE . "/imagenes/fotos/";
                    if (!file_exists($carpetaFotos)) {
                        mkdir($carpetaFotos, 0775, true);
                    }
                    $chars     = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789";
                    $aleatorio = "";
                    for ($i = 0; $i < 20; $i++) {
                        $aleatorio .= $chars[random_int(0, strlen($chars) - 1)];
                    }
                    $nuevoNombre = mb_substr($aleatorio . "." . $ext, 0, 50);
                    if (!move_uploaded_file($_FILES["foto"]["tmp_name"], $carpetaFotos . $nuevoNombre)) {
                        $errores["foto"][] = "No se ha podido guardar la nueva foto.";
                    } else {
                        $datos["foto"] = $nuevoNombre;
                    }
                }
            }
        }

        if (count($errores) === 0) {
            $fechaSql   = ($datos["fecha_nacimiento"] !== "") ? $datos["fecha_nacimiento"] : null;
            $dirSql     = ($datos["direccion"] !== "") ? $datos["direccion"] : null;
            $borradoInt = $datos["borrado"] ? 1 : 0;

            $sql = "UPDATE usuarios
                    SET nombre = ?, nif = ?, direccion = ?, poblacion = ?, provincia = ?, CP = ?, fecha_nacimiento = ?, borrado = ?, foto = ?
                    WHERE cod_usuario = ?";
            $stmt = $conexion_bd->prepare($sql);
            if (!$stmt) {
                $errores["bd"][] = "Error al preparar actualización: " . $conexion_bd->error;
            } else {
                $stmt->bind_param(
                    "sssssssisi",
                    $datos["nombre"],
                    $datos["nif"],
                    $dirSql,
                    $datos["poblacion"],
                    $datos["provincia"],
                    $datos["CP"],
                    $fechaSql,
                    $borradoInt,
                    $datos["foto"],
                    $codUsuario
                );

                if (!$stmt->execute()) {
                    $errores["bd"][] = "Error al actualizar el usuario: " . $stmt->error;
                    $stmt->close();
                } else {
                    $stmt->close();

                    if ($codAcl !== false && isset($acl)) {
                        $acl->setNombre((int)$codAcl, $datos["nombre"]);
                        $acl->setUsuarioRole((int)$codAcl, $datos["rol"]);
                        $acl->setBorrado((int)$codAcl, $datos["borrado"]);
                    }

                    $conexion_bd->close();
                    header("Location: /aplicacion/usuarios/verUsuario.php?cod_usuario=" . $codUsuario);
                    exit;
                }
            }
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
        "TEXTO"     => "Modificar usuario",
        "ENLACE"    => "",
        "ADICIONAL" => ""
    ]
];

inicioCabecera("Modificar Usuario");
cabecera();
finCabecera();
inicioCuerpo("Modificar Usuario", $barra);
cuerpo($codUsuario, $datos, $roles, $errores, $errorCarga, $exitoClave);
finCuerpo();
// **********************************************************

// --- VISTA ---
function cabecera()
{
?>
<?php
}

function cuerpo(int $codUsuario, array $datos, array $roles, array $errores, string $errorCarga, string $exitoClave)
{
    if ($errorCarga !== "" || $codUsuario <= 0) {
        echo "<div class='error'>" . htmlspecialchars($errorCarga !== "" ? $errorCarga : "Usuario no encontrado.", ENT_QUOTES, "UTF-8") . "</div>";
        echo "<p><a href='/aplicacion/usuarios/index.php' class='boton'>Volver al listado</a></p>";
        return;
    }

    $rutaFoto = "/imagenes/fotos/" . ($datos["foto"] !== "" ? $datos["foto"] : "defecto.png");
?>
    <h2>Modificar usuario</h2>

    <p>
        <a href="/aplicacion/usuarios/index.php" class="boton">Volver al listado</a>
        <a href="/aplicacion/usuarios/verUsuario.php?cod_usuario=<?php echo $codUsuario; ?>" class="boton">Ver usuario</a>
    </p>

    <?php if ($exitoClave !== ""): ?>
        <div><?php echo htmlspecialchars($exitoClave, ENT_QUOTES, "UTF-8"); ?></div>
    <?php endif; ?>

    <?php if (count($errores) > 0): ?>
        <div class="error">
            <?php foreach ($errores as $campo => $listaErrores): ?>
                <?php foreach ($listaErrores as $msg): ?>
                    <div><?php echo htmlspecialchars("$campo: $msg", ENT_QUOTES, "UTF-8"); ?></div>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div>
        <img src="<?php echo htmlspecialchars($rutaFoto, ENT_QUOTES, "UTF-8"); ?>"
             alt="Foto de <?php echo htmlspecialchars($datos["Nick"], ENT_QUOTES, "UTF-8"); ?>"
             width="80" height="80">
    </div>

    <form action="" method="post" enctype="multipart/form-data">
        <div>
            <label for="nick">Nick (no modificable):</label>
            <input type="text" id="nick" name="nick" class="for_texto" readonly
                   value="<?php echo htmlspecialchars($datos["Nick"], ENT_QUOTES, "UTF-8"); ?>">
        </div>

        <div>
            <label for="nombre">Nombre:</label>
            <input type="text" id="nombre" name="nombre" class="for_texto" maxlength="50"
                   value="<?php echo htmlspecialchars($datos["nombre"], ENT_QUOTES, "UTF-8"); ?>" required>
        </div>

        <div>
            <label for="rol">Rol (ACL):</label>
            <select id="rol" name="rol" class="for_texto">
                <?php foreach ($roles as $codRol => $nombreRol): ?>
                    <option value="<?php echo (int)$codRol; ?>"
                        <?php echo ((int)$datos["rol"] === (int)$codRol) ? "selected" : ""; ?>>
                        <?php echo htmlspecialchars($nombreRol, ENT_QUOTES, "UTF-8"); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="nif">NIF:</label>
            <input type="text" id="nif" name="nif" class="for_texto" maxlength="10"
                   value="<?php echo htmlspecialchars($datos["nif"], ENT_QUOTES, "UTF-8"); ?>">
        </div>

        <div>
            <label for="direccion">Dirección:</label>
            <input type="text" id="direccion" name="direccion" class="for_texto" maxlength="50"
                   value="<?php echo htmlspecialchars($datos["direccion"], ENT_QUOTES, "UTF-8"); ?>">
        </div>

        <div>
            <label for="poblacion">Población:</label>
            <input type="text" id="poblacion" name="poblacion" class="for_texto" maxlength="30"
                   value="<?php echo htmlspecialchars($datos["poblacion"], ENT_QUOTES, "UTF-8"); ?>">
        </div>

        <div>
            <label for="provincia">Provincia:</label>
            <input type="text" id="provincia" name="provincia" class="for_texto" maxlength="30"
                   value="<?php echo htmlspecialchars($datos["provincia"], ENT_QUOTES, "UTF-8"); ?>">
        </div>

        <div>
            <label for="CP">CP:</label>
            <input type="text" id="CP" name="CP" class="for_texto" maxlength="5"
                   value="<?php echo htmlspecialchars($datos["CP"], ENT_QUOTES, "UTF-8"); ?>">
        </div>

        <div>
            <label for="fecha_nacimiento">Fecha de nacimiento:</label>
            <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" class="for_texto"
                   value="<?php echo htmlspecialchars($datos["fecha_nacimiento"], ENT_QUOTES, "UTF-8"); ?>">
        </div>

        <div>
            <label for="foto">Cambiar foto (opcional):</label>
            <input type="file" id="foto" name="foto" accept="image/*">
        </div>

        <div>
            <label>
                <input type="checkbox" name="borrado" value="1" <?php echo $datos["borrado"] ? "checked" : ""; ?>>
                Borrado lógico
            </label>
        </div>

        <br>
        <button type="submit" name="guardar" value="1" class="boton">Guardar cambios</button>
        <a href="/aplicacion/usuarios/verUsuario.php?cod_usuario=<?php echo $codUsuario; ?>" class="boton">Cancelar (Ver)</a>
        <a href="/aplicacion/usuarios/index.php" class="boton">Cancelar (Listado)</a>
    </form>

    <hr>

    <h3>Cambiar contraseña</h3>
    <form action="" method="post">
        <div>
            <label for="nueva_contrasena">Nueva contraseña:</label>
            <input type="password" id="nueva_contrasena" name="nueva_contrasena" class="for_texto" required>
        </div>

        <div>
            <label for="repetir_contrasena">Repetir nueva contraseña:</label>
            <input type="password" id="repetir_contrasena" name="repetir_contrasena" class="for_texto" required>
        </div>

        <br>
        <button type="submit" name="cambiar_clave" value="1" class="boton">Actualizar contraseña</button>
    </form>
<?php
}
