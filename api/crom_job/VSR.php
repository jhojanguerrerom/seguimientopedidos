<?php

require_once '../class/ConnectionGestionOperativa.php';
$_DBG = new ConnectionGestionOperativa();

try {

    if (!empty($data)) {
        $fecha = $data;
    } else {
        $fecha = date('Y-m-d');
    }
	
    $url = "http://10.100.66.254/BB8/contingencias/Buscar/VSRgestor/" . $fecha;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    curl_setopt($ch, CURLOPT_URL, "$url");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, 0);

    curl_setopt($ch, CURLOPT_TIMEOUT, 60);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 60);
    $data = curl_exec($ch);

    $dataclick = json_decode($data, true);
    $contador = 0;
    $count = count($dataclick);

    for ($i = 0; $i < $count; $i++) {


        $stmt = $_DBG->prepare("SELECT 
								LEFT(A.direccion, 15) AS direccion,
								COUNT(*) AS veces_repetida,
								MIN(A.FECHA) AS primera_fecha,
								MAX(A.FECHA) AS ultima_fecha
							FROM dbo.FacPedidos_SSMM A WITH (NOLOCK) 
							WHERE A.FECHA BETWEEN DATEADD(DAY, -180, GETDATE()) AND DATEADD(DAY, 1, GETDATE())
								AND A.ESTADO_CLICK IN ('Incompleto','FallidaConVisita','FallidaConVisita')
								AND A.comentario IN ('FUERA DE NORMA TECNICA','FUERA DE COBERTURA','RED PENDIENTE EN EDIFICIO')
							 AND A.direccion = :pedido
							GROUP BY LEFT(A.direccion, 15)
							HAVING COUNT(*) > 1
							ORDER BY veces_repetida DESC;");
							var_dump $stmt;

        $stmt->execute(array(':pedido' => $dataclick[$i]['direccion_servicio']));
        $res = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($res)) {
            if ($res[0]['direccion'] !== null) {
                $variable = $res[0]['direccion'];
				
				
                $url = "http://10.100.66.254/BB8/contingencias/Buscar/VSRActualiza/" . $variable;
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                curl_setopt($ch, CURLOPT_URL, "$url");
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_HEADER, 0);
                curl_setopt($ch, CURLOPT_TIMEOUT, 60);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 60);
                $data = curl_exec($ch);
				
				//var_dump($data,$res,$q);exit();
				
                if ($data){
                    $contador++;
                }
            }
        }
    }

} catch (PDOException $e) {
    var_dump($e->getMessage());
}

if ($contador) {
    echo 'Se ingresaron en la fecha ' . date('Y-m-d H:i:s') . ' ' . $count . ' registros';
} else {
    echo 'No se ingresaron registros en bd sin gestionar fecha ' . date('Y-m-d H:i:s');
}
