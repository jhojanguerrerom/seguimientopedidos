<?php


header('Access-Control-Allow-Origin: *');
header("Access-Control-Allow-Credentials: true");
header('Access-Control-Allow-Methods: GET, PUT, POST, DELETE, OPTIONS');
header('Access-Control-Max-Age: 1000');
header('Access-Control-Allow-Headers: Origin, Content-Type, X-Auth-Token , Authorization');

$data = json_decode(file_get_contents("php://input"), true);

if (isset($data['method'])) {
    switch ($data['method']) {
        case 'cierreMasivoIndividual':
            require_once '../class/Network.php';
            $user = new Network();
            $res = $user->cierreMasivoIndividual($data['data']);
            echo json_encode($res);
            break;
        case 'cierreSNR':
            require_once '../class/Network.php';
            $user = new Network();
            $res = $user->cierreSNR($data['data']);
            echo json_encode($res);
            break;
        case 'avancesHoraSolucion':
            require_once '../class/Network.php';
            $user = new Network();
            $res = $user->avancesHoraSolucion($data['data']);
            echo json_encode($res);
            break;

        case 'filterDataByClasificador':
            require_once '../class/Network.php';
            $user = new Network();
            $res = $user->filterDataByClasificador($data['data']);
            echo json_encode($res);
            break;
        
        case 'detalleAvancesHoraSolucion':
            require_once '../class/Network.php';
            $user = new Network();
            $res = $user->detalleAvancesHoraSolucion($data['data']);
            echo json_encode($res);
            break;
        case 'guardarGestionAvance':
            require_once '../class/Network.php';
            $user = new Network();
            $res = $user->guardarGestionAvance($data['data']);
            echo json_encode($res);
            break;
        case 'nuevoAvance':
            require_once '../class/Network.php';
            $user = new Network();
            $res = $user->nuevoAvance($data['data']);
            echo json_encode($res);
            break;
        case 'marca':
            require_once '../class/Network.php';
            $user = new Network();
            $res = $user->marca($data['data']);
            echo json_encode($res);
            break;
        case 'guarda':
            require_once '../class/Network.php';
            $user = new Network();
            $res = $user->guarda($data['data']);
            echo json_encode($res);
            break;
        case 'guardaPermisoAcceso':
            require_once '../class/Network.php';
            $user = new Network();
            $res = $user->guardaPermisoAcceso($data['data']);
            echo json_encode($res);
            break;

        /* BLOQUE REGISTROS */

        case 'registrosNetwork':
            require_once '../class/Network.php';
            $user = new Network();
            $res = $user->registrosNetwork($data['data']);
            echo json_encode($res);
            break;

        case 'csvRegistrosNetwork':
            require_once '../class/Network.php';
            $user = new Network();
            $res = $user->csvRegistrosNetwork($data['data']);
            echo json_encode($res);
            break;

        case 'registrosNetworkFiltradoTap':
            require_once '../class/Network.php';
            $user = new Network();
            $res = $user->registrosNetworkFiltradoTap($data['data']);
            echo json_encode($res);
            break;

        case 'csvRegistrosNetworkFiltradoTap':
            require_once '../class/Network.php';
            $user = new Network();
            $res = $user->csvRegistrosNetworkFiltradoTap($data['data']);
            echo json_encode($res);
            break;



        
        case 'updateTwentyMinutes':
            require_once '../class/Network.php';
            $user = new Network();
            $res = $user->updateTwentyMinutes();
            echo json_encode($res);
            break;

        default:
            echo 'ninguna opción valida.';
            break;
    }
} else {
    echo 'ninguna opción valida.';
}
