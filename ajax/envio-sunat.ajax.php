<?php
session_start();

require_once "../vendor/autoload.php";
use Controladores\ControladorEnvioSunat;
use Controladores\ControladorVentas;
use Controladores\ControladorClientes;
use Controladores\ControladorEmpresa;
use Controladores\ControladorSunat;
use Controladores\Controlador;

class AjaxEvioSunat{
    public $idVenta;
    public function ajaxActualizarEvioSunat(){

        $idVenta = $this->idVenta;
        $respuesta = ControladorEnvioSunat::ctrActualizarVenta($idVenta);
        echo $respuesta;
    }

    public $idComprobante;
    public function ajaxEnvioBaja(){

        $idComprobante = $this->idComprobante;
        $respuesta = ControladorEnvioSunat::ctrBajaComprobante($idComprobante);
        echo $respuesta;
    }
}
if(isset($_POST['idVenta'])){
    $objVenta = new AjaxEvioSunat();
    $objVenta->idVenta = $_POST['idVenta'];
    $objVenta->ajaxActualizarEvioSunat();
}
if(isset($_POST['idComprobante'])){
    $objComprobante = new AjaxEvioSunat();
    $objComprobante->idComprobante = $_POST['idComprobante'];
    $objComprobante->ajaxEnvioBaja();
}

// MC-002 (correctivo): ids de TODOS los comprobantes pendientes, para "Reenviar todos"
if (isset($_POST['pendientes'])) {
    header('Content-Type: application/json; charset=utf-8');
    if (!isset($_SESSION['iniciarSesion']) || $_SESSION['iniciarSesion'] != 'ok') {
        http_response_code(401);
        echo json_encode(['error' => 'Sesion no iniciada']);
        exit;
    }
    $pendientes = ControladorVentas::ctrComprobantesPendientes();
    echo json_encode(array_map(function ($c) { return (int)$c['id']; }, $pendientes));
}
