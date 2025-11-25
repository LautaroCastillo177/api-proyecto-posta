<?php
require_once __DIR__ . '/../core/Model.php';

class Product extends Model {

    /** -----------------------------------------------------------
     * GET ALL PRODUCTS
     * ------------------------------------------------------------ */
    public function getAll() {
        $stmt = $this->db->query("
            SELECT *
            FROM products
            ORDER BY id DESC
        ");
        $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($productos as &$p) {
            if (!empty($p['etiquetas']) && is_string($p['etiquetas'])) {
                $p['etiquetas'] = json_decode($p['etiquetas'], true);
            }
        }

        return $productos;
    }

    /** -----------------------------------------------------------
     * GET PRODUCT BY ID
     * ------------------------------------------------------------ */
    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);

        $producto = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($producto && !empty($producto['etiquetas']) && is_string($producto['etiquetas'])) {
            $producto['etiquetas'] = json_decode($producto['etiquetas'], true);
        }

        return $producto;
    }

    /** -----------------------------------------------------------
     * GET PRODUCTS WITH OFFERS
     * ------------------------------------------------------------ */
    public function getOfertas() {
        $stmt = $this->db->query("
            SELECT *
            FROM products
            WHERE descuento > 0
              AND disponibilidad = 1
              AND stock > 0
            ORDER BY id DESC
        ");
        $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($productos as &$p) {
            if (!empty($p['etiquetas']) && is_string($p['etiquetas'])) {
                $p['etiquetas'] = json_decode($p['etiquetas'], true);
            }
        }

        return $productos;
    }

    /** -----------------------------------------------------------
     * CREATE PRODUCT
     * ------------------------------------------------------------ */
    public function create($data) {
        $fields = [
            "nombre","descripcion","categoria","marca","modelo",
            "envase","color","material","capacidad","dimensiones","peso",
            "stock","precio","descuento","disponibilidad",
            "imagen","destacado","origen","garantia","etiquetas"
        ];

        foreach ($fields as $f) {
            if (!isset($data[$f])) $data[$f] = null;
        }

        if (is_array($data['etiquetas'])) {
            $data['etiquetas'] = json_encode($data['etiquetas']);
        }

        $sql = "
            INSERT INTO products (
                nombre, descripcion, categoria, marca, modelo,
                envase, color, material, capacidad, dimensiones, peso,
                stock, precio, descuento, disponibilidad,
                imagen, destacado, fechaIngreso, origen, garantia, etiquetas
            )
            VALUES (
                :nombre, :descripcion, :categoria, :marca, :modelo,
                :envase, :color, :material, :capacidad, :dimensiones, :peso,
                :stock, :precio, :descuento, :disponibilidad,
                :imagen, :destacado, NOW(), :origen, :garantia, :etiquetas
            )
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($data);

        return $this->db->lastInsertId();
    }

    /** -----------------------------------------------------------
     * UPDATE PRODUCT
     * ------------------------------------------------------------ */
    public function update($id, $data) {
        $fields = [
            "nombre","descripcion","categoria","marca","modelo",
            "envase","color","material","capacidad","dimensiones","peso",
            "stock","precio","descuento","disponibilidad",
            "imagen","destacado","origen","garantia","etiquetas"
        ];

        $actual = $this->getById($id);

        foreach ($fields as $f) {
            if (!array_key_exists($f, $data)) {
                $data[$f] = $actual[$f] ?? null;
            }
        }

        if (is_array($data['etiquetas'])) {
            $data['etiquetas'] = json_encode($data['etiquetas']);
        }

        $data['id'] = $id;

        $sql = "
            UPDATE products SET
                nombre = :nombre,
                descripcion = :descripcion,
                categoria = :categoria,
                marca = :marca,
                modelo = :modelo,
                envase = :envase,
                color = :color,
                material = :material,
                capacidad = :capacidad,
                dimensiones = :dimensiones,
                peso = :peso,
                stock = :stock,
                precio = :precio,
                descuento = :descuento,
                disponibilidad = :disponibilidad,
                imagen = :imagen,
                destacado = :destacado,
                origen = :origen,
                garantia = :garantia,
                etiquetas = :etiquetas,
                fechaActualizacion = NOW()
            WHERE id = :id
        ";

        $stmt = $this->db->prepare($sql);

        if (!$stmt->execute($data)) {
            error_log("❌ Error SQL al actualizar producto ID $id");
            error_log(print_r($stmt->errorInfo(), true));
            return false;
        }

        return true;
    }

    /** -----------------------------------------------------------
     * DELETE PRODUCT
     * ------------------------------------------------------------ */
    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM products WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
