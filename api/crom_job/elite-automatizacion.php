<?php

require_once '../class/ConnectionGestionOperativa.php';
$_DBG = new ConnectionGestionOperativa();

try {


    $stmt = $_DBG->prepare("SELECT VENTA,COD_CLIENTE,COD_ABONADO as PEDIDO,CLIENTE,TELEFONO_CONTACTO,COD_CAUSA,DES_CAUSA,FECHA_ALTA_VENTA,COD_CAUSA1
,DES_CAUSA1,COD_VENDEDOR,NOMBRE_VNEDEDOR,DISTRITO,DIRECCION,TIPO_VENTA,PRODUCTO,ETAPA,DIRECCION_VIEJA,ACTUACION
,COD_ESTADO,IND_CLASETRASLADO,NUM_REGISTRO,FECHA_MODIFICACION,DES_OBSERVACION,
CASE WHEN PROCESO='SQL_RedesIngenieria_Asignacion_Otras_Redes_Traslados' THEN 'Redes E Ingenieria-Traslados'
		WHEN PROCESO='SQL_RedesIngenieria_Asignacion_Otras_Redes_Ventas' THEN 'Redes E Ingenieria-Ventas'
		WHEN PROCESO='SQL_PostVentaAbonado_Traslados_Transferencias_Georeferenciacion' THEN 'Postventas'
		WHEN PROCESO='SQL_Ventas_Consulta_GestionPredios_EstudioPredios' THEN 'Ventas'
		ELSE  PROCESO END PROCESO,FECHA_CARGA
FROM FacInstalaciones_Pendientes_Asignaciones_Elite");

    $stmt->execute();
    $res = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($res) {

        $json_data = json_encode($res);

        $url = "http://10.100.66.254/BB8/contingencias/Buscar/eliteAutomatizacion/dd";

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json',
            'Content-Length: ' . strlen($json_data)
        ));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 60);

        $data = curl_exec($ch);

        if (curl_errno($ch)) {
            echo 'Error cURL: ' . curl_error($ch);
        }

        curl_close($ch);

        var_dump($data);
        die();

    }


} catch (PDOException $e) {
    var_dump($e->getMessage());
}