<?php

class bfObservacion
{
    public function BFobservaciones() {

        if ($this->get_request_method() != "POST") {
            $this->response('', 406);
        }

        $params = json_decode(file_get_contents('php://input'), true);

        $login = $params['login'];
        $login = $login['LOGIN'];

        $this->dbSeguimientoConnect();

        $hoy = date("Y-m-d");

        $query = ("
					SELECT PedidoDespacho, observacionAsesor, pedidobloqueado, gestionAsesor, estado, AccionDespacho
						FROM BrutalForce
						WHERE loginDespacho = '$login'
						AND (FechaGestionDespacho BETWEEN ('$hoy 00:00:00') AND ('$hoy 23:59:59') OR fechagestionAsesor BETWEEN ('$hoy 00:00:00') AND ('$hoy 23:59:59'))
				");

        $rst = $this->connseguimiento->query(mb_convert_encoding($query, 'ISO-8859-1', 'UTF-8'));

        if ($rst->num_rows > 0) {

            $resultado = array();

            while ($row = $rst->fetch_assoc()) {
                $row['observacionAsesor'] = mb_convert_encoding($row['observacionAsesor'], 'UTF-8', 'ISO-8859-1');
                $resultado[] = $row;
            }
            $this->response($this->json(array($resultado)), 201);
        } else {
            $error = array();

            $this->response($this->json($error), 400);
        }
    }

}
