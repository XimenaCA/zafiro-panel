<?php
/**
 * Lo que pasa al apretar cada botón del panel.
 */
if (!defined('ABSPATH')) {
    exit;
}

function zp_numero_form($v)
{
    $v = preg_replace('/\D/', '', (string) $v);
    return $v === '' ? null : (int) $v;
}

/* ---------- comparar proveedores ---------- */
add_action('admin_post_zp_comparar', function () {
    zp_verificar('comparar');
    @set_time_limit(300);
    $nombres = array_map('sanitize_text_field', wp_unslash($_POST['proveedor'] ?? []));
    $pdfs = wp_unslash($_POST['texto_pdf'] ?? []);
    $textos = wp_unslash($_POST['texto_lista'] ?? []);
    $archivos = $_FILES['archivo'] ?? null;
    $listas = [];
    $avisos = [];
    // Listas guardadas de cada proveedor: si no suben nada nuevo, se usa la guardada
    $guardadas = zp_leer('listas_prov') ?: [];
    $siguen = [];
    foreach ($nombres as $i => $nombre) {
        $nombre_arch = $archivos['name'][$i] ?? '';
        $hay_archivo = $nombre_arch && ($archivos['error'][$i] ?? 1) === UPLOAD_ERR_OK;
        $texto = trim((string) ($textos[$i] ?? ''));
        $n = trim($nombre);
        if ($n !== '') {
            $siguen[$n] = true;
        }
        if (!$hay_archivo && $texto === '') {
            if ($n !== '' && !empty($guardadas[$n]['items'])) {
                $listas[$n] = $guardadas[$n]['items'];
            }
            continue;
        }
        $prov = trim($nombre) ?: ($hay_archivo ? pathinfo($nombre_arch, PATHINFO_FILENAME) : 'Proveedor ' . ($i + 1));
        $items = [];
        if ($texto !== '') {
            $de_texto = zp_lineas_a_items($texto);
            if (!$de_texto) {
                $avisos[] = "En lo que pegaron de $prov no encontré renglones con precio.";
            }
            $items = array_merge($items, $de_texto);
        }
        if ($hay_archivo) {
            try {
                $del_archivo = zp_leer_lista($nombre_arch, $archivos['tmp_name'][$i], (string) ($pdfs[$i] ?? ''));
                if (!$del_archivo) {
                    $avisos[] = "En $nombre_arch no encontré renglones con precio.";
                }
                $items = array_merge($items, $del_archivo);
            } catch (Throwable $e) {
                $avisos[] = "No pude leer $nombre_arch: " . $e->getMessage();
            }
        }
        if ($items) {
            $listas[$prov] = array_merge($listas[$prov] ?? [], zp_sin_licores($items));
            $guardadas[$prov] = ['items' => $listas[$prov], 'origen' => $hay_archivo ? sanitize_file_name($nombre_arch) : 'texto pegado',
                                 'fecha' => current_time('mysql')];
            $siguen[$prov] = true;
        }
    }
    // los nombres de proveedores quedan guardados aunque todavía no tengan lista; los que quitaron se borran
    foreach (array_keys($siguen) as $n) {
        $guardadas[$n] = $guardadas[$n] ?? ['items' => [], 'origen' => '', 'fecha' => ''];
    }
    zp_guardar('listas_prov', array_intersect_key($guardadas, $siguen));
    if (!empty($_POST['incluir_lista']) && ($lt = zp_leer('lista_tienda')) && !empty($lt['items'])) {
        $listas['Nuestra lista'] = $lt['items'];
    }
    if (!$listas) {
        foreach ($avisos as $a) {
            zp_aviso($a, 'error');
        }
        zp_aviso('Peguen o suban al menos la lista de un proveedor.', 'error');
        zp_volver('comparador');
    }
    $conteo = array_map('count', $listas);
    $grupos = zp_agrupar($listas);

    // Lo que necesitamos (opcional): escrito/pegado y/o en archivo
    $pedido = zp_pedido_lineas((string) wp_unslash($_POST['pedido_texto'] ?? ''));
    $fp = $_FILES['pedido'] ?? null;
    if ($fp && !empty($fp['name']) && $fp['error'] === UPLOAD_ERR_OK) {
        try {
            $del_archivo = zp_leer_pedido($fp['name'], $fp['tmp_name'], (string) wp_unslash($_POST['texto_pdf_pedido'] ?? ''));
            if (!$del_archivo) {
                $avisos[] = 'En el archivo del pedido no encontré productos.';
            }
            $pedido = array_merge($pedido, $del_archivo);
        } catch (Throwable $e) {
            $avisos[] = 'No pude leer la lista del pedido: ' . $e->getMessage();
        }
    }

    // Productos que traen los proveedores y no están en la página
    $nuevos = zp_alertas_actualizar($grupos);
    // ¿Algún proveedor trae otra vez un perfume agotado?
    $volvieron = zp_agotados_revisar($grupos);

    zp_guardar('comparacion', [
        'fecha' => current_time('mysql'),
        'proveedores' => array_keys($listas),
        'conteo' => $conteo,
        'grupos' => $grupos,
        'pedido' => $pedido ? zp_cuadro_pedido($pedido, $grupos, array_keys($listas)) : [],
        'pedido_total' => count($pedido),
        'nuevos' => $nuevos,
        'volvieron' => $volvieron,
        'avisos' => $avisos,
    ]);
    zp_volver('comparador');
});

/* Descargar el resultado como Excel (CSV que Excel abre directo, con tildes) */
add_action('admin_post_zp_comparar_excel', function () {
    zp_verificar('comparar_excel');
    $res = zp_leer('comparacion');
    if (!$res) {
        wp_die('No hay comparación guardada.');
    }
    $solo_pedido = !empty($_POST['pedido']) && !empty($res['pedido']);
    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . ($solo_pedido ? 'pedido_' : 'comparacion_') . wp_date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    if ($solo_pedido) {
        fputcsv($out, array_merge(['Lo que necesitamos', 'Cantidad', 'ml'], $res['proveedores'], ['Mejor precio', 'Proveedor', 'Diferencia']), ';');
        foreach ($res['pedido'] as $p) {
            $fila = [$p['pedido'], $p['cantidad'], $p['ml']];
            foreach ($res['proveedores'] as $prov) {
                $fila[] = $p['precios'][$prov] ?? '';
            }
            fputcsv($out, array_merge($fila, $p['proveedor'] ? [$p['mejor'], $p['proveedor'], $p['ahorro']] : ['', 'Nadie lo tiene', '']), ';');
        }
        fclose($out);
        exit;
    }
    fputcsv($out, array_merge(['Producto', 'ml'], $res['proveedores'], ['Mejor precio', 'Proveedor', 'Diferencia', 'Cómo lo escribe cada uno']), ';');
    foreach ($res['grupos'] as $g) {
        $fila = [$g['nombre'], $g['ml']];
        foreach ($res['proveedores'] as $p) {
            $fila[] = $g['precios'][$p] ?? '';
        }
        fputcsv($out, array_merge($fila, [$g['mejor'], $g['proveedor'], $g['ahorro'], implode(' | ', $g['textos'])]), ';');
    }
    fclose($out);
    exit;
});

/* ---------- precios ---------- */
add_action('admin_post_zp_precios_subir', function () {
    zp_verificar('precios_subir');
    @set_time_limit(300);
    $f = $_FILES['archivo'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
        zp_aviso('Elige el archivo de la lista.', 'error');
        zp_volver('precios');
    }
    try {
        $items = zp_leer_lista($f['name'], $f['tmp_name'], (string) wp_unslash($_POST['texto_pdf'][0] ?? ''));
    } catch (Throwable $e) {
        zp_aviso('No pude leer el archivo: ' . $e->getMessage(), 'error');
        zp_volver('precios');
    }
    if (!$items) {
        zp_aviso('En el archivo no encontré renglones con precio.', 'error');
        zp_volver('precios');
    }
    $total = count($items);
    $items = zp_sin_licores($items);
    $filas = zp_cruzar($items);
    // la lista queda guardada: se ve su nombre y se puede usar en Comparar proveedores
    zp_guardar('lista_tienda', ['nombre' => sanitize_file_name($f['name']), 'fecha' => current_time('mysql'), 'items' => $items]);
    zp_guardar('precios_pendiente', ['archivo' => sanitize_file_name($f['name']), 'filas' => $filas, 'total' => $total,
        'ignorados' => $total - count($items), 'descartados' => count($items) - count($filas)]);
    zp_volver('precios');
});

add_action('admin_post_zp_precios_aplicar', function () {
    zp_verificar('precios_aplicar');
    $pend = zp_leer('precios_pendiente');
    if (!$pend) {
        zp_volver('precios');
    }
    // el navegador manda lo elegido en un solo campo (evita el límite de campos de PHP con listas largas)
    $cambios = [];
    $recordar = [];
    foreach ((array) json_decode(wp_unslash($_POST['cambios_json'] ?? '[]'), true) as $c) {
        $i = (int) ($c['i'] ?? -1);
        $f = $pend['filas'][$i] ?? null;
        if (!$f) {
            continue;
        }
        $id = (int) ($c['id'] ?? 0);
        $validos = array_map('intval', array_column($f['opciones'] ?? [], 'id'));
        if ($id && !in_array($id, $validos, true)) {
            // lo buscaron a mano: tiene que ser un producto o tamaño real de la página
            $p = wc_get_product($id);
            if (!$p || $p->is_type('variable')) {
                continue;
            }
        }
        if (!empty($f['clave'])) {
            $recordar[$f['clave']] = $id; // 0 = "no está en la página"
        }
        if ($id && !empty($c['subir'])) {
            $cambios[] = ['id' => $id, 'precio' => zp_numero_form($c['precio'] ?? '') ?: $f['nuevo']];
        }
    }
    zp_guardar_vinculos($recordar);
    $n = zp_aplicar_precios($cambios);
    zp_borrar('precios_pendiente');
    if ($n && function_exists('zp_semana_marcar')) {
        zp_semana_marcar('precios');
    }
    $r = count($recordar);
    zp_aviso(($n === 1 ? 'Listo: 1 precio actualizado en la página.' : "Listo: $n precios actualizados en la página.")
        . ($r ? " El panel recuerda $r productos para la próxima lista." : ''));
    zp_volver('precios');
});

/* Buscador de productos de la página (para escoger a mano en Precios) */
add_action('admin_post_zp_buscar', function () {
    if (!current_user_can(ZP_CAPACIDAD)) {
        wp_send_json([]);
    }
    $q = zp_limpiar(sanitize_text_field(wp_unslash($_GET['q'] ?? '')));
    $palabras = array_filter(explode(' ', $q));
    $out = [];
    if ($palabras) {
        foreach (zp_catalogo() as $c) {
            $texto = zp_limpiar($c['nombre'] . ' ' . $c['tamano']);
            foreach ($palabras as $w) {
                if (strpos($texto, $w) === false) {
                    continue 2;
                }
            }
            $out[] = ['id' => $c['id'], 'texto' => $c['nombre'] . ($c['tamano'] ? ' · ' . $c['tamano'] : '') . ' · ' . zp_pesos($c['precio']) . ($c['stock'] === 'outofstock' ? ' · AGOTADO' : ''),
                      'img' => zp_foto($c['id'], $c['padre']), 'agotado' => $c['stock'] === 'outofstock'];
            if (count($out) >= 15) {
                break;
            }
        }
    }
    wp_send_json($out);
});

/* Descarta de una vez todos los de la lista que no están en la página (no vuelven a salir) */
add_action('admin_post_zp_precios_descartar_nada', function () {
    zp_verificar('precios_descartar_nada');
    $pend = zp_leer('precios_pendiente');
    if ($pend) {
        $rec = [];
        foreach ($pend['filas'] as $k => $f) {
            if (($f['nivel'] ?? '') === 'nada' && !empty($f['clave'])) {
                $rec[$f['clave']] = 0;
                unset($pend['filas'][$k]);
            }
        }
        zp_guardar_vinculos($rec);
        zp_guardar('precios_pendiente', $pend);
        zp_aviso(count($rec) . ' productos descartados. Ya no van a salir en las próximas listas.');
    }
    zp_volver('precios');
});

add_action('admin_post_zp_precios_descartar', function () {
    zp_verificar('precios_descartar');
    zp_borrar('precios_pendiente');
    zp_volver('precios');
});

/* ---------- agregar producto ---------- */
add_action('admin_post_zp_producto_nuevo', function () {
    zp_verificar('producto_nuevo');
    $f = wp_unslash($_POST);
    $tamanos = [];
    foreach ((array) ($f['ml'] ?? []) as $i => $ml) {
        $ml = zp_numero_form($ml);
        if (!$ml) {
            continue;
        }
        $precio = zp_numero_form($f['precio'][$i] ?? '');
        $costo = zp_numero_form($f['costo'][$i] ?? '');
        if (!$precio && $costo) {
            $precio = zp_precio_venta($costo);
        }
        if (!$precio) {
            zp_aviso("Falta el precio del tamaño $ml ml.", 'error');
            zp_volver('productos', ['nuevo' => 1]);
        }
        $tamanos[] = ['ml' => $ml, 'precio' => $precio, 'stock' => trim((string) ($f['stock'][$i] ?? ''))];
    }
    $nombre = sanitize_text_field($f['nombre'] ?? '');
    if ($nombre === '' || !$tamanos) {
        zp_aviso('Pon el nombre y al menos un tamaño.', 'error');
        zp_volver('productos', ['nuevo' => 1]);
    }
    $imagen_id = 0;
    if (!empty($_FILES['foto']['name'])) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $imagen_id = media_handle_upload('foto', 0);
        if (is_wp_error($imagen_id)) {
            zp_aviso('No pude subir la foto: ' . $imagen_id->get_error_message(), 'error');
            zp_volver('productos', ['nuevo' => 1]);
        }
    }
    try {
        $id = zp_crear_producto([
            'nombre' => $nombre,
            'descripcion' => wp_kses_post($f['descripcion'] ?? ''),
            'categorias' => array_map('intval', (array) ($f['categoria'] ?? [])),
            'estado' => ($f['estado'] ?? '') === 'draft' ? 'draft' : 'publish',
            'imagen_id' => $imagen_id,
        ], $tamanos);
        if ($imagen_id) {
            wp_update_post(['ID' => $imagen_id, 'post_parent' => $id]);
        }
        zp_aviso("Producto creado: $nombre.");
        zp_volver('productos', ['q' => $nombre]);
    } catch (Throwable $e) {
        zp_aviso('La tienda no aceptó el producto: ' . $e->getMessage(), 'error');
        zp_volver('productos', ['nuevo' => 1]);
    }
});

/* ---------- agotado / disponible (a mano, desde Productos) ---------- */
add_action('admin_post_zp_stock', function () {
    zp_verificar('stock');
    [$id, $que] = array_pad(explode(':', sanitize_text_field(wp_unslash($_POST['cambio'] ?? ''))), 2, '');
    $q = sanitize_text_field(wp_unslash($_POST['q'] ?? ''));
    $p = wc_get_product((int) $id);
    if (!$p) {
        zp_aviso('No encontré ese producto.', 'error');
        zp_volver('productos', ['q' => $q]);
    }
    // El precio escrito se guarda con cualquiera de los dos botones
    $precio = zp_numero_form($_POST['precio'] ?? '');
    $oferta = zp_numero_form($_POST['oferta'] ?? '');
    $antes = $p->get_regular_price('edit');
    $antes = $antes === '' ? null : (int) $antes;
    $oferta_antes = $p->get_sale_price('edit');
    $oferta_antes = $oferta_antes === '' ? null : (int) $oferta_antes;
    $cambio_precio = isset($_POST['precio']) && ($precio !== $antes || $oferta !== $oferta_antes);
    if ($cambio_precio) {
        $error = '';
        if (!$precio) {
            $error = 'Escriban el precio.';
        } elseif ($precio < 1000 || ($oferta !== null && $oferta < 1000)) {
            $error = 'Ese precio está muy bajo. Escríbanlo completo, por ejemplo 350.000.';
        } elseif ($oferta !== null && $oferta >= $precio) {
            $error = 'La oferta tiene que ser menor que el precio normal.';
        }
        if ($error) {
            zp_aviso($error, 'error');
            zp_volver('productos', ['q' => $q]);
        }
        $p->set_regular_price((string) $precio);
        if ($oferta !== $oferta_antes) {
            $p->set_sale_price($oferta === null ? '' : (string) $oferta);
            $p->set_date_on_sale_from('');
            $p->set_date_on_sale_to('');
        }
    }
    $texto_precio = $cambio_precio ? ' Precio: ' . zp_pesos($precio) . ($oferta ? ', en oferta a ' . zp_pesos($oferta) : '') . '.' : '';
    if ($que === 'precio') {
        if ($cambio_precio) {
            $p->save();
        }
        zp_aviso($p->get_name() . ($cambio_precio ? ' guardado.' . $texto_precio : ' ya tenía ese precio.'));
        zp_volver('productos', ['q' => $q]);
    }
    if (!in_array($que, ['agotado', 'disponible'], true)) {
        zp_volver('productos', ['q' => $q]);
    }
    if ($que === 'agotado') {
        if ($p->managing_stock()) {
            $p->set_stock_quantity(0);
        }
        $p->set_stock_status('outofstock');
    } else {
        if ($p->managing_stock() && $p->get_stock_quantity() <= 0) {
            $p->set_manage_stock(false); // si llevaba unidades en 0, deja de contar unidades para poder venderlo
        }
        $p->set_stock_status('instock');
    }
    $p->save();
    zp_agotado_marcar($p->get_id(), $que === 'agotado');
    $nombre = $p->get_name();
    zp_aviso($que === 'agotado' ? "$nombre quedó como agotado.$texto_precio" : "$nombre quedó disponible.$texto_precio");
    zp_volver('productos', ['q' => $q]);
});

/* ---------- cumpleaños ---------- */
add_action('admin_post_zp_cumple_enviar', function () {
    zp_verificar('cumple_enviar');
    @set_time_limit(300);
    try {
        $res = zp_enviar_del_dia(zp_hoy()->setTime(0, 0));
        $ok = count(array_filter($res, function ($r) {
            return $r['estado'] === 'enviado';
        }));
        zp_aviso("Cumpleaños de hoy: $ok enviados de " . count($res) . '.', $ok === count($res) ? 'ok' : 'error');
    } catch (Throwable $e) {
        zp_aviso($e->getMessage(), 'error');
    }
    zp_volver('cumpleanos');
});

add_action('admin_post_zp_cumple_refrescar', function () {
    zp_verificar('cumple_refrescar');
    try {
        zp_contactos(true);
        zp_aviso('Clientes actualizados desde Omnisend.');
    } catch (Throwable $e) {
        zp_aviso($e->getMessage(), 'error');
    }
    zp_volver('cumpleanos');
});

/* Cumpleaños por WhatsApp: hace la tarjeta, la anota como enviada y abre WhatsApp con el mensaje listo */
add_action('admin_post_zp_whatsapp', function () {
    zp_verificar('whatsapp');
    $p = [];
    foreach (['email', 'tel', 'nombre', 'cuando', 'cumple', 'vence'] as $campo) {
        $p[$campo] = sanitize_text_field(wp_unslash($_POST[$campo] ?? ''));
    }
    $p['tel'] = preg_replace('/\D/', '', $p['tel']);
    if (strlen($p['tel']) === 10) {
        $p['tel'] = '57' . $p['tel']; // celular colombiano sin indicativo
    }
    if (strlen($p['tel']) < 11 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $p['vence'] . '') || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $p['cumple'])) {
        wp_die('Faltan datos para enviar por WhatsApp.');
    }
    $url = zp_tarjeta_url($p);
    $reg = zp_registro();
    $reg['wa:' . preg_replace('/^57/', '', $p['tel']) . '|' . $p['cumple']] = current_time('mysql');
    $reg['wa:' . $p['tel'] . '|' . $p['cumple']] = current_time('mysql');
    update_option('zp_cumple_enviados', $reg, false);
    $hola = $p['nombre'] ? '¡Hola ' . $p['nombre'] . '! 🎉' : '¡Hola! 🎉';
    $vence = new DateTimeImmutable($p['vence'], wp_timezone());
    $texto = $hola . "\nDe Zafiro Perfumería te deseamos un muy feliz cumpleaños. Te preparamos un detalle: un 10% OFF en tu perfume favorito, válido hasta el "
        . $vence->format('j') . ' de ' . mb_strtolower(zp_meses()[(int) $vence->format('n') - 1], 'UTF-8') . ".\n" . $url;
    wp_redirect('https://wa.me/' . $p['tel'] . '?text=' . rawurlencode($texto));
    exit;
});

/* Vista previa de una tarjeta */
add_action('admin_post_zp_tarjeta', function () {
    if (!current_user_can(ZP_CAPACIDAD)) {
        wp_die('No tienes permiso.');
    }
    $nombre = sanitize_text_field(wp_unslash($_GET['nombre'] ?? '')) ?: 'Para ti';
    $cuando = in_array($_GET['cuando'] ?? '', ['HOY', 'MAÑANA'], true) ? $_GET['cuando'] : (preg_match('/^ESTE [A-ZÁÉÍÓÚ]+$/u', $_GET['cuando'] ?? '') ? $_GET['cuando'] : 'HOY');
    $vence = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['vence'] ?? '') ? $_GET['vence'] : zp_ultimo_dia_mes(zp_hoy())->format('Y-m-d');
    $tmp = trailingslashit(get_temp_dir()) . 'zp-tarjeta-' . wp_generate_password(8, false) . '.jpg';
    try {
        zp_generar_tarjeta($nombre, $cuando, new DateTimeImmutable($vence, wp_timezone()), $tmp);
    } catch (Throwable $e) {
        wp_die('No pude hacer la tarjeta: ' . esc_html($e->getMessage()));
    }
    nocache_headers();
    header('Content-Type: image/jpeg');
    readfile($tmp);
    @unlink($tmp);
    exit;
});

/* Prueba: manda la tarjeta solo al correo que se escriba (para armar y revisar el correo en Omnisend) */
add_action('admin_post_zp_cumple_prueba', function () {
    zp_verificar('cumple_prueba', 'manage_options');
    $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
    $nombre = sanitize_text_field(wp_unslash($_POST['nombre'] ?? ''));
    if (!is_email($email)) {
        zp_aviso('Escribe un correo válido para la prueba.', 'error');
        zp_volver('ajustes');
    }
    $hoy = zp_hoy()->setTime(0, 0);
    try {
        $url = zp_enviar_tarjeta($email, $nombre, 'HOY', zp_ultimo_dia_mes($hoy)->format('Y-m-d'), 'prueba-' . $hoy->format('Y-m-d'));
        zp_aviso("Prueba enviada a Omnisend para $email. Tarjeta: $url");
    } catch (Throwable $e) {
        zp_aviso('No se pudo enviar la prueba: ' . $e->getMessage(), 'error');
    }
    zp_volver('ajustes');
});

/* Revisar ahora si hay una versión nueva del panel */
add_action('admin_post_zp_revisar_version', function () {
    zp_verificar('revisar_version', 'manage_options');
    $info = zp_revisar_actualizacion();
    if (!$info) {
        zp_aviso('Primero pon la dirección de actualizaciones y guarda.', 'error');
    } elseif (!empty($info['_error'])) {
        zp_aviso('No pude leer la dirección de actualizaciones: ' . $info['_error'], 'error');
    } elseif (version_compare($info['version'], ZP_VERSION, '>')) {
        zp_aviso('Hay una versión nueva (' . $info['version'] . '). WordPress la instala solo en las próximas horas, o ya mismo desde Plugins → "actualizar ahora".');
    } else {
        zp_aviso('El panel ya está en la última versión (' . ZP_VERSION . ').');
    }
    zp_volver('ajustes');
});

/* ---------- ajustes ---------- */
add_action('admin_post_zp_ajustes', function () {
    zp_verificar('ajustes', 'manage_options');
    $clave = trim((string) wp_unslash($_POST['omnisend_clave'] ?? ''));
    if ($clave !== '' && strpos($clave, '•') === false) {
        update_option('zp_omnisend_clave', sanitize_text_field($clave), false);
        delete_transient('zp_contactos');
    }
    update_option('zp_cumple_activo', !empty($_POST['cumple_activo']) ? 1 : 0);
    $url = esc_url_raw(trim((string) wp_unslash($_POST['update_url'] ?? '')));
    if ($url !== (string) get_option('zp_update_url', '')) {
        update_option('zp_update_url', $url, false);
        delete_site_transient('zp_ultima_version');
    }
    update_option('zp_ignorar', sanitize_textarea_field(wp_unslash($_POST['ignorar'] ?? '')), false);
    update_option('zp_marcas_extra', sanitize_textarea_field(wp_unslash($_POST['marcas_extra'] ?? '')), false);
    zp_aviso('Ajustes guardados.');
    zp_volver('ajustes');
});
