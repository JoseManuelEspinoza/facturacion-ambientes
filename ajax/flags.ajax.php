<?php
// Fase 4 (Grupo 2): encender o apagar una funcionalidad sin redesplegar
session_start();
require_once "../vendor/autoload.php";

use Controladores\ControladorFlags;

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['iniciarSesion']) || $_SESSION['iniciarSesion'] != 'ok') {
    http_response_code(401);
    echo json_encode(array('ok' => false, 'mensaje' => 'Sesión expirada.'));
    exit;
}
if (!ControladorFlags::ctrPuedeAdministrar()) {
    http_response_code(403);
    echo json_encode(array('ok' => false, 'mensaje' => 'Solo el administrador puede cambiar funcionalidades.'));
    exit;
}
if (isset($_POST['clave'], $_POST['activo'])) {
    echo json_encode(ControladorFlags::ctrCambiar((string)$_POST['clave'], $_POST['activo'] === '1'));
}
