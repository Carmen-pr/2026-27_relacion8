<?php

class ACLBD extends ACLBase
{
    private $_sqli;
    private $_hayConeccion;
    private $_prefijo = '_$"_';  // usado con algoritmo md5 como prefijo que se adjunta a la contraseña
                                // para darle mas seguridad

    public function __construct($servidor, $usuario, $contra, $bd)
    {
        mysqli_report(MYSQLI_REPORT_OFF);
        $this->_hayConeccion = true;
        $this->_sqli = new mysqli($servidor, $usuario, $contra, $bd);
        if (!$this->_sqli || $this->_sqli->connect_errno <> 0) {
            $this->_hayConeccion = false;
        } else {
            $this->_sqli->set_charset("utf8mb4");
        }
    }

    public function anadirRole(string $nombre, array $permisos = []): bool
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        $nombre = mb_substr(mb_strtolower($nombre), 0, 30);

        if ($this->existeNombreRole($nombre)) {
            return false;
        }

        $aPermisos = [];
        for ($cont = 1; $cont <= 10; $cont++) {
            $aPermisos[$cont] = (isset($permisos[$cont]) && (bool)$permisos[$cont]) ? '1' : '0';
        }

        $nombre = $this->_sqli->escape_string($nombre);

        $sentencia = "INSERT INTO acl_roles (" .
            " nombre, " .
            " perm1, perm2, perm3, perm4, perm5," .
            " perm6, perm7, perm8, perm9, perm10" .
            ") VALUES (" .
            " '$nombre', " .
            " {$aPermisos[1]}, {$aPermisos[2]}," .
            " {$aPermisos[3]}, {$aPermisos[4]}," .
            " {$aPermisos[5]}, {$aPermisos[6]}," .
            " {$aPermisos[7]}, {$aPermisos[8]}," .
            " {$aPermisos[9]}, {$aPermisos[10]}" .
            ")";
        $resultado = $this->_sqli->query($sentencia);
        return (bool)$resultado;
    }

    private function existeNombreRole(string $role): bool
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        $role = mb_substr(mb_strtolower($role), 0, 30);
        $role = $this->_sqli->escape_string($role);

        $sentencia = "SELECT * FROM acl_roles WHERE nombre='$role'";
        $resultado = $this->_sqli->query($sentencia);
        if (!$resultado) {
            return false;
        }

        $fila = $resultado->fetch_assoc();
        return ($fila !== null && $fila !== false);
    }

    public function getCodRole(string $nombre): int|false
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        $nombre = mb_substr(mb_strtolower($nombre), 0, 30);
        $nombre = $this->_sqli->escape_string($nombre);

        $consulta = "SELECT cod_acl_role FROM acl_roles WHERE nombre = '$nombre'";
        $resul = $this->_sqli->query($consulta);
        if (!$resul) {
            return false;
        }

        $fila = $resul->fetch_assoc();
        if (is_null($fila) || !$fila) {
            return false;
        }

        return intval($fila["cod_acl_role"]);
    }

    public function existeRole(int $codRole): bool
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        $codRole = intval($codRole);
        $consulta = "SELECT cod_acl_role FROM acl_roles WHERE cod_acl_role = $codRole";
        $resul = $this->_sqli->query($consulta);
        if (!$resul) {
            return false;
        }

        $fila = $resul->fetch_assoc();
        return (!is_null($fila) && $fila !== false);
    }

    public function getPermisosRole(int $codRole): array|false
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        if (!$this->existeRole($codRole)) {
            return false;
        }

        $codRole = intval($codRole);
        $consulta = "SELECT `perm1`, `perm2`, `perm3`, `perm4`, `perm5`," .
            " `perm6`, `perm7`, `perm8`, `perm9`, `perm10` " .
            "FROM `acl_roles` " .
            "WHERE cod_acl_role = $codRole";

        $resul = $this->_sqli->query($consulta);
        if (!$resul) {
            return false;
        }

        $fila = $resul->fetch_row();
        if (!$fila) {
            return false;
        }

        $perm = [];
        for ($cont = 1; $cont < 11; $cont++) {
            $perm[$cont] = (bool)$fila[$cont - 1];
        }

        return $perm;
    }

    public function getPermisoRole(int $codRole, int $numero): bool
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        if ($numero < 1 || $numero > 10) {
            return false;
        }

        $permisos = $this->getPermisosRole($codRole);
        if ($permisos === false) {
            return false;
        }

        return (bool)$permisos[$numero];
    }

    public function anadirUsuario(string $nombre, string $nick, string $contrasena, int $codRole): bool
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        if (!$this->existeRole($codRole)) {
            return false;
        }

        $nick = mb_strtolower($nick);

        if ($this->existeUsuario($nick)) {
            return false;
        }

        $nombre = $this->_sqli->escape_string(mb_substr($nombre, 0, 50));
        $nick = $this->_sqli->escape_string(mb_substr($nick, 0, 50));
        $codRole = intval($codRole);

        // usando sha1 tal como en la clase base
        $contrasena = mb_substr(sha1($contrasena), 0, 64);

        $consulta = "INSERT INTO acl_usuarios (" .
            " nick, nombre, contrasenia, cod_acl_role, borrado" .
            ") VALUES (" .
            " '$nick', '$nombre', '$contrasena', $codRole, 0)";
        return (bool)$this->_sqli->query($consulta);
    }

    public function getCodUsuario(string $nick): int|false
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        $nick = mb_strtolower($nick);
        $nick = $this->_sqli->escape_string(mb_substr($nick, 0, 50));

        $consulta = "SELECT cod_acl_usuario FROM acl_usuarios WHERE nick = '$nick'";
        $resul = $this->_sqli->query($consulta);
        if (!$resul) {
            return false;
        }

        $fila = $resul->fetch_assoc();
        return (is_null($fila) || !$fila) ? false : intval($fila["cod_acl_usuario"]);
    }

    public function existeCodUsuario(int $codUsuario): bool
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        $codUsuario = intval($codUsuario);
        $consulta = "SELECT cod_acl_usuario FROM acl_usuarios WHERE cod_acl_usuario = $codUsuario";
        $resul = $this->_sqli->query($consulta);
        if (!$resul) {
            return false;
        }

        $fila = $resul->fetch_assoc();
        return (!is_null($fila) && $fila !== false);
    }

    public function existeCodigoUsuario(int $codUsuario): bool
    {
        return $this->existeCodUsuario($codUsuario);
    }

    public function existeUsuario(string $nick): bool
    {
        return ($this->getCodUsuario($nick) !== false);
    }

    public function esValido(string $nick, string $contrasena): bool
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        $nick = mb_strtolower($nick);
        $nick = $this->_sqli->escape_string(mb_substr($nick, 0, 50));
        $hash = mb_substr(sha1($contrasena), 0, 64);

        $consulta = "SELECT contrasenia, borrado FROM acl_usuarios WHERE nick = '$nick'";
        $resul = $this->_sqli->query($consulta);
        if (!$resul) {
            return false;
        }

        $fila = $resul->fetch_assoc();
        if (is_null($fila) || !$fila) {
            return false;
        }

        if ((bool)$fila["borrado"]) {
            return false;
        }

        return ($fila["contrasenia"] === $hash);
    }

    public function getPermiso(int $codUsuario, int $numero): bool
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        if ($this->existeCodigoUsuario($codUsuario) === false) {
            return false;
        }

        $resul = $this->getPermisos($codUsuario);
        if ($resul === false || $numero < 1 || $numero > 10) {
            return false;
        }

        return (bool)$resul[$numero];
    }

    public function getPermisos(int $codUsuario): array|false
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        $codRole = $this->getUsuarioRole($codUsuario);
        if ($codRole === false) {
            return false;
        }

        return $this->getPermisosRole($codRole);
    }

    public function getNombre(int $codUsuario): string|false
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        if ($this->existeCodigoUsuario($codUsuario) === false) {
            return false;
        }

        $codUsuario = intval($codUsuario);
        $consulta = "SELECT nombre FROM acl_usuarios WHERE cod_acl_usuario = $codUsuario";
        $resul = $this->_sqli->query($consulta);
        if (!$resul) {
            return false;
        }

        $fila = $resul->fetch_assoc();
        if (is_null($fila) || !$fila) {
            return false;
        }

        return $fila["nombre"];
    }

    public function getBorrado(int $codUsuario): bool
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        if ($this->existeCodigoUsuario($codUsuario) === false) {
            return false;
        }

        $codUsuario = intval($codUsuario);
        $consulta = "SELECT borrado FROM acl_usuarios WHERE cod_acl_usuario = $codUsuario";
        $resul = $this->_sqli->query($consulta);
        if (!$resul) {
            return false;
        }

        $fila = $resul->fetch_assoc();
        if (is_null($fila) || !$fila) {
            return false;
        }

        return boolval($fila["borrado"]);
    }

    public function getUsuarioRole(int $codUsuario): int|false
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        if (!$this->existeCodUsuario($codUsuario)) {
            return false;
        }

        $codUsuario = intval($codUsuario);
        $consulta = "SELECT cod_acl_role FROM acl_usuarios WHERE cod_acl_usuario = $codUsuario";
        $resul = $this->_sqli->query($consulta);
        if (!$resul) {
            return false;
        }

        $fila = $resul->fetch_assoc();
        if (is_null($fila) || !$fila) {
            return false;
        }

        return intval($fila["cod_acl_role"]);
    }

    public function setNombre(int $codUsuario, string $nombre): bool
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        if ($this->existeCodigoUsuario($codUsuario) === false) {
            return false;
        }

        $codUsuario = intval($codUsuario);
        $nombre = $this->_sqli->escape_string(mb_substr($nombre, 0, 50));

        $consulta = "UPDATE acl_usuarios SET nombre = '$nombre' WHERE cod_acl_usuario = $codUsuario";
        return (bool)$this->_sqli->query($consulta);
    }

    public function setContrasenia(int $codUsuario, string $contrasenia): bool
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        if ($this->existeCodigoUsuario($codUsuario) === false) {
            return false;
        }

        $codUsuario = intval($codUsuario);
        $contrasenia = mb_substr(sha1($contrasenia), 0, 64);

        $consulta = "UPDATE acl_usuarios SET contrasenia = '$contrasenia' WHERE cod_acl_usuario = $codUsuario";
        return (bool)$this->_sqli->query($consulta);
    }

    public function setBorrado(int $codUsuario, bool $borrado): bool
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        if ($this->existeCodigoUsuario($codUsuario) === false) {
            return false;
        }

        $codUsuario = intval($codUsuario);
        $borrado = $borrado ? "1" : "0";
        $consulta = "UPDATE acl_usuarios SET borrado = $borrado WHERE cod_acl_usuario = $codUsuario";
        return (bool)$this->_sqli->query($consulta);
    }

    public function setUsuarioRole(int $codUsuario, int $role): bool
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        if (!$this->existeCodUsuario($codUsuario) || !$this->existeRole($role)) {
            return false;
        }

        $codUsuario = intval($codUsuario);
        $role = intval($role);

        $consulta = "UPDATE acl_usuarios SET cod_acl_role = $role WHERE cod_acl_usuario = $codUsuario";
        return (bool)$this->_sqli->query($consulta);
    }

    public function dameUsuarios(): array
    {
        if (!$this->_hayConeccion) {
            return [];
        }

        $consulta = "SELECT cod_acl_usuario, nick FROM acl_usuarios ORDER BY cod_acl_usuario";
        $datos = $this->_sqli->query($consulta);
        if (!$datos) {
            return [];
        }

        $res = [];
        while ($fila = $datos->fetch_assoc()) {
            $res[(int)$fila["cod_acl_usuario"]] = $fila["nick"];
        }

        return $res;
    }

    public function dameRoles(): array
    {
        if (!$this->_hayConeccion) {
            return [];
        }

        $consulta = "SELECT cod_acl_role, nombre FROM acl_roles ORDER BY cod_acl_role";
        $datos = $this->_sqli->query($consulta);
        if (!$datos) {
            return [];
        }

        $res = [];
        while ($fila = $datos->fetch_assoc()) {
            $res[(int)$fila["cod_acl_role"]] = $fila["nombre"];
        }

        return $res;
    }
}
