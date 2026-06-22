<?php

require_once 'conection.php';
require_once '../class/notificationHelper.php';

class Network
{

    private $_DB;
    private $notificationHelper;

    public function __construct()
    {
        $this->_DB = new Conection();
        $this->notificationHelper = new NotificationHelper();
    }

    public function formartterIN($data){

        $dataExplode = explode(",",$data);

        $dataIN = '';
        if ($dataExplode > 0) {
            foreach ($dataExplode as $key) {
                $dataIN .= "'".$key."',";
            }
            $dataIN = trim($dataIN,',');
        } else {
            $dataIN = "'".$data."'";
        }

        return $dataIN;

    }

    public function cierreMasivoIndividual($data)
    {
        try {
            $stmt = $this->_DB->query("SELECT COUNT(*) as counter
            FROM network
            WHERE estado != '2' AND clasificador IN('cierre_masivo','cierre_individual') AND tipo_orden NOT IN('Tiquete SNR')
            ORDER BY fecha_ingreso ASC;");
            $stmt->execute();
            $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $counter = $res[0]['counter'];

            $stmt = $this->_DB->query("SELECT *,
            CASE
                WHEN region IN('CONet-Barrancabermeja','CONet-Bucaramanga','CONet-Floridablanca','CONet-Girón','CONet-Piedecuesta','CONet-Cúcuta','CONet-Duitama','CONet-Sogamoso','CONet-Tunja','CONet-Caucasia','CONet_Oriente cercano','CONet-SF de Ant','CONet-Uraba','CONet-MDE_Norte','CONet-MED_Sur','CONet-Oriente cercano') THEN 'CONet-ANDINA'
                WHEN region IN('CONet-Bogotá') THEN 'CONet-BOGOTA'
                WHEN region IN('CONet-Sincelejo','CONet-Santa Marta','CONet-Rioacha','CONet-Mont_Cereté','CONet-Valledupar','CONet-Cartagena','CONet-Barranquilla') THEN 'CONet-COSTA'
                WHEN region IN('CONet-Buga','CONet-Cali','CONet-Tuluá','CONet-Cartago','CONet-Ibagué','CONet-Pereira','CONet-Armenia','CONet-Pasto','CONet-Villavicencio','CONet-Popayán','CONet-Manizales') THEN 'CONet-SUR'
                ELSE 'CONet-DEFAULT'
            END AS area
            FROM network
            WHERE estado != '2' AND clasificador IN('cierre_masivo','cierre_individual') AND tipo_orden NOT IN('Tiquete SNR')
            ORDER BY fecha_ingreso ASC;");
            $stmt->execute();

            if ($stmt->rowCount()) {
                $response = ['state' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'counter' => $counter];
            } else {
                $response = ['state' => false, 'msj' => 'No se encontraron registros', 'counter' => $counter];
            }

            $this->_DB = null;

            return $response;

        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
    }

    public function cierreSNR($data)
    {
        try {
            $stmt = $this->_DB->query("SELECT COUNT(*) as counter 
            FROM network 
            WHERE estado != '2' AND tipo_orden = 'Tiquete SNR' AND clasificador NOT IN('permiso_acceso','filtrado_bocas_tap')
            AND clasificador IN('dispatch')
            ORDER BY fecha_ingreso ASC;");
            $stmt->execute();
            $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $counter = $res[0]['counter'];

            $stmt = $this->_DB->query("SELECT * 
            FROM network 
            WHERE estado != '2' AND tipo_orden = 'Tiquete SNR' AND clasificador NOT IN('permiso_acceso','filtrado_bocas_tap')
            AND clasificador IN('dispatch')
            ORDER BY fecha_ingreso ASC;");
            $stmt->execute();

            if ($stmt->rowCount()) {
                $response = ['state' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'counter' => $counter];
            } else {
                $response = ['state' => false, 'msj' => 'No se encontraron registros', 'counter' => $counter];
            }

            $this->_DB = null;

            return $response;

        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
    }

    public function avancesHoraSolucion($data)
    {
        try {

            $regiones = (isset($data['buscar']['regiones'])) ? htmlentities($data['buscar']['regiones']) : '';
            $tecnologia = (isset($data['buscar']['tecnologia'])) ? htmlentities($data['buscar']['tecnologia']) : '';

            $conditional = '';

            $regionesIN = $this->formartterIN($regiones);
            $tecnologiaIN = $this->formartterIN($tecnologia);
            
            if (!empty($regiones)) {
                $conditional .= "AND n.region IN($regionesIN) ";
            }

            if (!empty($tecnologia)) {
                $conditional .= "AND n.tecnologia IN($tecnologiaIN) ";
            }

            $stmt = $this->_DB->query("SELECT count(n.id) as total
            FROM network n
            WHERE n.clasificador = 'avance_solucion_falla' AND n.estado != '2' $conditional
            ORDER BY n.fecha_ingreso DESC;;");
            $stmt->execute();
            $count = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $stmt = $this->_DB->prepare("SELECT n.id, n.fecha_ingreso, n.fecha_marca, n.fecha_gestion, n.login_gestion, n.estado, n.numero_ticket, n.tecnologia, n.ubicacion, n.latitude, n.longitude, n.region, n.observacion_asesor, n.nombre_tecnico, n.cc_tecnico, n.numero_contacto, n.clasificador, n.tipo_accion, n.tipificacion
            FROM network n
            WHERE n.clasificador = 'avance_solucion_falla' AND n.estado != '2' $conditional
            ORDER BY n.fecha_ingreso DESC;;");

            $stmt->execute();
            if ($stmt->rowCount()) {
                $response = ['state' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'counter' => $count[0]['total']];
            } else {
                $response = ['state' => false, 'msj' => 'No se encontraron registros', 'counter' => $count[0]['total']];
            }

            $this->_DB = null;

            return $response;
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
    }

    public function filterDataByClasificador($data)
    {
        try {

            $clasificador = (isset($data['buscar']['clasificador'])) ? htmlentities($data['buscar']['clasificador']) : '';
            $regiones = (isset($data['buscar']['regiones'])) ? htmlentities($data['buscar']['regiones']) : '';
            $tecnologia = (isset($data['buscar']['tecnologia'])) ? htmlentities($data['buscar']['tecnologia']) : '';
            $tipo_orden = (isset($data['buscar']['tipo_orden'])) ? htmlentities($data['buscar']['tipo_orden']) : '';
            $tipo_solicitud = (isset($data['buscar']['tipo_solicitud'])) ? htmlentities($data['buscar']['tipo_solicitud']) : '';
            $tipo_evento = (isset($data['buscar']['tipo_evento'])) ? htmlentities($data['buscar']['tipo_evento']) : '';

            $conditional = '';
            
            $clasificadorIN = $this->formartterIN($clasificador);
            $regionesIN = $this->formartterIN($regiones);
            $tecnologiaIN = $this->formartterIN($tecnologia);
            $tipo_ordenIN = $this->formartterIN($tipo_orden);
            $tipo_solicitudIN = $this->formartterIN($tipo_solicitud);
            $tipo_eventoIN = $this->formartterIN($tipo_evento);


            if ($clasificador == 'cierre_masivo,cierre_individual') {
                $conditional .= "AND n.tipo_orden NOT IN('Tiquete SNR') ";
            }
            
            if (!empty($regiones)) {
                $conditional .= "AND n.region IN($regionesIN) ";
            }

            if (!empty($tecnologia)) {
                $conditional .= "AND n.tecnologia IN($tecnologiaIN) ";
            }

            if (!empty($tipo_orden)) {
                $conditional .= "AND n.tipo_orden IN($tipo_ordenIN) ";
            }

            if (!empty($tipo_solicitud)) {
                $conditional .= "AND n.tipo_solicitud IN($tipo_solicitudIN) ";
            }

            if (!empty($tipo_evento)) {
                $conditional .= "AND n.tipo_evento IN($tipo_eventoIN) ";
            }

            $conditional = trim($conditional);

            $sql_counter = "SELECT count(n.id) as total
            FROM network n
            WHERE n.clasificador IN($clasificadorIN) AND n.estado != '2' $conditional
            ORDER BY n.fecha_ingreso ASC;";
            //ORDER BY n.login_gestion DESC, n.fecha_marca DESC;";

            $stmt = $this->_DB->query($sql_counter);
            $stmt->execute();
            $count = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $sql = "SELECT *,
            CASE
                WHEN n.region IN('CONet-Barrancabermeja','CONet-Bucaramanga','CONet-Floridablanca','CONet-Girón','CONet-Piedecuesta','CONet-Cúcuta','CONet-Duitama','CONet-Sogamoso','CONet-Tunja','CONet-Caucasia','CONet_Oriente cercano','CONet-SF de Ant','CONet-Uraba','CONet-MDE_Norte','CONet-MED_Sur','CONet-Oriente cercano') THEN 'CONet-ANDINA'
                WHEN n.region IN('CONet-Bogotá') THEN 'CONet-BOGOTA'
                WHEN n.region IN('CONet-Sincelejo','CONet-Santa Marta','CONet-Rioacha','CONet-Mont_Cereté','CONet-Valledupar','CONet-Cartagena','CONet-Barranquilla') THEN 'CONet-COSTA'
                WHEN n.region IN('CONet-Buga','CONet-Cali','CONet-Tuluá','CONet-Cartago','CONet-Ibagué','CONet-Pereira','CONet-Armenia','CONet-Pasto','CONet-Villavicencio','CONet-Popayán','CONet-Manizales') THEN 'CONet-SUR'
                ELSE 'CONet-DEFAULT'
            END AS area
            FROM network n
            WHERE n.clasificador IN($clasificadorIN) AND n.estado != '2' $conditional
            ORDER BY n.fecha_ingreso ASC;";
            //ORDER BY n.login_gestion DESC, n.fecha_marca DESC;";

            $stmt = $this->_DB->prepare($sql);

            $stmt->execute();
            if ($stmt->rowCount()) {
                $response = ['state' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'counter' => $count[0]['total']];
            } else {
                $response = ['state' => false, 'msj' => 'No se encontraron registros', 'counter' => $count[0]['total']];
            }

            $this->_DB = null;

            return $response;
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
    }

    public function detalleAvancesHoraSolucion($data)
    {
        try {

            $id = $data['id'];

            $stmt = $this->_DB->prepare(
                "SELECT id, observacion_tecnico, tiempo_expectativa_solucion, estado_avance, numero_ticket,
                CASE
                    WHEN region IN('CONet-Barrancabermeja','CONet-Bucaramanga','CONet-Floridablanca','CONet-Girón','CONet-Piedecuesta','CONet-Cúcuta','CONet-Duitama','CONet-Sogamoso','CONet-Tunja','CONet-Caucasia','CONet_Oriente cercano','CONet-SF de Ant','CONet-Uraba','CONet-MDE_Norte','CONet-MED_Sur','CONet-Oriente cercano') THEN 'CONet-ANDINA'
                    WHEN region IN('CONet-Bogotá') THEN 'CONet-BOGOTA'
                    WHEN region IN('CONet-Sincelejo','CONet-Santa Marta','CONet-Rioacha','CONet-Mont_Cereté','CONet-Valledupar','CONet-Cartagena','CONet-Barranquilla') THEN 'CONet-COSTA'
                    WHEN region IN('CONet-Buga','CONet-Cali','CONet-Tuluá','CONet-Cartago','CONet-Ibagué','CONet-Pereira','CONet-Armenia','CONet-Pasto','CONet-Villavicencio','CONet-Popayán','CONet-Manizales') THEN 'CONet-SUR'
                    ELSE 'CONet-DEFAULT'
                END AS area
                FROM network
                WHERE id = $id;
            ");

            $stmt->execute();
            if ($stmt->rowCount()) {
                $response = ['state' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
            } else {
                $response = ['state' => false, 'msj' => 'No se encontraron registros'];
            }

            $this->_DB = null;

            return $response;
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
    }

    public function guardarGestionAvance($data)
    {
        try {
            $id = $data['id'];
            $fecha_gestion_avance = date('Y-m-d H:i:s');
            $estado_avance = $data['estado_avance'];
            $avance = $data['avance'];
            $login_gestion = $data['login_gestion'];

            $stmt = $this->_DB->prepare("UPDATE network
                SET observacion_tecnico = :avance, observacion_asesor = :observacion_asesor, estado = :estado, estado_avance = :estado_avance, fecha_gestion = :fecha_gestion_avance, login_gestion = :login_gestion
                WHERE id = :id;
            ");

            $stmt->execute([
                ':avance' => $avance,
                ':observacion_asesor' => "Gestionado",
                ':estado' => '2',
                ':estado_avance' => $estado_avance,
                ':fecha_gestion_avance' => $fecha_gestion_avance,
                ':login_gestion' => $login_gestion,
                ':id' => $id,
            ]);

            if ($stmt->rowCount() == 1) {
                $response = ['state' => true, 'msj' => 'El avance fue guardado satisfactoriamente'];
            } else {
                $response = ['state' => false, 'msj' => 'Ha ocurrido un erro interno intentalo nuevamente en unos minutos'];
            }

            return $response;

        } catch (PDOException $r) {
            var_dump($r->getMessage());
        }
        $this->_DB = null;
    }

    public function nuevoAvance($data)
    {

        try {

            $fecha_ingreso = date('Y-m-d H:i:s');
            $numero_ticket = $data['numero_ticket'];
            $tecnologia = $data['tecnologia'];
            $direccion = "";
            $observacion = $data['avance'];
            $region = $data['region'];
            $clasificador = "avance_solucion_falla";
            $latitude = "0.0";
            $longitude = "0.0";
            $hora_estimada = date('Y-m-d').' '.$data['hora_solucion'];
            $node = "";
            $amplifier = "";
            $tap = "";
            $portTap = "";

            $nombre_asesor = $data['login_asesor'];
            $cedula_asesor = "";

            $stmt = $this->_DB->prepare("SELECT * FROM network WHERE numero_ticket = :numero_ticket AND fecha_ingreso >= :fecha_ingreso AND estado != :estado");
            $stmt->execute([
                ':numero_ticket' => $numero_ticket,
                ':fecha_ingreso' => date('Y-m-d').' 00:00:00',
                ':estado' => '2',
            ]);
            if ($stmt->rowCount() > 0) {
    
                $response = ['state' => false, 'msj' => 'Ya hay un proceso con este ticket, espera a que sea resuelto.'];

            } else {
                $stmt = $this->_DB->prepare("INSERT INTO network(fecha_ingreso, fecha_marca, fecha_gestion, login_gestion, estado, numero_ticket, tecnologia, ubicacion, latitude, longitude, observacion_tecnico, observacion_asesor, nombre_tecnico, cc_tecnico, clasificador, numero_contacto, region, nodo, amplificador, tap, boca_tap, estado_avance, tiempo_expectativa_solucion)
                VALUES (:fecha_ingreso,:fecha_marca,:fecha_gestion,:login_gestion,:estado,:numero_ticket,:tecnologia,:ubicacion,:latitude,:longitude,:observacion_tecnico,:observacion_asesor,:nombre_tecnico,:cc_tecnico,:clasificador,:numero_contacto,:region,:nodo,:amplificador,:tap,:boca_tap,:estado_avance,:tiempo_expectativa_solucion);");
    
                $stmt->execute([
                    ':fecha_ingreso' => $fecha_ingreso,
                    ':fecha_marca' => $fecha_ingreso,
                    ':fecha_gestion' => $fecha_ingreso,
                    ':login_gestion' => $nombre_asesor,
                    ':estado' => '2',
                    ':numero_ticket' => $numero_ticket,
                    ':tecnologia' => $tecnologia,
                    ':ubicacion' => $direccion,
                    ':latitude' => $latitude,
                    ':longitude' => $longitude,
                    ':observacion_tecnico' => $observacion,
                    ':observacion_asesor' => "Aprobación OK",
                    ':nombre_tecnico' => $nombre_asesor,
                    ':cc_tecnico' => $cedula_asesor,
                    ':clasificador' => $clasificador,
                    ':numero_contacto' => '',
                    ':region' => $region,
                    ':nodo' => $node,
                    ':amplificador' => $amplifier,
                    ':tap' => $tap,
                    ':boca_tap' => $portTap,
                    ':estado_avance' => '1',
                    ':tiempo_expectativa_solucion' => $hora_estimada,
                ]);
    
                if ($stmt->rowCount() == 1) {
                    $response = ['state' => true, 'msj' => 'El avance fue guardado satisfactoriamente'];
                } else {
                    $response = ['state' => false, 'msj' => 'Ha ocurrido un erro interno intentalo nuevamente en unos minutos'];
                }
            }

            
            return $response;

        } catch (PDOException $r) {
            var_dump($r->getMessage());
        }
        $this->_DB = null;
    }

    public function marca($data)
    {
        try {
            $user = $data['usuario'];
            $tarea = $data['tarea'];


            if (!$user) {
                $response = ['state' => 99, 'title' => 'Su session ha expirado', 'text' => 'Inicia session nuevamente para continuar'];
            } else {

                $stmt = $this->_DB->prepare("SELECT m.* FROM network m WHERE m.id = :tarea");
                $stmt->execute([':tarea' => $tarea]);


                if ($stmt->rowCount()) {
                    $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    $stmt = $this->_DB->query("SELECT login FROM usuarios WHERE perfil IN('11','22')");
                    $stmt->execute();
                    $res1 = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    $usuarios_array = array_column($res1, 'login');

                    if ($res[0]['estado'] == '0') {
                        $stmt = $this->_DB->prepare("UPDATE network SET estado = '1', login_gestion = :user, fecha_marca = :fecha WHERE id = :tarea");
                        $stmt->execute([':user' => $user, ':fecha' => date('Y-m-d H:i:s'), ':tarea' => $tarea]);
                        if ($stmt->rowCount()) {
                            $response = ['state' => true, 'msj' => 'Tarea Bloqueada correctamente'];

                            $tecid = $res[0]['cc_tecnico'];
                            $taskMsg = $res[0]['numero_ticket'];
                            $message = [
                                "title" => "Gestion Network",
                                "body" => "Tu solicitud para la tarea $taskMsg en network esta siendo gestionada por $user.",
                            ];

                            $this->notificationHelper->sendNotification($tecid, $message);
                            $this->notificationHelper->createNotification($tecid, $message['title'], $message['body']);
                        } else {
                            $response = ['state' => false, 'msj' => 'Ha ocurrido un error interno intentalo nuevamente en unos minutos'];
                        }
                    } elseif (($res[0]['estado'] == '1') && ($res[0]['login_gestion'] == $user || in_array($user, $usuarios_array))) {
                        $stmt = $this->_DB->prepare("UPDATE network SET estado = '0', login_gestion = NULL, fecha_marca = NULL WHERE id = :tarea");
                        $stmt->execute([':tarea' => $tarea]);
                        if ($stmt->rowCount()) {
                            $response = ['state' => true, 'msj' => 'Tarea Desbloqueado correctamente'];
                        } else {
                            $response = ['state' => false, 'msj' => 'Ha ocurrido un error interno intentalo nuevamente en unos minutos'];
                        }
                    } else {
                        $response = ['state' => false, 'msj' => 'La tarea se encuentra Bloqueado por otro agente'];
                    }
                } else {
                    $response = ['state' => false, 'msj' => 'La tarea no existe'];
                }
            }

            $this->_DB = null;

            return $response;

        } catch (PDOException $t) {
            var_dump($t->getMessage());
        }
    }

    public function guarda($data)
    {
        try {
            $id = $data['id'];
            $fecha = date('Y-m-d H:i:s');
            $tipificacion = $data['tipificacion'];
            $tipificacion2 = $data['tipificaciones2'];
            $observacion = $data['observacion'];
            $user = $data['usuario'];
            $usuario_gestion = $data['usuario_gestion'];

            $stmt = $this->_DB->prepare("SELECT * FROM network WHERE id = :id");
            $stmt->execute([':id' => $id]);
            if ($stmt->rowCount() == 1) {
                $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if ($res[0]['login_gestion'] == $usuario_gestion) {

                    $estado = '2';
                    $fecha_monitoreo = null;

                    $observacion = $res[0]['observacion_asesor'] . " || " . $observacion;
                    $observacion = trim($observacion, " || ");

                    if ($tipificacion == 'En monitoreo' || $tipificacion == 'Monitoreo') {
                        $estado = '1';
                        $fecha_monitoreo = date('Y-m-d H:i:s');
                    }
                    
                    if ($tipificacion2 == 'En monitoreo' || $tipificacion2 == 'Monitoreo') {
                        $estado = '1';
                        $fecha_monitoreo = date('Y-m-d H:i:s');
                    }

                    $stmt = $this->_DB->prepare("UPDATE network SET fecha_gestion = :fecha, observacion_asesor = :obser, tipo_accion = :tipifica, tipificacion = :tipifica2,  estado = :estado, tiempo_expectativa_solucion = :fecha_monitoreo WHERE id = :id");

                    $stmt->execute([
                        ':fecha' => $fecha,
                        ':tipifica' => $tipificacion,
                        ':tipifica2' => $tipificacion2,
                        ':obser' => $observacion,
                        ':id' => $id,
                        ':estado' => $estado,
                        ':fecha_monitoreo' => $fecha_monitoreo,
                    ]);

                    if ($stmt->rowCount() == 1) {
                        $response = ['state' => true, 'msj' => 'La tarea se ha guardado correctamente'];

                        $tecid = $res[0]['cc_tecnico'];
                        $taskMsg = $res[0]['numero_ticket'];
                        $message = [
                            "title" => "Gestion Network",
                            "body" => "Tu solicitud para la tarea $taskMsg en network a finalizado, ingresa a los detalles para mas información.",
                        ];

                        $this->notificationHelper->sendNotification($tecid, $message);
                        $this->notificationHelper->createNotification($tecid, $message['title'], $message['body']);
                    } else {
                        $response = ['state' => false, 'msj' => 'Ha ocurrido un erro interno intentalo nuevamente en unos minutos'];
                    }
                } else {
                    $response = ['state' => false, 'msj' => 'La tarea se encuentra en gestión por otro asesor'];

                }
            } else {
                $response = ['state' => false, 'msj' => 'Tarea no existe'];
            }


            return $response;

        } catch (PDOException $r) {
            var_dump($r->getMessage());
        }
        $this->_DB = null;
    }

    public function guardaPermisoAcceso($data)
    {
        try {
            $id = $data['id'];
            $fecha = date('Y-m-d H:i:s');
            $tipificacion = $data['tipificacion'];
            $tipificacion2 = $data['tipificaciones2'];
            $observacion = $data['observacion'];
            $user = $data['usuario'];
            $usuario_gestion = $data['usuario_gestion'];

            $stmt = $this->_DB->prepare("SELECT * FROM network WHERE id = :id");
            $stmt->execute([':id' => $id]);
            if ($stmt->rowCount() == 1) {
                $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if ($res[0]['login_gestion'] == $usuario_gestion) {

                    $estado = '2';
                    $fecha_monitoreo = null;

                    $observacion = $res[0]['observacion_asesor'] . " || " . $observacion;
                    $observacion = trim($observacion, " || ");

                    if ($tipificacion == 'En monitoreo' || $tipificacion == 'Monitoreo') {
                        $estado = '1';
                        $fecha_monitoreo = date('Y-m-d H:i:s');
                    }
                    
                    if ($tipificacion2 == 'En monitoreo' || $tipificacion2 == 'Monitoreo') {
                        $estado = '1';
                        $fecha_monitoreo = date('Y-m-d H:i:s');
                    }

                    $stmt = $this->_DB->prepare("UPDATE network SET fecha_gestion = :fecha, observacion_asesor = :obser, tipo_accion = :tipifica, tipificacion = :tipifica2,  estado = :estado, tiempo_expectativa_solucion = :fecha_monitoreo WHERE id = :id");

                    $stmt->execute([
                        ':fecha' => $fecha,
                        ':tipifica' => $tipificacion,
                        ':tipifica2' => $tipificacion2,
                        ':obser' => $observacion,
                        ':id' => $id,
                        ':estado' => $estado,
                        ':fecha_monitoreo' => $fecha_monitoreo,
                    ]);

                    if ($stmt->rowCount() == 1) {
                        $response = ['state' => true, 'msj' => 'La tarea se ha guardado correctamente'];

                        if ($estado == '2') {
                            $tecid = $res[0]['cc_tecnico'];
                            $taskMsg = $res[0]['numero_ticket'];
                            $message = [
                                "title" => "Gestion Network",
                                "body" => "Tu solicitud para la tarea $taskMsg en network a finalizado, ingresa a los detalles para mas información.",
                            ];
    
                            $this->notificationHelper->sendNotification($tecid, $message);
                            $this->notificationHelper->createNotification($tecid, $message['title'], $message['body']);
                        }

                    } else {
                        $response = ['state' => false, 'msj' => 'Ha ocurrido un erro interno intentalo nuevamente en unos minutos'];
                    }
                } else {
                    $response = ['state' => false, 'msj' => 'La tarea se encuentra en gestión por otro asesor'];

                }
            } else {
                $response = ['state' => false, 'msj' => 'Tarea no existe'];
            }


            return $response;

        } catch (PDOException $r) {
            var_dump($r->getMessage());
        }
        $this->_DB = null;
    }

    /* public function guardaPermisoAcceso($data)
    {
        try {
            $id = $data['id'];
            $fecha = date('Y-m-d H:i:s');
            $tipificacion2 = $data['tipificaciones2'];
            $observacion = $data['observacion'];
            $user = $data['usuario'];
            $usuario_gestion = $data['usuario_gestion'];

            $stmt = $this->_DB->prepare("SELECT * FROM network WHERE id = :id");
            $stmt->execute([':id' => $id]);
            if ($stmt->rowCount() == 1) {
                $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if ($res[0]['login_gestion'] == $usuario_gestion) {
                    $stmt = $this->_DB->prepare("UPDATE network SET fecha_gestion = :fecha, observacion_asesor = :obser, tipificacion = :tipifica2,  estado = '2' WHERE id = :id");

                    $stmt->execute([
                        ':fecha' => $fecha,
                        ':tipifica2' => $tipificacion2,
                        ':obser' => $observacion,
                        ':id' => $id,
                    ]);

                    if ($stmt->rowCount() == 1) {
                        $response = ['state' => true, 'msj' => 'La tarea se ha guardado correctamente'];
                        
                        $tecid = $res[0]['cc_tecnico'];
                        $taskMsg = $res[0]['numero_ticket'];
                        $message = [
                            "title" => "Gestion Network",
                            "body" => "Tu solicitud para la tarea $taskMsg en network a finalizado, ingresa a los detalles para mas información.",
                        ];

                        $this->notificationHelper->sendNotification($tecid, $message);
                        $this->notificationHelper->createNotification($tecid, $message['title'], $message['body']);
                    } else {
                        $response = ['state' => false, 'msj' => 'Ha ocurrido un erro interno intentalo nuevamente en unos minutos'];
                    }
                } else {
                    $response = ['state' => false, 'msj' => 'La tarea se encuentra en gestión por otro asesor'];

                }
            } else {
                $response = ['state' => false, 'msj' => 'Tarea no existe'];
            }


            return $response;

        } catch (PDOException $r) {
            var_dump($r->getMessage());
        }
        $this->_DB = null;
    } */

    /* BLOQUE REGISTROS */

    public function registrosNetwork($data)
    {

        try {

            $pagenum = $data['page'];
            $pagesize = $data['size'];
            $offset = ($pagenum - 1) * $pagesize;
            $search = (!isset($data['search'])) ? '' : $data['search'];

            $condicion = '';
            if (!empty($data['data']['fechaini'])) {
                $fechaini = $data['data']['fechaini'];
                $fechafin = $data['data']['fechafin'];
                $condicion = " AND fecha_ingreso BETWEEN '$fechaini 00:00:00' AND '$fechafin 23:59:59' ";
            } else {
                $fechaini = date('Y-m-d');
                $fechafin = date('Y-m-d');
                $condicion = " AND fecha_ingreso BETWEEN '$fechaini 00:00:00' AND '$fechafin 23:59:59' ";
            }

            if (isset($data['pedido'])) {
                $pedido = $data['pedido'];
                $condicion = " AND numero_ticket = '$pedido' ";
            }

            $stmt = $this->_DB->query("SELECT count(*) counter 
            FROM network 
            WHERE 1=1 $condicion AND estado = '2' AND clasificador NOT IN ('filtrado_bocas_tap')
            ORDER BY fecha_ingreso ASC;");
            $stmt->execute();
            $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $counter = $res[0]['counter'];

            $sql = "SELECT *,
            CASE
                WHEN region IN('CONet-Barrancabermeja','CONet-Bucaramanga','CONet-Floridablanca','CONet-Girón','CONet-Piedecuesta','CONet-Cúcuta','CONet-Duitama','CONet-Sogamoso','CONet-Tunja','CONet-Caucasia','CONet_Oriente cercano','CONet-SF de Ant','CONet-Uraba','CONet-MDE_Norte','CONet-MED_Sur','CONet-Oriente cercano') THEN 'CONet-ANDINA'
                WHEN region IN('CONet-Bogotá') THEN 'CONet-BOGOTA'
                WHEN region IN('CONet-Sincelejo','CONet-Santa Marta','CONet-Rioacha','CONet-Mont_Cereté','CONet-Valledupar','CONet-Cartagena','CONet-Barranquilla') THEN 'CONet-COSTA'
                WHEN region IN('CONet-Buga','CONet-Cali','CONet-Tuluá','CONet-Cartago','CONet-Ibagué','CONet-Pereira','CONet-Armenia','CONet-Pasto','CONet-Villavicencio','CONet-Popayán','CONet-Manizales') THEN 'CONet-SUR'
                ELSE 'CONet-DEFAULT'
            END AS area
            FROM network
            WHERE 1 = 1 AND clasificador NOT IN ('filtrado_bocas_tap', 'tap_filter') AND estado = '2' $condicion
            ORDER BY fecha_ingreso ASC
            limit $offset, $pagesize";

            $stmt = $this->_DB->prepare($sql);
            $stmt->execute();
            if ($stmt->rowCount()) {
                $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $response = ['state' => 1, 'data' => $result, 'counter' => $counter];
            } else {
                $response = ['state' => 0, 'msj' => 'No se encontraron registros'];
            }
            $this->_DB = null;
            return $response;
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
    }

    public function csvRegistrosNetwork($params)
    {

        ini_set('memory_limit', '256M');

        try {
            //$datos = $params['datos'];
            $fechaini = $params['fechaini'];
            $fechafin = $params['fechafin'];

            if ($fechaini == "" && $fechafin == "") {
                $fechaini = date("Y-m-d");
                $fechafin = date("Y-m-d");
            }

            $query = "SELECT *,
            CASE
                WHEN region IN('CONet-Barrancabermeja','CONet-Bucaramanga','CONet-Floridablanca','CONet-Girón','CONet-Piedecuesta','CONet-Cúcuta','CONet-Duitama','CONet-Sogamoso','CONet-Tunja','CONet-Caucasia','CONet_Oriente cercano','CONet-SF de Ant','CONet-Uraba','CONet-MDE_Norte','CONet-MED_Sur','CONet-Oriente cercano') THEN 'CONet-ANDINA'
                WHEN region IN('CONet-Bogotá') THEN 'CONet-BOGOTA'
                WHEN region IN('CONet-Sincelejo','CONet-Santa Marta','CONet-Rioacha','CONet-Mont_Cereté','CONet-Valledupar','CONet-Cartagena','CONet-Barranquilla') THEN 'CONet-COSTA'
                WHEN region IN('CONet-Buga','CONet-Cali','CONet-Tuluá','CONet-Cartago','CONet-Ibagué','CONet-Pereira','CONet-Armenia','CONet-Pasto','CONet-Villavicencio','CONet-Popayán','CONet-Manizales') THEN 'CONet-SUR'
                ELSE 'CONet-DEFAULT'
            END AS area
            FROM network
            WHERE fecha_ingreso BETWEEN '$fechaini 00:00:00' AND '$fechafin 23:59:59' AND clasificador NOT IN ('filtrado_bocas_tap', 'tap_filter')
            ORDER BY fecha_ingreso ASC;";

            $stmt = $this->_DB->query($query);
            $stmt->execute();

            if ($stmt->rowCount()) {
                $response = array('state' => 1, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC));
            } else {
                $response = array('state' => 0, 'msj' => 'No se econtraron registros');
            }

            return $response;
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
    }

    public function registrosNetworkFiltradoTap($data)
    {

        try {

            $pagenum = $data['page'];
            $pagesize = $data['size'];
            $offset = ($pagenum - 1) * $pagesize;
            $search = (!isset($data['search'])) ? '' : $data['search'];

            $condicion = '';
            if (!empty($data['data']['fechaini'])) {
                $fechaini = $data['data']['fechaini'];
                $fechafin = $data['data']['fechafin'];
                $condicion = " AND fecha_ingreso BETWEEN '$fechaini 00:00:00' AND '$fechafin 23:59:59' ";
            } else {
                $fechaini = date('Y-m-d');
                $fechafin = date('Y-m-d');
                $condicion = " AND fecha_ingreso BETWEEN '$fechaini 00:00:00' AND '$fechafin 23:59:59' ";
            }

            if (isset($data['pedido'])) {
                $pedido = $data['pedido'];
                $condicion = " AND numero_ticket = '$pedido' ";
            }

            $stmt = $this->_DB->query("SELECT count(*) counter 
            FROM network 
            WHERE 1 = 1 AND clasificador IN('filtrado_bocas_tap','tap_filter') $condicion
            ORDER BY fecha_ingreso ASC;");
            $stmt->execute();
            $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $counter = $res[0]['counter'];

            $sql = "SELECT *,
            CASE
                WHEN region IN('CONet-Barrancabermeja','CONet-Bucaramanga','CONet-Floridablanca','CONet-Girón','CONet-Piedecuesta','CONet-Cúcuta','CONet-Duitama','CONet-Sogamoso','CONet-Tunja','CONet-Caucasia','CONet_Oriente cercano','CONet-SF de Ant','CONet-Uraba','CONet-MDE_Norte','CONet-MED_Sur','CONet-Oriente cercano') THEN 'CONet-ANDINA'
                WHEN region IN('CONet-Bogotá') THEN 'CONet-BOGOTA'
                WHEN region IN('CONet-Sincelejo','CONet-Santa Marta','CONet-Rioacha','CONet-Mont_Cereté','CONet-Valledupar','CONet-Cartagena','CONet-Barranquilla') THEN 'CONet-COSTA'
                WHEN region IN('CONet-Buga','CONet-Cali','CONet-Tuluá','CONet-Cartago','CONet-Ibagué','CONet-Pereira','CONet-Armenia','CONet-Pasto','CONet-Villavicencio','CONet-Popayán','CONet-Manizales') THEN 'CONet-SUR'
                ELSE 'CONet-DEFAULT'
            END AS area
            FROM network 
            WHERE 1 = 1 AND clasificador IN('filtrado_bocas_tap','tap_filter') $condicion
            ORDER BY fecha_ingreso ASC
            limit $offset, $pagesize";

            $stmt = $this->_DB->prepare($sql);
            $stmt->execute();
            if ($stmt->rowCount()) {
                $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $response = ['state' => 1, 'data' => $result, 'counter' => $counter];
            } else {
                $response = ['state' => 0, 'msj' => 'No se encontraron registros'];
            }
            $this->_DB = null;
            return $response;
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
    }

    public function csvRegistrosNetworkFiltradoTap($params)
    {

        ini_set('memory_limit', '256M');

        try {
            //$datos = $params['datos'];
            $fechaini = $params['fechaini'];
            $fechafin = $params['fechafin'];

            if ($fechaini == "" && $fechafin == "") {
                $fechaini = date("Y-m-d");
                $fechafin = date("Y-m-d");
            }

            $query = "SELECT *,
            CASE
                WHEN region IN('CONet-Barrancabermeja','CONet-Bucaramanga','CONet-Floridablanca','CONet-Girón','CONet-Piedecuesta','CONet-Cúcuta','CONet-Duitama','CONet-Sogamoso','CONet-Tunja','CONet-Caucasia','CONet_Oriente cercano','CONet-SF de Ant','CONet-Uraba','CONet-MDE_Norte','CONet-MED_Sur','CONet-Oriente cercano') THEN 'CONet-ANDINA'
                WHEN region IN('CONet-Bogotá') THEN 'CONet-BOGOTA'
                WHEN region IN('CONet-Sincelejo','CONet-Santa Marta','CONet-Rioacha','CONet-Mont_Cereté','CONet-Valledupar','CONet-Cartagena','CONet-Barranquilla') THEN 'CONet-COSTA'
                WHEN region IN('CONet-Buga','CONet-Cali','CONet-Tuluá','CONet-Cartago','CONet-Ibagué','CONet-Pereira','CONet-Armenia','CONet-Pasto','CONet-Villavicencio','CONet-Popayán','CONet-Manizales') THEN 'CONet-SUR'
                ELSE 'CONet-DEFAULT'
            END AS area
            FROM network 
            WHERE fecha_ingreso BETWEEN '$fechaini 00:00:00' AND '$fechafin 23:59:59' AND clasificador IN('filtrado_bocas_tap','tap_filter')
            ORDER BY fecha_ingreso ASC;";

            $stmt = $this->_DB->query($query);
            $stmt->execute();

            if ($stmt->rowCount()) {
                $response = array('state' => 1, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC));
            } else {
                $response = array('state' => 0, 'msj' => 'No se econtraron registros');
            }

            return $response;
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
    }

    public function updateTwentyMinutes()
    {
        try {
            $date_current = date('Y-m-d');
            $stmt = $this->_DB->query("SELECT n.id, n.fecha_marca, CURRENT_TIMESTAMP() as 'fecha_actual', TIMESTAMPDIFF(MINUTE, n.fecha_marca, CURRENT_TIMESTAMP()) as 'diff_minutos'
            FROM network n
            WHERE n.fecha_marca BETWEEN '$date_current 00:00:00' AND '$date_current 23:59:59' AND n.fecha_gestion IS NULL
            ORDER BY n.fecha_marca ASC;");
            $stmt->execute();

            $resultArray = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($resultArray as $key) {
                $id = $key['id'];
                $minutos = (int)$key['diff_minutos'];

                if ($minutos >= 20) {
                    $stmt = $this->_DB->prepare("UPDATE network SET fecha_marca = NULL, fecha_gestion = NULL, login_gestion = NULL, estado = '0', observacion_asesor = NULL, tipo_accion = NULL, tipificacion = NULL WHERE id = :id;");
                    $stmt->execute([':id' => $id]);
                }
                
            }

            return true;

        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
    }
}