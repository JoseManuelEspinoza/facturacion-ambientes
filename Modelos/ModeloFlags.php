<?php
namespace Modelos;

use Conect\Conexion;
use PDO;

/** Fase 4 (Grupo 2): lectura y cambio de los interruptores de funcionalidad. */
class ModeloFlags
{
    public static function mdlListar()
    {
        $stmt = Conexion::conectar()->prepare(
            "SELECT clave, descripcion, activo, actualizado, actualizado_por FROM feature_flag ORDER BY clave"
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function mdlCambiar($clave, $activo, $usuario)
    {
        $stmt = Conexion::conectar()->prepare(
            "UPDATE feature_flag SET activo = :activo, actualizado = NOW(), actualizado_por = :usuario WHERE clave = :clave"
        );
        $stmt->execute(array(':activo' => $activo ? 1 : 0, ':usuario' => $usuario, ':clave' => $clave));
        return $stmt->rowCount() > 0;
    }
}
