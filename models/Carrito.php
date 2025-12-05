<?php

require_once __DIR__ . '/../config/Model.php';

class Carrito extends Model {

    /* ============================================================
       OBTENER CARRITO
    ============================================================ */
    public function obtener(int $idUsuario): array {

        $carritoId = $this->asegurarCarritoAbierto($idUsuario);

        $sql = "SELECT 
                    dc.id_detalle_carrito,
                    dc.id_productos AS id_productos,
                    dc.cantidad,
                    dc.precio_unitario AS precio_unitario,
                    (dc.cantidad * dc.precio_unitario) AS subtotal,
                    p.id_productos AS producto_id_original,
                    p.nombre,
                    p.descripcion,
                    p.imagen,
                    p.precio AS precio_producto,
                    p.stock AS stock
                FROM detalles_carrito dc
                INNER JOIN productos p ON p.id_productos = dc.id_productos
                WHERE dc.id_carrito = ?";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$carritoId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /* ============================================================
       AGREGAR PRODUCTO
    ============================================================ */
    public function agregar(int $idUsuario, int $idProducto, int $cantidad, float $precioUnit): bool {

        if ($idProducto <= 0 || $cantidad <= 0) {
            return false;
        }

        $carritoId = $this->asegurarCarritoAbierto($idUsuario);

        $check = $this->db->prepare("
            SELECT id_detalle_carrito, cantidad 
            FROM detalles_carrito 
            WHERE id_carrito = ? AND id_productos = ?
            LIMIT 1
        ");
        $check->execute([$carritoId, $idProducto]);
        $row = $check->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $nueva = (int)$row['cantidad'] + $cantidad;

            $upd = $this->db->prepare("
                UPDATE detalles_carrito
                SET cantidad = ?, precio_unitario = ?
                WHERE id_detalle_carrito = ?
            ");
            return $upd->execute([$nueva, $precioUnit, $row['id_detalle_carrito']]);
        }

        $ins = $this->db->prepare("
            INSERT INTO detalles_carrito (id_carrito, id_productos, cantidad, precio_unitario)
            VALUES (?, ?, ?, ?)
        ");
        return $ins->execute([$carritoId, $idProducto, $cantidad, $precioUnit]);
    }

    /* ============================================================
       ACTUALIZAR POR ID DETALLE
    ============================================================ */
    public function actualizarDetalle(int $idDetalleCarrito, int $cantidad): bool {

        if ($idDetalleCarrito <= 0) return false;

        if ($cantidad <= 0) {
            $del = $this->db->prepare("
                DELETE FROM detalles_carrito
                WHERE id_detalle_carrito = ?
            ");
            return $del->execute([$idDetalleCarrito]);
        }

        $upd = $this->db->prepare("
            UPDATE detalles_carrito
            SET cantidad = ?
            WHERE id_detalle_carrito = ?
        ");
        return $upd->execute([$cantidad, $idDetalleCarrito]);
    }

    /* ============================================================
       ELIMINAR POR ID DETALLE
    ============================================================ */
    public function eliminarDetalle(int $idDetalleCarrito): bool {
        if ($idDetalleCarrito <= 0) return false;

        $del = $this->db->prepare("
            DELETE FROM detalles_carrito
            WHERE id_detalle_carrito = ?
        ");
        return $del->execute([$idDetalleCarrito]);
    }

    /* ============================================================
       MÉTODOS ANTIGUOS
    ============================================================ */
    public function actualizar(int $idUsuario, int $idProducto, int $cantidad): bool {

        $carritoId = $this->asegurarCarritoAbierto($idUsuario);

        if ($cantidad <= 0) {
            $del = $this->db->prepare("
                DELETE FROM detalles_carrito
                WHERE id_carrito = ? AND id_productos = ?
            ");
            return $del->execute([$carritoId, $idProducto]);
        }

        $upd = $this->db->prepare("
            UPDATE detalles_carrito
            SET cantidad = ?
            WHERE id_carrito = ? AND id_productos = ?
        ");
        return $upd->execute([$cantidad, $carritoId, $idProducto]);
    }

    public function eliminar(int $idUsuario, int $idProducto): bool {

        $carritoId = $this->asegurarCarritoAbierto($idUsuario);

        $del = $this->db->prepare("
            DELETE FROM detalles_carrito
            WHERE id_carrito = ? AND id_productos = ?
        ");
        return $del->execute([$carritoId, $idProducto]);
    }

    /* ============================================================
       VACIAR TODO EL CARRITO
    ============================================================ */
    public function vaciar(int $idUsuario): bool {

        $carritoId = $this->asegurarCarritoAbierto($idUsuario);

        $del = $this->db->prepare("
            DELETE FROM detalles_carrito
            WHERE id_carrito = ?
        ");

        return $del->execute([$carritoId]);
    }

    /* ============================================================
       ASEGURAR CARRITO ABIERTO  (CORREGIDO)
    ============================================================ */
    private function asegurarCarritoAbierto(int $idUsuario): int {

        $sel = $this->db->prepare("
            SELECT id_carrito
            FROM carrito
            WHERE id_usuario = ? AND Estado = 'abierto'
            LIMIT 1
        ");
        $sel->execute([$idUsuario]);
        $row = $sel->fetch(PDO::FETCH_ASSOC);

        if ($row) return (int)$row['id_carrito'];

        $ins = $this->db->prepare("
            INSERT INTO carrito (id_usuario, Estado)
            VALUES (?, 'abierto')
        ");
        $ins->execute([$idUsuario]);

        return (int)$this->db->lastInsertId();
    }
}

?>
