
<?php
require_once __DIR__ . '/Database.php';
ini_set('display_errors', 1);
error_reporting(E_ALL);

class Model {
    protected $db;

    public function __construct() {
        $this->db = Database::connect();
    }
}
