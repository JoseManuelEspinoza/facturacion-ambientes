<?php
namespace Controladores;

use Modelos\ModeloFlags;

/**
 * Fase 4 (Grupo 2, despliegue controlado): interruptores de funcionalidad.
 *
 * Uso:  if (ControladorFlags::activo('cuentas_por_cobrar')) { ... }
 *
 * - El valor se lee de la tabla feature_flag una sola vez por peticion.
 * - Si la tabla aun no existe (version anterior de la base) o la clave no esta registrada,
 *   la funcionalidad se considera ENCENDIDA: asi un rollback de la app o de la base no apaga nada.
 * - La variable de entorno FLAG_<CLAVE>=0|1 (por ejemplo FLAG_CUENTAS_POR_COBRAR=0) tiene prioridad:
 *   sirve como "interruptor de emergencia" desde el .env del servidor aunque la base falle.
 */
class ControladorFlags
{
    const PERFIL_ADMINISTRADOR = 'Administrador';

    private static $cache = null;

    public static function todos()
    {
        if (self::$cache === null) {
            self::$cache = array();
            try {
                foreach (ModeloFlags::mdlListar() as $flag) {
                    self::$cache[$flag['clave']] = $flag;
                }
            } catch (\Throwable $e) {
                self::$cache = array(); // tabla inexistente: todo encendido
            }
        }
        return self::$cache;
    }

    public static function activo($clave)
    {
        $entorno = getenv('FLAG_' . strtoupper($clave));
        if ($entorno !== false && $entorno !== '') {
            return $entorno === '1';
        }
        $flags = self::todos();
        return !isset($flags[$clave]) || (int)$flags[$clave]['activo'] === 1;
    }

    public static function ctrPuedeAdministrar()
    {
        return isset($_SESSION['perfil']) && $_SESSION['perfil'] === self::PERFIL_ADMINISTRADOR;
    }

    public static function ctrCambiar($clave, $activo)
    {
        if (!self::ctrPuedeAdministrar()) {
            return array('ok' => false, 'mensaje' => 'Solo el administrador puede cambiar funcionalidades.');
        }
        $flags = self::todos();
        if (!isset($flags[$clave])) {
            return array('ok' => false, 'mensaje' => 'Funcionalidad desconocida.');
        }
        $usuario = isset($_SESSION['usuario']) ? $_SESSION['usuario'] : 'desconocido';
        ModeloFlags::mdlCambiar($clave, $activo, $usuario);
        self::$cache = null;
        return array('ok' => true, 'activo' => self::activo($clave),
            'mensaje' => $activo ? 'Funcionalidad encendida' : 'Funcionalidad apagada');
    }
}
