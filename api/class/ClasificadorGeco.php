<?php

error_reporting(0);
ini_set('display_errors', 0);
require_once 'conection.php';
class ClasificadorGeco
{

    private $_DB;

    public function __construct()
    {
        $this->_DB = new Conection();
    }
    public function ClasificadorGecoOLD($data)
    {
        try {

            require_once 'ConnectionGestionOperativa.php';
            $operativa = new ConnectionGestionOperativa();

            $stmt = $operativa->query("SELECT A.*,
            CASE
                WHEN A.TECNICO_EXCLUSIVO_DETALLE IN ( 'PRECABLEADOyEXTENSION', 'PRECABLEADO', 'EXTENSION' ) THEN 'AJUSTADO'
                WHEN A.TECNICO_EXCLUSIVO_DETALLE = 'LIGERO' THEN 'LIGERO'
                ELSE 'MASIVO'
            END TECNICO,
            CASE
                WHEN A.ACTIVIDAD_ESPECIAL_DETALLE IN ( 'EXTENSION', 'PRECABLEADO' ) THEN 'AJUSTADA'
                WHEN A.ACTIVIDAD_ESPECIAL_DETALLE = 'LIGERA' THEN 'LIGERA'
                ELSE 'MASIVA'
            END ACTIVIDAD
            FROM (
                SELECT
                [REGION_TECNICO],
                [ZONA_TECNICO],
                [LOGIN_TECNICO],
                [HABILIDADES_TECNICO],
                [CALENDARIO],
                [ESTADO_AGENDA],
                [PEDIDO_ID],
                [COD_FUNCIONARIO],
                [ACTIVIDAD_TRABAJO],
                [MICROZONA_TAREA],
                (CASE
                    WHEN HABILIDADES_TECNICO = ('Cambio Equipo-Adicion Equipo HFC| Precableado') THEN 'PRECABLEADOyEXTENSION'
                    WHEN HABILIDADES_TECNICO = ('Cambio Equipo-Adicion Equipo DTH| Cambio Equipo-Adicion Equipo HFC| Precableado| Reparacion DTH') THEN 'PRECABLEADOyEXTENSION'
                    WHEN HABILIDADES_TECNICO IN ('Reparacion DTH', ' Cambio Equipo-Adicion Equipo DTH| Reparacion DTH', ' Cambio Equipo-Adicion Equipo DTH' ) THEN 'LIGERO'
                    WHEN HABILIDADES_TECNICO = 'Precableado' THEN 'PRECABLEADO'
                    WHEN CALENDARIO = 'FRENTES_LIGEROS_SUR' THEN 'PRECABLEADOyEXTENSION'
                    WHEN HABILIDADES_TECNICO = ' Cambio Equipo-Adicion Equipo HFC' THEN 'EXTENSION'
                    ELSE 'OTRO'
                END) TECNICO_EXCLUSIVO_DETALLE,
                (CASE
                    WHEN ACTIVIDAD_TRABAJO = 'Precableado' THEN 'PRECABLEADO'
                    WHEN ACTIVIDAD_TRABAJO IN ( 'Cambio_Equipo HFC', 'Extension HFC', 'Modificacion HFC' ) THEN 'EXTENSION'
                    WHEN ACTIVIDAD_TRABAJO IN ( 'Cambio_Equipo DTH', 'Extension DTH', 'Modificacion DTH', 'Reparacion DTH' ) THEN 'LIGERA'
                    ELSE 'OTRO'
                END) ACTIVIDAD_ESPECIAL_DETALLE
                FROM [Gestion_Operativa].[dbo].[View_OcupacionAgenda_Click_Detalle_Ocupados] WITH ( NOLOCK )
            ) AS A
            WHERE (A.TECNICO_EXCLUSIVO_DETALLE IN('PRECABLEADOyEXTENSION', 'PRECABLEADO', 'EXTENSION', 'LIGERO') OR A.ACTIVIDAD_ESPECIAL_DETALLE IN('EXTENSION', 'PRECABLEADO', 'LIGERA'))
            AND A.CALENDARIO NOT LIKE '%AUSENCIA%'
            AND A.ESTADO_AGENDA = 'PARA_HOY'
            GROUP BY A.REGION_TECNICO,
            A.ZONA_TECNICO,
            A.LOGIN_TECNICO,
            A.HABILIDADES_TECNICO,
            A.CALENDARIO,
            A.ESTADO_AGENDA,
            A.TECNICO_EXCLUSIVO_DETALLE,
            A.ACTIVIDAD_ESPECIAL_DETALLE,
            A.PEDIDO_ID,
            A.COD_FUNCIONARIO,
            A.ACTIVIDAD_TRABAJO,
            A.MICROZONA_TAREA");
            $stmt->execute();
            $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $empresas = [];
            foreach ($resultados as $resultado) {
                $nombreEmpresa = $resultado['REGION_TECNICO']; // Nombre de la empresa
                $nombreZona = $resultado['ZONA_TECNICO']; // Nombre de la zona
                $nombreEmpleado = $resultado['LOGIN_TECNICO']; // Nombre del técnico

                // Verificar si la empresa ya está en la lista
                $indiceEmpresa = -1;
                foreach ($empresas as $index => $empresa) {
                    if ($empresa['nombre'] === $nombreEmpresa) {
                        $indiceEmpresa = $index;
                        break;
                    }
                }

                // Si la empresa no está en la lista, agregarla
                if ($indiceEmpresa === -1) {
                    $empresas[] = [
                        'nombre' => $nombreEmpresa,
                        'showAreas' => false,
                        'areas' => []
                    ];
                    $indiceEmpresa = count($empresas) - 1; // Obtener el índice de la nueva empresa
                }

                // Verificar si la zona ya está en la lista de áreas de la empresa
                $indiceZona = -1;
                foreach ($empresas[$indiceEmpresa]['areas'] as $index => $area) {
                    if ($area['nombre'] === $nombreZona) {
                        $indiceZona = $index;
                        break;
                    }
                }

                // Si la zona no está en la lista, agregarla
                if ($indiceZona === -1) {
                    $empresas[$indiceEmpresa]['areas'][] = [
                        'nombre' => $nombreZona,
                        'showEmpleados' => false,
                        'empleados' => []
                    ];
                    $indiceZona = count($empresas[$indiceEmpresa]['areas']) - 1; // Obtener el índice de la nueva zona
                }

                // Agregar el empleado a la zona correspondiente
                $empresas[$indiceEmpresa]['areas'][$indiceZona]['empleados'][] = $nombreEmpleado;
            }

            if ($stmt->rowCount()) {
                $response = ['state' => true, 'data' => $empresas, 'data1' => $resultados];
            } else {
                $response = ['state' => false, 'msj' => 'No se encontraron registros'];
            }

            $this->_DB = null;

            return $response;
        } catch (PDOException $e) {
            var_dump($e->getMessage());
        }
    }

    public function ClasificadorGeco($data)
    {
        try {
            $date_current = date('Y-m-d');

            /* $query_click_geco = "SELECT *, CASE WHEN A.TECNICO_EXCLUSIVO_DETALLE IN ( 'PRECABLEADOyEXTENSION', 'PRECABLEADO', 'EXTENSION' ) THEN 'AJUSTADO' WHEN A.TECNICO_EXCLUSIVO_DETALLE = 'LIGERO' THEN 'LIGERO' ELSE 'MASIVO' END TECNICO, CASE WHEN A.ACTIVIDAD_ESPECIAL_DETALLE IN ( 'EXTENSION', 'PRECABLEADO' ) THEN 'AJUSTADA' WHEN A.ACTIVIDAD_ESPECIAL_DETALLE = 'LIGERA' THEN 'LIGERA' ELSE 'MASIVA' END ACTIVIDAD FROM ( SELECT wa.Name REGION_TECNICO, wr.Name ZONA_TECNICO, ENG.LoginName LOGIN_TECNICO, SK.Name HABILIDADES_TECNICO, CAL.Name CALENDARIO, FORMAT(wt.AppointmentStart, 'yyyy-MM-dd') ESTADO_AGENDA, wt.CallID PEDIDO_ID, wt.EngineerID COD_FUNCIONARIO, TT.Name ACTIVIDAD_TRABAJO, DIS.Name MICROZONA_TAREA, ( CASE WHEN SK.Name = ( ' Cambio Equipo-Adicion Equipo HFC| Precableado' ) THEN 'PRECABLEADOyEXTENSION' WHEN SK.Name = ( ' Cambio Equipo-Adicion Equipo DTH| Cambio Equipo-Adicion Equipo HFC| Precableado| Reparacion DTH' ) THEN 'PRECABLEADOyEXTENSION' WHEN SK.Name IN ( ' Reparacion DTH', ' Cambio Equipo-Adicion Equipo DTH| Reparacion DTH', ' Cambio Equipo-Adicion Equipo DTH' ) THEN 'LIGERO' WHEN SK.Name = ' Precableado' THEN 'PRECABLEADO' WHEN CAL.Name = 'FRENTES_LIGEROS_SUR' THEN 'PRECABLEADOyEXTENSION' WHEN SK.Name = ' Cambio Equipo-Adicion Equipo HFC' THEN 'EXTENSION' ELSE 'OTRO' END ) TECNICO_EXCLUSIVO_DETALLE, ( CASE WHEN TT.Name = 'Precableado' THEN 'PRECABLEADO' WHEN TT.Name IN ('Cambio_Equipo HFC', 'Extension HFC', 'Modificacion HFC') THEN 'EXTENSION' WHEN TT.Name IN ('Cambio_Equipo DTH', 'Extension DTH', 'Modificacion DTH', 'Reparacion DTH') THEN 'LIGERA' ELSE 'OTRO' END ) ACTIVIDAD_ESPECIAL_DETALLE FROM W6TASKS wt INNER JOIN W6AREA wa ON wt.Area = wa.W6Key INNER JOIN W6REGIONS wr ON wt.Region = wr.W6Key LEFT JOIN W6ENGINEERS ENG ON ENG.ID = wt.EngineerID LEFT JOIN W6ENGINEERS_SKILLS ENSK ON ENSK.W6Key=ENG.W6Key LEFT JOIN W6SKILLS SK ON ENSK.SkillKey=SK.W6Key LEFT JOIN W6CALENDARS CAL ON ENG.Calendar=CAL.W6Key INNER JOIN W6TASK_TYPES TT ON wt.TaskType=TT.W6Key INNER JOIN W6DISTRICTS DIS ON wt.District=DIS.W6Key ) AS A WHERE (A.TECNICO_EXCLUSIVO_DETALLE IN ('PRECABLEADOyEXTENSION', 'PRECABLEADO', 'EXTENSION', 'LIGERO') OR A.ACTIVIDAD_ESPECIAL_DETALLE IN ('EXTENSION', 'PRECABLEADO', 'LIGERA')) AND A.CALENDARIO NOT LIKE '%AUSENCIA%' AND A.ESTADO_AGENDA = '$date_current' GROUP BY A.REGION_TECNICO, A.ZONA_TECNICO, A.LOGIN_TECNICO, A.HABILIDADES_TECNICO, A.CALENDARIO, A.ESTADO_AGENDA, A.TECNICO_EXCLUSIVO_DETALLE, A.ACTIVIDAD_ESPECIAL_DETALLE, A.PEDIDO_ID, A.COD_FUNCIONARIO, A.ACTIVIDAD_TRABAJO, A.MICROZONA_TAREA;"; */

            $query_click_geco = "SELECT *, CASE WHEN A.TECNICO_EXCLUSIVO_DETALLE = 'Cambio Equipo-Adicion Equipo HFC|Precableado' THEN 'AJUSTADO' WHEN A.TECNICO_EXCLUSIVO_DETALLE = 'Precableado' THEN 'AJUSTADO' WHEN A.TECNICO_EXCLUSIVO_DETALLE = 'Cambio Equipo-Adicion Equipo HFC' THEN 'AJUSTADO' WHEN A.TECNICO_EXCLUSIVO_DETALLE = 'Precableado|Reparacion DTH' THEN 'AJUSTADO' WHEN A.TECNICO_EXCLUSIVO_DETALLE = 'Cambio Equipo-Adicion Equipo DTH|Cambio Equipo-Adicion Equipo HFC|Precableado|Reparacion DTH' THEN 'AJUSTADO' WHEN A.TECNICO_EXCLUSIVO_DETALLE = 'Reparacion DTH' THEN 'LIGERO' WHEN A.TECNICO_EXCLUSIVO_DETALLE = 'Reparacion DTH|Cambio Equipo-Adicion Equipo DTH' THEN 'LIGERO' WHEN A.TECNICO_EXCLUSIVO_DETALLE = 'Cambio Equipo-Adicion Equipo DTH' THEN 'LIGERO' ELSE 'MASIVO' END TECNICO, CASE WHEN A.ACTIVIDAD_ESPECIAL_DETALLE IN ( 'EXTENSION', 'PRECABLEADO' ) THEN 'AJUSTADA' WHEN A.ACTIVIDAD_ESPECIAL_DETALLE = 'LIGERA' THEN 'LIGERA' ELSE 'MASIVA' END ACTIVIDAD FROM (SELECT wa.Name REGION_TECNICO, wr.Name ZONA_TECNICO, ENG.LoginName LOGIN_TECNICO, CAL.Name CALENDARIO, FORMAT(wt.AppointmentStart, 'yyyy-MM-dd') ESTADO_AGENDA, wt.CallID PEDIDO_ID, wt.EngineerID COD_FUNCIONARIO, TT.Name ACTIVIDAD_TRABAJO, DIS.Name MICROZONA_TAREA, CASE WHEN CAL.Name = 'FRENTES_LIGEROS_SUR' THEN 'FRENTES_LIGEROS_SUR' ELSE STUFF((SELECT '|' + ws.Name FROM W6ENGINEERS we LEFT JOIN W6ENGINEERS_SKILLS wes ON wes.W6Key = we.W6Key LEFT JOIN W6SKILLS ws ON ws.W6Key = wes.SkillKey WHERE we.ID = wt.EngineerID FOR XML PATH(''), TYPE).value('.', 'NVARCHAR(MAX)'), 1, 1, '') END TECNICO_EXCLUSIVO_DETALLE, (CASE WHEN TT.Name = 'Precableado' THEN 'PRECABLEADO' WHEN TT.Name IN ('Cambio_Equipo HFC', 'Extension HFC', 'Modificacion HFC') THEN 'EXTENSION' WHEN TT.Name IN ('Cambio_Equipo DTH', 'Extension DTH', 'Modificacion DTH', 'Reparacion DTH') THEN 'LIGERA' ELSE 'OTRO' END) ACTIVIDAD_ESPECIAL_DETALLE FROM W6TASKS wt INNER JOIN W6AREA wa ON wt.Area = wa.W6Key INNER JOIN W6REGIONS wr ON wt.Region = wr.W6Key LEFT JOIN W6ENGINEERS ENG ON ENG.ID = wt.EngineerID LEFT JOIN W6ENGINEERS_SKILLS ENSK ON ENSK.W6Key=ENG.W6Key LEFT JOIN W6SKILLS SK ON ENSK.SkillKey=SK.W6Key LEFT JOIN W6CALENDARS CAL ON ENG.Calendar=CAL.W6Key INNER JOIN W6TASK_TYPES TT ON wt.TaskType=TT.W6Key INNER JOIN W6DISTRICTS DIS ON wt.District=DIS.W6Key INNER JOIN W6TASKTYPECATEGORY TTC ON wt.TaskTypeCategory = TTC.W6Key INNER JOIN W6TASK_STATUSES wts ON wt.Status = wts.W6Key WHERE wt.AppointmentStart >= '2024-07-24 00:00:00' AND wt.AppointmentFinish <= '2024-07-24 23:59:59' AND TTC.Name IN('Aprovisionamiento', 'Aprovisionamiento BSC', 'Aseguramiento') AND wts.Name IN('Abierto','Asignado','Despachado','En Sitio','En Camino')) AS A WHERE A.CALENDARIO NOT LIKE '%AUSENCIA%' GROUP BY A.REGION_TECNICO, A.ZONA_TECNICO, A.LOGIN_TECNICO, A.CALENDARIO, A.ESTADO_AGENDA, A.TECNICO_EXCLUSIVO_DETALLE, A.ACTIVIDAD_ESPECIAL_DETALLE, A.PEDIDO_ID, A.COD_FUNCIONARIO, A.ACTIVIDAD_TRABAJO, A.MICROZONA_TAREA;";

            $curl = curl_init();

            curl_setopt_array($curl, array(
                CURLOPT_URL => 'http://localhost:3001/get',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS =>'{
                    "query": "'.$query_click_geco.'"
                }',
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json'
                ),
            ));

            $response = curl_exec($curl);
            $dataclick = json_decode($response, true);
            curl_close($curl);

            $rowsAffected = $dataclick["rowsAffected"];
            $resultados = $dataclick["recordset"];

            $empresas = [];
            foreach ($resultados as $resultado) {

                $nombreEmpresa = $resultado['REGION_TECNICO']; // Nombre de la empresa
                $nombreZona = $resultado['ZONA_TECNICO']; // Nombre de la zona
                $nombreEmpleado = $resultado['LOGIN_TECNICO']; // Nombre del técnico

                // Verificar si la empresa ya está en la lista
                $indiceEmpresa = -1;
                foreach ($empresas as $index => $empresa) {
                    if ($empresa['nombre'] === $nombreEmpresa) {
                        $indiceEmpresa = $index;
                        break;
                    }
                }

                // Si la empresa no está en la lista, agregarla
                if ($indiceEmpresa === -1) {
                    $empresas[] = [
                        'nombre' => $nombreEmpresa,
                        'showAreas' => false,
                        'areas' => []
                    ];
                    $indiceEmpresa = count($empresas) - 1; // Obtener el índice de la nueva empresa
                }

                // Verificar si la zona ya está en la lista de áreas de la empresa
                $indiceZona = -1;
                foreach ($empresas[$indiceEmpresa]['areas'] as $index => $area) {
                    if ($area['nombre'] === $nombreZona) {
                        $indiceZona = $index;
                        break;
                    }
                }

                // Si la zona no está en la lista, agregarla
                if ($indiceZona === -1) {
                    $empresas[$indiceEmpresa]['areas'][] = [
                        'nombre' => $nombreZona,
                        'showEmpleados' => false,
                        'empleados' => []
                    ];
                    $indiceZona = count($empresas[$indiceEmpresa]['areas']) - 1; // Obtener el índice de la nueva zona
                }

                // Agregar el empleado a la zona correspondiente
                $empresas[$indiceEmpresa]['areas'][$indiceZona]['empleados'][] = $nombreEmpleado;
            }

            if ($rowsAffected > 0) {
                $response = ['state' => true, 'data' => $empresas, 'data1' => $resultados];
            } else {
                $response = ['state' => false, 'msj' => 'No se encontraron registros'];
            }

            $this->_DB = null;

            return $response;
        } catch (\Throwable $th) {
            var_dump($th);
        }
    }
}