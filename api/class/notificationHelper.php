<?php

require_once '../class/conection.php';

class NotificationHelper
{
    private $_DB;

    public function __construct()
    {
        $this->_DB = new Conection();
    }

    public function sendNotification($tecId, $message) {
        try {

            $sql = "SELECT id, identificacion, nombre, login_click, token_fcm FROM seguimientopedidos.tecnicos WHERE identificacion = :tecId or login_click like :tecLogin;";
            $stmt = $this->_DB->prepare($sql);
            $stmt->execute([
                ':tecId' => $tecId,
                ':tecLogin' => "%$tecId%",
            ]);
            $res = $stmt->fetch(PDO::FETCH_OBJ);

            if (!$res) {
                return false;
            }

            $tokenFcm = $res->token_fcm;

            $body = json_encode([
                "token_device" => $tokenFcm,
                "message" => $message
            ]);

            // '{
            //     "token_device": "duALH8LTRxOz5YOeY3RRgk:APA91bF09aUwAJyri9BurIaEHvffcwXoZutZ4pWWlcK-_mQrEs3LgMMrOc5f2USbYhKjo-G1VfADSI3GOTTIvPQiNwYjb_2EDtGIutgmYU05l976-IGLpe0",
            //     "message": {
            //         "title": "Gestion Contingencia",
            //         "body": "La tarea '.$tarea.' esta siendo atendida por '.$login.', en poco estaras recibiendo novedades.",
            //         "data": {
            //             "score": "850",
            //             "time": "2:45"
            //         }
            //     }
            // }'

            $curl = curl_init();

            curl_setopt_array(
                $curl, 
                array(
                    CURLOPT_URL => 'http://localhost:8000/send-notification/',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_POSTFIELDS => $body,
                    CURLOPT_HTTPHEADER => array(
                        'Content-Type: application/json'
                    ),
                )
            );

            $response = curl_exec($curl);

            curl_close($curl);
        } catch (\Throwable $th) {
            return false;
        }
    }

    public function createNotification($tecId, $title, $message) {
        try {

            $sql = "SELECT id, identificacion, nombre, login_click, token_fcm FROM seguimientopedidos.tecnicos WHERE identificacion = :tecId or login_click like :tecLogin;";
            $stmt = $this->_DB->prepare($sql);
            $stmt->execute([
                ':tecId' => $tecId,
                ':tecLogin' => "%$tecId%",
            ]);
            $res = $stmt->fetch(PDO::FETCH_OBJ);

            if (!$res) {
                return false;
            }

            $tecLogin = $res->login_click;

            $body = json_encode([
                "title" => $title,
                "messageFCM" => $message,
                "tecLogin" => $tecLogin
            ]);

            $tokenAdmin = $this->getTokenAdmin();

            $curl = curl_init();

            curl_setopt_array(
                $curl, 
                array(
                    CURLOPT_URL => 'http://localhost:8882/notifications/create',
                    // CURLOPT_URL => 'http://apiautogestionterreno/notifications/create',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_POSTFIELDS =>$body,
                    CURLOPT_HTTPHEADER => array(
                        "x-token: $tokenAdmin",
                        "Content-Type: application/json"
                    ),
                )
            );

            $response = curl_exec($curl);

            curl_close($curl);
            
            return true;

        } catch (\Throwable $th) {
            return false;
        }
    }

    private function getTokenAdmin() : string {

        try {

            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => 'http://localhost:8882/login',
                //CURLOPT_URL => 'http://apiautogestionterreno/login',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => '{
                    "user": "Unefieldste9",
                    "password": "Colombia5678--++",
                    "tokenfcm":"ADMINNOTKENFCM"
                }',
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json'
                ),
            ));
            $response = curl_exec($curl);
            curl_close($curl);

            $res = json_decode($response);
            $token = $res->token;

            return $token;
        } catch (\Throwable $th) {
            return "";
        }
        
    }
}
