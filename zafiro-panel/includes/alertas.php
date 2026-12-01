<?php
/**
 * Productos nuevos: lo que traen los proveedores y no está montado en la página.
 * Se guardan para revisarlos con calma: quedan "pendiente" hasta que alguien los marque "ignorado".
 * Un producto ignorado no vuelve a salir aunque llegue en otras listas.
 */
if (!defined('ABSPATH')) {
    exit;
}

function zp_alertas()
{
    return get_option('zp_alertas', []) ?: [];
}

function zp_guardar_alertas($a)
{
    update_option('zp_alertas', $a, false);
}

/** Fichas de los productos de la página, agrupadas por ml (para buscar rápido). */
function zp_fichas_tienda()
{
    $por_ml = ['0' => []];
    foreach (zp_catalogo() as $c) {
        $f = zp_normalizar($c['nombre'] . ($c['ml'] ? ' ' . $c['ml'] . 'ml' : ''));
        $por_ml[$c['ml'] ?: '0'][] = $f;
    }
    return $por_ml;
}

function zp_esta_en_tienda($f, $tienda)
{
    $cands = array_merge($tienda[$f['ml'] ?: '0'] ?? [], $f['ml'] ? ($tienda['0'] ?? []) : []);
    if (!$f['ml']) {
        foreach ($tienda as $lista) {
            $cands = array_merge($cands, $lista);
        }
    }
    foreach ($cands as $t) {
        if (zp_mismo($f, $t)) {
            return true;
        }
    }
    return false;
}

/**
 * Revisa los grupos de una comparación y guarda como alerta lo que no está en la página.
 * Devuelve cuántas alertas nuevas aparecieron.
 */
function zp_alertas_actualizar($grupos)
{
    $alertas = zp_alertas();
    $tienda = zp_fichas_tienda();
    $ignoradas = array_filter($alertas, function ($a) {
        return $a['estado'] === 'ignorado';
    });
    $ahora = current_time('mysql');
    $nuevas = 0;
    foreach ($grupos as $g) {
        $f = $g['ficha'];
        if (!$f['nucleo'] || zp_esta_en_tienda($f, $tienda)) {
            continue;
        }
        $clave = zp_clave_ficha($f);
        if (!isset($alertas[$clave])) {
            // ¿Es una variante de algo que ya se ignoró? (misma ficha escrita distinto)
            foreach ($ignoradas as $k => $ig) {
                if (zp_mismo($f, $ig['ficha'])) {
                    $clave = $k;
                    break;
                }
            }
        }
        if (isset($alertas[$clave])) {
            $alertas[$clave]['ultima'] = $ahora;
            $alertas[$clave]['precios'] = $g['precios'] + $alertas[$clave]['precios'];
            continue;
        }
        $alertas[$clave] = [
            'nombre' => $g['nombre'],
            'ml' => $g['ml'],
            'ficha' => $f,
            'precios' => $g['precios'],
            'primera' => $ahora,
            'ultima' => $ahora,
            'estado' => 'pendiente',
        ];
        $nuevas++;
    }
    zp_guardar_alertas($alertas);
    return $nuevas;
}

/** Saca de las alertas lo que ya se montó en la página. */
function zp_alertas_limpiar()
{
    $alertas = zp_alertas();
    if (!$alertas) {
        return 0;
    }
    $tienda = zp_fichas_tienda();
    $quitadas = 0;
    foreach ($alertas as $k => $a) {
        if ($a['estado'] === 'pendiente' && zp_esta_en_tienda($a['ficha'], $tienda)) {
            unset($alertas[$k]);
            $quitadas++;
        }
    }
    if ($quitadas) {
        zp_guardar_alertas($alertas);
    }
    return $quitadas;
}

function zp_alertas_pendientes()
{
    return count(array_filter(zp_alertas(), function ($a) {
        return $a['estado'] === 'pendiente';
    }));
}

/* ---------- botones ---------- */
add_action('admin_post_zp_alertas_estado', function () {
    zp_verificar('alertas_estado');
    $estado = ($_POST['estado'] ?? '') === 'ignorado' ? 'ignorado' : 'pendiente';
    $claves = array_map('sanitize_key', (array) ($_POST['clave'] ?? []));
    $alertas = zp_alertas();
    if (!empty($_POST['todas'])) {
        $claves = array_keys(array_filter($alertas, function ($a) {
            return $a['estado'] === 'pendiente';
        }));
    }
    $n = 0;
    foreach ($claves as $k) {
        if (isset($alertas[$k])) {
            $alertas[$k]['estado'] = $estado;
            $n++;
        }
    }
    zp_guardar_alertas($alertas);
    if ($n) {
        zp_aviso($estado === 'ignorado'
            ? ($n === 1 ? '1 producto marcado como "no lo traemos".' : "$n productos marcados como \"no lo traemos\".")
            : ($n === 1 ? '1 producto volvió a "por revisar".' : "$n productos volvieron a \"por revisar\"."));
    }
    zp_volver('nuevos', $estado === 'ignorado' ? [] : ['ver' => 'ignorado']);
});
