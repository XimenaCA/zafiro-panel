<?php
/**
 * Actualizaciones automáticas del Panel Zafiro.
 *
 * El plugin revisa una dirección de internet (Ajustes → "Dirección de actualizaciones") donde hay un
 * archivo .json así:  {"version": "1.5.0", "zip": "https://…/zafiro-panel.zip", "notas": "…"}
 * Si la versión es más nueva, WordPress la muestra como actualización y la instala sola
 * (las actualizaciones automáticas de este plugin quedan encendidas).
 */
if (!defined('ABSPATH')) {
    exit;
}

const ZP_PLUGIN = 'zafiro-panel/zafiro-panel.php';

/** Lee el .json de la última versión (guardado 6 horas). */
function zp_ultima_version($refrescar = false)
{
    $url = trim((string) get_option('zp_update_url', ''));
    if (!$url || !wp_http_validate_url($url)) {
        return null;
    }
    $cache = get_site_transient('zp_ultima_version');
    if ($cache && !$refrescar && ($cache['_url'] ?? '') === $url) {
        return $cache;
    }
    $r = wp_remote_get(add_query_arg('t', time(), $url), ['timeout' => 15]);
    $info = is_wp_error($r) ? null : json_decode(wp_remote_retrieve_body($r), true);
    if (!is_array($info) || empty($info['version']) || empty($info['zip']) || !wp_http_validate_url($info['zip'])) {
        $info = ['version' => '0', '_error' => is_wp_error($r) ? $r->get_error_message() : 'el archivo no tiene versión y zip'];
    }
    $info['_url'] = $url;
    set_site_transient('zp_ultima_version', $info, 6 * HOUR_IN_SECONDS);
    return $info;
}

// WordPress pregunta "¿hay actualizaciones?" -> le contamos si hay una versión nueva del panel
add_filter('pre_set_site_transient_update_plugins', function ($transient) {
    if (!is_object($transient)) {
        return $transient;
    }
    $info = zp_ultima_version();
    if ($info && version_compare($info['version'], ZP_VERSION, '>')) {
        $transient->response[ZP_PLUGIN] = (object) [
            'slug' => 'zafiro-panel',
            'plugin' => ZP_PLUGIN,
            'new_version' => $info['version'],
            'package' => $info['zip'],
            'url' => home_url('/' . ZP_RUTA . '/'),
        ];
    } else {
        unset($transient->response[ZP_PLUGIN]);
        $transient->no_update[ZP_PLUGIN] = (object) [
            'slug' => 'zafiro-panel', 'plugin' => ZP_PLUGIN, 'new_version' => ZP_VERSION, 'package' => '', 'url' => '',
        ];
    }
    return $transient;
});

// Ficha "ver detalles" de la actualización
add_filter('plugins_api', function ($res, $action, $args) {
    if ($action !== 'plugin_information' || ($args->slug ?? '') !== 'zafiro-panel') {
        return $res;
    }
    $info = zp_ultima_version() ?: [];
    return (object) [
        'name' => 'Panel Zafiro',
        'slug' => 'zafiro-panel',
        'version' => $info['version'] ?? ZP_VERSION,
        'download_link' => $info['zip'] ?? '',
        'sections' => ['changelog' => wp_kses_post(nl2br($info['notas'] ?? 'Mejoras del panel.'))],
    ];
}, 10, 3);

// Este plugin se actualiza solo
add_filter('auto_update_plugin', function ($actualizar, $item) {
    return (isset($item->plugin) && $item->plugin === ZP_PLUGIN) ? true : $actualizar;
}, 10, 2);

/** Fuerza la revisión ahora (botón en Ajustes). */
function zp_revisar_actualizacion()
{
    $info = zp_ultima_version(true);
    delete_site_transient('update_plugins');
    wp_update_plugins();
    return $info;
}
