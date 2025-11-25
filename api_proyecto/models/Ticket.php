<?php
require_once __DIR__ . '/../config/database.php';

class Ticket {

    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->connect();
    }

    /** 
     * CREA UN TICKET Y DEVUELVE EL ID
     * Inserta un nuevo registro en la tabla "tickets"
     * asignando la compra, el número del ticket y la ruta física del PDF.
     */
    public function crear($idCompra, $numeroTicket, $pdfPath) {
        $sql = "INSERT INTO tickets (id_compra, numero_ticket, pdf_path)
                VALUES (?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$idCompra, $numeroTicket, $pdfPath]);
        return $this->conn->lastInsertId();
    }

    /** 
     * OBTENER POR COMPRA
     * Busca un ticket correspondiente al ID de una compra.
     */
    public function obtenerPorCompra($idCompra) {
        $sql = "SELECT * FROM tickets WHERE id_compra = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$idCompra]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /** 
     * ALIAS 
     * Función alternativa por conveniencia semántica.
     */
    public function buscarPorCompra($idCompra) {
        return $this->obtenerPorCompra($idCompra);
    }

    /** 
     * OBTENER POR NÚMERO
     * Busca un ticket por su número "TCK-AAAA-NNNNNN".
     */
    public function obtenerPorNumero($numeroTicket) {
        $sql = "SELECT * FROM tickets WHERE numero_ticket = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$numeroTicket]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
