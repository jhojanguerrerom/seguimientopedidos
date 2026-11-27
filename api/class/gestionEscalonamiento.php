<?php
require_once '../class/conection.php';
class gestionEscalonamiento
{
    private $_BD;

    public function __construct()
    {
        $this->_BD = new Conection();
    }

    public function gestionEscalonamiento()
    {

        try {
            /*ini_set('session.gc_maxlifetime', 3600); // 1 hour
            session_set_cookie_params(3600);
            session_start();

            if (!$_SESSION) {
                $response = ['state' => 99, 'title' => 'Su session ha caducado', 'text' => 'Inicia session nuevamente para continuar'];
            } else {*/

                /*LOGICA QUE LLEVA LA INFORMACION A TV, INTERNET-ToIp Y CORREGIR PORTAFOLIO*/
                $stmt = $this->_BD->query("SELECT e.pedido,
                                                   e.tarea,
                                                   e.tecnico,
                                                   e.id_tecnico,
                                                   e.fecha_solicitud,
                                                   e.fecha_gestion,
                                                   e.login_gestion,
                                                   e.engestion,
                                                   e.proceso,
                                                   e.producto,
                                                   e.motivo,
                                                   e.area,
                                                   e.region,
                                                   e.tipo_tarea,
                                                   e.tecnologia,
                                                   e.departamento,
                                                   e.prueba_smnet,
                                                   e.foto_adjunta,
                                                   e.marcacion_tap,
                                                   e.direccion_tap,
                                                   e.valor_tap,
                                                   e.informacion_adicional,
                                                   e.mac_real_cpe,
                                                   e.correa_marcacion,
                                                   observaciones,
                                                   id_terreno,
                                                   CASE
                                                       WHEN (SELECT COUNT(*)
                                                             FROM escalamiento_infraestructura e1
                                                             WHERE e1.pedido = e.pedido
                                                               AND e1.fecha_solicitud >= DATE_SUB(CURDATE(), INTERVAL 10 DAY)
                                                               AND e1.estado <> '0') > 0 THEN 'TRUE'
                                                       ELSE 'FALSE' END alerta
                                            FROM escalamiento_infraestructura e
                                            WHERE e.estado = '0'
                                              AND e.pedido <> ''
                                            ORDER BY e.fecha_solicitud");
                $stmt->execute();
                if ($stmt->rowCount()) {
                    $response = array('state' => 1, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC));
                } else {
                    $response = array('state' => 1, 'msj' => 'No se encontraron registros');
                }
           /* }*/
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }

        $this->_BD = null;
        echo json_encode($response);
    }

    public function datosescalamientosprioridad2()
    {

        try {
            /*ini_set('session.gc_maxlifetime', 3600); // 1 hour
            session_set_cookie_params(3600);
            session_start();*/
            $stmt = $this->_BD->query("SELECT e.pedido,
                                                   e.tarea,
                                                   e.tecnico,
                                                   e.id_tecnico,
                                                   e.fecha_solicitud,
                                                   e.fecha_gestion,
                                                   e.login_gestion,
                                                   e.engestion,
                                                   e.proceso,
                                                   e.producto,
                                                   e.motivo,
                                                   e.area,
                                                   e.region,
                                                   e.tipo_tarea,
                                                   e.tecnologia,
                                                   e.departamento,
                                                   e.prueba_smnet,
                                                   e.foto_adjunta,
                                                   e.marcacion_tap,
                                                   e.direccion_tap,
                                                   e.valor_tap,
                                                   e.informacion_adicional,
                                                   e.mac_real_cpe,
                                                   e.correa_marcacion,
                                                   observaciones,
                                                   id_terreno,
                                                   CASE
                                                       WHEN (SELECT COUNT(*)
                                                             FROM escalamiento_infraestructura e1
                                                             WHERE e1.pedido = e.pedido
                                                               AND e1.fecha_solicitud >= DATE_SUB(CURDATE(), INTERVAL 10 DAY)
                                                               AND e1.estado <> '0') > 0 THEN 'TRUE'
                                                       ELSE 'FALSE' END alerta
                                            FROM escalamiento_infraestructura e
                                            WHERE e.estado = '1'
                                              AND e.pedido <> ''
                                              AND e.tipificacion = 'Escalamiento ok nivel 2 Prioridad'
                                              AND e.ans < 20
                                            ORDER BY e.fecha_solicitud");
            if ($stmt->rowCount()) {
                $response = array('state' => 1, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC));
            } else {
                $response = array('state' => 0, 'msj' => 'No se encotraron registros');
            }
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_BD = null;
        echo json_encode($response);

    }

    public function marcaescalamiento($data)
    {

        try {
            /*ini_set('session.gc_maxlifetime', 3600); // 1 hour
            session_set_cookie_params(3600);
            session_start();*/
            $today = date("Y-m-d H:i:s");

            $params = json_decode(file_get_contents('php://input'), true);

            $datosguardar = $data['datos'];
            $login = $params['login'];
            $login = $login['LOGIN'];
            $pedido = $datosguardar['pedido'];
            $gestion = $datosguardar['bloqueo'];
            $producto = $datosguardar['producto'];

            if ($gestion == true) {
                $gestion = 1;
            } else {
                $gestion = 0;
            }

            $query = "SELECT id, login_gestion " .
                "FROM escalamiento_infraestructura where engestion = '1'  " .
                "and pedido = '$pedido' and producto = '$producto' AND (observacion_respuesta IS NULL OR tipificacion = 'Escalamiento ok nivel 2 Prioridad') ORDER BY fecha_solicitud DESC";

            $rst = $this->_BD->query($query);

            if ($rst->rowCount() > 0) {

                $resultado = array();

                while ($row = $rst->fetchAll(PDO::FETCH_ASSOC)) {
                    $resultado[] = $row;
                    $login_gestion = $row['login_gestion'];
                    $id = $row['id'];
                }
                if ($login == $login_gestion) {

                    $sqlupdate = "UPDATE escalamiento_infraestructura SET engestion = '0', " .
                        "login_gestion = '' " .
                        " WHERE id='$id' ";

                    $this->_BD->query($sqlupdate);
                    $response = array('state' => 1, 'msj' => 'Pedido desbloqueado');
                } else {
                    $response = array('state' => 0, 'msj' => 'Ha ocurrido un error interno intentalo nuevamente en unos minutos');
                }

            } else {

                $query = ("	SELECT id
						FROM escalamiento_infraestructura
						WHERE pedido = '$pedido'
						AND producto = '$producto' AND (observacion_respuesta IS NULL OR tipificacion = 'Escalamiento ok nivel 2 Prioridad') ORDER BY fecha_solicitud DESC						
				");

                $rst = $this->_BD->query($query);

                if ($rst->rowCount() > 0) {

                    $resultado = array();

                    while ($row = $rst->fetchAll(PDO::FETCH_ASSOC)) {
                        $resultado[] = $row;
                        $id = $row['id'];
                    }

                    $sqlupdate = "UPDATE escalamiento_infraestructura SET engestion = '$gestion', login_gestion = '$login' " .
                        " WHERE id='$id' ";

                    $rstupdate = $this->_BD->query($sqlupdate);
                    $rstupdate->execute();
                }
            }
        } catch (\Throwable $th) {
            //throw $th;
        }
        $this->_BD = '';
        echo json_encode($response);
    }
}


/*if ($rst->num_rows > 0) {

    $resultadoEscalamiento = [];
    while ($row = $rst->fetch_assoc()) {

        $row['pedido']                = mb_convert_encoding($row['pedido'], 'UTF-8', 'ISO-8859-1');
        $row['tarea']                 = mb_convert_encoding($row['tarea'], 'UTF-8', 'ISO-8859-1');
        $row['tecnico']               = mb_convert_encoding($row['tecnico'], 'UTF-8', 'ISO-8859-1');
        $row['id_tecnico']            = mb_convert_encoding($row['id_tecnico'], 'UTF-8', 'ISO-8859-1');
        $row['fecha_solicitud']       = mb_convert_encoding($row['fecha_solicitud'], 'UTF-8', 'ISO-8859-1');
        $row['fecha_gestion']         = mb_convert_encoding($row['fecha_gestion'], 'UTF-8', 'ISO-8859-1');
        $row['login_gestion']         = mb_convert_encoding($row['login_gestion'], 'UTF-8', 'ISO-8859-1');
        $row['engestion']             = mb_convert_encoding($row['engestion'], 'UTF-8', 'ISO-8859-1');
        $row['proceso']               = mb_convert_encoding($row['proceso'], 'UTF-8', 'ISO-8859-1');
        $row['observacion']           = mb_convert_encoding($row['observacion'], 'UTF-8', 'ISO-8859-1');
        $row['engestion']             = mb_convert_encoding($row['engestion'], 'UTF-8', 'ISO-8859-1');
        $row['proceso']               = mb_convert_encoding($row['proceso'], 'UTF-8', 'ISO-8859-1');
        $row['producto']              = mb_convert_encoding($row['producto'], 'UTF-8', 'ISO-8859-1');
        $row['motivo']                = mb_convert_encoding($row['motivo'], 'UTF-8', 'ISO-8859-1');
        $row['area']                  = mb_convert_encoding($row['area'], 'UTF-8', 'ISO-8859-1');
        $row['region']                = mb_convert_encoding($row['region'], 'UTF-8', 'ISO-8859-1');
        $row['tipo_tarea']            = mb_convert_encoding($row['tipo_tarea'], 'UTF-8', 'ISO-8859-1');
        $row['tecnologia']            = mb_convert_encoding($row['tecnologia'], 'UTF-8', 'ISO-8859-1');
        $row['departamento']          = mb_convert_encoding($row['departamento'], 'UTF-8', 'ISO-8859-1');
        $row['prueba_smnet']          = mb_convert_encoding($row['prueba_smnet'], 'UTF-8', 'ISO-8859-1');
        $row['foto_adjunta']          = mb_convert_encoding($row['foto_adjunta'], 'UTF-8', 'ISO-8859-1');
        $row['marcacion_tap']         = mb_convert_encoding($row['marcacion_tap'], 'UTF-8', 'ISO-8859-1');
        $row['direccion_tap']         = mb_convert_encoding($row['direccion_tap'], 'UTF-8', 'ISO-8859-1');
        $row['valor_tap']             = mb_convert_encoding($row['valor_tap'], 'UTF-8', 'ISO-8859-1');
        $row['informacion_adicional'] = mb_convert_encoding($row['informacion_adicional'], 'UTF-8', 'ISO-8859-1');
        $row['mac_real_cpe']          = mb_convert_encoding($row['mac_real_cpe'], 'UTF-8', 'ISO-8859-1');
        $row['correa_marcacion']      = mb_convert_encoding($row['correa_marcacion'], 'UTF-8', 'ISO-8859-1');
        $row['observaciones']         = mb_convert_encoding($row['observaciones'], 'UTF-8', 'ISO-8859-1');
        $row['alerta']                = mb_convert_encoding($row['alerta'], 'UTF-8', 'ISO-8859-1');

        // SE AGREGA LA DETENCION DE PORTAFOLIO PARA RECONOZCA EN VALOR
        $resultadoEscalamiento[] = $row;
    }

    $this->response($this->json([$resultadoEscalamiento]), 201);

} else {
    $error = [];
    $this->response($this->json($error), 400);
}
}

}*/
