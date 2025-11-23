<?php
class Database {

    public static function connect(): PDO {
        try {
            return new PDO(
                "mysql:host=localhost;dbname=proyecto;charset=utf8",
                "root",
                "",
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                "error" => "Error de conexión con la base de datos",
                "details" => $e->getMessage()
            ]);
            exit;
        }
    }
}
