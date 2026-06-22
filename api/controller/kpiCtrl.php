<?php
header('Access-Control-Allow-Origin: *');
header("Access-Control-Allow-Credentials: true");
header('Access-Control-Allow-Methods: GET, PUT, POST, DELETE, OPTIONS');
header('Access-Control-Max-Age: 1000');
header('Access-Control-Allow-Headers: Origin, Content-Type, X-Auth-Token , Authorization');

$data = json_decode(file_get_contents("php://input"), true);
require_once '../class/kpi.php';

if (isset($data['method'])) {
    switch ($data['method']) {
        case 'contigenciaDiario':
            $user = new kpi();
            $user->contigenciaDiario($data['data']);
            break;
        case 'contigenciaAgente':
            $user = new kpi();
            $user->contigenciaAgente($data['data']);
            break;
        case 'contigenciaHoraAgente':
            $user = new kpi();
            $user->contigenciaHoraAgente($data['data']);
            break;
        case 'contigenciaHoraAgenteApoyo':
            $user = new kpi();
            $user->contigenciaHoraAgenteApoyo($data['data']);
            break;
        case 'contigenciaHoraAgenteTiempoCompleto':
            $user = new kpi();
            $user->contigenciaHoraAgenteTiempoCompleto($data['data']);
            break;
        case 'contigenciaHoraAgenteMmss':
            $user = new kpi();
            $user->contigenciaHoraAgenteMmss($data['data']);
            break;
        case 'AgenteEmtelco':
            $user = new kpi();
            $user->AgenteEmtelco($data['data']);
            break;
        case 'quitarUsuarioKpi':
            $user = new kpi();
            $user->quitarUsuarioKpi($data['data']);
            break;
        default:
            echo 'ninguna opción valida.';
            break;
    }
} else {
    echo 'ninguna opción valida.';
}