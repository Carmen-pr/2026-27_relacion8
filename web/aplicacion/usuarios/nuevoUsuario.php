<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");

// --- CONTROLADOR ---
if (!isset($acceso) || !($acceso instanceof Acceso) || !$acceso->hayUsuario()) {
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

if (!$acceso->puedePermiso(2) || !$acceso->puedePermiso(3)) {
    if (function_exists("paginaError")) {
        paginaError("No tienes permisos para crear usuarios.");
    } else {
        echo "<div class='error'>Acceso no permitido.</div>";
    }
    exit;
}

$roles = (isset($acl) && ($acl instanceof ACLBD)) ? $acl->dameRoles() : [];

$datos = [
    "nick"             => "",
    "nombre"           => "",
    "nif"              => "",
    "direccion"        => "",
    "poblacion"        => "",
    "provincia"        => "",
    "CP"               => "00000",
    "fecha_nacimiento" => "",
    "rol"              => count($roles) > 0 ? (int)array_key_first($roles) : 0,
    "foto"             => ""
];
$errores = [];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["crear"])) {
    $datos["nick"]             = mb_strtolower(trim($_POST["nick"] ?? ""));
    $datos["nombre"]           = trim($_POST["nombre"] ?? "");
    $datos["nif"]              = mb_strtoupper(trim($_POST["nif"] ?? ""));
    $datos["direccion"]        = trim($_POST["direccion"] ?? "");
    $datos["poblacion"]        = trim($_POST["poblacion"] ?? "");
    $datos["provincia"]        = trim($_POST["provincia"] ?? "");
    $datos["CP"]               = trim($_POST["CP"] ?? "00000");
    $datos["fecha_nacimiento"] = trim($_POST["fecha_nacimiento"] ?? "");
    $datos["rol"]              = intval($_POST["rol"] ?? 0);

    $contrasena = $_POST["contrasena"] ?? "";
    $confirmar  = $_POST["confirmar_contrasena"] ?? "";

    if ($datos["nick"] === "") {
        $errores["nick"][] = "El nick es obligatorio.";
    } elseif (mb_strlen($datos["nick"]) > 50) {
        $errores["nick"][] = "El nick no puede superar los 50 caracteres.";
    } elseif (!preg_match('/^[a-z0-9_.-]+$/', $datos["nick"])) {
        $errores["nick"][] = "El nick solo puede tener letras minúsculas, números, guiones o punto.";
    } elseif (isset($acl) && $acl->existeUsuario($datos["nick"])) {
        $errores["nick"][] = "Ese nick ya existe en la ACL.";
    }

    if ($datos["nombre"] === "") {
        $errores["nombre"][] = "El nombre es obligatorio.";
    } elseif (mb_strlen($datos["nombre"]) > 50) {
        $errores["nombre"][] = "El nombre no puede superar los 50 caracteres.";
    }

    if ($contrasena === "" || mb_strlen($contrasena) < 4) {
        $errores["contrasena"][] = "La contraseña debe tener al menos 4 caracteres.";
    } elseif ($contrasena !== $confirmar) {
        $errores["contrasena"][] = "Las contraseñas no coinciden.";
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

    // Nombre aleatorio de 20 caracteres si se sube foto; si no, foto por defecto
    $nombreFoto = "defecto.png";
    if (isset($_FILES["foto"]) && is_array($_FILES["foto"]) && ($_FILES["foto"]["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $errSubida = $_FILES["foto"]["error"];
        if ($errSubida !== UPLOAD_ERR_OK) {
            $errores["foto"][] = "Error al subir el archivo de foto (código $errSubida).";
        } else {
            $tmpName    = $_FILES["foto"]["tmp_name"];
            $nombreOrig = $_FILES["foto"]["name"];
            $ext        = mb_strtolower(pathinfo($nombreOrig, PATHINFO_EXTENSION));
            $extsPermit = ["jpg", "jpeg", "png", "gif", "webp"];

            if (!in_array($ext, $extsPermit, true)) {
                $errores["foto"][] = "Formato de imagen no permitido (usa jpg, jpeg, png, gif o webp).";
            } else {
                $carpetaFotos = RUTABASE . "/imagenes/fotos/";
                if (!file_exists($carpetaFotos)) {
                    mkdir($carpetaFotos, 0775, true);
                }

                $chars     = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789";
                $aleatorio = "";
                for ($i = 0; $i < 20; $i++) {
                    $aleatorio .= $chars[rand(0, strlen($chars) - 1)];
                }
                $candidato = mb_substr($aleatorio . "." . $ext, 0, 50);
                $destino   = $carpetaFotos . $candidato;

                if (!move_uploaded_file($tmpName, $destino)) {
                    $errores["foto"][] = "No se ha podido guardar la foto en /imagenes/fotos.";
                } else {
                    $nombreFoto = $candidato;
                }
            }
        }
    }
    $datos["foto"] = $nombreFoto;

    if (count($errores) === 0) {
        if (!isset($conexion_bd) || !($conexion_bd instanceof mysqli)) {
            $errores["bd"][] = "No hay conexión disponible con la base de datos.";
        } else {
            $fechaSql = ($datos["fecha_nacimiento"] !== "") ? $datos["fecha_nacimiento"] : null;
            $dirSql   = ($datos["direccion"] !== "") ? $datos["direccion"] : null;
            $borrado  = 0;

            $sql = "INSERT INTO usuarios (nick, nombre, nif, direccion, poblacion, provincia, CP, fecha_nacimiento, borrado, foto)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conexion_bd->prepare($sql);
            if (!$stmt) {
                $errores["bd"][] = "Error al preparar inserción: " . $conexion_bd->error;
            } else {
                $stmt->bind_param(
                    "ssssssssis",
                    $datos["nick"],
                    $datos["nombre"],
                    $datos["nif"],
                    $dirSql,
                    $datos["poblacion"],
                    $datos["provincia"],
                    $datos["CP"],
                    $fechaSql,
                    $borrado,
                    $datos["foto"]
                );

                if (!$stmt->execute()) {
                    $errores["bd"][] = "Error al insertar el usuario en la BD: " . $stmt->error;
                    $stmt->close();
                } else {
                    $nuevoCodUsuario = $conexion_bd->insert_id;
                    $stmt->close();

                    $okAcl = $acl->anadirUsuario($datos["nombre"], $datos["nick"], $contrasena, $datos["rol"]);
                    if (!$okAcl) {
                        $del = $conexion_bd->prepare("DELETE FROM usuarios WHERE cod_usuario = ?");
                        if ($del) {
                            $del->bind_param("i", $nuevoCodUsuario);
                            $del->execute();
                            $del->close();
                        }
                        $errores["acl"][] = "No se ha podido registrar el usuario en la ACL.";
                    } else {
                        header("Location: /aplicacion/usuarios/verUsuario.php?id=" . $nuevoCodUsuario);
                        exit;
                    }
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
        "TEXTO"     => "Nuevo usuario",
        "ENLACE"    => "",
        "ADICIONAL" => ""
    ]
];

inicioCabecera("Nuevo Usuario");
cabecera();
finCabecera();
inicioCuerpo("Nuevo Usuario", $barra);
cuerpo($datos, $errores, $roles);
finCabecera();
// **********************************************************

// --- VISTA ---
function cabecera()
{
?>
<?php
}

function cuerpo(array $datos, array $errores, array $roles)
{
?>
    <h2>Alta de usuario</h2>

    <p>
        <a href="/aplicacion/usuarios/index.php" class="boton">Volver al listado</a>
    </p>

    <?php if (count($errores) > 0): ?>
        <div class="error">
            <?php foreach ($errores as $campo => $listaErrores): ?>
                <?php foreach ($listaErrores as $msg): ?>
                    <div><?php echo htmlspecialchars("$campo: $msg", ENT_QUOTES, "UTF-8"); ?></div>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form action="" method="post" enctype="multipart/form-data">
        <div>
            <label for="nick">Nick:</label>
            <input type="text" id="nick" name="nick" class="for_texto" maxlength="50"
                   value="<?php echo htmlspecialchars($datos["nick"], ENT_QUOTES, "UTF-8"); ?>" required>
        </div>

        <div>
            <label for="nombre">Nombre:</label>
            <input type="text" id="nombre" name="nombre" class="for_texto" maxlength="50"
                   value="<?php echo htmlspecialchars($datos["nombre"], ENT_QUOTES, "UTF-8"); ?>" required>
        </div>

        <div>
            <label for="contrasena">Contraseña:</label>
            <input type="password" id="contrasena" name="contrasena" class="for_texto" required>
        </div>

        <div>
            <label for="confirmar_contrasena">Confirmar contraseña:</label>
            <input type="password" id="confirmar_contrasena" name="confirmar_contrasena" class="for_texto" required>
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
            <label for="foto">Foto (opcional):</label>
            <input type="file" id="foto" name="foto" accept="image/*">
        </div>

        <br>
        <button type="submit" name="crear" value="1" class="boton">Guardar usuario</button>
        <a href="/aplicacion/usuarios/index.php" class="boton">Cancelar</a>
    </form>
<?php
}
