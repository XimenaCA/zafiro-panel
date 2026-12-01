<?php
/**
 * Plugin Name: Panel Zafiro
 * Description: Panel sencillo de Zafiro Perfumería en su propia dirección (/panel): lista de precios, agregar productos, comparar proveedores y cumpleaños por Omnisend.
 * Version: 1.9.2
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Zafiro Perfumería
 * Text Domain: zafiro-panel
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ZP_VERSION', '1.9.2');
define('ZP_DIR', plugin_dir_path(__FILE__));
define('ZP_URL', plugin_dir_url(__FILE__));
define('ZP_CAPACIDAD', 'zp_panel');      // puede usar el panel
define('ZP_ROL', 'asesor_zafiro');       // usuarios que solo entran al panel
define('ZP_RUTA', 'panel');              // zafiroperfumeria.com/panel

require_once ZP_DIR . 'includes/util.php';
require_once ZP_DIR . 'includes/comparador.php';
require_once ZP_DIR . 'includes/lectores.php';
require_once ZP_DIR . 'includes/precios.php';
require_once ZP_DIR . 'includes/productos.php';
require_once ZP_DIR . 'includes/tarjeta.php';
require_once ZP_DIR . 'includes/cumpleanos.php';
require_once ZP_DIR . 'includes/nombres.php';
require_once ZP_DIR . 'includes/acciones.php';
require_once ZP_DIR . 'includes/usuarios.php';
require_once ZP_DIR . 'includes/alertas.php';
require_once ZP_DIR . 'includes/actualizar.php';
require_once ZP_DIR . 'includes/agotados.php';
require_once ZP_DIR . 'includes/semana.php';

/* ---------------- instalación ---------------- */
register_activation_hook(__FILE__, function () {
    add_role(ZP_ROL, 'Asesor Zafiro', ['read' => true, 'upload_files' => true, ZP_CAPACIDAD => true]);
    foreach (['administrator', 'shop_manager'] as $r) {
        if ($rol = get_role($r)) {
            $rol->add_cap(ZP_CAPACIDAD);
        }
    }
    zp_regla_url();
    flush_rewrite_rules();
    zp_programar_cumpleanos();
});

register_deactivation_hook(__FILE__, function () {
    wp_clear_scheduled_hook('zp_cumpleanos_diario');
    flush_rewrite_rules();
});

/* ---------------- su propia dirección: /panel ---------------- */
function zp_regla_url()
{
    add_rewrite_rule('^' . ZP_RUTA . '/?$', 'index.php?zp_panel=1', 'top');
}
add_action('init', 'zp_regla_url');
add_filter('query_vars', function ($v) {
    $v[] = 'zp_panel';
    return $v;
});

function zp_secciones()
{
    return [
        'inicio'     => 'Inicio',
        'precios'    => 'Precios',
        'productos'  => 'Productos',
        'comparador' => 'Comparar proveedores',
        'nuevos'     => 'Productos nuevos',
        'agotados'   => 'Agotados',
        'cumpleanos' => 'Cumpleaños',
        'ajustes'    => 'Ajustes',
    ];
}

function zp_url($seccion = 'inicio', $extra = [])
{
    $base = home_url('/' . ZP_RUTA . '/');
    return $seccion === 'inicio' && !$extra ? $base : add_query_arg(array_merge(['seccion' => $seccion], $extra), $base);
}

function zp_es_admin()
{
    return current_user_can('manage_options');
}

add_action('template_redirect', function () {
    if (!get_query_var('zp_panel')) {
        return;
    }
    // nunca guardar esta página en caché (LiteSpeed, etc.)
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }
    do_action('litespeed_control_set_nocache', 'panel zafiro');
    nocache_headers();
    header('X-Robots-Tag: noindex, nofollow');

    if (!is_user_logged_in() || !current_user_can(ZP_CAPACIDAD)) {
        zp_pantalla_entrar();
        exit;
    }
    $seccion = isset($_GET['seccion']) ? sanitize_key($_GET['seccion']) : 'inicio';
    if (!isset(zp_secciones()[$seccion]) || ($seccion === 'ajustes' && !zp_es_admin())) {
        $seccion = 'inicio';
    }
    if ($seccion === 'nuevos') {
        zp_alertas_limpiar(); // antes del menú, para que el número del globo ya salga al día
    }
    zp_semana_revisar_solas();
    zp_cabeza(zp_secciones()[$seccion]);
    echo '<header class="zp-barra"><a class="zp-marca" href="' . esc_url(zp_url()) . '">Zafiro · Panel</a><nav>';
    foreach (zp_secciones() as $k => $nombre) {
        if ($k === 'inicio' || ($k === 'ajustes' && !zp_es_admin())) {
            continue;
        }
        $globo = '';
        if ($k === 'nuevos' && ($n = zp_alertas_pendientes())) {
            $globo = ' <span class="zp-globo">' . (int) $n . '</span>';
        }
        if ($k === 'agotados' && ($n = zp_agotados_con_oferta())) {
            $globo = ' <span class="zp-globo verde" title="Agotados que ya tiene algún proveedor">' . (int) $n . '</span>';
        }
        printf('<a href="%s" class="%s">%s%s</a>', esc_url(zp_url($k)), $k === $seccion ? 'activo' : '', esc_html($nombre), $globo);
    }
    printf('</nav><a class="zp-salir" href="%s">Salir</a></header><main class="zp-main">', esc_url(wp_logout_url(zp_url())));
    zp_mostrar_avisos();
    zp_aviso_semana();
    include ZP_DIR . 'vistas/' . $seccion . '.php';
    echo '</main>';
    zp_pie();
    exit;
});

/** Página propia, sin el diseño de la tienda ni el de WordPress. */
function zp_cabeza($titulo)
{
    ?><!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html($titulo); ?> · Panel Zafiro</title>
<link rel="icon" href="<?php echo esc_url(get_site_icon_url(64) ?: 'data:,'); ?>">
<link rel="stylesheet" href="<?php echo esc_url(ZP_URL . 'assets/panel.css?v=' . ZP_VERSION); ?>">
</head><body class="zp"><?php
}

function zp_pie()
{
    printf('<script>window.ZP=%s;</script>', wp_json_encode([
        'pdfjs' => wp_make_link_relative(ZP_URL . 'assets/pdfjs/'),
        'ocr' => wp_make_link_relative(ZP_URL . 'assets/ocr/'),
        'v' => ZP_VERSION,
        'post' => admin_url('admin-post.php'),
    ]));
    printf('<script src="%s"></script>', esc_url(ZP_URL . 'assets/panel.js?v=' . ZP_VERSION));
    echo '</body></html>';
}

function zp_pantalla_entrar()
{
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['zp_entrar'])) {
        if (!wp_verify_nonce($_POST['_wpnonce'] ?? '', 'zp_entrar')) {
            $error = 'La página se venció. Intenta de nuevo.';
        } else {
            $u = wp_signon([
                'user_login' => sanitize_text_field(wp_unslash($_POST['usuario'] ?? '')),
                'user_password' => (string) wp_unslash($_POST['clave'] ?? ''),
                'remember' => !empty($_POST['recordar']),
            ], is_ssl());
            if (is_wp_error($u)) {
                $error = 'Usuario o contraseña incorrectos.';
            } elseif (!user_can($u, ZP_CAPACIDAD)) {
                wp_logout();
                $error = 'Este usuario no tiene acceso al panel.';
            } else {
                wp_safe_redirect(zp_url());
                exit;
            }
        }
    } elseif (is_user_logged_in() && !current_user_can(ZP_CAPACIDAD)) {
        $error = 'Este usuario no tiene acceso al panel.';
    }
    zp_cabeza('Entrar'); ?>
<main class="zp-main"><div class="zp-caja zp-entrar">
  <h1>Panel Zafiro</h1>
  <p class="zp-sub">Entra con tu usuario del panel.</p>
  <?php if ($error) : ?><div class="zp-aviso error"><?php echo esc_html($error); ?></div><?php endif; ?>
  <form method="post">
    <?php wp_nonce_field('zp_entrar'); ?>
    <input type="hidden" name="zp_entrar" value="1">
    <label for="zp-usuario">Usuario o correo</label>
    <input id="zp-usuario" name="usuario" autocomplete="username" required autofocus>
    <div style="height:14px"></div>
    <label for="zp-clave">Contraseña</label>
    <input id="zp-clave" name="clave" type="password" autocomplete="current-password" required>
    <div style="height:12px"></div>
    <label class="zp-check"><input type="checkbox" name="recordar" value="1"> Recordarme en este equipo</label>
    <div style="height:16px"></div>
    <button class="zp-boton" style="width:100%;justify-content:center">Entrar</button>
  </form>
  <p class="zp-peque" style="margin-top:14px"><a href="<?php echo esc_url(wp_lostpassword_url(zp_url())); ?>">¿Olvidaste tu contraseña?</a></p>
</div></main>
<?php zp_pie();
}

/* ---------------- los asesores no entran a wp-admin ---------------- */
function zp_solo_panel($user = null)
{
    $user = $user ?: wp_get_current_user();
    return $user && in_array(ZP_ROL, (array) $user->roles, true) && !user_can($user, 'edit_posts');
}

add_action('admin_init', function () {
    if (wp_doing_ajax() || !zp_solo_panel()) {
        return;
    }
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if (in_array($script, ['admin-post.php', 'async-upload.php'], true)) {
        return; // los formularios del panel pasan por aquí
    }
    wp_safe_redirect(zp_url());
    exit;
});

// WooCommerce manda a "Mi cuenta" a quien no es administrador; a los asesores los mandamos al panel nosotros
add_filter('woocommerce_prevent_admin_access', function ($bloquear) {
    return zp_solo_panel() ? false : $bloquear;
});

add_filter('show_admin_bar', function ($mostrar) {
    return zp_solo_panel() ? false : $mostrar;
});

add_filter('login_redirect', function ($destino, $pedido, $user) {
    return ($user instanceof WP_User && zp_solo_panel($user)) ? zp_url() : $destino;
}, 10, 3);

/* Acceso directo desde wp-admin para administradores */
add_action('admin_menu', function () {
    add_menu_page('Panel Zafiro', 'Panel Zafiro', ZP_CAPACIDAD, 'zafiro-panel', '__return_null', 'dashicons-store', 2);
});
add_action('load-toplevel_page_zafiro-panel', function () {
    wp_safe_redirect(zp_url());
    exit;
});

/* ---------------- avisos (después de cada acción) ---------------- */
function zp_aviso($texto, $tipo = 'ok')
{
    $avisos = get_transient('zp_avisos_' . get_current_user_id()) ?: [];
    $avisos[] = [$tipo, $texto];
    set_transient('zp_avisos_' . get_current_user_id(), $avisos, 300);
}

function zp_mostrar_avisos()
{
    $avisos = get_transient('zp_avisos_' . get_current_user_id());
    if (!$avisos) {
        return;
    }
    delete_transient('zp_avisos_' . get_current_user_id());
    foreach ($avisos as $a) {
        printf('<div class="zp-aviso %s">%s</div>', esc_attr($a[0]), esc_html($a[1]));
    }
}

function zp_volver($seccion, $extra = [])
{
    // Si el botón se usó sin recargar la página, se responde con el aviso y nada más
    if (!empty($_REQUEST['zp_ajax'])) {
        $avisos = get_transient('zp_avisos_' . get_current_user_id()) ?: [];
        delete_transient('zp_avisos_' . get_current_user_id());
        wp_send_json(['avisos' => $avisos]);
    }
    wp_safe_redirect(zp_url($seccion, $extra));
    exit;
}

function zp_verificar($accion, $capacidad = ZP_CAPACIDAD)
{
    if (!current_user_can($capacidad)) {
        wp_die('No tienes permiso.');
    }
    check_admin_referer('zp_' . $accion);
}

/* ---------------- tarea diaria de cumpleaños ---------------- */
add_action('zp_cumpleanos_diario', 'zp_cumpleanos_tarea');
add_action('init', function () {
    if (!wp_next_scheduled('zp_cumpleanos_diario')) {
        zp_programar_cumpleanos();
    }
});
