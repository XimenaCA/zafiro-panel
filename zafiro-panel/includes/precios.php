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

/* ---------- memoria: "este renglón de la lista es este producto de la página" ---------- */
function zp_vinculos()
{
    return get_option('zp_vinculos', []) ?: [];
}

/** $pares: [clave_ficha => id del producto/tamaño, o 0 = "no está en la página"] */
function zp_guardar_vinculos($pares)
{
    if (!$pares) {
        return;
    }
    update_option('zp_vinculos', $pares + zp_vinculos(), false);
}

/**
 * Qué tan parecido es un renglón de la lista a un producto de la página (0-100), o null si no puede ser
 * (otro tamaño, tester contra normal, otra marca, otra concentración, otro número en el nombre).
 */
function zp_puntaje($a, $b)
{
    if ($a['ml'] !== $b['ml'] || $a['tester'] !== $b['tester']) {
        return null;
    }
    if ($a['marca'] && $b['marca'] && $a['marca'] !== $b['marca']) {
        return null;
    }
    if ($a['conc'] && $b['conc'] && $a['conc'] !== $b['conc']) {
        return null;
    }
    if ($a['genero'] && $b['genero'] && $a['genero'] !== $b['genero']) {
        return null;
    }
    if ($a['numeros'] !== $b['numeros'] || $a['nucleo'] === '' || $b['nucleo'] === '') {
        return null;
    }
    $p = zp_parecido($a['nucleo'], $b['nucleo']);
    if ($a['variantes'] !== $b['variantes']) {
        $p -= 25; // "intense", "elixir", "noir"... cambian el perfume
    }
    // si las palabras de uno están todas en el otro ("bleu" / "bleu chanel"), es muy probable
    $wa = explode(' ', $a['nucleo']);
    $wb = explode(' ', $b['nucleo']);
    if (!array_diff($wa, $wb) || !array_diff($wb, $wa)) {
        $p = max($p, 90);
    }
    return $p;
}

/**
 * Busca para cada renglón de la lista el producto/tamaño de la página que corresponde y dice qué tan seguro está:
 *  - "seguro":  ya se confirmó antes, o el nombre es casi igual y no hay otro parecido
 *  - "revisar": hay candidatos pero no está seguro (se escoge a mano y queda recordado)
 *  - "nada":    no encontró nada parecido en la página
 */
function zp_cruzar($items)
{
    $cat = zp_catalogo();
    $por_id = [];
    $por_ml = [];
    foreach ($cat as $c) {
        $por_id[$c['id']] = $c;
        if ($c['ml']) {
            $c['ficha'] = zp_normalizar($c['nombre'] . ' ' . $c['ml'] . 'ml');
            $por_ml[$c['ml']][] = $c;
        }
    }
    $memoria = zp_vinculos();
    $out = [];
    foreach ($items as $it) {
        $a = zp_normalizar($it['texto']);
        $clave = zp_clave_ficha($a);
        $fila = ['texto' => $it['texto'], 'costo' => $it['precio'], 'nuevo' => zp_precio_venta($it['precio']),
                 'clave' => $clave, 'nivel' => 'nada', 'opciones' => [], 'tienda' => null, 'actual' => null, 'recordado' => false];

        // 1) ya se confirmó antes
        if (array_key_exists($clave, $memoria)) {
            $id = (int) $memoria[$clave];
            if ($id === 0) {
                $fila['recordado'] = true; // se dijo que no está en la página
                $out[] = $fila;
                continue;
            }
            if (isset($por_id[$id])) {
                $fila['nivel'] = 'seguro';
                $fila['recordado'] = true;
                $fila['tienda'] = $por_id[$id];
                $fila['actual'] = $por_id[$id]['precio'];
                $fila['opciones'] = [$por_id[$id] + ['puntaje' => 100]];
                $out[] = $fila;
                continue;
            }
        }

        // 2) candidatos por parecido
        $cands = [];
        foreach ($a['ml'] ? ($por_ml[$a['ml']] ?? []) : [] as $c) {
            $p = zp_puntaje($a, $c['ficha']);
            if ($p !== null && $p >= 70) {
                unset($c['ficha']);
                $cands[] = $c + ['puntaje' => (int) round($p)];
            }
        }
        usort($cands, function ($x, $y) {
            return $y['puntaje'] - $x['puntaje'];
        });
        $cands = array_slice($cands, 0, 4);
        if ($cands) {
            $mejor = $cands[0];
            $segundo = $cands[1]['puntaje'] ?? 0;
            $marca_ok = !$a['marca'] || !zp_normalizar($mejor['nombre'])['marca'] || zp_normalizar($mejor['nombre'])['marca'] === $a['marca'];
            $fila['nivel'] = ($mejor['puntaje'] >= 92 && $mejor['puntaje'] - $segundo >= 6 && $marca_ok) ? 'seguro' : 'revisar';
            $fila['opciones'] = $cands;
            $fila['tienda'] = $mejor;
            $fila['actual'] = $mejor['precio'];
        }
        $out[] = $fila;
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
