<?php

require_once __DIR__ . '/../models/Compra.php';
require_once __DIR__ . '/../models/Carrito.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Ticket.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../libs/fpdf/fpdf.php';

class CompraController {

    public function finalizarCompra(?string $token)
    {
        if (!$token) {
            return Response::json(["error" => "Token no enviado"], 401);
        }

        $userModel = new User();
        $usuario = $userModel->findByToken($token);

        if (!$usuario) {
            return Response::json(["error" => "Token inválido"], 401);
        }

        $carritoModel = new Carrito();
        $carrito = $carritoModel->obtener($usuario['id']);

        if (!$carrito || empty($carrito)) {
            return Response::json(["error" => "El carrito está vacío"], 400);
        }

        $total = 0;
        foreach ($carrito as $item) {
            $precio = isset($item['precio']) ? (float)$item['precio'] : (float)$item['precio_unitario'];
            $cantidad = (int)$item['cantidad'];
            $total += $precio * $cantidad;
        }

        $compraModel = new Compra();
        $idCompra = $compraModel->crear($usuario['id'], $total);

        foreach ($carrito as $item) {
            $precio = isset($item['precio']) ? (float)$item['precio'] : (float)$item['precio_unitario'];
            $cantidad   = (int)$item['cantidad'];
            $idProducto = (int)$item['id_producto'];
            $compraModel->agregarProducto($idCompra, $idProducto, $cantidad, $precio);
        }

        $nroTicket = "TCK-" . date("Y") . "-" . str_pad($idCompra, 6, "0", STR_PAD_LEFT);
        $rutaCarpeta = __DIR__ . "/../public/tickets";

        if (!file_exists($rutaCarpeta)) {
            mkdir($rutaCarpeta, 0777, true);
        }

        $rutaPDF = $rutaCarpeta . "/ticket_" . $nroTicket . ".pdf";
        $pdfUrl = "/api_proyecto/public/tickets/ticket_" . $nroTicket . ".pdf";

        $this->generarPDFTicket($rutaPDF, $nroTicket, $carrito, $total);

        $ticketModel = new Ticket();
        $ticketModel->crear($idCompra, $nroTicket, $rutaPDF);

        $carritoModel->vaciar($usuario['id']);

        return Response::json([
            "mensaje"       => "Compra finalizada correctamente",
            "id_compra"     => $idCompra,
            "numero_ticket" => $nroTicket,
            "pdf_url"       => $pdfUrl
        ]);
    }

    private function generarPDFTicket(string $rutaPDF, string $nroTicket, array $items, float $total)
    {
        $pdf = new FPDF();
        $pdf->AddPage();

        $pdf->SetFont('Arial', 'B', 16);
        $pdf->Cell(0, 10, "TICKET DE COMPRA", 0, 1, 'C');

        $pdf->SetFont('Arial', '', 12);
        $pdf->Cell(0, 10, "Numero de Ticket: $nroTicket", 0, 1);
        $pdf->Ln(5);

        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(80, 8, "Producto", 1);
        $pdf->Cell(30, 8, "Precio", 1);
        $pdf->Cell(30, 8, "Cantidad", 1);
        $pdf->Cell(40, 8, "Subtotal", 1);
        $pdf->Ln();

        $pdf->SetFont('Arial', '', 12);
        foreach ($items as $item) {
            $precio = isset($item['precio']) ? (float)$item['precio'] : (float)$item['precio_unitario'];
            $cantidad = (int)$item['cantidad'];
            $subtotal = $precio * $cantidad;

            $pdf->Cell(80, 8, $item['nombre'], 1);
            $pdf->Cell(30, 8, "$" . number_format($precio, 2), 1);
            $pdf->Cell(30, 8, $cantidad, 1);
            $pdf->Cell(40, 8, "$" . number_format($subtotal, 2), 1);
            $pdf->Ln();
        }

        $pdf->Ln(5);
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(0, 10, "TOTAL: $" . number_format($total, 2), 0, 1, 'R');

        $pdf->Output('F', $rutaPDF);
    }

    /** ==========================================
     *  LISTAR COMPRAS DEL USUARIO
     *  ========================================== */
    public function listarCompras(string $token): void {
        $userModel = new User();
        $usuario = $userModel->findByToken($token);

        if (!$usuario) {
            Response::json(["error" => "Token inválido"], 401);
            return;
        }

        $compraModel = new Compra();
        $compras = $compraModel->obtenerPorUsuario($usuario['id']);

        Response::json($compras);
    }
}
