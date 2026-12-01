<?php
/**
 * Agotados en espera: todos los perfumes agotados de la página, desde cuándo, una nota
 * ("Víctor dice que llega en enero") y qué proveedor lo volvió a tener (se revisa al comparar listas).
 * Quedan aquí hasta que se marquen disponibles, aunque pasen meses.
 */
if (!defined('ABSPATH')) {
    exit;
}

function zp_agotados_info()
{
    return get_option('zp_agotados', []) ?: [];
}

function zp_guardar_agotados_info($info)
{
    update_option('zp_agotados', $info, false);
}

/** Los licores no van en Agotados (no hay lista de proveedores para ellos). */
function zp_es_licor($c)
{
    static $cats = [];
    $re = '/\b(licor|licores|whisky|whiskey|vodka|ron|tequila|ginebra|gin|champagne|champana|vino|cerveza|baileys|jagermeister|cognac|aguardiente|amaretto|mezcal|brandy|espumoso|sake|buchanan|smirnoff|hennessy)\b/i';
    if (preg_match($re, remove_accents($c['nombre']))) {
        return true;
    }
    $padre = (int) $c['padre'];
    if (!isset($cats[$padre])) {
        $nombres = wp_get_post_terms($padre, 'product_cat', ['fields' => 'names']);
        $cats[$padre] = is_wp_error($nombres) ? '' : implode(' ', $nombres);
    }
    return (bool) preg_match($re, remove_accents($cats[$padre]));
}

/** Agotados de la página con su información guardada. */
function zp_agotados_lista()
{
    $info = zp_agotados_info();
    $cambio = false;
    $hoy = current_time('mysql');
    $lista = [];
    $vigentes = [];
    foreach (zp_catalogo() as $c) {
        if (($c['stock'] ?? '') !== 'outofstock' || zp_es_licor($c)) {
            continue;
        }
        $vigentes[$c['id']] = true;
        if (!isset($info[$c['id']])) {
            $info[$c['id']] = ['desde' => $hoy, 'nota' => '', 'ofertas' => [], 'visto' => null];
            $cambio = true;
        }
        $lista[$c['id']] = $c + $info[$c['id']];
    }
    // lo que ya no está agotado sale de la lista
    foreach (array_keys($info) as $id) {
        if (!isset($vigentes[$id])) {
            unset($info[$id]);
            $cambio = true;
        }
    }
    if ($cambio) {
        zp_guardar_agotados_info($info);
    }
    uasort($lista, function ($a, $b) {
        $oa = !empty($a['ofertas']);
        $ob = !empty($b['ofertas']);
        return $oa !== $ob ? ($ob <=> $oa) : strcmp($a['desde'], $b['desde']);
    });
    return $lista;
}

function zp_agotado_marcar($id, $agotado)
{
    $info = zp_agotados_info();
    if ($agotado) {
        $info[$id] = ['desde' => current_time('mysql'), 'nota' => $info[$id]['nota'] ?? '', 'ofertas' => [], 'visto' => null];
    } else {
        unset($info[$id]);
    }
    zp_guardar_agotados_info($info);
}

/** Al comparar proveedores: ¿alguno trae otra vez un perfume agotado? Devuelve cuántos. */
function zp_agotados_revisar($grupos)
{
    $lista = zp_agotados_lista();
    if (!$lista) {
        return 0;
    }
    $info = zp_agotados_info();
    $por_ml = [];
    foreach ($grupos as $g) {
        if ($g['ml']) {
            $por_ml[$g['ml']][] = $g;
        }
    }
    $hallados = 0;
    foreach ($lista as $id => $a) {
        if (!$a['ml']) {
            continue;
        }
        $f = zp_normalizar($a['nombre'] . ' ' . $a['ml'] . 'ml');
        $ofertas = [];
        foreach ($por_ml[$a['ml']] ?? [] as $g) {
            $p = zp_puntaje($f, $g['ficha']);
            if ($p !== null && $p >= 88) {
                foreach ($g['precios'] as $prov => $precio) {
                    if (!isset($ofertas[$prov]) || $precio < $ofertas[$prov]) {
                        $ofertas[$prov] = $precio;
                    }
                }
            }
        }
        if ($ofertas) {
            $info[$id]['ofertas'] = $ofertas;
            $info[$id]['visto'] = current_time('mysql');
            $hallados++;
        }
    }
    zp_guardar_agotados_info($info);
    return $hallados;
}

function zp_agotados_con_oferta()
{
    return count(array_filter(zp_agotados_info(), function ($a) {
        return !empty($a['ofertas']);
    }));
}

/* ---------- botones ---------- */
add_action('admin_post_zp_agotado_nota', function () {
    zp_verificar('agotado_nota');
    $id = (int) ($_POST['id'] ?? 0);
    $info = zp_agotados_info();
    if (isset($info[$id])) {
        $info[$id]['nota'] = sanitize_text_field(wp_unslash($_POST['nota'] ?? ''));
        zp_guardar_agotados_info($info);
        zp_aviso('Nota guardada.');
    }
    zp_volver('agotados');
});

add_action('admin_post_zp_agotado_agregar', function () {
    zp_verificar('agotado_agregar');
    $txt = sanitize_text_field(wp_unslash($_POST['producto'] ?? ''));
    $p = preg_match('/#(\d+)\s*$/', $txt, $m) ? wc_get_product((int) $m[1]) : null;
    if (!$p || $p->is_type('variable')) {
        zp_aviso('Escojan el perfume y el tamaño de la lista que aparece al escribir.', 'error');
        zp_volver('agotados');
    }
    if ($p->managing_stock()) {
        $p->set_stock_quantity(0);
    }
    $p->set_stock_status('outofstock');
    $p->save();
    zp_agotado_marcar($p->get_id(), true);
    $nota = sanitize_text_field(wp_unslash($_POST['nota'] ?? ''));
    if ($nota !== '') {
        $info = zp_agotados_info();
        $info[$p->get_id()]['nota'] = $nota;
        zp_guardar_agotados_info($info);
    }
    zp_aviso($p->get_name() . ' quedó agotado en la página y en la lista de agotados.');
    zp_volver('agotados');
});

/* Llegó (publica disponible con el precio) o Guardar (solo nota y precio) */
add_action('admin_post_zp_agotado_editar', function () {
    zp_verificar('agotado_editar');
    $p = wc_get_product((int) ($_POST['id'] ?? 0));
    if (!$p) {
        zp_volver('agotados');
    }
    $info = zp_agotados_info();
    if (isset($info[$p->get_id()])) {
        $info[$p->get_id()]['nota'] = sanitize_text_field(wp_unslash($_POST['nota'] ?? ''));
        zp_guardar_agotados_info($info);
    }
    $precio = zp_numero_form(((array) ($_POST['precio'] ?? []))[0] ?? '');
    if (!$precio && ($costo = zp_numero_form($_POST['costo'] ?? ''))) {
        $precio = zp_precio_venta($costo);
    }
    if ($precio) {
        $p->set_regular_price((string) $precio);
    }
    if (($_POST['hacer'] ?? '') === 'llego') {
        if ($p->managing_stock() && $p->get_stock_quantity() <= 0) {
            $p->set_manage_stock(false);
        }
        $p->set_stock_status('instock');
        $p->save();
        zp_agotado_marcar($p->get_id(), false);
        zp_aviso($p->get_name() . ' quedó disponible en la página' . ($precio ? ' a ' . zp_pesos($precio) : '') . '.');
    } else {
        $p->save();
        zp_aviso('Cambios guardados.');
    }
    zp_volver('agotados');
});

add_action('admin_post_zp_agotado_llego', function () {
    zp_verificar('agotado_llego');
    $p = wc_get_product((int) ($_POST['id'] ?? 0));
    if ($p) {
        if ($p->managing_stock() && $p->get_stock_quantity() <= 0) {
            $p->set_manage_stock(false);
        }
        $p->set_stock_status('instock');
        $p->save();
        zp_agotado_marcar($p->get_id(), false);
        zp_aviso($p->get_name() . ' quedó disponible en la página.');
    }
    zp_volver('agotados');
});

add_action('admin_post_zp_agotados_revisados', function () {
    zp_verificar('agotados_revisados');
    zp_semana_marcar('agotados');
    zp_aviso('Listo: quedó anotado que esta semana se revisaron los agotados.');
    zp_volver('agotados');
});
