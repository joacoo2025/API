<?php
require_once __DIR__ . '/../config/Model.php';

class Product extends Model {
    protected $table = 'productos';

    public function getAll() {
        $stmt = $this->db->query("
            SELECT id_productos AS id, codigo, nombre, descripcion, precio, imagen,
                   categoria, marca, peso, stock, descuento, creado
            FROM {$this->table}
            ORDER BY creado DESC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->db->prepare("
            SELECT id_productos AS id, codigo, nombre, descripcion, precio, imagen,
                   categoria, marca, peso, stock, descuento, creado
            FROM {$this->table}
            WHERE id_productos = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create(array $data) {
        $stmt = $this->db->prepare("
            INSERT INTO {$this->table}
            (codigo, nombre, descripcion, precio, imagen, categoria, marca, peso, stock, descuento)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $data['codigo'] ?? null,
            $data['nombre'],
            $data['descripcion'] ?? null,
            $data['precio'],
            $data['imagen'] ?? null,
            $data['categoria'] ?? null,
            $data['marca'] ?? null,
            $data['peso'] ?? null,
            $data['stock'] ?? 0,
            $data['descuento'] ?? 0
        ]);
    }

    public function update($id, array $data) {
        $stmt = $this->db->prepare("
            UPDATE {$this->table}
            SET codigo = ?, nombre = ?, descripcion = ?, precio = ?, imagen = ?, categoria = ?,
                marca = ?, peso = ?, stock = ?, descuento = ?
            WHERE id_productos = ?
        ");
        return $stmt->execute([
            $data['codigo'] ?? null,
            $data['nombre'],
            $data['descripcion'] ?? null,
            $data['precio'],
            $data['imagen'] ?? null,
            $data['categoria'] ?? null,
            $data['marca'] ?? null,
            $data['peso'] ?? null,
            $data['stock'] ?? 0,
            $data['descuento'] ?? 0,
            $id
        ]);
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id_productos = ?");
        return $stmt->execute([$id]);
    }
}
