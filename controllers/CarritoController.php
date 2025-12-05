<?php

require_once __DIR__ . '/../models/Carrito.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../utils/Response.php';

class CarritoController {

    private $carrito;
    private $user;

    public function __construct() {
        $this->carrito = new Carrito();
        $this->user = new User();
    }

    /** ==========================================
     *  OBTENER CARRITO
     *  ========================================== */
    public function obtener(string $token): void {

        $u = $this->user->findByToken($token);

        if (!$u) { 
            Response::json(['mensaje' => 'No autorizado'], 403); 
            return; 
        }

        // CORREGIDO
        $items = $this->carrito->obtener((int)$u['id_usuario']);
        Response::json($items);
    }

    /** ==========================================
     *  AGREGAR PRODUCTO
     *  ========================================== */
    public function agregar(string $token, array $data): void {

        $u = $this->user->findByToken($token);
        if (!$u) { 
            Response::json(['mensaje' => 'No autorizado'], 403); 
            return; 
        }

        $idProducto = isset($data['id_producto']) ? (int)$data['id_producto'] : (isset($data['productoId']) ? (int)$data['productoId'] : 0);
        $cantidad = isset($data['cantidad']) ? (int)$data['cantidad'] : 1;
        $precioUnit = isset($data['precio_unitario']) ? (float)$data['precio_unitario'] : (isset($data['precio']) ? (float)$data['precio'] : 0.0);

        if ($idProducto <= 0 || $cantidad <= 0) {
            Response::error('Datos inválidos: id_producto o cantidad', 400);
            return;
        }

        // CORREGIDO
        $ok = $this->carrito->agregar(
            (int)$u['id_usuario'],
            $idProducto,
            $cantidad,
            $precioUnit
        );

        $items = $this->carrito->obtener((int)$u['id_usuario']);

        Response::json([
            'success' => (bool)$ok,
            'carrito' => $items
        ], $ok ? 201 : 400);
    }

    /** ==========================================
     *  ACTUALIZAR CANTIDAD
     *  ========================================== */
    public function actualizar(string $token, int $idDetalleCarrito, array $data): void {

        $u = $this->user->findByToken($token);
        if (!$u) { 
            Response::json(['mensaje' => 'No autorizado'], 403); 
            return; 
        }

        $cantidad = (int)($data['cantidad'] ?? 1);

        if ($idDetalleCarrito <= 0) {
            Response::error('idDetalleCarrito inválido', 400);
            return;
        }

        $ok = $this->carrito->actualizarDetalle($idDetalleCarrito, $cantidad);
        $items = $this->carrito->obtener((int)$u['id_usuario']);

        Response::json([
            'success' => (bool)$ok,
            'carrito' => $items
        ], $ok ? 200 : 400);
    }

    /** ==========================================
     *  ELIMINAR ITEM DEL CARRITO
     *  ========================================== */
    public function eliminar(string $token, int $idDetalleCarrito): void {

        $u = $this->user->findByToken($token);
        if (!$u) { 
            Response::json(['mensaje' => 'No autorizado'], 403); 
            return; 
        }

        if ($idDetalleCarrito <= 0) {
            Response::error('idDetalleCarrito inválido', 400);
            return;
        }

        $ok = $this->carrito->eliminarDetalle($idDetalleCarrito);
        $items = $this->carrito->obtener((int)$u['id_usuario']);

        Response::json([
            'success' => (bool)$ok,
            'carrito' => $items
        ], $ok ? 200 : 400);
    }

    /** ==========================================
     *  VACIAR CARRITO
     *  ========================================== */
    public function vaciar(string $token): void {

        $u = $this->user->findByToken($token);
        if (!$u) { 
            Response::json(['mensaje' => 'No autorizado'], 403); 
            return; 
        }

        $ok = $this->carrito->vaciar((int)$u['id_usuario']);

        Response::json([
            'success' => (bool)$ok,
            'carrito' => []
        ], $ok ? 200 : 400);
    }
}
?>
