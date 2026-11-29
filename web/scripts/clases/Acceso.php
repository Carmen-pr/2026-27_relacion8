<?php
// Clase que gestiona el estado de autenticación y los permisos del usuario en la sesión
class Acceso
{
    // Variables de instancia tipadas para evitar avisos de análisis estático
    private bool $_validado;
    private string $_nick;
    private string $_nombre;
    private array $_permisos;

    // Constructor: inicializa las propiedades por defecto y recupera datos de sesión si existen
    public function __construct()
    {
        // Por defecto el usuario no está validado
        $this->_validado = false;
        // Nick vacío hasta que haya sesión válida
        $this->_nick = "";
        // Nombre vacío hasta que haya sesión válida
        $this->_nombre = "";
        // Array de permisos vacío por defecto
        $this->_permisos = [];

        // Cargamos los datos almacenados en $_SESSION si existen
        $this->recogerDeSesion();
    }

    /**
     * Funcion privada para guardar la información en la sesión
     *
     * @return boolean Devuelve true si se ha podido hacer. False en cualquier otro caso
     */
    private function escribirASesion(): bool
    {
        // Si no existe la superglobal $_SESSION, no podemos escribir en sesión
        if (!isset($_SESSION)) {
            return false;
        }

        // Si el usuario está validado, guardamos sus datos y permisos en $_SESSION["acceso"]
        if ($this->_validado) {
            $_SESSION["acceso"]["validado"] = true;
            $_SESSION["acceso"]["nick"] = $this->_nick;
            $_SESSION["acceso"]["nombre"] = $this->_nombre;
            $_SESSION["acceso"]["permisos"] = $this->_permisos;
        } else {
            // Si no está validado, marcamos validado como false en la sesión
            $_SESSION["acceso"]["validado"] = false;
        }

        // Devolvemos true indicando que la operación se completó correctamente
        return true;
    }

    /**
     * Función privada que recoje la información de la sesión
     *
     * @return boolean Devuelve true si se ha podido recoger
     */
    private function recogerDeSesion(): bool
    {
        // Comprobamos si faltan datos o si el usuario no estaba validado en sesión
        if (
            !isset($_SESSION) ||
            !isset($_SESSION["acceso"]) ||
            !isset($_SESSION["acceso"]["validado"]) ||
            $_SESSION["acceso"]["validado"] == false
        ) {
            // Marcamos el objeto como no validado
            $this->_validado = false;
        } else {
            // Recuperamos el estado y los datos del usuario desde $_SESSION["acceso"]
            $this->_validado = true;
            $this->_nick = (string) ($_SESSION["acceso"]["nick"] ?? "");
            $this->_nombre = (string) ($_SESSION["acceso"]["nombre"] ?? "");
            $this->_permisos = is_array($_SESSION["acceso"]["permisos"] ?? null)
                ? $_SESSION["acceso"]["permisos"]
                : [];
        }

        // Indicamos que la lectura de sesión finalizó correctamente
        return true;
    }

    /**
     * Sirve para registrar un usuario en la aplicación. Almacena
     * los valores en las propiedades apropiadas y en la sesión
     * para guardar en la sesión la información del usuario validado.
     *
     * @param string $nick nick del usuario a registrar
     * @param string $nombre nombre del usuario a registrar
     * @param array $permisos permisos del usuario a registrar
     * @return boolean Devuelve true si ha podido registrar el usuario
     */
    public function registrarUsuario(string $nick, string $nombre, array $permisos): bool
    {
        // Si el nick está vacío, no consideramos válido el registro; en caso contrario, sí
        if ($nick == "") {
            $this->_validado = false;
        } else {
            $this->_validado = true;
        }

        // Guardamos el nick, nombre y array de permisos en las propiedades del objeto
        $this->_nick = $nick;
        $this->_nombre = $nombre;
        $this->_permisos = $permisos;

        // Sincronizamos el estado en $_SESSION; si falla, devolvemos false
        if (!$this->escribirASesion()) {
            return false;
        }

        // Devolvemos true si el registro se guardó bien
        return true;
    }

    /**
     * Elimina la información de registro de un usuario
     *
     * @return boolean Devuelve true si ha podido hacerlo
     */
    public function quitarRegistroUsuario(): bool
    {
        // Marcamos el estado como no validado
        $this->_validado = false;

        // Actualizamos la sesión para reflejar el cierre de sesión
        if (!$this->escribirASesion()) {
            return false;
        }

        // Devolvemos true si se ha eliminado el registro correctamente
        return true;
    }

    /**
     * Función que devuelve si hay o no un usuario registrado
     *
     * @return boolean Devuelve true si hay usuario registrado. False en caso contrario
     */
    public function hayUsuario(): bool
    {
        // Retornamos el estado booleano actual de validación
        return (bool) $this->_validado;
    }

    /**
     * Función que devuelve si el usuario registrado tiene o no el permiso indicado
     *
     * @param integer $numero Numero de permiso a comprobar
     * @return bool Devuelve true si hay usuario registrado y tiene el permiso indicado
     */
    public function puedePermiso(int $numero): bool
    {
        // Si no hay usuario registrado, no tiene permiso
        if (!$this->hayUsuario()) {
            return false;
        }

        // Devolvemos true únicamente si el permiso $numero existe en $_permisos y evalúa a true
        return !empty($this->_permisos[$numero]);
    }

    /*
     * Métodos get
     */

    /**
     * Devuelve el nick del usuario indicado o false si no hay usuario
     *
     * @return string|false
     */
    public function getNick(): string|false
    {
        // Si no hay usuario registrado, devolvemos false
        if (!$this->hayUsuario()) {
            return false;
        }

        // Retornamos el nick del usuario registrado
        return $this->_nick;
    }

    /**
     * Devuelve el nombre del usuario registrado o false si no hay usuario
     *
     * @return string|false
     */
    public function getNombre(): string|false
    {
        // Si no hay usuario registrado, devolvemos false
        if (!$this->hayUsuario()) {
            return false;
        }

        // Retornamos el nombre del usuario registrado
        return $this->_nombre;
    }
}
