<?php
// Health check del sistema: GET /salud
// Lo usan Docker (healthcheck), el script de despliegue y la prueba de humo.
// Responde 200 si la app y la base de datos funcionan; 503 si no.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function cfg($clave, $porDefecto = '') {
    $v = getenv($clave);
    if ($v !== false) return $v;
    static $env = null;
    if ($env === null) {
        $ruta = __DIR__ . '/.env';
        $env = is_readable($ruta) ? (parse_ini_file($ruta, false, INI_SCANNER_RAW) ?: array()) : array();
    }
    return array_key_exists($clave, $env) ? $env[$clave] : $porDefecto;
}

$respuesta = array(
    'estado'   => 'ok',
    'version'  => cfg('APP_VERSION', 'local'),
    'ambiente' => cfg('AMBIENTE', 'local'),
    'color'    => cfg('APP_COLOR', 'unico'),   // blue | green con despliegue blue-green
);

try {
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s', cfg('DB_HOST', 'db'), cfg('DB_PORT', '3306'), cfg('DB_NAME'));
    $pdo = new PDO($dsn, cfg('DB_USER'), cfg('DB_PASSWORD'), array(
        PDO::ATTR_TIMEOUT => 3,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ));
    $pdo->query('SELECT 1');
    $respuesta['base_de_datos'] = 'ok';
} catch (Throwable $e) {
    error_log('salud: ' . $e->getMessage());   // el detalle va al log, no a la pantalla
    http_response_code(503);
    $respuesta['estado'] = 'error';
    $respuesta['base_de_datos'] = 'sin conexion';
}

echo json_encode($respuesta);
