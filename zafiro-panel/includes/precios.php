<?php
/**
 * Regla de precios de Zafiro y cruce de una lista con los productos de la tienda.
 */
if (!defined('ABSPATH')) {
    exit;
}

/** costo hasta (incluido) => lo que se suma */
function zp_rangos()
{
    return [[500000, 30000], [1000000, 50000], [null, 100000]];
}

function zp_precio_venta($costo)
{
    foreach (zp_rangos() as [$tope, $suma]) {
        if ($tope === null || $costo <= $tope) {
            return (int) $costo + $suma;
        }
    }
}

/**
 * Todos los productos y tamaños de la tienda, leídos directo de la base de datos (rápido).
 * [['id','padre','nombre','tamano','ml','precio','stock'], ...]
 */
function zp_catalogo()
{
    global $wpdb;
    $filas = $wpdb->get_results("
        SELECT p.ID id, p.post_parent padre, p.post_type tipo, p.post_title titulo, p.post_excerpt extracto,
               pr.meta_value precio, st.meta_value stock, pa.post_title titulo_padre
        FROM {$wpdb->posts} p
        LEFT JOIN {$wpdb->postmeta} pr ON pr.post_id = p.ID AND pr.meta_key = '_regular_price'
        LEFT JOIN {$wpdb->postmeta} st ON st.post_id = p.ID AND st.meta_key = '_stock_status'
        LEFT JOIN {$wpdb->posts} pa ON pa.ID = p.post_parent
        WHERE p.post_type IN ('product','product_variation')
          AND p.post_status IN ('publish','private','draft','pending')
    ", ARRAY_A);
    $con_hijos = [];
    foreach ($filas as $f) {
        if ($f['tipo'] === 'product_variation') {
            $con_hijos[$f['padre']] = true;
        }
    }
    $out = [];
    foreach ($filas as $f) {
        if ($f['tipo'] === 'product' && isset($con_hijos[$f['id']])) {
            continue; // el producto variable en sí no tiene precio; sus tamaños sí
        }
        if ($f['tipo'] === 'product_variation') {
            $tamano = trim(preg_replace('/^[^:]+:\s*/', '', (string) $f['extracto']));
            $nombre = $f['titulo_padre'] ?: $f['titulo'];
            $ml = zp_mililitros($tamano . (stripos($tamano, 'ml') === false ? ' ml' : '')) ?: zp_mililitros($f['titulo']);
        } else {
            $tamano = '';
            $nombre = $f['titulo'];
            $ml = zp_mililitros($nombre);
        }
        $out[] = [
            'id' => (int) $f['id'],
            'padre' => $f['tipo'] === 'product_variation' ? (int) $f['padre'] : (int) $f['id'],
            'nombre' => $nombre,
            'tamano' => $tamano,
            'ml' => $ml,
            'precio' => $f['precio'] === null || $f['precio'] === '' ? null : (int) $f['precio'],
            'stock' => $f['stock'],
        ];
    }
    return $out;
}

/** Busca para cada renglón de la lista el producto/tamaño de la tienda que corresponde. */
function zp_cruzar($items)
{
    $cat = zp_catalogo();
    $por_ml = [];
    foreach ($cat as $c) {
        if (!$c['ml']) {
            continue;
        }
        $c['ficha'] = zp_normalizar($c['nombre'] . ' ' . $c['ml'] . 'ml');
        $por_ml[$c['ml']][] = $c;
    }
    $out = [];
    foreach ($items as $it) {
        $a = zp_normalizar($it['texto']);
        $hallado = null;
        foreach ($por_ml[$a['ml']] ?? [] as $c) {
            if (zp_mismo($a, $c['ficha'])) {
                unset($c['ficha']);
                $hallado = $c;
                break;
            }
        }
        $out[] = [
            'texto' => $it['texto'],
            'costo' => $it['precio'],
            'nuevo' => zp_precio_venta($it['precio']),
            'tienda' => $hallado,
            'actual' => $hallado ? $hallado['precio'] : null,
        ];
    }
    return $out;
}

/** $cambios: [['id' => producto o variación, 'precio' => n], ...] */
function zp_aplicar_precios($cambios)
{
    $hechos = 0;
    foreach ($cambios as $c) {
        $p = wc_get_product((int) $c['id']);
        if (!$p) {
            continue;
        }
        $p->set_regular_price((string) (int) $c['precio']);
        $p->save();
        $hechos++;
    }
    return $hechos;
}
