<?php
require_once 'conection.php';
require_once 'ConnectionGestionOperativa.php';

class KpiCco
{
    private $_DB;

    public function __construct()
    {
        $this->_DB = new Conection();
    }

    private function valDiffDate($dateInit, $dateEnd) {

        // Convertir las fechas a objetos DateTime
        $dateInitObj = new DateTime($dateInit);
        $dateEndObj = new DateTime($dateEnd);

        // Calcular la diferencia entre las fechas
        $interval = $dateInitObj->diff($dateEndObj);

        // Verificar si la diferencia es mayor a 15 días
        return $interval->days > 15;
        
    }

    public function chartContingencia($data)
    {
        try {
            
            $dateInit = (!isset($data["dateInit"]) || empty($data["dateInit"])) ? date('Y-m-d') : $data["dateInit"];
            $dateEnd = (!isset($data["dateEnd"]) || empty($data["dateEnd"])) ? date('Y-m-d') : $data["dateEnd"];

            $valDate = $this->valDiffDate($dateInit, $dateEnd);

            if ($valDate) {
                $response = ['state' => true, 'data' => 'Solo puedes consultar un rango máximo 15 días.'];
                return $response;
            }

            $valDate = $this->valDiffDate($dateInit, $dateEnd);

            if ($valDate) {
                $response = ['state' => true, 'data' => 'Solo puedes consultar un rango máximo 15 días.'];
                return $response;
            }

            $stmt = $this->_DB->prepare("SELECT
                                                    HOUR(horagestion) AS hora,
                                                    SEC_TO_TIME(AVG(TIME_TO_SEC(TIMEDIFF(fechaClickMarca, horagestion))) ) AS ASA,
                                                        SUBSTRING_INDEX(SEC_TO_TIME(AVG(TIME_TO_SEC(TIMEDIFF(horacontingencia, fechaClickMarca)))), '.', 1) AS AHT,
                                                        -- SUBSTRING_INDEX(SEC_TO_TIME(AVG(TIME_TO_SEC(TIMEDIFF(horagestion, horacontingencia)))), '.', 1) AS promedio3,
                                                        COUNT(producto) AS cantidad
                                                FROM
                                                    contingencias
                                                WHERE horagestion BETWEEN '$dateInit 00:00:00' AND '$dateEnd 23:59:59'
                                                    AND HOUR(horagestion) BETWEEN 7 AND 20
                                                GROUP BY
                                                    hora
                                                ORDER BY
                                                    hora");
            $stmt->execute();
            if ($stmt->rowCount()) {
                $response = ['state' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
            } else {
                $response = ['state' => true, 'data' => '0'];
            }

        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        return $response;
    }

    public function chartAllContingencia($data)
    {
        try {
            $dateInit = (!isset($data["dateInit"]) || empty($data["dateInit"])) ? date('Y-m-d') : $data["dateInit"];
            $dateEnd = (!isset($data["dateEnd"]) || empty($data["dateEnd"])) ? date('Y-m-d') : $data["dateEnd"];

            $valDate = $this->valDiffDate($dateInit, $dateEnd);

            if ($valDate) {
                $response = ['state' => true, 'data' => 'Solo puedes consultar un rango máximo 15 días.'];
                return $response;
            }
            $stmt = $this->_DB->prepare("SELECT c.id, c.accion, c.region, c.ciudad, c.macEntra, c.macSale, c.motivo, c.paquetes, c.pedido, c.proceso, c.producto, c.remite, c.tecnologia, c.tipoEquipo, c.uen, c.contrato, c.perfil, c.grupo, c.logindepacho, c.logincontingencia, c.horagestion, c.fechaClickMarca, c.horacontingencia, c.acepta, c.tipificacion, c.engestion, c.finalizado, c.id_terreno, c.generarcr, c.uneSourceSystem, c.tarea, c.taskType
            FROM contingencias c
            WHERE c.horagestion BETWEEN '$dateInit 00:00:00' AND '$dateEnd 23:59:59' AND HOUR(c.horagestion) BETWEEN 7 AND 20
            ORDER BY c.horacontingencia");
            $stmt->execute();
            if ($stmt->rowCount()) {
                $response = ['state' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
            } else {
                $response = ['state' => false, 'data' => '0'];
            }

        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        return $response;
    }

    public function chartToip($data)
    {
        try {
            $dateInit = (!isset($data["dateInit"]) || empty($data["dateInit"])) ? date('Y-m-d') : $data["dateInit"];
            $dateEnd = (!isset($data["dateEnd"]) || empty($data["dateEnd"])) ? date('Y-m-d') : $data["dateEnd"];

            $valDate = $this->valDiffDate($dateInit, $dateEnd);

            if ($valDate) {
                $response = ['state' => true, 'data' => 'Solo puedes consultar un rango máximo 15 días.'];
                return $response;
            }
            $stmt = $this->_DB->prepare("SELECT
                                                    HOUR(hora_ingreso) AS hora,
                                                    SEC_TO_TIME(AVG(TIME_TO_SEC(TIMEDIFF(hora_marca, hora_ingreso))) ) AS ASA,
                                                        SUBSTRING_INDEX(SEC_TO_TIME(AVG(TIME_TO_SEC(TIMEDIFF(hora_gestion, hora_marca)))), '.', 1) AS AHT,
                                                        -- SUBSTRING_INDEX(SEC_TO_TIME(AVG(TIME_TO_SEC(TIMEDIFF(hora_ingreso, hora_gestion)))), '.', 1) AS promedio3,
                                                        COUNT(tarea) AS cantidad
                                                FROM
                                                    activacion_toip
                                                WHERE hora_ingreso BETWEEN '$dateInit 00:00:00' AND '$dateEnd 23:59:59'
                                                    AND HOUR(hora_ingreso) BETWEEN 7 AND 20
                                                GROUP BY
                                                    hora
                                                ORDER BY
                                                    hora");
            $stmt->execute();
            if ($stmt->rowCount()) {
                $response = ['state' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
            } else {
                $response = ['state' => true, 'data' => '0'];
            }

        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        return $response;
    }

    public function chartAllToip($data)
    {
        try {
            $dateInit = (!isset($data["dateInit"]) || empty($data["dateInit"])) ? date('Y-m-d') : $data["dateInit"];
            $dateEnd = (!isset($data["dateEnd"]) || empty($data["dateEnd"])) ? date('Y-m-d') : $data["dateEnd"];

            $valDate = $this->valDiffDate($dateInit, $dateEnd);

            if ($valDate) {
                $response = ['state' => true, 'data' => 'Solo puedes consultar un rango máximo 15 días.'];
                return $response;
            }
            $stmt = $this->_DB->prepare("SELECT a.id, a.pedido, a.tarea, a.serial, a.mac, a.region, a.numero_toip, a.hora_ingreso, a.hora_marca, a.hora_gestion, a.login_gestion, a.verifica_tono, a.cerrado_gtc, a.tipificacion, a.subtipificacion, a.en_gestion, a.hora_cierre_click, a.respuesta_aprov, a.eq_producto, a.categoria, a.task_type, a.equipment_id, a.tipo_equipo, a.nombre_tecnico, a.cc_tecnico, a.identificador_servicio, a.rta
            FROM activacion_toip a
            WHERE a.hora_ingreso BETWEEN '$dateInit 00:00:00' AND '$dateEnd 23:59:59' AND HOUR(a.hora_ingreso) BETWEEN 7 AND 20
            ORDER BY a.hora_ingreso");
            $stmt->execute();
            if ($stmt->rowCount()) {
                $response = ['state' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
            } else {
                $response = ['state' => true, 'data' => '0'];
            }

        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        return $response;
    }

    public function chartEtp($data)
    {
        try {
            $dateInit = (!isset($data["dateInit"]) || empty($data["dateInit"])) ? date('Y-m-d') : $data["dateInit"];
            $dateEnd = (!isset($data["dateEnd"]) || empty($data["dateEnd"])) ? date('Y-m-d') : $data["dateEnd"];

            $valDate = $this->valDiffDate($dateInit, $dateEnd);

            if ($valDate) {
                $response = ['state' => true, 'data' => 'Solo puedes consultar un rango máximo 15 días.'];
                return $response;
            }
            $stmt = $this->_DB->prepare("SELECT
                                                    HOUR(fecha_crea) AS hora,
                                                    SEC_TO_TIME(AVG(TIME_TO_SEC(TIMEDIFF(fecha_marca, fecha_crea))) ) AS ASA,
                                                        SUBSTRING_INDEX(SEC_TO_TIME(AVG(TIME_TO_SEC(TIMEDIFF(fecha_gestion, fecha_marca)))), '.', 1) AS AHT,
                                                        -- SUBSTRING_INDEX(SEC_TO_TIME(AVG(TIME_TO_SEC(TIMEDIFF(fecha_crea, fecha_gestion)))), '.', 1) AS promedio3,
                                                        COUNT(tarea) AS cantidad
                                                FROM
                                                    etp
                                                WHERE fecha_crea BETWEEN '$dateInit 00:00:00' AND '$dateEnd 23:59:59'
                                                    AND HOUR(fecha_crea) BETWEEN 7 AND 20
                                                GROUP BY
                                                    hora
                                                ORDER BY
                                                    hora");
            $stmt->execute();
            if ($stmt->rowCount()) {
                $response = ['state' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
            } else {
                $response = ['state' => true, 'data' => '0'];
            }

        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        return $response;
    }

    public function chartAllEtp($data)
    {
        try {
            $dateInit = (!isset($data["dateInit"]) || empty($data["dateInit"])) ? date('Y-m-d') : $data["dateInit"];
            $dateEnd = (!isset($data["dateEnd"]) || empty($data["dateEnd"])) ? date('Y-m-d') : $data["dateEnd"];

            $valDate = $this->valDiffDate($dateInit, $dateEnd);

            if ($valDate) {
                $response = ['state' => true, 'data' => 'Solo puedes consultar un rango máximo 15 días.'];
                return $response;
            }
            $stmt = $this->_DB->prepare("SELECT e.id_soporte, e.tarea, e.arpon, e.nap, e.hilo, e.numero_contacto, e.nombre_contacto, e.unepedido, e.tasktypecategory, e.unemunicipio, e.uneproductos, e.engineer_id, e.engineer_name, e.mobile_phone, e.serial, e.mac, e.tipo_equipo, e.status_soporte, e.fecha_crea, e.uneSourceSystem, e.ssdi, e.rta, e.rta2, e.rta3, e.estado_equipo, e.serianoreal, e.serialnoreal2, e.macreal, e.macreal2, e.replanteo, e.login_gestion, e.fecha_marca, e.fecha_gestion, e.tipificaciones, e.tipificaciones2, e.observacionesGestion, e.tecnico_cc_solicita, e.tecnico_login_solicita, e.accion, e.macEntra, e.macSale, e.UNETecnologias
            FROM etp e
            WHERE e.fecha_crea BETWEEN '$dateInit 00:00:00' AND '$dateEnd 23:59:59' AND HOUR(e.fecha_crea) BETWEEN 7 AND 20
            ORDER BY e.fecha_crea");
            $stmt->execute();
            if ($stmt->rowCount()) {
                $response = ['state' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
            } else {
                $response = ['state' => true, 'data' => '0'];
            }

        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        return $response;
    }

    public function chartGpon($data)
    {
        try {
            $dateInit = (!isset($data["dateInit"]) || empty($data["dateInit"])) ? date('Y-m-d') : $data["dateInit"];
            $dateEnd = (!isset($data["dateEnd"]) || empty($data["dateEnd"])) ? date('Y-m-d') : $data["dateEnd"];

            $valDate = $this->valDiffDate($dateInit, $dateEnd);

            if ($valDate) {
                $response = ['state' => true, 'data' => 'Solo puedes consultar un rango máximo 15 días.'];
                return $response;
            }
            $stmt = $this->_DB->prepare("SELECT
                                                    HOUR(fecha_creado) AS hora,
                                                    SEC_TO_TIME(AVG(TIME_TO_SEC(TIMEDIFF(fecha_marca, fecha_creado))) ) AS ASA,
                                                        SUBSTRING_INDEX(SEC_TO_TIME(AVG(TIME_TO_SEC(TIMEDIFF(fecha_respuesta, fecha_marca)))), '.', 1) AS AHT,
                                                        -- SUBSTRING_INDEX(SEC_TO_TIME(AVG(TIME_TO_SEC(TIMEDIFF(fecha_marca, fecha_respuesta)))), '.', 1) AS promedio3,
                                                        COUNT(tarea) AS cantidad
                                                FROM
                                                    soporte_gpon
                                                WHERE fecha_creado BETWEEN '$dateInit 00:00:00' AND '$dateEnd 23:59:59'
                                                    AND HOUR(fecha_creado) BETWEEN 7 AND 20
                                                GROUP BY
                                                    hora
                                                ORDER BY
                                                    hora");
            $stmt->execute();
            if ($stmt->rowCount()) {
                $response = ['state' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
            } else {
                $response = ['state' => true, 'data' => '0'];
            }

        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        return $response;
    }

    public function chartAllGpon($data)
    {
        try {
            $dateInit = (!isset($data["dateInit"]) || empty($data["dateInit"])) ? date('Y-m-d') : $data["dateInit"];
            $dateEnd = (!isset($data["dateEnd"]) || empty($data["dateEnd"])) ? date('Y-m-d') : $data["dateEnd"];

            $valDate = $this->valDiffDate($dateInit, $dateEnd);

            if ($valDate) {
                $response = ['state' => true, 'data' => 'Solo puedes consultar un rango máximo 15 días.'];
                return $response;
            }
            $stmt = $this->_DB->prepare("SELECT s.id_soporte, s.tarea, s.arpon, s.nap, s.hilo, s.numero_contacto, s.nombre_contacto, s.unepedido, s.tasktypecategory, s.unemunicipio, s.uneproductos, s.datoscola, s.engineer_id, s.engineer_name, s.mobile_phone, s.serial, s.mac, s.tipo_equipo, s.velocidad_navegacion, s.user_id_firebase, s.request_id_firebase, s.user_identification_firebase, s.status_soporte, s.fecha_solicitud_firebase, s.fecha_creado, s.respuesta_soporte, s.login, s.fecha_respuesta, s.fecha_marca, s.uneSourceSystem, s.respuesta_tipificaciones, s.infraestructura, s.task_type, s.area, s.region, s.proveedor
            FROM soporte_gpon s
            WHERE s.fecha_creado BETWEEN '$dateInit 00:00:00' AND '$dateEnd 23:59:59' AND HOUR(s.fecha_creado) BETWEEN 7 AND 20
            ORDER BY s.fecha_creado");
            $stmt->execute();
            if ($stmt->rowCount()) {
                $response = ['state' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
            } else {
                $response = ['state' => true, 'data' => '0'];
            }

        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        return $response;
    }

    public function chartAllQuejas($data)
    {
        try {
            $dateInit = (!isset($data["dateInit"]) || empty($data["dateInit"])) ? date('Y-m-d') : $data["dateInit"];
            $dateEnd = (!isset($data["dateEnd"]) || empty($data["dateEnd"])) ? date('Y-m-d') : $data["dateEnd"];

            $valDate = $this->valDiffDate($dateInit, $dateEnd);

            if ($valDate) {
                $response = ['state' => true, 'data' => 'Solo puedes consultar un rango máximo 15 días.'];
                return $response;
            }
            $stmt = $this->_DB->prepare("SELECT
                                                    s.*
                                                FROM
                                                    quejasgo s
                                                WHERE s.fecha BETWEEN '$dateInit 00:00:00' AND '$dateEnd 23:59:59'
                                                    AND HOUR(s.fecha) BETWEEN 7 AND 20
                                                ORDER BY
                                                    s.fecha");
            $stmt->execute();
            if ($stmt->rowCount()) {
                $response = ['state' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
            } else {
                $response = ['state' => true, 'data' => '0'];
            }

        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        return $response;
    }

    public function chartValidacion($data)
    {
        try {
            $dateInit = (!isset($data["dateInit"]) || empty($data["dateInit"])) ? date('Y-m-d') : $data["dateInit"];
            $dateEnd = (!isset($data["dateEnd"]) || empty($data["dateEnd"])) ? date('Y-m-d') : $data["dateEnd"];

            $valDate = $this->valDiffDate($dateInit, $dateEnd);

            if ($valDate) {
                $response = ['state' => true, 'data' => 'Solo puedes consultar un rango máximo 15 días.'];
                return $response;
            }
            $stmt = $this->_DB->prepare("SELECT
                                                    HOUR(hora_ingreso) AS hora,
                                                    SEC_TO_TIME(AVG(TIME_TO_SEC(TIMEDIFF(hora_marca, hora_ingreso))) ) AS ASA,
                                                        SUBSTRING_INDEX(SEC_TO_TIME(AVG(TIME_TO_SEC(TIMEDIFF(hora_gestion, hora_marca)))), '.', 1) AS AHT,
                                                        -- SUBSTRING_INDEX(SEC_TO_TIME(AVG(TIME_TO_SEC(TIMEDIFF(fecha_marca, fecha_respuesta)))), '.', 1) AS promedio3,
                                                        COUNT(tarea) AS cantidad
                                                FROM
                                                    mesas_nacionales
                                                WHERE hora_ingreso BETWEEN '$dateInit 00:00:00' AND '$dateEnd 23:59:59'
                                                    AND HOUR(hora_ingreso) BETWEEN 7 AND 20
                                                AND mesa IN('Mesa 3', 'VALIDACIONES')
                                                GROUP BY
                                                    hora
                                                ORDER BY
                                                    hora");
            $stmt->execute();
            if ($stmt->rowCount()) {
                $response = ['state' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
            } else {
                $response = ['state' => true, 'data' => '0'];
            }

        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        return $response;
    }

    public function chartAllValidacion($data)
    {
        try {
            $dateInit = (!isset($data["dateInit"]) || empty($data["dateInit"])) ? date('Y-m-d') : $data["dateInit"];
            $dateEnd = (!isset($data["dateEnd"]) || empty($data["dateEnd"])) ? date('Y-m-d') : $data["dateEnd"];

            $valDate = $this->valDiffDate($dateInit, $dateEnd);

            if ($valDate) {
                $response = ['state' => true, 'data' => 'Solo puedes consultar un rango máximo 15 días.'];
                return $response;
            }
            $stmt = $this->_DB->prepare("SELECT m.id, m.hora_ingreso, m.hora_marca, m.hora_gestion, m.estado, m.login_gestion, m.nombre_tecnico, m.cc_tecnico, m.num_contacto_tecnico, m.tipificacion, m.tipificacion_2, m.tarea, m.pedido, m.TaskTypeCategory, m.UneSourceSystem, m.mesa, m.accion_tecnico, m.region, m.area, m.activacion_ata, m.tecnologia, m.tipo_solicitud, m.calendario, m.microzona, m.tasktype
            FROM mesas_nacionales m
            WHERE m.hora_ingreso BETWEEN '$dateInit 00:00:00' AND '$dateEnd 23:59:59' AND HOUR(m.hora_ingreso) BETWEEN 7 AND 20
            AND mesa IN('Mesa 3', 'VALIDACIONES')
            ORDER BY m.hora_ingreso");
            $stmt->execute();
            if ($stmt->rowCount()) {
                $response = ['state' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
            } else {
                $response = ['state' => true, 'data' => '0'];
            }

        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        return $response;
    }

    public function chartEmt($data)
    {
        try {
            $dateInit = (!isset($data["dateInit"]) || empty($data["dateInit"])) ? date('Y-m-d') : $data["dateInit"];
            $dateEnd = (!isset($data["dateEnd"]) || empty($data["dateEnd"])) ? date('Y-m-d') : $data["dateEnd"];

            $valDate = $this->valDiffDate($dateInit, $dateEnd);

            if ($valDate) {
                $response = ['state' => true, 'data' => 'Solo puedes consultar un rango máximo 15 días.'];
                return $response;
            }
            $stmt = $this->_DB->prepare("SELECT
                                                    HOUR(hora_ingreso) AS hora,
                                                    SEC_TO_TIME(AVG(TIME_TO_SEC(TIMEDIFF(hora_marca, hora_ingreso))) ) AS ASA,
                                                        SUBSTRING_INDEX(SEC_TO_TIME(AVG(TIME_TO_SEC(TIMEDIFF(hora_gestion, hora_marca)))), '.', 1) AS AHT,
                                                        -- SUBSTRING_INDEX(SEC_TO_TIME(AVG(TIME_TO_SEC(TIMEDIFF(fecha_marca, fecha_respuesta)))), '.', 1) AS promedio3,
                                                        COUNT(tarea) AS cantidad
                                                FROM
                                                    mesas_nacionales
                                                WHERE hora_ingreso BETWEEN '$dateInit 00:00:00' AND '$dateEnd 23:59:59'
                                                    AND HOUR(hora_ingreso) BETWEEN 7 AND 20
                                                AND mesa IN('Mesa 1', 'SIEBEL-EDATEL-ELITE')
                                                GROUP BY
                                                    hora
                                                ORDER BY
                                                    hora");
            $stmt->execute();
            if ($stmt->rowCount()) {
                $response = ['state' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
            } else {
                $response = ['state' => true, 'data' => '0'];
            }

        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        return $response;
    }

    public function chartAllEmt($data)
    {
        try {

            $dateInit = (!isset($data["dateInit"]) || empty($data["dateInit"])) ? date('Y-m-d') : $data["dateInit"];
            $dateEnd = (!isset($data["dateEnd"]) || empty($data["dateEnd"])) ? date('Y-m-d') : $data["dateEnd"];

            $valDate = $this->valDiffDate($dateInit, $dateEnd);

            if ($valDate) {
                $response = ['state' => true, 'data' => 'Solo puedes consultar un rango máximo 15 días.'];
                return $response;
            }

            $stmt = $this->_DB->prepare("SELECT m.id, m.hora_ingreso, m.hora_marca, m.hora_gestion, m.estado, m.login_gestion, m.nombre_tecnico, m.cc_tecnico, m.num_contacto_tecnico, m.tipificacion, m.tipificacion_2, m.tarea, m.pedido, m.TaskTypeCategory, m.UneSourceSystem, m.mesa, m.accion_tecnico, m.region, m.area, m.activacion_ata, m.tecnologia, m.tipo_solicitud, m.calendario, m.microzona, m.tasktype
            FROM mesas_nacionales m
            WHERE m.hora_ingreso BETWEEN '$dateInit 00:00:00' AND '$dateEnd 23:59:59' AND HOUR(m.hora_ingreso) BETWEEN 7 AND 20
            AND mesa IN('Mesa 1', 'SIEBEL-EDATEL-ELITE')
            ORDER BY m.hora_ingreso");
            $stmt->execute();
            if ($stmt->rowCount()) {
                $response = ['state' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
            } else {
                $response = ['state' => true, 'data' => '0'];
            }

        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        return $response;
    }
	
	public function chartNPS($data)
    {
        try {

            $dateInit = (!isset($data["dateInit"]) || empty($data["dateInit"])) ? date('Y-m-d') : $data["dateInit"];
            $dateEnd = (!isset($data["dateEnd"]) || empty($data["dateEnd"])) ? date('Y-m-d') : $data["dateEnd"];

            $valDate = $this->valDiffDate($dateInit, $dateEnd);

            if ($valDate) {
                $response = ['state' => true, 'data' => 'Solo puedes consultar un rango máximo 15 días.'];
                return $response;
            }

            $horaFin = ($dateInit == $dateEnd) ? "23:59:59": "00:00:00" ;

            $stmt = $this->_DB->prepare("select n.id,n.hora_inicio,n.hora_final,n.id_tecnico,n.nombre_tecnico,n.empresa_tecnico,n.regional,n.id_tarea,n.proceso,n.login_despacho,n.pregunta,n.respuesta
			from seguimientopedidos.nps_terreno_encuestas n
           WHERE n.hora_inicio BETWEEN '$dateInit 00:00:00' AND '$dateEnd $horaFin' AND HOUR(n.hora_inicio) BETWEEN 7 AND 20
            ORDER BY n.hora_inicio");
            $stmt->execute();
            if ($stmt->rowCount()) {
                $response = ['state' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
            } else {
                $response = ['state' => true, 'data' => '0'];
            }

        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        return $response;
    }

    public function charSiebel($data)
    {
        try {

            if (!empty($data)) {
                $fecha = $data;
            } else {
                $fecha = date('Y-m-d');
            }

            $url = "http://10.100.66.254/BB8/contingencias/Buscar/GraficoSiebel/" . $fecha;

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

            if ($dataclick) {
                $response = ['status' => true, 'data' => $dataclick];
            } else {
                $response = ['status' => true, 'data' => 0];
            }

        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        return $response;
    }

}