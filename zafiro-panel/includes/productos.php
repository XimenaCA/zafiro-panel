<?php
/**
 * Crear productos con sus tamaños (un tamaño = producto simple; varios = producto variable).
 * Los tamaños se guardan igual que en los productos que ya tiene la tienda:
 * atributo "tamaño" con valores "100ml", "200ml"...
 */
if (!defined('ABSPATH')) {
    exit;
}

const ZP_ATRIBUTO = 'tamaño';

/**
 * $datos: nombre, descripcion, categorias[], estado, imagen_id
 * $tamanos: [['ml' => 100, 'precio' => 350000, 'stock' => '3'], ...]
 */
function zp_crear_producto($datos, $tamanos)
{
    $simple = count($tamanos) === 1;
    $p = $simple ? new WC_Product_Simple() : new WC_Product_Variable();
    $p->set_name($datos['nombre']);
    $p->set_description($datos['descripcion']);
    $p->set_status($datos['estado'] === 'draft' ? 'draft' : 'publish');
    $p->set_category_ids(array_map('intval', $datos['categorias']));
    if (!empty($datos['imagen_id'])) {
        $p->set_image_id((int) $datos['imagen_id']);
    }

    if ($simple) {
        $t = $tamanos[0];
        $p->set_regular_price((string) $t['precio']);
        zp_poner_stock($p, $t['stock']);
        return $p->save();
    }

    $opciones = array_map(function ($t) {
        return $t['ml'] . 'ml';
    }, $tamanos);
    $attr = new WC_Product_Attribute();
    $attr->set_name(ZP_ATRIBUTO);
    $attr->set_options($opciones);
    $attr->set_visible(true);
    $attr->set_variation(true);
    $p->set_attributes([$attr]);
    $id = $p->save();

    foreach ($tamanos as $i => $t) {
        $v = new WC_Product_Variation();
        $v->set_parent_id($id);
        $v->set_attributes([sanitize_title(ZP_ATRIBUTO) => $opciones[$i]]);
        $v->set_regular_price((string) $t['precio']);
        zp_poner_stock($v, $t['stock']);
        $v->save();
    }
    WC_Product_Variable::sync($id);
    return $id;
}

function zp_poner_stock($p, $stock)
{
    if ($stock === '' || $stock === null) {
        return;
    }
    $p->set_manage_stock(true);
    $p->set_stock_quantity((int) $stock);
}
