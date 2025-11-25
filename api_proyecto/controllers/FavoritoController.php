<?php
require_once __DIR__ . '/../models/Favorito.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../utils/Response.php';

class FavoritoController {
    private $favorito;
    private $user;

    public function __construct() {
        $this->favorito = new Favorito();
        $this->user = new User();
    }

    private function validarToken(?string $token): ?array {
        if (!$token || !is_string($token)) {
            Response::json(["error" => "Token no proporcionado"], 400);
            return null;
        }

        $usuario = $this->user->findByToken($token);
        if (!$usuario) {
            Response::json(["error" => "Token inválido"], 401);
            return null;
        }

        return $usuario;
    }

    public function agregar(?string $token, array $body): void {
        $usuario = $this->validarToken($token);
        if (!$usuario) return;

        $idProducto = isset($body['id_producto']) ? (int)$body['id_producto'] : 0;
        if ($idProducto <= 0) {
            Response::json(["error" => "Producto inválido"], 400);
            return;
        }

        $ok = $this->favorito->agregar($usuario['id'], $idProducto);
        Response::json(["agregado" => $ok]);
    }

    public function eliminar(?string $token, int $idProducto): void {
        $usuario = $this->validarToken($token);
        if (!$usuario) return;

        $ok = $this->favorito->eliminar($usuario['id'], $idProducto);
        Response::json(["eliminado" => $ok]);
    }

    public function obtener(?string $token): void {
        $usuario = $this->validarToken($token);
        if (!$usuario) return;

        $lista = $this->favorito->obtenerTodos($usuario['id']);
        Response::json($lista);
    }

    public function verificar(?string $token, int $idProducto): void {
        $usuario = $this->validarToken($token);
        if (!$usuario) return;

        $esFavorito = $this->favorito->esFavorito($usuario['id'], $idProducto);
        Response::json(["es_favorito" => $esFavorito]);
    }
}
