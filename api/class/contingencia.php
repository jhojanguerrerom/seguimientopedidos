<?php

require_once '../class/conection.php';
require_once '../class/notificationHelper.php';

error_reporting(0);
ini_set('display_errors', 0);

class Contingencia
{
    private $_DB;
    private $notificationHelper;

    public function __construct()
    {
        $this->_DB = new Conection();
        $this->notificationHelper = new NotificationHelper();
    }

    public function savecontingencia($data)
    {
        try {
            $pedido = $data['pedido'];
            $producto = $data['producto'];
            $uen = $data['uen'];
            $proceso = $data['proceso'];
            $ciudad = $data['ciudad'];
            $tecnologia = $data['tecnologia'];
            $contrato = $data['contrato'];
            $accion = $data['accion'] ?? '';
            $motivo = $data['motivo'];
            $perfil = $data['perfil'];
            $tipoEquipo = $data['tipoEquipo'];
            $remite = $data['remite'];
            $observacion = $data['observacion'];
            $login = $data['usuario_guarda'];
            $paquetes = $data['paquetes'] ?? '';
            $macSale = $data['macSale'];
            $macEntra = $data['macEntra'];
            $tipoproducto = $data['producto'];
            $grupo = ($tipoproducto == 'Internet' || $tipoproducto == 'ToIP' || $tipoproducto == 'Internet+ToIP') ? 'INTER' : 'TV';
            $nuevaHora = date('Y-m-d H:i:s');
            $idUsuario = $data['id'];
            $uneSourceSystem = $data['uneSourceSystem'];
            $tarea = $data['tarea'];

            if (!$idUsuario) {
                $response = ['state' => false, 'msj' => 'Inicia sesión nuevamente para continuar'];
            } else {
                if ($paquetes != '') {
                    $tam = count($paquetes);
                    $paqueteconca = "";
                    for ($i = 0; $i < $tam; $i++) {
                        $paqueteconca = $paqueteconca . $paquetes[$i] . "/";
                    }
                }

                $this->_DB->beginTransaction();

                $stmt = $this->_DB->prepare("SELECT identificacion FROM usuarios WHERE id = :id");
                $stmt->execute([':id' => $idUsuario]);
                $id_usuario = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $idTerreno = $id_usuario[0]['identificacion'] ?? '';

                // Verifica si es GPON
                if (strcasecmp(trim($tecnologia), 'GPON') === 0) {
                    $fechagpon = date('Y-m-d H:i:s');

                    // Insertar solo en soporte_gpon
                    try {
                        $stmtGPON = $this->_DB->prepare("
                            INSERT INTO soporte_gpon (
                                unepedido, tarea, arpon, nap, hilo, port_internet_1, port_internet_2, port_internet_3, port_internet_4
                                , port_television_1, port_television_2, port_television_3, port_television_4,
                                numero_contacto, nombre_contacto ,tasktypecategory , status_soporte, unemunicipio, uneproductos
                                , fecha_solicitud_firebase, fecha_creado, observacion, uneSourceSystem, task_type, tipo_equipo, proveedor
                            ) VALUES (
                                :unepedido, :tarea, :arpon, :nap, :hilo, :port_internet_1, :port_internet_2, :port_internet_3, :port_internet_4
                                , :port_television_1, :port_television_2, :port_television_3, :port_television_4,
                                :numero_contacto, :nombre_contacto, :tasktypecategory, :status_soporte, :unemunicipio, :uneproductos
                                , :fecha_solicitud_firebase, :fecha_creado, :observacion, :uneSourceSystem, :task_type, :tipo_equipo, :proveedor
                            )
                        ");
                        $stmtGPON->execute([
                            ':unepedido' => $pedido,
                            ':tarea' => $tarea,
                            ':arpon' => '0',
                            ':nap' => '0',
                            ':hilo' => '0',
                            ':port_internet_1' => '1',
                            ':port_internet_2' => '0',
                            ':port_internet_3' => '0',
                            ':port_internet_4' => '0',
                            ':port_television_1' => '0',
                            ':port_television_2' => '1',
                            ':port_television_3' => '1',
                            ':port_television_4' => '1',
                            ':numero_contacto' => '0',
                            ':nombre_contacto' => '0',
                            ':tasktypecategory' => $proceso,
                            ':status_soporte' => '0',
                            ':unemunicipio' => $ciudad,
                            ':uneproductos' => $producto,
                            ':fecha_solicitud_firebase' => $fechagpon,
                            ':fecha_creado' => $fechagpon,
                            ':observacion' => $observacion,
                            ':uneSourceSystem' => $uneSourceSystem,
                            ':task_type' => $tecnologia,
                            ':tipo_equipo' => $tipoEquipo,
                            ':proveedor' => 'TIGO'

                        ]);

                        if ($stmtGPON->rowCount() == 1) {
                            $this->_DB->commit();
                            $response = ['state' => true, 'msj' => 'GPON guardado correctamente'];
                        } else {
                            $this->_DB->rollBack();
                            $response = ['state' => false, 'msj' => 'Error al guardar en soporte_gpon'];
                        }
                    } catch (PDOException $ex) {
                        $this->_DB->rollBack();
                        $response = ['state' => false, 'msj' => 'Excepción GPON: ' . $ex->getMessage()];
                    }
                } else {
                    // Verifica si ya existe en contingencias
                    $stmt = $this->_DB->prepare("SELECT * FROM contingencias WHERE pedido = :pedido AND producto = :producto AND finalizado IS NULL");
                    $stmt->execute([':pedido' => $pedido, ':producto' => $producto]);

                    if ($stmt->rowCount()) {
                        $this->_DB->rollBack();
                        $res = ['state' => false, 'msj' => 'Ya se encuentra esta tarea en gestión'];
                        echo json_encode($res);
                        exit();
                    }

                    // Insertar en contingencias si no es GPON
                    $stmt = $this->_DB->prepare("INSERT INTO contingencias (
                        accion, ciudad, macEntra, macSale, motivo,
                        observacion, paquetes, pedido, proceso, producto,
                        remite, tecnologia, tipoEquipo, uen, contrato, perfil, grupo, logindepacho, id_terreno,
                        horagestion, engestion, uneSourceSystem, tarea)
                        VALUES (
                        :accion, :ciudad, :macEntra, :macSale, :motivo,
                        :observacion, :paquetes, :pedido, :proceso, :producto,
                        :remite, :tecnologia, :tipoEquipo, :uen, :contrato, :perfil, :grupo, :login, :idTerreno,
                        :nuevaHora, 0, :uneSourceSystem, :tarea)");

                    $stmt->execute([
                        ':accion' => $accion,
                        ':ciudad' => $ciudad,
                        ':macEntra' => $macEntra,
                        ':macSale' => $macSale,
                        ':motivo' => $motivo,
                        ':observacion' => $observacion,
                        ':paquetes' => $paqueteconca,
                        ':pedido' => $pedido,
                        ':proceso' => $proceso,
                        ':producto' => $producto,
                        ':remite' => $remite,
                        ':tecnologia' => $tecnologia,
                        ':tipoEquipo' => $tipoEquipo,
                        ':uen' => $uen,
                        ':contrato' => $contrato,
                        ':perfil' => $perfil,
                        ':grupo' => $grupo,
                        ':login' => $login,
                        ':idTerreno' => $idTerreno,
                        ':nuevaHora' => $nuevaHora,
                        ':uneSourceSystem' => $uneSourceSystem,
                        ':tarea' => $tarea
                    ]);

                    if ($stmt->rowCount() == 1) {
                        $this->_DB->commit();
                        $response = ['state' => true, 'msj' => 'Contingencia guardada correctamente'];
                    } else {
                        $this->_DB->rollBack();
                        $response = ['state' => false, 'msj' => 'Error al guardar en contingencias'];
                    }
                }
            }
        } catch (PDOException $e) {
            if ($this->_DB->inTransaction()) {
                $this->_DB->rollBack();
            }
            $response = ['state' => false, 'msj' => 'Excepción general: ' . $e->getMessage()];
        }

        $this->_DB = null;
        echo json_encode($response);
    }

    public function resumencontingencias($data)
    {
        try {

            $pagenum = $data['page'];
            $pagesize = $data['size'];
            $offset = ($pagenum - 1) * $pagesize;
            $search = $data['search'];
            if (!empty($data['fecha'])) {
                $fechaIni = $data['fecha']['fechaini'];
                $fechaFin = $data['fecha']['fechafin'];
            } else {
                $fechaIni = date('Y-m-d');
                $fechaFin = date('Y-m-d');
            }


            $month = date('m', strtotime($fechaIni));
            $year = date('Y', strtotime($fechaIni));
            $day = date("d", mktime(0, 0, 0, $month + 1, 0, $year));

            $diaFinal = date('Y-m-d', mktime(0, 0, 0, $month, $day, $year));
            $diaInicial = date('Y-m-d', mktime(0, 0, 0, $month, 1, $year));

            $stmt = $this->_DB->prepare("SELECT COUNT(*) counter
            FROM (
                SELECT horagestion, pedido
                FROM contingencias
                WHERE horagestion BETWEEN ('$fechaIni 00:00:00') AND ('$fechaFin 23:59:59')
                AND pedido <> ''
                GROUP BY horagestion, pedido
                ORDER BY horagestion, pedido DESC
            ) as a;");
            $stmt->execute();
            $counter = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $query = "SELECT logindepacho, pedido, horagestion, logincontingencia, horacontingencia, tarea,
            (CASE
                WHEN acepta IS NULL THEN 'Pendiente'
                ELSE acepta
            END) estado
            FROM contingencias
            WHERE horagestion BETWEEN ('$fechaIni 00:00:00') AND ('$fechaFin 23:59:59')
            AND pedido <> ''
            GROUP BY logindepacho, pedido, horagestion, logincontingencia, horacontingencia, tarea, estado
            ORDER BY horagestion DESC
            limit $offset, $pagesize;";

            $rst = $this->_DB->query($query);
            $rst->execute();

            if ($rst->rowCount() > 0) {
                $resultado = $rst->fetchAll(PDO::FETCH_ASSOC);
            }

            $queryTV = ("SELECT logindepacho, pedido, horagestion, logincontingencia, horacontingencia,
            (CASE
                WHEN acepta IS NULL THEN 'Pendiente'
                ELSE acepta
            END) estado
            FROM contingencias
            WHERE horagestion BETWEEN ('$fechaIni 00:00:00') AND ('$fechaFin 23:59:59')
            AND producto IN('TV','Activacion Especial')
            AND pedido <> ''
            GROUP BY logindepacho, pedido, horagestion, logincontingencia, horacontingencia, estado
            ORDER BY horagestion DESC;");

            $rstTV = $this->_DB->query($queryTV);
            $rstTV->execute();

            if ($rstTV->rowCount() > 0) {
                $resultadoTV = $rstTV->fetchAll(PDO::FETCH_ASSOC);
            }

            $queryInTo = ("SELECT logindepacho, pedido, horagestion, logincontingencia, horacontingencia,
            (CASE
                WHEN acepta IS NULL THEN 'Pendiente'
                ELSE acepta
            END) estado
            FROM contingencias
            WHERE horagestion BETWEEN ('$fechaIni 00:00:00') AND ('$fechaFin 23:59:59')
            AND producto IN('ToIP', 'Internet+ToIP', 'Internet')
            AND pedido <> ''
            GROUP BY logindepacho, pedido, horagestion, logincontingencia, horacontingencia, estado
            ORDER BY horagestion DESC;");

            $rstInTo = $this->_DB->query($queryInTo);
            $rstInTo->execute();
            if ($rstInTo->rowCount() > 0) {
                $resultadoInTo = $rstInTo->fetchAll(PDO::FETCH_ASSOC);
            }

            $querydiario = "SELECT DATE_FORMAT(a.horagestion,'%Y-%m-%d') fecha, count(a.pedido) as total
            FROM (
                SELECT horagestion, pedido
                FROM contingencias
                WHERE horagestion BETWEEN ('$diaInicial 00:00:00') AND ('$diaFinal 23:59:59')
                AND pedido <> ''
                GROUP BY horagestion, pedido
            ) as a
            group by fecha
            order by fecha desc;";

            $rstdiario = $this->_DB->query($querydiario);
            $rstdiario->execute();
            if ($rstdiario->rowCount()) {
                $resultadodiario = $rstdiario->fetchAll(PDO::FETCH_ASSOC);
            }

            /*QUERY PARA EL CONTADOR DE TV Y INTERET*/
            $queryestadosMes = ("SELECT z.estado, count(z.total) as total, z.totalestados
            from(
            SELECT (
            CASE
                WHEN acepta IS NULL THEN 'Pendiente'
                ELSE acepta
            END
            ) estado,
            COUNT(pedido) total,
            (
                SELECT COUNT(*) counter
                FROM (
                    SELECT
                    horagestion,
                    pedido
                    FROM contingencias
                    WHERE horagestion BETWEEN ('$diaInicial 00:00:00') AND ('$diaFinal 23:59:59')
                    AND pedido <> ''
                    GROUP BY horagestion, pedido
                    ORDER BY horagestion, pedido DESC
                ) as a
            ) totalestados
            FROM contingencias AS C1
            WHERE horagestion BETWEEN ('$diaInicial 00:00:00') AND ('$diaFinal 23:59:59')
            AND pedido <> ''
            GROUP BY pedido, horagestion, estado
            ORDER BY total DESC
            ) as z
            group by z.estado;");

            $rstestadosMes = $this->_DB->query($queryestadosMes);
            $rstestadosMes->execute();
            if ($rstestadosMes->rowCount() > 0) {
                $resultadoestadosMes = $rstestadosMes->fetchAll(PDO::FETCH_ASSOC);
            }

            $stmt = $this->_DB->prepare("SELECT
            CASE
                WHEN taskType LIKE '%REPARACI%' THEN 'Reparación'
                WHEN taskType LIKE '%NUEVO%' THEN 'Nuevo'
                ELSE 'Upgrade'
            END AS resultado,
            COUNT(a.pedido) as cantidad
            FROM(
            SELECT horagestion, pedido, taskType
            FROM contingencias c
            WHERE horagestion BETWEEN ('$fechaIni 00:00:00') AND ('$fechaFin 23:59:59')
            GROUP BY horagestion, pedido, taskType
            ) as a
            GROUP BY resultado;");
            $stmt->execute();
            $taskType = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $resultadoestadosMesCP = null;
            $resultadodiarioCP = null;
            $resultadoCP = null;

            $response = [
                $resultado,
                $resultadoestadosMes,
                $resultadodiario,
                $resultadoestadosMesCP,
                $resultadodiarioCP,
                $resultadoCP,
                $resultadoTV,
                $resultadoInTo,
                $counter[0]['counter'],
                $taskType
            ];
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        echo json_encode($response);
    }

    public function resultado($fechaIni, $fechaFin)
    {
        try {
            $stmt = $this->_DB->query("SELECT logindepacho, pedido, horagestion, logincontingencia, horacontingencia,
		(CASE 
			WHEN acepta IS NULL THEN 'Pendiente' 
			ELSE acepta 
		END) estado
		FROM contingencias
		WHERE horagestion BETWEEN ('$fechaIni 00:00:00') AND ('$fechaFin 23:59:59')
		AND accion IN ('Cambio de equipo', 'Contingencia', 'Refresh', 'Registros ToIP', 'Reenvio de registros')
		AND pedido <> ''
		ORDER BY horagestion DESC");

            $stmt->execute();
            if ($stmt->rowCount()) {
                $response = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $response = 0;
            }
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;

        return $response;
    }

    public function queryTv($fechaIni, $fechafin)
    {
        try {
            $stmt = $this->_DB->query("SELECT logindepacho, pedido, horagestion, logincontingencia, horacontingencia,
				(CASE
					WHEN acepta IS NULL THEN 'Pendiente'
				ELSE acepta END) estado
			FROM contingencias
			WHERE horagestion BETWEEN ('$fechaIni 00:00:00') AND ('$fechafin 23:59:59')
			AND producto = 'TV'
			AND accion IN ('Cambio de equipo', 'Contingencia', 'Refresh', 'Registros ToIP', 'Reenvio de registros')
			AND pedido <> ''
			ORDER BY horagestion DESC");


            $stmt->execute();

            if ($stmt->rowCount()) {
                $response = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $response = 0;
            }
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;

        return $response;
    }

    public function resultadoInTo($fechaIni, $fechaFin)
    {
        try {
            $stmt = $this->_DB->query("SELECT logindepacho, pedido, horagestion, logincontingencia, horacontingencia,
							(CASE
								WHEN acepta IS NULL THEN 'Pendiente'
							ELSE acepta END) estado
						FROM contingencias
						WHERE horagestion BETWEEN ('$fechaIni 00:00:00') AND ('$fechaFin 23:59:59')
						AND producto IN('ToIP', 'Internet+ToIP', 'Internet')
						AND accion IN ('Cambio de equipo', 'Contingencia', 'Refresh', 'Registros ToIP', 'Reenvio de registros')
						AND pedido <> ''
						ORDER BY horagestion DESC");

            $stmt->execute();
            if ($stmt->rowCount()) {
                $response = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $response = 0;
            }
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }

        $this->_DB = null;

        return $response;
    }

    public function resultadoCP($fechaIni, $fechaFin)
    {
        try {
            $stmt = $this->_DB->query("SELECT logindepacho, pedido, horagestion, loginContingenciaPortafolio, horaContingenciaPortafolio,
							(CASE
								WHEN aceptaPortafolio = 'Acepta' THEN 'Acepta'
								WHEN aceptaPortafolio = 'Rechaza' THEN 'Rechaza'
								WHEN aceptaPortafolio IS NULL THEN 'Pendiente'
							ELSE aceptaPortafolio = 'Acepta' END) estado
						FROM contingencias
						WHERE horagestion BETWEEN ('$fechaIni 00:00:00') AND ('$fechaFin 23:59:59')
						AND accion IN ('Corregir portafolio', 'mesaOffline')
						AND pedido <> ''
						ORDER BY horagestion DESC");

            $stmt->execute();
            if ($stmt->rowCount()) {
                $response = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $response = 0;
            }
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;

        return $response;
    }

    public function querydiario($diaInicial, $diaFinal)
    {
        try {
            $stmt = $this->_DB->prepare("SELECT DATE_FORMAT(horagestion,'%Y-%m-%d') fecha, COUNT(*) total
		FROM contingencias
		WHERE horagestion BETWEEN (:diainicial) AND (:diafinal)
		AND accion IN ('Cambio de equipo', 'Contingencia', 'Refresh', 'Registros ToIP', 'Reenvio de registros')
		AND pedido <> ''
		GROUP BY fecha
		ORDER BY fecha DESC");

            $stmt->execute([':diainicial' => "$diaInicial 00:00:00", ':diafinal' => "$diaFinal 00:00:00"]);
            $stmt->execute();
            if ($stmt->rowCount()) {
                $response = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $response = 0;
            }
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;

        return $response;
    }

    public function resultadodiarioCP($diaInicial, $diaFinal)
    {
        try {
            $stmt = $this->_DB->prepare("SELECT date_format(horagestion,'%Y-%m-%d') fecha, COUNT(*) total
		FROM contingencias
		WHERE horagestion BETWEEN (:diainicial) AND (:diafinal)
		AND accion IN ('Corregir portafolio', 'mesaOffline')
		AND pedido <> ''
		GROUP BY fecha
		ORDER BY fecha DESC");

            $stmt->execute([':diainicial' => "$diaInicial 00:00:00", ':diafinal' => "$diaFinal 00:00:00"]);
            if ($stmt->rowCount()) {
                $response = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $response = 0;
            }
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;

        return $response;
    }

    public function resultadoestadosMes($diaInicial, $diaFinal)
    {
        try {
            $stmt = $this->_DB->query("SELECT (CASE 
		WHEN acepta IS NULL THEN 'Pendiente' 
		ELSE acepta 
		END) estado, 
		COUNT(*) total,
		(SELECT COUNT(*)
			FROM contingencias C2
			WHERE horagestion BETWEEN ('$diaInicial 00:00:00') AND ('$diaFinal 23:59:59')
			AND C2.accion IN ('Cambio de equipo', 'Contingencia', 'Refresh', 'Registros ToIP', 'Reenvio de registros')
		) totalestados
		FROM contingencias AS C1
		WHERE horagestion BETWEEN ('$diaInicial 00:00:00') AND ('$diaFinal 23:59:59')
		AND pedido <> ''
		AND C1.accion IN ('Cambio de equipo', 'Contingencia', 'Refresh', 'Registros ToIP', 'Reenvio de registros')
		GROUP BY estado
		ORDER BY total DESC");

            $stmt->execute();
            if ($stmt->rowCount()) {
                $response = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $response = 0;
            }
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;

        return $response;
    }

    public function datoscontingencias()
    {
        try {
            $sql = "SELECT 
                c.taskType,
                c.pedido,
                GROUP_CONCAT(DISTINCT c.macEntra SEPARATOR '-') AS macEntra,
                GROUP_CONCAT(DISTINCT c.macSale SEPARATOR '-') AS macSale,
                REPLACE(c.paquetes, '/', CONCAT(CHAR(10), CHAR(10), CHAR(10))) AS paquetes,
                c.logincontingencia,
                c.ciudad,
                c.proceso,
                c.accion,
                c.tipoEquipo,
                c.remite,
                c.observacion,
                c.engestion,
                c.producto,
                c.grupo,
                c.horagestion,
                c.perfil,
                c.tipificacion,
                c.acepta,
                c.loginContingenciaPortafolio,
                c.aceptaPortafolio,
                c.tarea,
                c.tipificacionPortafolio,
                c.enGestionPortafolio,
                c.fechaClickMarcaPortafolio,
                c.id_terreno,
                c.region,
                CASE 
                    WHEN subquery.counter > 0 THEN 'TRUE' 
                    ELSE 'FALSE' 
                END AS alerta,
                IFNULL(subquery.counter, 0) as counter 
            FROM seguimientopedidos.contingencias c
            LEFT JOIN (
                SELECT 
                    c1.pedido, 
                    COUNT(0) AS counter
                FROM seguimientopedidos.contingencias c1
                WHERE c1.finalizado = 'OK'
                AND c1.horagestion >= CURDATE() - INTERVAL 10 DAY
                GROUP BY c1.pedido
            ) subquery ON c.pedido = subquery.pedido
            WHERE c.finalizado IS NULL
            AND c.finalizadoPortafolio IS NULL
            AND c.grupo IN ('TV', 'INTER')
            AND c.horagestion >= CONCAT(CURDATE() - INTERVAL 1 DAY, ' ', '00:00:00')
            GROUP BY c.taskType, c.pedido, c.paquetes, c.logincontingencia, c.ciudad, 
                c.proceso, c.accion, c.tipoEquipo, c.remite, c.observacion, c.engestion, 
                c.producto, c.grupo, c.horagestion, c.perfil, c.tipificacion, c.acepta, 
                c.loginContingenciaPortafolio, c.aceptaPortafolio, c.tarea, 
                c.tipificacionPortafolio, c.enGestionPortafolio, c.fechaClickMarcaPortafolio, 
                c.id_terreno, c.region, subquery.counter
            ORDER BY c.horagestion;";

            $stmt = $this->_DB->query($sql);

            $stmt->execute();

            if ($stmt->rowCount()) {

                $func = function ($row) {
                    $row['macEntra'] = str_replace('-', "\n", $row['macEntra']);
                    $row['macSale'] = str_replace('-', "\n", $row['macSale']);
                    return $row;
                };

                $data = array_map($func, $stmt->fetchAll(PDO::FETCH_ASSOC));


                $response = ['state' => 1, 'data' => $data];
            } else {
                $response = ['state' => false, 'data' => 'No se encontraron registros'];
            }
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        echo json_encode($response);
    }

    public function datosContingenciaTerminado($data)
    {
        $pagenum = $data['page'];
        $pagesize = $data['size'];
        $offset = ($pagenum - 1) * $pagesize;

        if (isset($data['data']['fechaupdateInical']) && isset($data['data']['fechaupdateFinal'])) {
            $fechaIni = $data['data']['fechaupdateInical'];
            $fechaFin = $data['data']['fechaupdateFinal'];
        } else {
            $fechaIni = date('Y-m-d');
            $fechaFin = date('Y-m-d');
        }
        $con = "";

        if (isset($data['data']['tarea'])) {
            $tarea = $data['data']['tarea'];
            $con = " AND tarea = '$tarea' ";
        }

        try {
            $count = $this->_DB->query("SELECT count(*) counter FROM contingencias WHERE horagestion BETWEEN '$fechaIni 00:00:00'  AND '$fechaFin 23:59:59' AND finalizado = 'OK' $con");
            $count->execute();
            $res = $count->fetch(PDO::FETCH_OBJ);
            $counter = $res->counter;

            $stmt = $this->_DB->query("SELECT * FROM contingencias WHERE horagestion BETWEEN '$fechaIni 00:00:00' AND '$fechaFin 23:59:59' AND finalizado = 'OK' $con LIMIT $offset, $pagesize");
            $stmt->execute();
            if ($stmt->rowCount()) {
                $response = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $result = array('state' => true, 'data' => $response, 'counter' => $counter);
            } else {
                $result = array('state' => false, 'data' => 'No se encontraron registros');
            }
            $this->_DB = null;
            return $result;
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
    }

    public function registrosOffline($data)
    {
        try {

            $pagenum = $data['page'];
            $pagesize = $data['size'];
            $offset = ($pagenum - 1) * $pagesize;
            $search = $data['search'];

            $stmt = $this->_DB->query("select * from registros_offline");
            $stmt->execute();
            $counter = $stmt->rowCount();


            $stmt = $this->_DB->query("SELECT LOGIN_ASESOR_OFF,LOGIN_ASESOR, PEDIDO,PROCESO, PRODUCTO, ACCION, ACTIVIDAD, ACTIVIDAD2, OBSERVACIONES, FECHA_CARGA 
                                            FROM registros_offline order by FECHA_CARGA desc limit $offset, $pagesize");
            $stmt->execute();

            if ($stmt->rowCount()) {

                $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $response = ['state' => 1, 'data' => $result, 'counter' => $counter];
            } else {
                $response = 0;
            }
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        echo json_encode($response);
    }

    public function graficaDepartamento($data)
    {
        try {
            $mesenviado = $data;
            if ($mesenviado == "") {
                $stmt1 = $this->_DB->query("select max(fecha_instalacion) as fecha from nps ");
                $stmt1->execute();
                $fecha = date("Y-m-d");

                if ($stmt1->rowCount()) {
                    $fecha = $stmt1->fetchAll(PDO::FETCH_ASSOC);
                }

                $dia = substr($fecha, 8, 2);
                $mes = substr($fecha, 5, 2);
                $anio = substr($fecha, 0, 4);

                $nom_mes = date('M', mktime(0, 0, 0, $mes, $dia, $anio));
                $semana = "Semana " . date('W', mktime(0, 0, 0, $mes, $dia, $anio));
                $diaSemana = date("w", mktime(0, 0, 0, $mes, $dia, $anio));
            } else {
                $nom_mes = $mesenviado;
            }

            $stmt = $this->_DB->prepare("SELECT gen.regional, round(
                (
                    (SELECT count(respuesta) FROM nps WHERE num_respuesta = '5' AND num_pregunta = '4' AND mes = gen.mes AND regional = gen.regional)-
                    (SELECT count(respuesta) FROM nps WHERE num_respuesta = '1' AND num_pregunta = '4' AND mes = gen.mes AND regional = gen.regional)-
                    (SELECT count(respuesta) FROM nps WHERE num_respuesta = '2' AND num_pregunta = '4' AND mes = gen.mes AND regional = gen.regional)-
                    (SELECT count(respuesta) FROM nps WHERE num_respuesta = '3' AND num_pregunta = '4' AND mes = gen.mes AND regional = gen.regional)
                )/(SELECT count(respuesta) FROM nps WHERE num_pregunta = '4' AND mes = gen.mes AND regional = gen.regional)*100
            ,2) as NPS FROM nps gen
            WHERE mes = :nomes
            GROUP BY gen.regional
            ORDER BY regional");

            $stmt->execute([':nomes' => $nom_mes]);

            if ($stmt->rowCount()) {
                $resulta = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $label = $resulta['regional'];
                $ressi = $resulta['NPS'];
                $departamentos = ["label" => "$label", "value" => "$ressi"];

                $response = [$departamentos, 201];
            } else {
                $response = 0;
            }
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        echo json_encode($response);
    }

    public function marcaPortafolio($datosguardar)
    {
        try {
            ini_set('session.gc_maxlifetime', 3600); // 1 hour
            session_set_cookie_params(3600);
            session_start();
            $today = date("Y-m-d H:i:s");
            $login = $_SESSION['login'];
            $pedido = $datosguardar['pedido'];
            $gestion = $datosguardar['bloqueo'];
            $producto = $datosguardar['producto'];

            if ($gestion == true) {
                $gestion = 1;
            } else {
                $gestion = 0;
            }

            $stmt = $this->_DB->prepare("	SELECT id, loginContingenciaPortafolio
						FROM contingencias
						WHERE finalizadoPortafolio is null
						AND enGestionPortafolio = '1'
						AND pedido = :pedido AND producto = :producto");

            $stmt->execute([':pedido' => $pedido, ':producto' => $producto]);

            if ($stmt->rowCount()) {

                $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $logincontingencia = $resultado[0]['loginContingenciaPortafolio'];

                $id = $resultado['id'];
                if ($login == $logincontingencia) {

                    $stmtupdate = $this->_DB->prepare("UPDATE contingencias SET enGestionPortafolio = '0', loginContingenciaPortafolio = '' , fechaClickMarcaPortafolio=:today WHERE id='$id' ");
                    $stmtupdate->execute([':today' => $today]);
                    $response = [['Desbloqueado'], 201];
                } else {
                    $response = [[$resultado], 400];
                }
            } else {

                $stmt = $this->_DB->prepare("	SELECT id
							FROM contingencias
							WHERE finalizadoPortafolio is null
							AND pedido = :pedido
							AND producto = :producto
							AND accion IN('Corregir portafolio', 'mesaOffline', 'OC Telefonia')");

                $stmt->execute([':pedido' => $pedido, ':producto' => $producto]);

                if ($stmt->rowCount()) {

                    $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    $id = $resultado['id'];

                    $stmtupdate = $this->_DB->prepare("UPDATE contingencias SET enGestionPortafolio = :gestion, loginContingenciaPortafolio = :login , fechaClickMarcaPortafolio=:today WHERE id=:id");
                    $stmtupdate->execute([':gestion' => $gestion, ':login' => $login, ':today' => $today, ':id' => $id]);

                    $response = ['Desbloqueado', 201];
                } else {
                    $response = ['Ah ocurrido un error intentanlo nuevamente', 400];
                }
            }
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;

        echo json_encode($response);
    }

    public function guardarpedidocontingencia($datosguardar)
    {

        try {
            $login = $datosguardar['login'];

            if (!$login) {
                $response = ['state' => 99, 'title' => 'Su session ha caducado', 'text' => 'Inicia session nuevamente para continuar'];
            } else {

                $pedido = (isset($datosguardar['pedido'])) ? $datosguardar['pedido'] : '';
                $producto = (isset($datosguardar['producto'])) ? $datosguardar['producto'] : '';
                $observacionesconting = (isset($datosguardar['observacionescontingencia'])) ? $datosguardar['observacionescontingencia'] : '';
                $ingresoClick = (isset($datosguardar['ingresoClick'])) ? $datosguardar['ingresoClick'] : '';
                $tipificacion = (isset($datosguardar['tipificacion'])) ? $datosguardar['tipificacion'] : '';
                $generarCr = (isset($datosguardar['generarcr'])) ? $datosguardar['generarcr'] : 0;
                $horacontingencia = date("Y-m-d H:i:s");
                $tarea = $datosguardar['tarea'];

                $acepta = (isset($datosguardar['aceptarechazo'])) ? $datosguardar['aceptarechazo'] : '';

                $stmt = $this->_DB->prepare("SELECT id, logincontingencia, logindepacho
					FROM contingencias
					WHERE tarea = :tarea
					AND producto= :producto
					AND finalizado IS NULL");

                $stmt->execute([':tarea' => $tarea, ':producto' => $producto]);

                if ($stmt->rowCount()) {

                    $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    for ($i = 0; $i < count($resultado); $i++) {
                        $id = $resultado[$i]['id'];
                        $logincontingencia = $resultado[$i]['logincontingencia'];

                        if ($login != $logincontingencia) {
                            $response = ['state' => 3, 'text' => 'El pedido se encuentra en gestión por otro agente'];
                        } else {
                            /*ESTE QUERY ME ACTULIZA LA INFORMACION QUE ANALISTA A GESTIONADO*/
                            $stmtupdate = $this->_DB->prepare("UPDATE contingencias SET horacontingencia = :horacontingencia, 
                            observContingencia = :observacionesconting, 
                            ingresoEquipos = :ingresoClick, tipificacion = :tipificacion, 
                            acepta = :acepta, generarcr = :generarCr, finalizado = 'OK' 
                            WHERE id = :id");

                            $stmtupdate->execute([
                                ':horacontingencia' => $horacontingencia,
                                ':observacionesconting' => $observacionesconting,
                                ':ingresoClick' => $ingresoClick,
                                ':tipificacion' => $tipificacion,
                                ':acepta' => $acepta,
                                ':generarCr' => $generarCr,
                                ':id' => $id,
                            ]);

                            if ($stmtupdate->rowCount() == 1) {
                                $response = ['state' => 1, 'text' => 'Contingencia actualizada'];

                                $tecid = $resultado[$i]['logindepacho'];
                                $message = [
                                    "title" => "Gestion Contingencia",
                                    "body" => "Tu solicitud para la tarea $tarea en contingencia a finalizado, ingresa a los detalles para mas información.",
                                ];

                                $this->notificationHelper->sendNotification($tecid, $message);
                                $this->notificationHelper->createNotification($tecid, $message['title'], $message['body']);
                            } else {
                                $response = ['state' => 0, 'text' => 'Ha ocurrido un error intentalo nuevamente'];
                            }
                        }
                    }
                } else {
                    $response = ['state' => 0, 'text' => 'No se encontraron datos'];
                }
            }
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        echo json_encode($response);
    }

    public function guardarescalamiento($datosguardar)
    {
        try {
            $pedido = $datosguardar['pedido'];
            $producto = $datosguardar['producto'];
            $observacionesescalamiento = $datosguardar['observacionesescalamiento'];
            $tipificacion = $datosguardar['tipificacion'];
            $horaescalamiento = date("Y-m-d H:i:s");

            $stmt = $this->_DB->prepare("SELECT id
					FROM escalamiento_infraestructura
					WHERE pedido = :pedido
					AND producto= :producto
				");
            $stmt->execute([':pedido' => $pedido, ':producto' => $producto]);

            if ($stmt->rowCount()) {
                $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $id = $resultado['id'];

                /*ESTE QUERY ME ACTULIZA LA INFORMACION QUE ANALISTA A GESTIONADO*/

                if ($tipificacion == "Escalamiento ok nivel 2 Prioridad") {
                    $sqlupdate = $this->_DB->prepare("UPDATE escalamiento_infraestructura SET fecha_respuesta = :horaescalamiento, 
                    login_gestion = '', 
                    tipificacion=:tipificacion, 
                    engestion='0', 
                    estado = '1' 
                     WHERE id= :id ");

                    $sqlupdate->execute([':horaescalamiento' => $horaescalamiento, ':tipificacion' => $tipificacion, ':id' => $id]);
                } else {
                    if ($tipificacion == "Agendado" || $tipificacion == "No tecnicos disponibles" || $tipificacion == "ANS de mas de 20 horas" || $tipificacion == "No agendado") {
                        $sqlupdate = $this->_DB->prepare("UPDATE escalamiento_infraestructura SET fecha_respuesta = :horaescalamiento, 
                        observacion_respuesta = :obversacionesEscalamiento, 
                        tipificacion=:tipificacion, 
                        estado = '2' 
                         WHERE id=:id ");
                        $sqlupdate->execute([
                            ':horaescalamiento' => $horaescalamiento,
                            ':obversacionesEscalamiento' => $observacionesescalamiento,
                            ':tipificacion' => $tipificacion,
                            ':id' => $id,
                        ]);
                    } else {
                        $sqlupdate = $this->_DB->prepare("UPDATE escalamiento_infraestructura SET fecha_respuesta = :horaescalamiento, 
                        observacion_respuesta = :obversacionesEscalamiento, 
                        tipificacion=:tipificacion, 
                        estado = '1' 
                        WHERE id=:id ");
                        $sqlupdate->execute([
                            ':horaescalamiento' => $horaescalamiento,
                            ':obversacionesEscalamiento' => $observacionesescalamiento,
                            ':tipificacion' => $tipificacion,
                            ':id' => $id,
                        ]);
                    }
                }
                $response = [$id, 200];
            } else {
                $response = ['No se encotnraron datos', 400];
            }
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        echo json_encode($response);
    }

    public function cerrarMasivamenteContingencias($datosCierreMasivo)
    {
        try {
            $today = date("Y-m-d H:i:s");
            $tv = $datosCierreMasivo['TV'];
            $internet = $datosCierreMasivo['Internet'];
            $toip = $datosCierreMasivo['ToIP'];
            $internettoip = $datosCierreMasivo['InternetToIP'];
            $instalaciones = $datosCierreMasivo['Instalaciones'];
            $reparaciones = $datosCierreMasivo['Reparaciones'];
            $aproequipo = $datosCierreMasivo['AprovisionarContin'];
            $refresh = $datosCierreMasivo['Refresh'];
            $cambioequipo = $datosCierreMasivo['CambioEquipo'];
            $cambioeid = $datosCierreMasivo["CambioEID"];
            $registrostoip = $datosCierreMasivo['RegistrosToIP'];
            $observaciones = $datosCierreMasivo['observaciones'];


            $sqlNroRegistrosEliminar = $this->_DB->prepare("SELECT COUNT(id) AS Cantidad
                                                                    FROM contingencias
                                                                    WHERE acepta IS NULL
                                                                      AND logincontingencia IS NULL
                                                                      AND producto IN (:tv, :internet, :toip, :internettoip)
                                                                      AND proceso IN (:instalaciones, :reparaciones)
                                                                      AND accion IN (:aproequipo, :refresh, :cambioequipo, :cambioeid, :registrostoip)");
            $sqlNroRegistrosEliminar->execute([
                ':tv' => $tv,
                ':internet' => $internet,
                ':toip' => $toip,
                ':internettoip' => $internettoip,
                ':instalaciones' => $instalaciones,
                ':reparaciones' => $reparaciones,
                ':aproequipo' => $aproequipo,
                ':refresh' => $refresh,
                ':cambioequipo' => $cambioequipo,
                ':cambioeid' => $cambioeid,
                ':registrostoip' => $registrostoip,
            ]);

            $counter = 0;
            if ($sqlNroRegistrosEliminar->rowCount()) {
                $counter = $sqlNroRegistrosEliminar->rowCount();
            }

            /*ESTE QUERY CIERRA DE FORMA MASIVA LAS CONTINGENCIAS*/
            $sqlupdate = $this->_DB->prepare("UPDATE contingencias
                                                    SET logincontingencia='cierremasivo',
                                                        acepta='Rechaza',
                                                        tipificacion='Error del sistema',
                                                        engestion='1',
                                                        finalizado='OK',
                                                        fechaClickMarca=:today,
                                                        horacontingencia = :today,
                                                        observContingencia=:observaciones
                                                    WHERE acepta IS NULL
                                                      AND logincontingencia IS NULL
                                                      AND producto IN (:tv, :internet, :toip, :internettoip)
                                                      AND proceso IN (:instalaciones, :reparaciones)
                                                      AND accion IN (:aproequipo, :refresh, :cambioequipo, :cambioeid, :registrostoip)");
            $sqlupdate->execute([
                ':today' => $today,
                ':observaciones' => $observaciones,
                ':tv' => $tv,
                ':internet' => $internet,
                ':toip' => $toip,
                ':internettoip' => $internettoip,
                ':instalaciones' => $instalaciones,
                ':reparaciones' => $reparaciones,
                ':aproequipo' => $aproequipo,
                ':refresh' => $refresh,
                ':cambioequipo' => $cambioequipo,
                ':cambioeid' => $cambioeid,
                ':registrostoip' => $registrostoip,
            ]);
            $response = [$counter, 200];
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        echo json_encode($response);
    }

    public function guardarPedidoContingenciaPortafolio($datosguardar)
    {
        try {
            $login = $_SESSION['login'];
            $pedido = $datosguardar['pedido'];
            $producto = $datosguardar['producto'];
            $observContingenciaPortafolio = $datosguardar['observContingenciaPortafolio'];
            $ingresoClick = $datosguardar['ingresoClick'];
            $tipificacionPortafolio = $datosguardar['tipificacionPortafolio'];
            $horaContingenciaPortafolio = date("Y-m-d H:i:s");

            /*ORGANIZAR LO QUE SE RECHAZA DESDE CORREGIR PORTAFOLIO*/
            if ($tipificacionPortafolio == 'Ok') {
                $aceptaPortafolio = 'Acepta';
            } else {
                $aceptaPortafolio = 'Rechaza';
            }

            $stmt = $this->_DB->prepare("SELECT id
                                                FROM contingencias
                                                WHERE pedido = :pedido
                                                  AND producto = :producto
                                                  AND finalizadoPortafolio IS NULL
                                                  AND accion IN ('Corregir portafolio', 'mesaOffline', 'OC Telefonia')");
            $stmt->execute([':pedido' => $pedido, ':producto' => $producto]);

            if ($stmt->rowCount()) {

                $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $id = $resultado['id'];

                /*ESTE QUERY ME ACTULIZA LA INFORMACION QUE ANALISTA A GESTIONADO*/
                $sqlupdate = $this->_DB->prepare("UPDATE contingencias
                                                        SET horaContingenciaPortafolio   = :horaContingenciaPortafolio,
                                                            observContingenciaPortafolio = :observContingenciaPortafolio,
                                                            ingresoEquipos               = :ingresoClick,
                                                            tipificacionPortafolio       = :tipificacionPortafolio,
                                                            aceptaPortafolio             = :aceptaPortafolio,
                                                            finalizadoPortafolio         = 'OK'
                                                        WHERE id = :id");
                $sqlupdate->execute([
                    ':horaContingenciaPortafolio' => $horaContingenciaPortafolio,
                    ':observContingenciaPortafolio' => $observContingenciaPortafolio,
                    ':ingresoClick' => $ingresoClick,
                    ':tipificacionPortafolio' => $tipificacionPortafolio,
                    ':aceptaPortafolio' => $aceptaPortafolio,
                    ':id' => $id,
                ]);

                $response = ['Datos actualizados', 201];
            } else {
                $response = 0;
            }
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        echo json_encode($response);
    }

    public function graficaAcumulados($datos)
    {
        try {
            $pregunta = $datos['pregunta'];
            $mesenviado = $datos['mes'];

            if ($mesenviado == "") {

                $query = $this->_DB->query("select max(fecha_instalacion) as fecha from nps ");


                $fecha = date("Y-m-d");

                if ($query->rowCount()) {
                    $result = [];

                    $query->fetchAll(PDO::FETCH_ASSOC);
                    //$fecha = $query['fecha'];
                }

                $dia = substr($fecha, 8, 2);
                $mes = substr($fecha, 5, 2);
                $anio = substr($fecha, 0, 4);

                $nom_mes = date('M', mktime(0, 0, 0, $mes, $dia, $anio));
                $semana = "Semana " . date('W', mktime(0, 0, 0, $mes, $dia, $anio));
                $diaSemana = date("w", mktime(0, 0, 0, $mes, $dia, $anio));
            }

            $query = $this->_DB->prepare("SELECT gen.respuesta,
            count(gen.respuesta) total,
            round((count(gen.respuesta) / (select count(num_pregunta) from nps where num_pregunta = :pregunta and mes = gen.mes limit 1)) * 100, 2) as porcentaje
            FROM nps gen
            where gen.num_pregunta = :pregunta
            and mes = :mes
            group by gen.respuesta");
            $query->execute([':pregunta' => $pregunta, ':mes' => $nom_mes]);

            //echo $this->mysqli->query($sqlLogin);
            //
            if ($query->rowCount()) {
                $categorias = [];
                $resultado = [];
                $total = [];
                $porcentaje = [];


                while ($row = $query->fetchAll(PDO::FETCH_ASSOC)) {
                    $resultado[] = $row;
                    $label = $row['respuesta'];
                    $totales = $row['total'];
                    $porcentajes = $row['porcentaje'];

                    $categorias[] = ["label" => "$label"];
                    $total[] = ["value" => "$totales"];
                    $porcentaje[] = ["value" => "$porcentajes"];
                }
            }

            $acumulado = [];
            $mes = [];
            $meta = [];

            if ($pregunta == "4") {

                $acumulado[] = ["value" => "38.7"];
                $acumulado[] = ["value" => "37.9"];

                $mes[] = ["label" => "Mar"];
                $mes[] = ["label" => "Abr"];
                $mes[] = ["label" => "May"];
                $mes[] = ["label" => "Jun"];
                $mes[] = ["label" => "Jul"];
                $mes[] = ["label" => "Ago"];
                $mes[] = ["label" => "Sep"];
                $mes[] = ["label" => "Oct"];
                $mes[] = ["label" => "Nov"];
                $mes[] = ["label" => "Dic"];

                $meta[] = ["value" => "38.70"];
                $meta[] = ["value" => "37.90"];
                $meta[] = ["value" => "38.50"];
                $meta[] = ["value" => "41.00"];
                $meta[] = ["value" => "42.00"];
                $meta[] = ["value" => "49.00"];
                $meta[] = ["value" => "53.00"];
                $meta[] = ["value" => "57.00"];
                $meta[] = ["value" => "61.00"];
                $meta[] = ["value" => "65.00"];
            }

            $Sqlmeses = $this->_DB->query("select distinct mes from nps");


            if ($Sqlmeses->rowCount()) {

                while ($row = $Sqlmeses->fetchAll(PDO::FETCH_ASSOC)) {
                    $nom_mes = $row['mes'];

                    if ($pregunta == "2") {
                        $SqlAcumulado = $this->_DB->prepare("select mes, round(((select count(respuesta) 
                            from nps where num_pregunta = '2' and num_respuesta = '5' 
                            and mes = :mes)+ 
                            (select count(respuesta)  
                            from nps where num_pregunta = '2' and num_respuesta = '4' 
                            and mes = :mes)- 
                            (select count(respuesta)  
                            from nps where num_pregunta = '2' and num_respuesta = '1'  
                            and mes = :mes))/ 
                            (select count(respuesta)  
                            from nps where num_pregunta = '2' and mes = :mes 
                            )*100, 2) as NPS 
                            from nps 
                            where mes = :mes 
                            group by  mes ");

                        $SqlAcumulado->execute([':mes' => $nom_mes]);
                    } elseif ($pregunta == "3") {
                        $SqlAcumulado = $this->_DB->prepare("select mes, round(((select count(respuesta) 
                            from nps where num_pregunta = '3' and num_respuesta = '1' 
                            and mes = :mes)+ 
                            (select count(respuesta)  
                            from nps where num_pregunta = '3' and num_respuesta = '2' 
                            and mes = :mes)- 
                            (select count(respuesta)  
                            from nps where num_pregunta = '3' and num_respuesta = '5'  
                            and mes = :mes))/ 
                            (select count(respuesta)  
                            from nps where num_pregunta = '3' and mes = :mes 
                            )*100, 2) as NPS 
                            from nps 
                            where mes = :mes
                            group by  mes ");
                        $SqlAcumulado->execute([':mes' => $nom_mes]);
                    } else {

                        $SqlAcumulado = $this->_DB->prepare("select mes, round(((select count(num_respuesta) 
                            from nps where num_pregunta = :pregunta and num_respuesta = '5' 
                            and mes = :mes)-(select count(num_respuesta) 
                            from nps where num_pregunta = :pregunta and num_respuesta = '3'  
                            and mes = :mes)-(select count(num_respuesta) 
                            from nps where num_pregunta = :pregunta and num_respuesta = '2'  
                            and mes = :mes)-(select count(num_respuesta)  
                           from nps where num_pregunta = :pregunta and num_respuesta = '1'  
                            and mes = :mes))/(select count(num_respuesta)   
                            from nps where num_pregunta = :pregunta and mes = :mes 
                            )*100, 2)  as NPS 
                            from nps 
                            where mes = :mes 
                            group by  mes ");

                        $SqlAcumulado->execute([':pregunta' => $pregunta, ':mes' => $nom_mes]);
                    }


                    if ($SqlAcumulado->rowCount()) {

                        if ($pregunta == "4") {
                            while ($row = $SqlAcumulado->fetchAll(PDO::FETCH_ASSOC)) {
                                $nps = $row['NPS'];
                                $acumulado[] = ["value" => "$nps"];
                            }
                        } else {
                            while ($row = $SqlAcumulado->fetchAll(PDO::FETCH_ASSOC)) {
                                $meses = $row['mes'];
                                $nps = $row['NPS'];
                                $acumulado[] = ["value" => "$nps"];
                                $mes[] = ["label" => "$meses"];
                            }
                        }
                    }
                }
                $response = [$categorias, $total, $porcentaje, $acumulado, $mes, $meta, 201];
            } else {
                $response = 0;
            }
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        echo json_encode($response);
    }

    public function graficaAcumuladosrepa($datos)
    {
        try {
            $pregunta = $datos['pregunta'];
            $mesenviado = $datos['mes'];

            if ($mesenviado == "") {

                $query = $this->_DB->query("select max(FECHA_2) fecha from npsreparaciones ");


                $fecha = date("Y-m-d");

                if ($query->rowCount()) {
                    if ($row = $query->fetchAll(PDO::FETCH_ASSOC)) {
                        $fecha = $row['fecha'];
                    }
                }

                $dia = substr($fecha, 8, 2);
                $mes = substr($fecha, 5, 2);
                $anio = substr($fecha, 0, 4);

                $nom_mes = date('M', mktime(0, 0, 0, $mes, $dia, $anio));
                $semana = "Semana " . date('W', mktime(0, 0, 0, $mes, $dia, $anio));
                $diaSemana = date("w", mktime(0, 0, 0, $mes, $dia, $anio));
            }
            $query = $this->_DB->prepare("select gen.respuesta, count(gen.respuesta) total, 
                round((count(gen.respuesta)/(select count(pregunta)  
                from npsreparaciones where num_pregunta = :pregunta and mes = gen.mes limit 1 )) *100, 2) as porcentaje 
                from npsreparaciones gen  
                where gen.num_pregunta = :pregunta  
                and mes = :mes 
                group by gen.respuesta ");
            $query->execute([':pregunta' => $pregunta, ':mes' => $nom_mes]);
            if ($query->rowCount()) {
                $categorias = [];
                $resultado = [];

                $total = [];
                $porcentaje = [];

                while ($row = $query->fetchAll(PDO::FETCH_ASSOC)) {
                    $resultado[] = $row;
                    $label = $row['respuesta'];
                    $totales = $row['total'];
                    $porcentajes = $row['porcentaje'];

                    $categorias[] = ["label" => "$label"];
                    $total[] = ["value" => "$totales"];
                    $porcentaje[] = ["value" => "$porcentajes"];
                }
            }

            $acumulado = [];
            $mes = [];
            $meta = [];

            if ($pregunta == "4") {

                $acumulado[] = ["value" => "12.5"];
                $acumulado[] = ["value" => "7.00"];

                $mes[] = ["label" => "Mar"];
                $mes[] = ["label" => "Abr"];
                $mes[] = ["label" => "May"];
                $mes[] = ["label" => "Jun"];
                $mes[] = ["label" => "Jul"];
                $mes[] = ["label" => "Ago"];
                $mes[] = ["label" => "Sep"];
                $mes[] = ["label" => "Oct"];
                $mes[] = ["label" => "Nov"];
                $mes[] = ["label" => "Dic"];

                $meta[] = ["value" => "12.50"];
                $meta[] = ["value" => "7.00"];
                $meta[] = ["value" => "13.50"];
                $meta[] = ["value" => "19.60"];
                $meta[] = ["value" => "20.50"];
                $meta[] = ["value" => "21.40"];
                $meta[] = ["value" => "22.30"];
                $meta[] = ["value" => "23.20"];
                $meta[] = ["value" => "24.10"];
                $meta[] = ["value" => "25.00"];
            }

            $Sqlmeses = $this->_DB->query("select distinct mes from npsreparaciones");


            if ($Sqlmeses->rowCount()) {

                while ($row = $Sqlmeses->fetchAll(PDO::FETCH_ASSOC)) {
                    $nom_mes = $row['mes'];

                    if ($pregunta == "2") {
                        $SqlAcumulado = $this->_DB->prepare("select mes, round(((select count(respuesta) 
                            from npsreparaciones where num_pregunta = '2' and num_respuesta = '5' 
                            and mes = :mes)+ 
                            (select count(respuesta)  
                            from npsreparaciones where num_pregunta = '2' and num_respuesta = '4' 
                            and mes = :mes)- 
                            (select count(respuesta) 
                            from npsreparaciones where num_pregunta = '2' and num_respuesta = '1'  
                            and mes = :mes))/ 
                            (select count(respuesta)  
                            from npsreparaciones where num_pregunta = '2' and mes = :mes 
                            )*100, 2) as NPS 
                            from npsreparaciones 
                            where mes = :mes 
                            group by  mes");
                        $SqlAcumulado->execute([':mes' => $nom_mes]);
                    } elseif ($pregunta == "3") {
                        $SqlAcumulado = $this->_DB->prepare("select mes, round(((select count(respuesta)
                            from npsreparaciones where num_pregunta = '3' and num_respuesta = '1'
                            and mes = :mes)+ 
                            (select count(respuesta)
                            from npsreparaciones where num_pregunta = '3' and num_respuesta = '2' 
                            and mes = :mes)-
                            (select count(respuesta)  
                            from npsreparaciones where num_pregunta = '3' and num_respuesta = '5'
                            and mes = :mes))/ 
                            (select count(respuesta)
                            from npsreparaciones where num_pregunta = '3' and mes = :mes
                            )*100, 2) as NPS
                            from npsreparaciones 
                            where mes = :mes
                            group by  mes");

                        $SqlAcumulado->execute([':mes' => $nom_mes]);
                    } else {

                        $SqlAcumulado = $this->_DB->prepare("select mes, round(((select count(respuesta)
                            from npsreparaciones where num_pregunta = :pregunta and num_respuesta = '5' 
                            and mes = :mes)-(select count(respuesta) 
                            from npsreparaciones where num_pregunta = :pregunta and num_respuesta = '3'  
                            and mes = :mes)-(select count(respuesta)  
                            from npsreparaciones where num_pregunta = :pregunta and num_respuesta = '2'  
                            and mes = :mes)-(select count(respuesta)  
                            from npsreparaciones where num_pregunta = :pregunta and num_respuesta = '1'  
                            and mes = :mes))/(select count(respuesta)   
                            from npsreparaciones where num_pregunta = :pregunta and mes = :mes
                            )*100, 2)  as NPS 
                            from npsreparaciones 
                            where mes = :mes 
                            group by  mes ");

                        $SqlAcumulado->execute([':pregunta' => $pregunta, ':mes' => $nom_mes]);
                    }
                    if ($SqlAcumulado->rowCount()) {

                        if ($pregunta == "4") {
                            while ($row = $SqlAcumulado->fetchAll(PDO::FETCH_ASSOC)) {
                                $nps = $row['NPS'];
                                $acumulado[] = ["value" => "$nps"];
                            }
                        } else {
                            while ($row = $SqlAcumulado->fetchAll(PDO::FETCH_ASSOC)) {
                                $meses = $row['mes'];
                                $nps = $row['NPS'];
                                $acumulado[] = ["value" => "$nps"];
                                $mes[] = ["label" => "$meses"];
                            }
                        }
                    }
                }
                $response = [$categorias, $total, $porcentaje, $acumulado, $mes, $meta, 201];
            } else {
                $response = 0;
            }
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        echo json_encode($response);
    }

    public function marcarengestion($params)
    {

        try {

            $datosLogin = $params['login'];
            $login = $datosLogin['login'];

            if (!$login) {
                $response = ['state' => 99, 'title' => 'Su session ha expirado', 'text' => 'Inicia session nuevamente para continuar'];
            } else {

                $today = date("Y-m-d H:i:s");

                $datosguardar = $params['datos'];
                $pedido = $datosguardar['pedido'];
                $gestion = $datosguardar['bloqueo'];
                $producto = $datosguardar['producto'];
                $tarea = $datosguardar['tarea'];

                if ($gestion == true) {
                    $gestion = 1;
                } else {
                    $gestion = 0;
                }

                $query = "SELECT id, engestion, logincontingencia, logindepacho FROM contingencias where finalizado is null and tarea = '$tarea' and producto = '$producto' ";

                $rst = $this->_DB->query($query);
                $rst->execute();
                $row = $rst->fetchAll(PDO::FETCH_OBJ);

                $stmt = $this->_DB->query("SELECT login FROM usuarios WHERE perfil = '11'");
                $stmt->execute();
                $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $usuarios_array = array_column($res, 'login');

                for ($i = 0; $i < count($row); $i++) {
                    $id = $row[$i]->id;
                    $engestion = $row[$i]->engestion;
                    $logincontingencia = $row[$i]->logincontingencia;
                    if ($engestion) {
                        if ($login == $logincontingencia || in_array($login, $usuarios_array)) {
                            $stmt = $this->_DB->prepare("UPDATE contingencias SET engestion = 0, logincontingencia = null, fechaClickMarca = null WHERE id = :id");
                            $stmt->execute([':id' => $id]);

                            if ($stmt->rowCount() == 1) {
                                $response = ['state' => 1, 'title' => 'Desbloqueado', 'text' => 'La tarea se encuentra desbloqueada'];
                            } else {
                                $response = ['state' => 2, 'title' => 'Error', 'text' => 'Ha ocurrido un error interno intentalo nuevamente .'];
                            }
                        }
                    } else {
                        $stmt = $this->_DB->prepare("UPDATE contingencias SET engestion = 1, logincontingencia = :login, fechaClickMarca = :today WHERE id = :id");
                        $stmt->execute([':login' => $login, ':today' => $today, ':id' => $id]);
                        if ($stmt->rowCount() == 1) {
                            $response = ['state' => 1, 'title' => 'Bloqueado', 'text' => 'La tarea se encuentra bloqueada'];

                            $tecid = $row[$i]->logindepacho;
                            $message = [
                                "title" => "Gestion Contingencia",
                                "body" => "Tu solicitud para la tarea $tarea en contingencia esta siendo gestionada por $login.",
                            ];
                            $this->notificationHelper->sendNotification($tecid, $message);
                            $this->notificationHelper->createNotification($tecid, $message['title'], $message['body']);
                        } else {
                            $response = ['state' => 2, 'title' => 'Error', 'text' => 'Ha ocurrido un error interno intentalo nuevamente'];
                        }
                    }
                }
            }
        } catch (PDOException $e) {
            var_dump($e);
        }
        $this->_DB = null;
        echo json_encode($response);
    }

    public function csvContingencias($data)
    {
        try {
            if (!empty($data)) {
                $fechaIni = $data['fechaupdateInical'];
                $fechafin = $data['fechaupdateFinal'];
            } else {
                $fechaIni = date('Y-m-d');
                $fechafin = date('Y-m-d');
            }

            $stmt = $this->_DB->prepare("SELECT
                C.accion,
                C.ciudad,
                GROUP_CONCAT(DISTINCT C.macEntra SEPARATOR '|') AS macEntra,
                GROUP_CONCAT(DISTINCT C.macSale SEPARATOR '|') AS macSale,
                C.motivo,
                C.observacion,
                C.paquetes,
                C.pedido,
                C.proceso,
                C.producto,
                C.remite,
                C.tecnologia,
                C.tipoEquipo,
                C.uen,
                C.contrato,
                C.perfil,
                C.logindepacho,
                C.logincontingencia,
                C.horagestion,
                C.horacontingencia,
                C.observContingencia,
                C.acepta,
                C.tipificacion,
                C.fechaClickMarca,
                C.loginContingenciaPortafolio,
                C.observContingenciaPortafolio,
                C.generarcr,
                C.uneSourceSystem as crm,
                C.tarea
            FROM
                contingencias AS C
            WHERE
                C.horagestion BETWEEN '$fechaIni 00:00:00' AND '$fechafin 23:59:59'
            GROUP BY
                C.accion,
                C.ciudad,
                C.motivo,
                C.observacion,
                C.paquetes,
                C.pedido,
                C.proceso,
                C.producto,
                C.remite,
                C.tecnologia,
                C.tipoEquipo,
                C.uen,
                C.contrato,
                C.perfil,
                C.logindepacho,
                C.logincontingencia,
                C.horagestion,
                C.horacontingencia,
                C.observContingencia,
                C.acepta,
                C.tipificacion,
                C.fechaClickMarca,
                C.loginContingenciaPortafolio,
                C.observContingenciaPortafolio,
                C.generarcr,
                C.uneSourceSystem,
                C.tarea
            ORDER BY C.tarea;");
            $stmt->execute();

            if ($stmt->rowCount()) {
                $response = ['state' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
            } else {
                $response = ['state' => false, 'msj' => 'No se encontraron datos'];
            }
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
        $this->_DB = null;
        echo json_encode($response);
    }

    public function consultaTipoTarea($data)
    {

        try {
            $cond = "";
            if ($data === 'Todos') {
                $cond = "  ";
            } elseif ($data === 'Pendientes') {
                $cond = "  AND finalizado IS NULL ";
            } elseif ($data === 'Aceptados') {
                $cond = " AND tipificacion = 'Ok' ";
            } elseif ($data === 'Rechazados') {
                $cond = " AND tipificacion <> 'Ok' ";
            }
            $fechaIni = date('Y-m-d');
            $stmt = $this->_DB->prepare("SELECT
                                                  COUNT(*) as cantidad,
                                                  CASE
                                                      
                                                    WHEN taskType LIKE '%REPARACI%' THEN 'Reparación'
                                                    WHEN taskType LIKE '%NUEVO%' THEN 'Nuevo'
                                                    ELSE 'Upgrade'
                                                END AS resultado
                                                FROM
                                                  contingencias
                                                WHERE 1=1
                                                  $cond AND horagestion BETWEEN ('$fechaIni 00:00:00') AND ('$fechaIni 23:59:59')
                                                GROUP BY
                                                  resultado;");
            $stmt->execute();

            $taskType = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $this->_DB = null;
            echo json_encode($taskType);
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
    }

    public function damePedido($data)
    {
        try {
            $login = $data;
            if (!$login) {
                $data = ['state' => 99, 'title' => 'Su session ha expirado', 'text' => 'Inicia session nuevamente para continuar'];
                echo json_encode($data);
                exit();
            }

            $stmt = $this->_DB->prepare("SELECT * FROM validaciones_apk");
            $stmt->execute();
            $valApp = $stmt->fetchAll(PDO::FETCH_ASSOC);


            if ($valApp[8]['valida'] === 'activa') {
                $sql = "SELECT tarea, pedido
                FROM contingencias
                WHERE 1 = 1 AND finalizado IS NULL AND grupo IN ( 'TV', 'INTER' ) AND logincontingencia = :login AND uneSourceSystem != 'S&C'
                GROUP BY tarea, pedido;";
                $stmt = $this->_DB->prepare($sql);
                //$stmt = $this->_DB->prepare("SELECT * FROM contingencias WHERE 1 = 1 AND finalizado IS NULL AND grupo IN ( 'TV', 'INTER' ) AND logincontingencia = :login");
                $stmt->execute(array(':login' => $login));

                if ($stmt->rowCount()) {
                    $data = ['state' => false, 'title' => 'Oppss...', 'text' => 'Ya tienes un tarea en gestión terminala para tomar otra'];
                    echo json_encode($data);
                    exit();
                }
            }

            $stmt = $this->_DB->query("SELECT c.tarea, c.pedido, c.producto, c.horagestion
            FROM contingencias c
            WHERE c.finalizado IS NULL AND c.finalizadoPortafolio IS NULL 
            -- AND c.pedido <> '' 
            AND grupo IN ( 'TV', 'INTER' ) AND logincontingencia IS NULL
            AND c.uneSourceSystem != 'S&C'
            GROUP BY c.tarea, c.pedido, c.producto, c.horagestion
            ORDER BY c.horagestion
            LIMIT 1;");
            $stmt->execute();

            $res = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $today = date("Y-m-d H:i:s");
            $pedido = $res[0]['pedido'];
            $producto = $res[0]['producto'];
            $tarea = $res[0]['tarea'];

            $query = "SELECT c.id, 
            CASE
                WHEN (SELECT COUNT(*) FROM contingencias c1 WHERE c1.pedido = c.pedido AND c1.horagestion >= DATE_SUB( CURDATE(), INTERVAL 10 DAY ) AND c1.finalizado = 'OK' ) > 0 THEN 'TRUE' 
                ELSE 'FALSE' 
            END alerta
            FROM contingencias c where c.engestion = 0 and c.finalizado is null and c.tarea = '$tarea' and c.producto = '$producto' AND c.uneSourceSystem != 'S&C'";

            $rst = $this->_DB->query($query);
            $rst->execute();
            $row = $rst->fetchAll(PDO::FETCH_OBJ);


            $stmt = $this->_DB->query("SELECT login FROM usuarios WHERE perfil = '11'");
            $stmt->execute();
            $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $usuarios_array = array_column($res, 'login');


            if ($rst->rowCount() > 0) {

                for ($i = 0; $i < $rst->rowCount(); $i++) {
                    $id = $row[$i]->id;
                    $alerta = $row[$i]->alerta;
                    $stmt = $this->_DB->prepare("UPDATE contingencias SET engestion = 1, logincontingencia = :login, fechaClickMarca = :today WHERE id = :id");
                    $stmt->execute([':login' => $login, ':today' => $today, ':id' => $id]);

                    if ($stmt->rowCount() == 1) {
                        $response = ['state' => true, 'title' => 'Bien', 'text' => 'Se le asigna la tarea ' . $tarea . ' al asesor ' . $login, 'reiterativo' => $alerta];
                    } else {
                        $response = ['state' => false, 'title' => 'Opss..', 'text' => 'Ha ocurrido un error interno intentalo nuevamente.'];
                    }
                }
            } else {

                $response = ['state' => false, 'title' => 'Opss..', 'text' => 'No se encontraron tareas disponible intenta nuevamente en unos minutos.'];
            }

            $this->_DB = '';
            return $response;
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
    }
}
