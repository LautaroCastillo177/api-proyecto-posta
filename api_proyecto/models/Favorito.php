<?php
require_once __DIR__ . '/../config/database.php';

class Favorito {
    private $db;

    public function __construct() {
        $this->db = (new Database())->connect();
    }

    public function agregar(int $idUsuario, int $idProducto): bool {
        $sql = "INSERT IGNORE INTO favoritos (id_usuario, id_producto) VALUES (?, ?)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$idUsuario, $idProducto]);
    }

    public function eliminar(int $idUsuario, int $idProducto): bool {
        $sql = "DELETE FROM favoritos WHERE id_usuario = ? AND id_producto = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$idUsuario, $idProducto]);
    }

    public function obtenerTodos(int $idUsuario): array {
    $sql = "SELECT p.* FROM products p
            JOIN favoritos f ON f.id_producto = p.id
            WHERE f.id_usuario = ?";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$idUsuario]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

    public function esFavorito(int $idUsuario, int $idProducto): bool {
        $sql = "SELECT 1 FROM favoritos WHERE id_usuario = ? AND id_producto = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idUsuario, $idProducto]);
        return (bool)$stmt->fetchColumn();
    }
}
