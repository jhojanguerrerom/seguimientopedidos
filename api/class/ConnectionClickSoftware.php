<?php

date_default_timezone_set('America/Bogota');

class ConnectionGestionOperativa extends PDO
{
    private $tipo_de_base = 'sqlsrv';
    private $host = 'NETV-PSQL09-05,1433';
    private $nombre_de_base = 'Service Optimization';
    private $usuario = 'BI_Clicksoftware';
    private $contrasena = '6n`Vue8yYK7Os4D-y';

    public function __construct()
    {
        try {
            parent::__construct("$this->tipo_de_base:Server=$this->host;Database=$this->nombre_de_base", $this->usuario, $this->contrasena);
            $this->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            echo 'Ha surgido un error y no se puede conectar a la base de datos. Detalle: ' . $e->getMessage();
            exit;
        }
    }
}


$operativa = new ConnectionGestionOperativa();
