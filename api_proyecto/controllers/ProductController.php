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

        if (!empty($headers['Authorization']) &&
            preg_match('/Bearer\s(\S+)/', $headers['Authorization'], $m)) {
            $token = $m[1];
        }

        if (!$token && !empty($_SERVER['HTTP_AUTHORIZATION']) &&
            preg_match('/Bearer\s(\S+)/', $_SERVER['HTTP_AUTHORIZATION'], $m)) {
            $token = $m[1];
        }

        if (!$token) return false;

        return $this->userModel->findByToken($token);
    }

    private function requireAdmin() {
        $user = $this->getAuthUser();

        if (!$user) {
            Response::json(['mensaje' => 'Token inválido o usuario no encontrado'], 403);
            exit;
        }

        if ($user['rol'] !== 'admin') {
            Response::json(['mensaje' => 'Acceso denegado: se requiere rol admin'], 403);
            exit;
        }

        return $user;
    }

    public function getAll() {
        $products = $this->productModel->getAll();
        Response::json($products);
    }

    // ✅ Nuevo método para /ofertas
    public function getOfertas(): void {
        $productos = $this->productModel->getOfertas();
        Response::json($productos);
    }

    public function getById($id) {
        $product = $this->productModel->getById($id);
        if (!$product) {
            Response::json(['mensaje' => 'No encontrado'], 404);
            return;
        }
        Response::json($product);
    }

    public function create() {
        $this->requireAdmin();

        $input = $_POST;
        if (empty($input)) {
            $json = json_decode(file_get_contents("php://input"), true);
            if (is_array($json)) $input = $json;
        }

        $camposObligatorios = ['nombre', 'precio', 'stock', 'descripcion'];
        foreach ($camposObligatorios as $campo) {
            if (empty($input[$campo])) {
                Response::json(["error" => "Falta el campo obligatorio: $campo"], 400);
                return;
            }
        }

        if (!is_numeric($input['precio']) || $input['precio'] < 0) {
            Response::json(["error" => "Precio inválido"], 400);
            return;
        }

        if (!is_numeric($input['stock']) || $input['stock'] < 0) {
            Response::json(["error" => "Stock inválido"], 400);
            return;
        }

        $nombreArchivo = null;
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
            $permitidos = ['jpg','jpeg','png'];
            if (!in_array($ext, $permitidos)) {
                Response::json(["error" => "Tipo de imagen no permitido"], 415);
                return;
            }

            if ($_FILES['imagen']['size'] > 2 * 1024 * 1024) {
                Response::json(["error" => "Imagen demasiado grande"], 413);
                return;
            }

            $nombreArchivo = uniqid() . '.' . $ext;
            $rutaDestino = __DIR__ . '/../public/uploads/' . $nombreArchivo;

            if (!move_uploaded_file($_FILES['imagen']['tmp_name'], $rutaDestino)) {
                Response::json(["error" => "Error al guardar imagen"], 500);
                return;
            }
        }

        $body = [
            'nombre' => $input['nombre'],
            'descripcion' => $input['descripcion'],
            'precio' => $input['precio'],
            'stock' => $input['stock'],
            'categoria' => $input['categoria'] ?? '',
            'imagen' => $nombreArchivo,
            'marca' => $input['marca'] ?? '',
            'modelo' => $input['modelo'] ?? '',
            'envase' => $input['envase'] ?? '',
            'color' => $input['color'] ?? '',
            'material' => $input['material'] ?? '',
            'capacidad' => $input['capacidad'] ?? '',
            'dimensiones' => $input['dimensiones'] ?? '',
            'peso' => $input['peso'] ?? '',
            'descuento' => $input['descuento'] ?? 0,
            'disponibilidad' => $input['disponibilidad'] ?? true,
            'destacado' => $input['destacado'] ?? false,
            'origen' => $input['origen'] ?? '',
            'garantia' => $input['garantia'] ?? '',
            'etiquetas' => $input['etiquetas'] ?? ''
        ];

        $id = $this->productModel->create($body);
        Response::json(["mensaje" => "Producto creado", "id" => $id], 201);
    }

    public function update($id) {
        $this->requireAdmin();

        $productoActual = $this->productModel->getById($id);
        if (!$productoActual) {
            Response::json(['error' => 'Producto no encontrado'], 404);
            return;
        }

        $input = $_POST;
        if (empty($input)) {
            $json = json_decode(file_get_contents("php://input"), true);
            if (is_array($json)) $input = $json;
        }

        error_log("🛠️ UPDATE → Producto ID $id");
        error_log("📦 Datos recibidos para actualizar:");
        error_log(print_r($input, true));

        $nombreArchivo = $productoActual['imagen'];
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
            $permitidos = ['jpg','jpeg','png'];
            if (!in_array($ext, $permitidos)) {
                Response::json(["error" => "Tipo de imagen no permitido"], 415);
                return;
            }

            $nombreArchivo = uniqid() . '.' . $ext;
            $rutaDestino = __DIR__ . '/../public/uploads/' . $nombreArchivo;

            if (!move_uploaded_file($_FILES['imagen']['tmp_name'], $rutaDestino)) {
                Response::json(["error" => "Error al guardar imagen"], 500);
                return;
            }
        }

        $etiquetas = $input['etiquetas'] ?? $productoActual['etiquetas'];
        if (is_string($etiquetas)) {
            $decoded = json_decode($etiquetas, true);
            if (is_array($decoded)) $etiquetas = $decoded;
        }

        $body = [
            'nombre' => $input['nombre'] ?? $productoActual['nombre'],
            'descripcion' => $input['descripcion'] ?? $productoActual['descripcion'],
            'precio' => $input['precio'] ?? $productoActual['precio'],
            'stock' => $input['stock'] ?? $productoActual['stock'],
            'categoria' => $input['categoria'] ?? $productoActual['categoria'],
            'imagen' => $nombreArchivo,
            'marca' => $input['marca'] ?? $productoActual['marca'],
            'modelo' => $input['modelo'] ?? $productoActual['modelo'],
            'envase' => $input['envase'] ?? $productoActual['envase'],
            'color' => $input['color'] ?? $productoActual['color'],
            'material' => $input['material'] ?? $productoActual['material'],
            'capacidad' => $input['capacidad'] ?? $productoActual['capacidad'],
            'dimensiones' => $input['dimensiones'] ?? $productoActual['dimensiones'],
            'peso' => $input['peso'] ?? $productoActual['peso'],
            'descuento' => $input['descuento'] ?? $productoActual['descuento'],
            'disponibilidad' => $input['disponibilidad'] ?? $productoActual['disponibilidad'],
            'destacado' => $input['destacado'] ?? $productoActual['destacado'],
            'origen' => $input['origen'] ?? $productoActual['origen'],
            'garantia' => $input['garantia'] ?? $productoActual['garantia'],
            'etiquetas' => $etiquetas        ];

        $resultado = $this->productModel->update($id, $body);

        if ($resultado === false) {
            Response::json(["error" => "Error al actualizar producto"], 500);
        } elseif ($resultado === 'sin_cambios') {
            Response::json(["mensaje" => "Producto sin cambios"], 200);
        } else {
            Response::json(["mensaje" => "Producto actualizado"], 200);
        }
    }

    public function delete($id) {
        $this->requireAdmin();

        error_log("🗑️ DELETE → Producto ID $id");

        $ok = $this->productModel->delete($id);

        if ($ok) {
            Response::json(["mensaje" => "Producto eliminado"], 200);
        } else {
            Response::json(["error" => "Error al eliminar producto"], 500);
        }
    }
}

