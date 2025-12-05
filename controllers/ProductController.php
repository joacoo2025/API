<?php
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../utils/Response.php';

class ProductController {

    private $productModel;

    public function __construct() {
        $this->productModel = new Product();
    }

    public function getAll() {
        $products = $this->productModel->getAll();
        Response::json($products);
    }

    public function getById($id) {
        $product = $this->productModel->getById($id);
        Response::json($product ?: ['mensaje' => 'No encontrado'], $product ? 200 : 404);
    }

    public function create() {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!is_array($input)) {
            Response::error("JSON inválido", 400);
            return;
        }

        if (empty($input["nombre"]) || !isset($input["precio"])) {
            Response::error("Faltan campos requeridos: nombre o precio", 400);
            return;
        }

        $data = [
            "codigo"      => $input["codigo"] ?? null,
            "nombre"      => $input["nombre"],
            "descripcion" => $input["descripcion"] ?? null,
            "precio"      => (float)$input["precio"],
            "imagen"      => $input["imagen"] ?? null,
            "categoria"   => $input["categoria"] ?? null,
            "stock"       => isset($input["cantidad"]) ? (int)$input["cantidad"] : 0,
            "destacado"   => isset($input["destacado"]) ? (int)$input["destacado"] : 0
        ];

        $ok = $this->productModel->create($data);
        Response::json(["success" => (bool)$ok], $ok ? 201 : 500);
    }

    public function update($id) {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!is_array($input)) {
            Response::error("JSON inválido", 400);
            return;
        }

        $data = [
            "codigo"      => $input["codigo"] ?? null,
            "nombre"      => $input["nombre"] ?? null,
            "descripcion" => $input["descripcion"] ?? null,
            "precio"      => isset($input["precio"]) ? (float)$input["precio"] : null,
            "imagen"      => $input["imagen"] ?? null,
            "categoria"   => $input["categoria"] ?? null,
            "stock"       => isset($input["cantidad"]) ? (int)$input["cantidad"] : null,
            "destacado"   => isset($input["destacado"]) ? (int)$input["destacado"] : 0
        ];

        $ok = $this->productModel->update($id, $data);
        Response::json(["success" => (bool)$ok], $ok ? 200 : 500);
    }

    public function delete($id) {
        $ok = $this->productModel->delete($id);
        Response::json(["success" => (bool)$ok], $ok ? 200 : 500);
    }
}
