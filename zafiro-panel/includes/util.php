<?php
if (!defined('ABSPATH')) {
    exit;
}

function zp_pesos($n)
{
    if ($n === null || $n === '' || !is_numeric($n)) {
        return '—';
    }
    return '$' . number_format((float) $n, 0, ',', '.');
}

/** Guarda datos grandes del panel (no se cargan en cada página). */
function zp_guardar($clave, $datos)
{
    update_option('zp_' . $clave, $datos, false);
}

function zp_leer($clave)
{
    $v = get_option('zp_' . $clave, null);
    return $v === false ? null : $v;
}

function zp_borrar($clave)
{
    delete_option('zp_' . $clave);
}

/** Carpeta pública en uploads para tarjetas (las ve el correo). */
function zp_carpeta($sub)
{
    $up = wp_upload_dir();
    $dir = trailingslashit($up['basedir']) . $sub;
    if (!is_dir($dir)) {
        wp_mkdir_p($dir);
        file_put_contents($dir . '/index.php', "<?php // silencio\n");
    }
    return ['dir' => $dir, 'url' => trailingslashit($up['baseurl']) . $sub];
}

/** Abre un formulario que llega a una acción del panel (con su sello de seguridad). */
function zp_form($accion, $archivos = false, $extra = '')
{
    printf('<form method="post" action="%s" %s %s>', esc_url(admin_url('admin-post.php')),
        $archivos ? 'enctype="multipart/form-data"' : '', $extra);
    printf('<input type="hidden" name="action" value="zp_%s">', esc_attr($accion));
    wp_nonce_field('zp_' . $accion);
}

/** Foto pequeña de un producto o tamaño (si el tamaño no tiene, la del producto). */
function zp_foto($id, $padre = 0)
{
    $img = get_post_thumbnail_id($id) ?: ($padre ? get_post_thumbnail_id($padre) : 0);
    return $img ? (string) wp_get_attachment_image_url($img, 'thumbnail') : '';
}

function zp_hoy()
{
    return new DateTimeImmutable('now', wp_timezone());
}
