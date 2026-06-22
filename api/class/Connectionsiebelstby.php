<?php

date_default_timezone_set('America/Bogota');

class ConnectionSiebelstby extends PDO
{
    private $tipo_de_base = 'sqlsrv';
    private $host = '10.100.81.119,1521';
    private $nombre_de_base = 'siebstby2';
    private $usuario = 'SIEBDPD122719';
    private $contrasena = 'SIEBDPD122719';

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
