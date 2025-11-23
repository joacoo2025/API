<?php
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../utils/Response.php';

class ProductController {
    private $productModel;
    private $userModel;

    public function __construct() {
        $this->productModel = new Product();
        $this->userModel = new User();
    }

    private function getAuthUser() {
        $headers = function_exists('apache_request_headers') ? apache_request_headers() : [];
        $token = null;
        if (!empty($headers['Authorization']) && preg_match('/Bearer\s(\S+)/', $headers['Authorization'], $m)) {
            $token = $m[1];
        }
        if (!$token && !empty($_SERVER['HTTP_AUTHORIZATION']) && preg_match('/Bearer\s(\S+)/', $_SERVER['HTTP_AUTHORIZATION'], $m)) {
            $token = $m[1];
        }
        if (!$token) return false;
        return $this->userModel->findByToken($token);
    }

    private function requireAdmin() {
        $user = $this->getAuthUser();
        if (!$user || ($user['rol'] ?? '') !== 'admin') {
            Response::json(['mensaje' => 'No autorizado'], 403);
            exit;
        }
        return $user;
    }

    public function getAll() {
        $products = $this->productModel->getAll();
        Response::json($products);
    }

    public function getById($id) {
        $product = $this->productModel->getById($id);
        Response::json($product ?: ['mensaje' => 'No encontrado'], $product ? 200 : 404);
    }

    // Soporta application/json o multipart/form-data (cuando se sube imagen)
    public function create() {
        $this->requireAdmin();

        $isMultipart = !empty($_FILES);
        $data = [];

        if ($isMultipart) {
            // tomamos de $_POST (formularios)
            $data['nombre'] = $_POST['nombre'] ?? null;
            $data['descripcion'] = $_POST['descripcion'] ?? null;
            $data['precio'] = isset($_POST['precio']) ? (float)$_POST['precio'] : 0;
            $data['stock'] = isset($_POST['stock']) ? (int)$_POST['stock'] : 0;
            $data['categoria'] = $_POST['categoria'] ?? null;
            $data['codigo'] = $_POST['codigo'] ?? null;
        } else {
            // application/json
            $input = json_decode(file_get_contents('php://input'), true);
            if (!is_array($input)) {
                Response::error('Payload inválido', 400);
                return;
            }
            $data = $input;
        }

        // Validaciones mínimas
        if (empty($data['nombre']) || !isset($data['precio'])) {
            Response::error('Faltan campos requeridos: nombre y precio', 400);
            return;
        }

        // Procesar imagen si se sube
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === 0) {
            $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
            if (!in_array($_FILES['imagen']['type'], $allowed)) {
                Response::error('Formato de imagen no permitido', 400);
                return;
            }

            $dir = __DIR__ . '/../public/uploads/';
            if (!is_dir($dir)) mkdir($dir, 0777, true);
            $filename = uniqid() . '_' . basename($_FILES['imagen']['name']);
            $dest = $dir . $filename;
            if (!move_uploaded_file($_FILES['imagen']['tmp_name'], $dest)) {
                Response::error('Error al guardar la imagen', 500);
                return;
            }
            $data['imagen'] = $filename;
        }

        $ok = $this->productModel->create($data);
        if ($ok) {
            // devolver el recurso creado sería ideal; aquí devolvemos success
            Response::json(['success' => true], 201);
        } else {
            Response::error('Error al crear producto', 500);
        }
    }

    public function update($id) {
        $this->requireAdmin();

        $productoActual = $this->productModel->getById($id);
        if (!$productoActual) {
            Response::error('Producto no encontrado', 404);
            return;
        }

        $isMultipart = !empty($_FILES);
        $data = [];

        if ($isMultipart) {
            $data['nombre'] = $_POST['nombre'] ?? $productoActual['nombre'];
            $data['descripcion'] = $_POST['descripcion'] ?? $productoActual['descripcion'];
            $data['precio'] = isset($_POST['precio']) ? (float)$_POST['precio'] : $productoActual['precio'];
            $data['stock'] = isset($_POST['stock']) ? (int)$_POST['stock'] : $productoActual['stock'];
            $data['categoria'] = $_POST['categoria'] ?? $productoActual['categoria'];
            $data['codigo'] = $_POST['codigo'] ?? $productoActual['codigo'];
        } else {
            $input = json_decode(file_get_contents('php://input'), true);
            if (!is_array($input)) {
                Response::error('Payload inválido', 400);
                return;
            }
            // conservar los valores si no vienen
            $data['nombre'] = $input['nombre'] ?? $productoActual['nombre'];
            $data['descripcion'] = $input['descripcion'] ?? $productoActual['descripcion'];
            $data['precio'] = isset($input['precio']) ? (float)$input['precio'] : $productoActual['precio'];
            $data['stock'] = isset($input['stock']) ? (int)$input['stock'] : $productoActual['stock'];
            $data['categoria'] = $input['categoria'] ?? $productoActual['categoria'];
            $data['codigo'] = $input['codigo'] ?? $productoActual['codigo'];
        }

        // Imagen nueva
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === 0) {
            $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
            if (!in_array($_FILES['imagen']['type'], $allowed)) {
                Response::error('Formato de imagen no permitido', 400);
                return;
            }
            $dir = __DIR__ . '/../public/uploads/';
            if (!is_dir($dir)) mkdir($dir, 0777, true);
            $filename = uniqid() . '_' . basename($_FILES['imagen']['name']);
            $dest = $dir . $filename;
            if (!move_uploaded_file($_FILES['imagen']['tmp_name'], $dest)) {
                Response::error('Error al guardar la imagen', 500);
                return;
            }
            // opcional: borrar la imagen antigua (si existe)
            if (!empty($productoActual['imagen'])) {
                $old = __DIR__ . '/../public/uploads/' . $productoActual['imagen'];
                if (file_exists($old)) @unlink($old);
            }
            $data['imagen'] = $filename;
        } else {
            // si no se sube imagen, conservar la anterior
            $data['imagen'] = $productoActual['imagen'];
        }

        $ok = $this->productModel->update($id, $data);
        Response::json(['success' => (bool)$ok], $ok ? 200 : 500);
    }

    public function delete($id) {
        $this->requireAdmin();

        $product = $this->productModel->getById($id);
        if (!$product) {
            Response::error('Producto no encontrado', 404);
            return;
        }

        // eliminar imagen física si existe
        if (!empty($product['imagen'])) {
            $file = __DIR__ . '/../public/uploads/' . $product['imagen'];
            if (file_exists($file)) @unlink($file);
        }

        $ok = $this->productModel->delete($id);
        Response::json(['success' => (bool)$ok], $ok ? 200 : 500);
    }
}
