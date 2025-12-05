<?php
error_reporting(0); // desactiva warnings/notices
ini_set('display_errors', 0);
require_once __DIR__ . '/../utils/Response.php'; // Para responder en JSON
require_once __DIR__ . '/../vendor/autoload.php'; // PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class ConsultasController {

    public function enviar() {
        // Recibe los datos enviados por Angular (JSON)
        $data = json_decode(file_get_contents("php://input"), true);

        if (!$data || !isset($data['nombre'], $data['email'], $data['mensaje'])) {
            Response::json(['status' => 'error', 'mensaje' => 'Faltan datos']);
            return;
        }

        $nombre = $data['nombre'];
        $email = $data['email'];
        $mensaje = $data['mensaje'];

        // Configurar PHPMailer
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'tucorreo@gmail.com';          // Tu Gmail
            $mail->Password = 'tu_app_password';           // Tu App Password de Gmail
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            $mail->setFrom('tucorreo@gmail.com', 'Mi Web'); // Remitente
            $mail->addAddress('tucorreo@gmail.com', 'Yo'); // Destinatario (tu mismo correo)

            $mail->Subject = 'Nueva consulta desde la web';
            $mail->Body = "Nombre: $nombre\nEmail: $email\nMensaje: $mensaje";

            $mail->send();

            Response::json(['status' => 'ok', 'mensaje' => 'Consulta enviada correctamente']);
        } catch (Exception $e) {
            Response::json(['status' => 'error', 'mensaje' => 'No se pudo enviar el email: ' . $mail->ErrorInfo]);
        }
    }
}
?>
