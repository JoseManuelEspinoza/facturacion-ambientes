<?php
/* MP-003 (perfectivo): descarga del reporte de ventas en Excel .xlsx con filtro por
 * fechas, tipo de comprobante y vendedor. Solo Administrador y Especial (contable), RNF02. */
session_start();
require_once "../../vendor/autoload.php";

use Controladores\ExportadorXlsx;
use Modelos\ModeloReportes;

if (!isset($_SESSION['iniciarSesion']) || $_SESSION['iniciarSesion'] != 'ok'
    || !in_array($_SESSION['perfil'] ?? '', ['Administrador', 'Especial'], true)) {
    http_response_code(403);
    exit('Acceso restringido');
}

$fecha = function ($texto) {
    $d = DateTime::createFromFormat('d/m/Y', (string)$texto);
    return $d ? $d->format('Y-m-d') : date('Y-m-d');
};
$fechaInicial = $fecha($_GET['fechaini'] ?? '');
$fechaFinal = $fecha($_GET['fechafin'] ?? '');
$tipocomp = (string)($_GET['tipocomp'] ?? '00');
$vendedor = (int)($_GET['vendedor'] ?? 0);

$tipos = ['01' => 'Factura', '02' => 'Nota de venta', '03' => 'Boleta'];
$filas = [];
foreach (ModeloReportes::mdlReporteVentasDetalle($fechaInicial, $fechaFinal, $tipocomp, $vendedor) as $v) {
    $filas[] = [
        date('d/m/Y', strtotime($v['fecha_emision'])),
        $tipos[$v['tipocomp']] ?? $v['tipocomp'],
        $v['serie_correlativo'],
        $v['cliente'],
        $v['documento'],
        $v['vendedor'],
        $v['codmoneda'],
        (float)$v['subtotal'],
        (float)$v['igv'],
        (float)$v['total'],
    ];
}

$titulo = 'Reporte de ventas del ' . date('d/m/Y', strtotime($fechaInicial)) . ' al ' . date('d/m/Y', strtotime($fechaFinal));
ExportadorXlsx::enviar(
    'reporte-ventas-' . $fechaInicial . '-' . $fechaFinal . '.xlsx',
    'Ventas',
    $titulo,
    ['Fecha', 'Tipo', 'Comprobante', 'Cliente', 'RUC / DNI', 'Vendedor', 'Moneda', 'Valor venta', 'I.G.V.', 'Total'],
    $filas,
    [7, 8, 9]
);
