<?php
require_once __DIR__ . '/../utils/Response.php';

// ==========================
// CORS
// ==========================
$allowedOrigins = ['http://localhost:4200'];

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if (in_array($origin, $allowedOrigins)) {
    header("Access-Control-Allow-Origin: $origin");
}

header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

// ==========================
// Helpers JSON / Token
// ==========================
function readBody() {
    return json_decode(file_get_contents('php://input'), true) ?? [];
}

function getBearerToken() {
    
    $headers = getallheaders();

    if (!empty($headers['Authorization']) &&
        preg_match('/Bearer\s+(\S+)/', $headers['Authorization'], $m)) {
        return $m[1];
    }

    if (!empty($_SERVER['HTTP_AUTHORIZATION']) &&
        preg_match('/Bearer\s+(\S+)/', $_SERVER['HTTP_AUTHORIZATION'], $m)) {
        return $m[1];
    }

    return '527947d8192ffa0342bc67f792c0cf03';
}

// ==========================
// Controladores
// ==========================
require_once __DIR__ . '/../controllers/UserController.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_once __DIR__ . '/../controllers/CarritoController.php';
require_once __DIR__ . '/../controllers/CompraController.php';
require_once __DIR__ . '/../controllers/TicketController.php';
require_once __DIR__ . '/../controllers/ConsultasController.php'; // <-- agregado

$userController = new UserController();
$productController = new ProductController();
$carritoController = new CarritoController();
$compraController = new CompraController();
$ticketController = new TicketController();
$consultasController = new ConsultasController(); // <-- agregado

// ==========================
// Normalización de URI
// ==========================

// URI cruda
$uri = $_SERVER['REQUEST_URI'] ?? '/';

// BasePath real del proyecto
$basePath = '/api_proyecto/public';

// Si la URI empieza con /api_proyecto/public, lo quitamos
if (strpos($uri, $basePath) === 0) {
    $uri = substr($uri, strlen($basePath));
}

// Quitar query string
$uri = strtok($uri, '?');

// Método HTTP real
$method = $_SERVER['REQUEST_METHOD'];

// ==========================
// SOPORTE PARA _method (PUT/DELETE falsos)
// ==========================
if ($method === 'POST' && isset($_GET['_method'])) {
    $fake = strtoupper($_GET['_method']);
    if (in_array($fake, ['PUT', 'DELETE'])) {
        $method = $fake;
    }
}

// ==========================
// RUTAS
// ==========================
switch (true) {

    // USERS
    case $uri === '/users/login' && $method === 'POST':
        $userController->login(readBody());
        break;

    case $uri === '/users/register' && $method === 'POST':
        $userController->register(readBody());
        break;

    // PRODUCTS
    case $uri === '/products' && $method === 'GET':
        $productController->getAll();
        break;

    case preg_match('/^\/products\/(\d+)$/', $uri, $m) && $method === 'GET':
        $productController->getById((int)$m[1]);
        break;

    case $uri === '/products' && $method === 'POST':
        $productController->create();
        break;

    case preg_match('/^\/products\/(\d+)$/', $uri, $m) && $method === 'PUT':
        $productController->update((int)$m[1]);
        break;

    case preg_match('/^\/products\/(\d+)$/', $uri, $m) && $method === 'DELETE':
        $productController->delete((int)$m[1]);
        break;

    // CARRITO
    case $uri === '/carrito' && $method === 'GET':
        $carritoController->obtener(getBearerToken());
        break;

    case $uri === '/carrito/agregar' && $method === 'POST':
        $carritoController->agregar(getBearerToken(), readBody());
        break;

    case preg_match('/^\/carrito\/actualizar\/(\d+)$/', $uri, $m) && $method === 'PUT':
        $carritoController->actualizar(getBearerToken(), (int)$m[1], readBody());
        break;

    case preg_match('/^\/carrito\/eliminar\/(\d+)$/', $uri, $m) && $method === 'DELETE':
        $carritoController->eliminar(getBearerToken(), (int)$m[1]);
        break;

    case $uri === '/carrito/vaciar' && $method === 'DELETE':
        $carritoController->vaciar(getBearerToken());
        break;

    // COMPRAS
    case $uri === '/compras/finalizar' && $method === 'POST':
        $compraController->finalizarCompra(getBearerToken());
        break;

    case $uri === '/compras' && $method === 'GET':
        $compraController->listarCompras(getBearerToken());
        break;

    // TICKETS
    case preg_match('/^\/ticket\/compra\/(\d+)$/', $uri, $m) && $method === 'GET':
        $ticketController->obtenerPorCompra((int)$m[1]);
        break;

    case preg_match('/^\/ticket\/([A-Za-z0-9\-]+)$/', $uri, $m) && $method === 'GET':
        $ticketController->descargar($m[1]);
        break;

    // CONSULTAS
    case $uri === '/consultas' && $method === 'POST': // <-- agregado
        $consultasController->enviar();
        break;

    // 404 - Ruta no encontrada
    default:
        Response::json([
            "error" => "Ruta no encontrada",
            "ruta" => $uri,
            "metodo" => $method
        ], 404);
        break;
}
