<?php

// Clase que representa un texto introducido por el usuario junto con su fecha y hora de creación
class RegistroTexto
{
    // Propiedad privada que guarda la cadena de texto registrada
    private string $texto;

    // Propiedad privada que guarda la fecha y hora exacta en que se creó el registro
    private DateTime $fechaHora;

    // Constructor: recibe el texto y asigna automáticamente la fecha y hora actual del sistema
    public function __construct(string $texto)
    {
        // Almacenamos el texto recibido en la propiedad privada $texto
        $this->texto = $texto;

        // Creamos un objeto DateTime con la fecha y hora actual según la zona horaria configurada
        $this->fechaHora = new DateTime();
    }

    // Devuelve la cadena de texto almacenada en el registro
    public function getTexto(): string
    {
        // Retornamos el valor privado $texto
        return $this->texto;
    }

    // Devuelve el objeto DateTime correspondiente a la fecha y hora del registro
    public function getFechaHora(): DateTime
    {
        // Retornamos la instancia DateTime almacenada en $fechaHora
        return $this->fechaHora;
    }

    // Devuelve la fecha y hora formateada como cadena de texto
    public function getFechaHoraFormateada(string $formato = "Y-m-d H:i:s"): string
    {
        // Aplicamos el formato solicitado sobre el objeto DateTime
        return $this->fechaHora->format($formato);
    }

    // Bloquea la creación o modificación dinámica de propiedades no declaradas
    public function __set(string $nombre, $valor): void
    {
        // Lanzamos excepción para deshabilitar la sobrecarga dinámica en esta clase
        throw new Exception("No se permite la sobrecarga dinámica de propiedades en " . __CLASS__ . " (propiedad: $nombre).");
    }

    // Bloquea la lectura dinámica de propiedades no declaradas
    public function __get(string $nombre)
    {
        // Lanzamos excepción para deshabilitar la sobrecarga dinámica en esta clase
        throw new Exception("No se permite la sobrecarga dinámica de propiedades en " . __CLASS__ . " (propiedad: $nombre).");
    }

    // Bloquea el uso de isset() sobre propiedades no declaradas
    public function __isset(string $nombre): bool
    {
        // Lanzamos excepción para deshabilitar la sobrecarga dinámica en esta clase
        throw new Exception("No se permite la sobrecarga dinámica de propiedades en " . __CLASS__ . " (propiedad: $nombre).");
    }

    // Bloquea el uso de unset() sobre propiedades no declaradas
    public function __unset(string $nombre): void
    {
        // Lanzamos excepción para deshabilitar la sobrecarga dinámica de propiedades
        throw new Exception("No se permite la sobrecarga dinámica de propiedades en " . __CLASS__ . " (propiedad: $nombre).");
    }
}
