<?php
require_once __DIR__ . '/../models/Carrito.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../utils/Response.php';

class CarritoController {

    private $carrito;
    private $user;
    private $product;

    public function __construct() {
        $this->carrito = new Carrito();
        $this->user = new User();
        $this->product = new Product();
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

        $items = $this->carrito->obtener((int)$u['id']);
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

        $idProducto = (int)($data['id_producto'] ?? 0);
        $cantidad = (int)($data['cantidad'] ?? 1);
        $precio = (float)($data['precio_unitario'] ?? 0);

        // Validar existencia del producto
        $producto = $this->product->getById($idProducto);
        if (!$producto) {
            Response::json(['error' => 'Producto no existe'], 400);
            return;
        }

        // Validar stock disponible
        if ($cantidad > $producto['stock']) {
            Response::json(['error' => 'Stock insuficiente'], 400);
            return;
        }

        $ok = $this->carrito->agregar((int)$u['id'], $idProducto, $cantidad, $precio);
        $items = $this->carrito->obtener((int)$u['id']);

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
        $ok = $this->carrito->actualizarDetalle($idDetalleCarrito, $cantidad);
        $items = $this->carrito->obtener((int)$u['id']);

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

        $ok = $this->carrito->eliminarDetalle($idDetalleCarrito);
        $items = $this->carrito->obtener((int)$u['id']);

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

        $ok = $this->carrito->vaciar((int)$u['id']);
        Response::json([
            'success' => (bool)$ok,
            'carrito' => []
        ], $ok ? 200 : 400);
    }
}
