<?php
/**
 * Bonos de regalo. Cada bono es un cupón de WooCommerce (descuento fijo al carrito), por eso el
 * código sirve en la página sin nada más. Si la compra vale menos que el bono, queda el saldo.
 * El cupón guarda el saldo en su "importe"; el valor original va en _zp_bono.
 */
if (!defined('ABSPATH')) {
    exit;
}

function zp_bono_estados()
{
    return ['activo' => 'Activos', 'usado' => 'Usados', 'vencido' => 'Vencidos', 'desactivado' => 'Desactivados'];
}

/** El cupón, solo si es un bono del panel. */
function zp_bono($id)
{
    $c = $id && get_post_type($id) === 'shop_coupon' ? new WC_Coupon((int) $id) : null;
    return $c && $c->get_meta('_zp_bono') ? $c : null;
}

function zp_bono_codigo($c)
{
    return strtoupper($c->get_code());
}

function zp_bono_estado($c)
{
    if ($c->get_meta('_zp_desactivado')) {
        return 'desactivado';
    }
    if ((float) $c->get_amount('edit') <= 0 || ($c->get_usage_limit() && $c->get_usage_count() >= $c->get_usage_limit())) {
        return 'usado';
    }
    return $c->get_date_expires() && $c->get_date_expires()->getTimestamp() < time() ? 'vencido' : 'activo';
}

function zp_bonos()
{
    $ids = get_posts(['post_type' => 'shop_coupon', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_zp_bono', 'orderby' => 'ID', 'order' => 'DESC']);
    return array_values(array_filter(array_map('zp_bono', $ids)));
}

/** Anota en el bono qué pasó, cuándo y quién lo hizo (no guarda; hay que llamar save). */
function zp_bono_anotar($c, $texto)
{
    $h = $c->get_meta('_zp_historia') ?: [];
    $u = wp_get_current_user();
    $h[] = [current_time('mysql'), $texto, $u->exists() && user_can($u, ZP_CAPACIDAD) ? $u->display_name : ''];
    $c->update_meta_data('_zp_historia', $h);
}

/** Cambia el saldo. Mientras quede saldo, el código se puede usar una vez más. */
function zp_bono_saldo($c, $saldo)
{
    $saldo = max(0, min((float) $c->get_meta('_zp_bono'), round((float) $saldo)));
    $c->set_amount($saldo);
    $c->set_usage_limit($c->get_usage_count() + ($saldo > 0 ? 1 : 0));
}

/** Dibuja la tarjeta del bono y devuelve su dirección. */
function zp_bono_tarjeta($c)
{
    $carpeta = zp_carpeta('zafiro-bonos');
    $archivo = $c->get_meta('_zp_tarjeta');
    if ($archivo && file_exists($carpeta['dir'] . '/' . $archivo)) {
        return $carpeta['url'] . '/' . $archivo;
    }
    if (!function_exists('imagecreatefromjpeg')) {
        throw new Exception('el servidor no tiene la librería de imágenes GD');
    }
    $centro = 874;
    $im = imagecreatefromjpeg(ZP_DIR . 'assets/tarjeta/bono.jpg');
    imagealphablending($im, true);

    $firma = new ZP_Letras('firma120');
    $para = mb_convert_case($c->get_meta('_zp_para'), MB_CASE_TITLE, 'UTF-8');
    $tam = 110;
    while ($tam > 44 && $firma->ancho($para, $tam) > 1000) {
        $tam -= 4;
    }
    $firma->centrado($im, $centro, 610, $para, $tam);

    $monto = new ZP_Letras('monto190');
    $monto->centrado($im, $centro, 830, zp_pesos($c->get_meta('_zp_bono')));

    $t46 = new ZP_Letras('titulo46');
    if ($de = $c->get_meta('_zp_de')) {
        $linea = 'DE PARTE DE ' . mb_strtoupper($de, 'UTF-8');
        $tam = 46;
        while ($tam > 26 && $t46->ancho($linea, $tam, 4) > 1000) {
            $tam -= 2;
        }
        $t46->centrado($im, $centro, 915, $linea, $tam, 4);
    }
    (new ZP_Letras('codigo72'))->centrado($im, $centro, 1048, zp_bono_codigo($c), null, 4);

    $v = $c->get_date_expires();
    $t46->centrado($im, $centro, 1155, 'VÁLIDO HASTA EL ' . $v->date('j') . ' DE ' . zp_meses()[(int) $v->date('n') - 1] . ' DE ' . $v->date('Y'), null, 5);

    $archivo = 'bono-' . wp_generate_password(24, false) . '.jpg'; // nombre imposible de adivinar: la tarjeta trae el código
    if (!imagejpeg($im, $carpeta['dir'] . '/' . $archivo, 90)) {
        throw new Exception('no se pudo guardar la tarjeta');
    }
    imagedestroy($im);
    $c->update_meta_data('_zp_tarjeta', $archivo);
    $c->save();
    return $carpeta['url'] . '/' . $archivo;
}

function zp_bono_vence($c)
{
    $v = $c->get_date_expires();
    return $v ? $v->date('j') . ' de ' . mb_strtolower(zp_meses()[(int) $v->date('n') - 1], 'UTF-8') . ' de ' . $v->date('Y') : '';
}

function zp_bono_whatsapp($c, $tarjeta)
{
    $texto = '¡Hola! 🎁 Este es el bono de regalo de Zafiro Perfumería para ' . $c->get_meta('_zp_para') . ' por ' . zp_pesos($c->get_meta('_zp_bono')) . '.'
        . "\nCódigo: *" . zp_bono_codigo($c) . '*'
        . "\nVálido hasta el " . zp_bono_vence($c) . '.'
        . "\nSe redime en " . home_url('/') . ' escribiendo el código como cupón al pagar, o por este WhatsApp.'
        . "\n" . $tarjeta;
    return 'https://wa.me/' . zp_whatsapp_numero($c->get_meta('_zp_tel')) . '?text=' . rawurlencode($texto);
}

/** ¿Ya le llegó el bono al cliente? [texto, color, "whatsapp" si hay que enviarlo por ahí] */
function zp_bono_envio($c)
{
    switch ($c->get_meta('_zp_envio')) {
        case 'llego': return ['Le llegó', 'verde', ''];
        case 'whatsapp': return ['Enviado por WhatsApp', 'verde', ''];
        case 'correo': return ['Correo enviado, confirmar si llegó', '', ''];
        case 'fallo': return ['No le llegó: enviar por WhatsApp', 'rojo', 'whatsapp'];
    }
    return zp_correo_ok($c->get_meta('_zp_email')) ? ['Falta enviarlo', '', ''] : ['Enviar por WhatsApp', 'rojo', 'whatsapp'];
}

/**
 * Manda el bono al correo. El remitente es del dominio de la tienda: si fuera un @hotmail.com o
 * @gmail.com (como el que tiene puesto WooCommerce), Gmail lo toma como falso y no lo entrega.
 */
function zp_bono_correo($c)
{
    $img = zp_bono_tarjeta($c);
    $html = '<p style="text-align:center"><img src="' . esc_url($img) . '" alt="Bono de regalo" style="max-width:100%;height:auto"></p>'
        . '<p>Bono de regalo para <b>' . esc_html($c->get_meta('_zp_para')) . '</b> por <b>' . esc_html(zp_pesos($c->get_meta('_zp_bono'))) . '</b>.</p>'
        . '<p>Código: <b style="font-size:20px">' . esc_html(zp_bono_codigo($c)) . '</b><br>Válido hasta el ' . esc_html(zp_bono_vence($c)) . '.</p>'
        . '<p>Para usarlo, elige tu perfume en <a href="' . esc_url(home_url('/')) . '">nuestra página</a> y escribe el código como cupón al pagar. También puedes redimirlo por WhatsApp.</p>';
    $dominio = preg_replace('/^www\./', '', (string) wp_parse_url(home_url(), PHP_URL_HOST));
    $de = function () use ($dominio) { return 'bonos@' . $dominio; };
    $nombre = function () { return 'Zafiro Perfumería'; };
    $falla = '';
    $oir = function ($e) use (&$falla) { $falla = $e->get_error_message(); };
    $responder = get_option('woocommerce_email_from_address');
    $m = WC()->mailer();
    add_filter('woocommerce_email_from_address', $de, 99);
    add_filter('woocommerce_email_from_name', $nombre, 99);
    add_action('wp_mail_failed', $oir);
    $ok = $m->send($c->get_meta('_zp_email'), 'Tu bono de regalo de Zafiro Perfumería', $m->wrap_message('Bono de regalo', $html),
        "Content-Type: text/html\r\n" . (is_email($responder) ? "Reply-To: $responder\r\n" : ''));
    remove_filter('woocommerce_email_from_address', $de, 99);
    remove_filter('woocommerce_email_from_name', $nombre, 99);
    remove_action('wp_mail_failed', $oir);
    if (!$ok) {
        throw new Exception($falla ?: 'el servidor de correo no lo aceptó');
    }
}

/* ---------- en la página ---------- */
add_filter('woocommerce_coupon_is_valid', function ($vale, $c) {
    if ($vale && $c->get_meta('_zp_bono')) {
        if ($c->get_meta('_zp_desactivado')) {
            throw new Exception('Este bono de regalo ya no está activo.');
        }
        if ((float) $c->get_amount('edit') <= 0) {
            throw new Exception('Este bono de regalo ya fue usado.');
        }
    }
    return $vale;
}, 10, 2);

// Pedido pagado: se descuenta del bono. Pedido cancelado o reembolsado: se devuelve.
// (corre después de que WooCommerce actualiza cuántas veces se ha usado el cupón)
add_action('woocommerce_order_status_changed', function ($id, $antes, $ahora, $o) {
    $pagado = in_array($ahora, ['processing', 'completed'], true);
    if (!$pagado && !in_array($ahora, ['cancelled', 'refunded', 'failed'], true)) {
        return;
    }
    $descontado = $o->get_meta('_zp_bonos') ?: [];
    $cambio = false;
    if ($pagado) {
        foreach ($o->get_items('coupon') as $it) {
            $c = zp_bono(wc_get_coupon_id_by_code($it->get_code()));
            if (!$c || isset($descontado[$c->get_id()])) {
                continue;
            }
            $usado = min((float) $c->get_amount('edit'), round((float) $it->get_discount() + (float) $it->get_discount_tax()));
            zp_bono_saldo($c, (float) $c->get_amount('edit') - $usado);
            zp_bono_anotar($c, 'Usó ' . zp_pesos($usado) . ' en la página, pedido #' . $o->get_order_number());
            $c->save();
            $descontado[$c->get_id()] = $usado;
            $cambio = true;
        }
    } else {
        foreach ($descontado as $cid => $usado) {
            if ($c = zp_bono($cid)) {
                zp_bono_saldo($c, (float) $c->get_amount('edit') + $usado);
                zp_bono_anotar($c, 'Se devolvieron ' . zp_pesos($usado) . ' por el pedido #' . $o->get_order_number() . ' cancelado');
                $c->save();
            }
        }
        $cambio = (bool) $descontado;
        $descontado = [];
    }
    if ($cambio) {
        $o->update_meta_data('_zp_bonos', $descontado);
        $o->save_meta_data();
    }
}, 20, 4);

/* ---------- botones del panel ---------- */
add_action('admin_post_zp_bono_nuevo', function () {
    zp_verificar('bono_nuevo');
    $d = [];
    foreach (['para', 'de', 'tel', 'email'] as $k) {
        $d[$k] = trim(sanitize_text_field(wp_unslash($_POST[$k] ?? '')));
    }
    $monto = zp_numero_form($_POST['monto'] ?? '');
    $error = '';
    if ($d['para'] === '' || mb_strlen($d['para']) > 60 || mb_strlen($d['de']) > 60) {
        $error = 'Escriban para quién es el bono (nombres de máximo 60 letras).';
    } elseif (!$monto || $monto < 10000 || $monto > 5000000) {
        $error = 'El monto debe estar entre $10.000 y $5.000.000. Escríbanlo completo, por ejemplo 200.000.';
    } elseif ($d['tel'] === '' && $d['email'] === '') {
        $error = 'Escriban el celular o el correo de la persona.';
    } elseif ($d['tel'] !== '' && strlen(preg_replace('/\D/', '', $d['tel'])) < 10) {
        $error = 'El celular está incompleto.';
    } elseif ($d['email'] !== '' && !zp_correo_ok($d['email'])) {
        $error = 'El correo está mal escrito. Corríjanlo o déjenlo vacío y pongan el celular.';
    }
    if ($error) {
        set_transient('zp_bono_form_' . get_current_user_id(), $d + ['monto' => $monto], 300);
        zp_aviso($error, 'error');
        zp_volver('bonos', ['nuevo' => 1]);
    }
    $letras = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; // sin 0/O ni 1/I/L, para que no se confundan
    do {
        $codigo = 'ZAFIRO-';
        for ($i = 0; $i < 8; $i++) {
            $codigo .= ($i === 4 ? '-' : '') . $letras[random_int(0, strlen($letras) - 1)];
        }
    } while (wc_get_coupon_id_by_code($codigo));
    try {
        $c = new WC_Coupon();
        $c->set_code($codigo);
        $c->set_description('Bono de regalo para ' . $d['para'] . ' (Panel Zafiro)');
        $c->set_discount_type('fixed_cart');
        $c->set_amount($monto);
        $c->set_usage_limit(1);
        $c->set_date_expires(zp_hoy()->modify('+1 year')->setTime(23, 59, 59)->getTimestamp());
        $c->update_meta_data('_zp_bono', $monto);
        foreach ($d as $k => $v) {
            $c->update_meta_data('_zp_' . $k, $v);
        }
        zp_bono_anotar($c, 'Bono creado por ' . zp_pesos($monto));
        if (!$c->save()) {
            throw new Exception('la tienda no lo guardó');
        }
    } catch (Throwable $e) {
        zp_aviso('No se pudo crear el bono: ' . $e->getMessage(), 'error');
        zp_volver('bonos', ['nuevo' => 1]);
    }
    zp_aviso('Bono creado: ' . $codigo . '. Ya sirve en la página. Ahora envíenlo.');
    zp_volver('bonos', ['id' => $c->get_id()]);
});

add_action('admin_post_zp_bono', function () {
    zp_verificar('bono');
    $c = zp_bono((int) ($_POST['id'] ?? 0));
    if (!$c) {
        zp_aviso('No encontré ese bono.', 'error');
        zp_volver('bonos');
    }
    $hacer = sanitize_key($_POST['hacer'] ?? '');
    $saldo = (float) $c->get_amount('edit');
    if ($hacer === 'redimir') {
        $usado = zp_numero_form($_POST['usado'] ?? '');
        if (zp_bono_estado($c) !== 'activo') {
            zp_aviso('Este bono ya no está activo.', 'error');
        } elseif (!$usado || $usado > $saldo) {
            zp_aviso('Escriban cuánto usó, máximo ' . zp_pesos($saldo) . '.', 'error');
        } else {
            zp_bono_saldo($c, $saldo - $usado);
            zp_bono_anotar($c, 'Usó ' . zp_pesos($usado) . ' por WhatsApp o en el local');
            $c->save();
            zp_aviso($usado < $saldo ? 'Listo. Al bono le quedan ' . zp_pesos($saldo - $usado) . '.' : 'Listo: el bono quedó usado y el código ya no sirve en la página.');
        }
    } elseif ($hacer === 'desactivar' || $hacer === 'activar') {
        $c->update_meta_data('_zp_desactivado', $hacer === 'desactivar' ? '1' : '');
        zp_bono_anotar($c, $hacer === 'desactivar' ? 'Bono desactivado' : 'Bono activado otra vez');
        $c->save();
        zp_aviso($hacer === 'desactivar' ? 'Bono desactivado. El código ya no sirve en la página.' : 'Bono activado otra vez.');
    } elseif ($hacer === 'correo' || $hacer === 'whatsapp') {
        if (zp_bono_estado($c) !== 'activo') {
            zp_aviso('Este bono ya no está activo.', 'error');
            zp_volver('bonos', ['id' => $c->get_id()]);
        }
        if ($hacer === 'whatsapp') {
            $tel = trim(sanitize_text_field(wp_unslash($_POST['tel'] ?? ''))) ?: $c->get_meta('_zp_tel');
            if (strlen(preg_replace('/\D/', '', $tel)) < 10) {
                zp_aviso('Escriban el celular completo para enviarlo por WhatsApp.', 'error');
                zp_volver('bonos', ['id' => $c->get_id()]);
            }
            $c->update_meta_data('_zp_tel', $tel);
            $c->update_meta_data('_zp_envio', 'whatsapp');
            zp_bono_anotar($c, 'Enviado por WhatsApp al ' . $tel);
            $c->save();
            wp_redirect(zp_bono_whatsapp($c, zp_bono_tarjeta($c)));
            exit;
        }
        try {
            if (!zp_correo_ok($c->get_meta('_zp_email'))) {
                throw new Exception('el correo está mal escrito');
            }
            zp_bono_correo($c);
            $c->update_meta_data('_zp_envio', 'correo');
            zp_bono_anotar($c, 'Enviado al correo ' . $c->get_meta('_zp_email'));
            zp_aviso('Correo enviado. Pregúntenle al cliente si le llegó (que mire también en spam).');
        } catch (Throwable $e) {
            $c->update_meta_data('_zp_envio', 'fallo');
            zp_bono_anotar($c, 'El correo no salió: ' . $e->getMessage());
            zp_aviso('El correo no salió. Envíenlo por WhatsApp.', 'error');
        }
        $c->save();
    } elseif ($hacer === 'llego' || $hacer === 'nollego') {
        $c->update_meta_data('_zp_envio', $hacer === 'llego' ? 'llego' : 'fallo');
        zp_bono_anotar($c, $hacer === 'llego' ? 'El cliente confirmó que le llegó' : 'Al cliente no le llegó el correo');
        $c->save();
        zp_aviso($hacer === 'llego' ? 'Listo, quedó anotado que le llegó.' : 'Quedó anotado. Ahora envíenlo por WhatsApp.');
    }
    zp_volver('bonos', ['id' => $c->get_id()]);
});
