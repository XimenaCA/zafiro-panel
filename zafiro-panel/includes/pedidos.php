<?php
/**
 * Pedidos de la página: Nuevos, En proceso, Finalizados y Cancelados.
 * "En proceso" es una marca del panel (no cambia el estado en WooCommerce ni manda correos).
 * "Finalizar" sí pone el pedido como Completado en WooCommerce.
 */
if (!defined('ABSPATH')) {
    exit;
}

const ZP_PED_ABIERTOS = ['pending', 'on-hold', 'processing'];

function zp_pedido_etapas()
{
    return ['nuevo' => 'Nuevos', 'proceso' => 'En proceso', 'finalizado' => 'Finalizados', 'cancelado' => 'Cancelados'];
}

function zp_pedido_etapa($o)
{
    $s = $o->get_status();
    if ($s === 'completed') {
        return 'finalizado';
    }
    if (in_array($s, ['cancelled', 'refunded', 'failed'], true)) {
        return 'cancelado';
    }
    return $o->get_meta('_zp_etapa') === 'proceso' ? 'proceso' : 'nuevo';
}

/** Pedidos sin terminar, separados en nuevos y en proceso. */
function zp_pedidos_abiertos()
{
    static $r = null;
    if ($r === null) {
        $r = ['nuevo' => [], 'proceso' => []];
        foreach (wc_get_orders(['type' => 'shop_order', 'status' => ZP_PED_ABIERTOS, 'limit' => -1, 'orderby' => 'date', 'order' => 'DESC']) as $o) {
            $r[zp_pedido_etapa($o) === 'proceso' ? 'proceso' : 'nuevo'][] = $o;
        }
    }
    return $r;
}

/** ['pedidos' => [], 'paginas' => n] */
function zp_pedidos_cerrados($etapa, $pagina)
{
    $r = wc_get_orders([
        'type' => 'shop_order',
        'status' => $etapa === 'finalizado' ? ['completed'] : ['cancelled', 'refunded', 'failed'],
        'limit' => 20, 'paged' => $pagina, 'paginate' => true, 'orderby' => 'date', 'order' => 'DESC',
    ]);
    return ['pedidos' => $r->orders, 'paginas' => (int) $r->max_num_pages];
}

/** Busca en todos los pedidos por número, nombre, celular o correo. */
function zp_pedidos_buscar($q)
{
    $ids = array_map('intval', wc_order_search(ltrim($q, '# ')));
    rsort($ids);
    return array_values(array_filter(array_map('wc_get_order', array_slice($ids, 0, 40)), function ($o) {
        return $o && $o->get_type() === 'shop_order' && $o->get_status() !== 'checkout-draft';
    }));
}

/** [texto, color] del pago */
function zp_pedido_pago($o)
{
    switch ($o->get_status()) {
        case 'pending': return ['Sin pagar', 'rojo'];
        case 'on-hold': return ['Por confirmar el pago', ''];
        case 'cancelled': return ['Cancelado', 'gris'];
        case 'refunded': return ['Reembolsado', 'gris'];
        case 'failed': return ['Pago fallido', 'rojo'];
    }
    return ['Pagado', 'verde'];
}

function zp_direccion($o, $tipo)
{
    $d = [];
    foreach (['address_1', 'address_2', 'city', 'state', 'postcode'] as $c) {
        $d[$c] = trim((string) $o->{"get_{$tipo}_{$c}"}());
    }
    $pais = $o->{"get_{$tipo}_country"}();
    $deps = $pais ? (WC()->countries->get_states($pais) ?: []) : [];
    $d['state'] = html_entity_decode($deps[$d['state']] ?? $d['state']);
    return implode(', ', array_filter($d));
}

function zp_whatsapp_numero($tel)
{
    $t = preg_replace('/\D/', '', (string) $tel);
    return strlen($t) === 10 ? '57' . $t : $t;
}

/* ---------- mover un pedido de etapa ---------- */
add_action('admin_post_zp_pedido', function () {
    zp_verificar('pedido');
    $o = wc_get_order((int) ($_POST['id'] ?? 0));
    $a = sanitize_key($_POST['etapa'] ?? '');
    if (!$o || $o->get_type() !== 'shop_order' || !in_array($a, ['nuevo', 'proceso', 'finalizado'], true)) {
        zp_aviso('No encontré ese pedido.', 'error');
        zp_volver('pedidos');
    }
    $n = $o->get_order_number();
    if (!in_array($o->get_status(), ZP_PED_ABIERTOS, true)) {
        zp_aviso("El pedido #$n ya estaba cerrado. Recarguen la página.", 'error');
        zp_volver('pedidos');
    }
    $quien = wp_get_current_user()->display_name;
    try {
        if ($a === 'finalizado') {
            if (!$o->update_status('completed', "Finalizado desde el panel por $quien.", true)) {
                throw new Exception('la tienda no guardó el cambio');
            }
        } else {
            $o->update_meta_data('_zp_etapa', $a);
            $o->save();
            $o->add_order_note(($a === 'proceso' ? 'En proceso' : 'Devuelto a nuevos') . " desde el panel por $quien.");
        }
        zp_aviso("Pedido #$n: " . ['nuevo' => 'volvió a Nuevos', 'proceso' => 'quedó en proceso', 'finalizado' => 'finalizado'][$a] . '.');
    } catch (Throwable $e) {
        zp_aviso("No se pudo cambiar el pedido #$n: " . $e->getMessage(), 'error');
    }
    zp_volver('pedidos');
});
