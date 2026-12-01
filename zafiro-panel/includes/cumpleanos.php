<?php
/**
 * Cumpleaños por Omnisend.
 * - La tarjeta sale el mismo día del cumpleaños.
 * - Domingos y festivos de Colombia no se abre: esos cumpleaños salen el día hábil anterior
 *   diciendo "MAÑANA" (o "ESTE LUNES" si faltan dos días).
 * - El descuento vale hasta el último día del mes del cumpleaños.
 */
if (!defined('ABSPATH')) {
    exit;
}

const ZP_EVENTO = 'cumpleanos_zafiro';

function zp_dias_semana()
{
    return ['LUNES', 'MARTES', 'MIÉRCOLES', 'JUEVES', 'VIERNES', 'SÁBADO', 'DOMINGO'];
}

/* ---------- festivos de Colombia (Ley Emiliani) ---------- */
/** Domingo de Pascua (cálculo gregoriano; no depende de extensiones de PHP). */
function zp_pascua($anio)
{
    $a = $anio % 19;
    $b = intdiv($anio, 100);
    $c = $anio % 100;
    $d = intdiv($b, 4);
    $e = $b % 4;
    $f = intdiv($b + 8, 25);
    $g = intdiv($b - $f + 1, 3);
    $h = (19 * $a + $b - $d - $g + 15) % 30;
    $i = intdiv($c, 4);
    $k = $c % 4;
    $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
    $m = intdiv($a + 11 * $h + 22 * $l, 451);
    $mes = intdiv($h + $l - 7 * $m + 114, 31);
    $dia = (($h + $l - 7 * $m + 114) % 31) + 1;
    return new DateTimeImmutable(sprintf('%d-%02d-%02d', $anio, $mes, $dia), wp_timezone());
}

function zp_festivos($anio)
{
    static $cache = [];
    if (isset($cache[$anio])) {
        return $cache[$anio];
    }
    $tz = wp_timezone();
    $f = function ($m, $d) use ($anio, $tz) {
        return new DateTimeImmutable(sprintf('%d-%02d-%02d', $anio, $m, $d), $tz);
    };
    $lunes = function ($d) {
        return $d->format('N') == 1 ? $d : $d->modify('next monday');
    };
    $p = zp_pascua($anio);
    $dias = [
        $f(1, 1), $f(5, 1), $f(7, 20), $f(8, 7), $f(12, 8), $f(12, 25),
        $lunes($f(1, 6)), $lunes($f(3, 19)), $lunes($f(6, 29)), $lunes($f(8, 15)),
        $lunes($f(10, 12)), $lunes($f(11, 1)), $lunes($f(11, 11)),
        $p->modify('-3 days'), $p->modify('-2 days'),
        $lunes($p->modify('+39 days')), $lunes($p->modify('+60 days')), $lunes($p->modify('+68 days')),
    ];
    $cache[$anio] = array_flip(array_map(function ($d) {
        return $d->format('Y-m-d');
    }, $dias));
    return $cache[$anio];
}

function zp_abierto($d)
{
    return $d->format('N') != 7 && !isset(zp_festivos((int) $d->format('Y'))[$d->format('Y-m-d')]);
}

/** Hoy y los días cerrados que siguen (sus cumpleaños se felicitan hoy). */
function zp_dias_que_cubre($hoy)
{
    if (!zp_abierto($hoy)) {
        return [];
    }
    $dias = [$hoy];
    $d = $hoy->modify('+1 day');
    while (!zp_abierto($d)) {
        $dias[] = $d;
        $d = $d->modify('+1 day');
    }
    return $dias;
}

function zp_como_decirlo($hoy, $dia)
{
    if ($dia->format('Y-m-d') === $hoy->format('Y-m-d')) {
        return 'HOY';
    }
    if ($dia->format('Y-m-d') === $hoy->modify('+1 day')->format('Y-m-d')) {
        return 'MAÑANA';
    }
    return 'ESTE ' . zp_dias_semana()[(int) $dia->format('N') - 1];
}

/** "MM-DD" del cumpleaños en ese año (29 de febrero -> 28 si el año no es bisiesto). */
function zp_cumple_en($nac, $anio)
{
    $md = substr($nac, 5, 5);
    if ($md === '02-29' && !checkdate(2, 29, $anio)) {
        return '02-28';
    }
    return $md;
}

function zp_ultimo_dia_mes($d)
{
    return $d->modify('last day of this month');
}

/* ---------- Omnisend ---------- */
function zp_omnisend($metodo, $ruta, $cuerpo = null, $query = [])
{
    $clave = get_option('zp_omnisend_clave', '');
    if (!$clave) {
        throw new Exception('falta la llave de Omnisend (ponla en Ajustes)');
    }
    $url = add_query_arg($query, 'https://api.omnisend.com/v5' . $ruta);
    $args = ['method' => $metodo, 'timeout' => 45, 'headers' => ['X-API-KEY' => $clave, 'Content-Type' => 'application/json']];
    if ($cuerpo !== null) {
        $args['body'] = wp_json_encode($cuerpo);
    }
    $r = wp_remote_request($url, $args);
    if (is_wp_error($r)) {
        throw new Exception('Omnisend no respondió: ' . $r->get_error_message());
    }
    $codigo = wp_remote_retrieve_response_code($r);
    if ($codigo >= 400) {
        throw new Exception("Omnisend $codigo: " . substr(wp_remote_retrieve_body($r), 0, 200));
    }
    return json_decode(wp_remote_retrieve_body($r), true) ?: [];
}

function zp_primer_nombre($c)
{
    $n = $c['firstName'] ?? ($c['customProperties']['name'] ?? '');
    $n = trim(explode(' ', trim((string) $n))[0] ?? '');
    if (mb_strlen($n) < 2 || !preg_match("/^[\p{L}'-]+$/u", $n)) {
        return '';
    }
    return mb_convert_case($n, MB_CASE_TITLE, 'UTF-8');
}

function zp_suscrito($c)
{
    foreach ($c['identifiers'] ?? [] as $i) {
        if (($i['type'] ?? '') === 'email') {
            return ($i['channels']['email']['status'] ?? '') === 'subscribed';
        }
    }
    return false;
}

/** Clientes con cumpleaños (guardados 6 horas para no pedirlos en cada visita). */
function zp_contactos($refrescar = false)
{
    $cache = get_transient('zp_contactos');
    if ($cache !== false && !$refrescar) {
        return $cache;
    }
    $out = [];
    $query = ['limit' => 250];
    for ($pag = 0; $pag < 200; $pag++) {
        $d = zp_omnisend('GET', '/contacts', null, $query);
        foreach ($d['contacts'] ?? [] as $c) {
            if (empty($c['birthdate']) || empty($c['email'])) {
                continue;
            }
            $out[] = ['email' => $c['email'], 'nombre' => zp_primer_nombre($c),
                      'nac' => substr($c['birthdate'], 0, 10), 'suscrito' => zp_suscrito($c)];
        }
        $sig = $d['paging']['next'] ?? '';
        if (!$sig || !preg_match('/[?&]after=([^&]+)/', $sig, $m)) {
            break;
        }
        $query = ['limit' => 250, 'after' => urldecode($m[1])];
    }
    set_transient('zp_contactos', $out, 6 * HOUR_IN_SECONDS);
    return $out;
}

/** [['email','nombre','cuando','cumple','vence'], ...] para enviar ese día. */
/**
 * Si Omnisend no tiene el nombre, lo busca en la tienda: cuenta de cliente o el último pedido con ese correo.
 * Se guarda una semana para no repetir la búsqueda.
 */
function zp_nombre_tienda($email)
{
    $k = 'zp_nom_' . md5(strtolower($email));
    $n = get_transient($k);
    if ($n !== false) {
        return $n;
    }
    $n = '';
    $u = get_user_by('email', $email);
    if ($u) {
        $n = get_user_meta($u->ID, 'billing_first_name', true) ?: $u->first_name;
    }
    if (!$n && function_exists('wc_get_orders')) {
        $o = wc_get_orders(['billing_email' => $email, 'limit' => 1, 'orderby' => 'date', 'order' => 'DESC']);
        if ($o) {
            $n = $o[0]->get_billing_first_name();
        }
    }
    $n = zp_primer_nombre(['firstName' => $n]);
    set_transient($k, $n, WEEK_IN_SECONDS);
    return $n;
}

function zp_lista_del_dia($hoy, $contactos)
{
    $out = [];
    foreach (zp_dias_que_cubre($hoy) as $dia) {
        $anio = (int) $dia->format('Y');
        foreach ($contactos as $c) {
            if (!$c['suscrito'] || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $c['nac'])) {
                continue;
            }
            if (zp_cumple_en($c['nac'], $anio) === $dia->format('m-d')) {
                $out[] = [
                    'email' => $c['email'],
                    'nombre' => $c['nombre'] ?: zp_nombre_tienda($c['email']),
                    'cuando' => zp_como_decirlo($hoy, $dia),
                    'cumple' => $dia->format('Y-m-d'),
                    'vence' => zp_ultimo_dia_mes($dia)->format('Y-m-d'),
                ];
            }
        }
    }
    return $out;
}

function zp_registro()
{
    return get_option('zp_cumple_enviados', []) ?: [];
}

/** Genera la tarjeta de una persona y dispara el evento en Omnisend. Devuelve la dirección de la tarjeta. */
function zp_enviar_tarjeta($email, $nombre, $cuando, $vence, $cumple)
{
    $carpeta = zp_carpeta('zafiro-tarjetas');
    $archivo = $cumple . '_' . substr(wp_hash($email . $cumple), 0, 12) . '.jpg';
    zp_generar_tarjeta($nombre ?: 'Para ti', $cuando, new DateTimeImmutable($vence, wp_timezone()), $carpeta['dir'] . '/' . $archivo);
    $url = $carpeta['url'] . '/' . $archivo;
    zp_omnisend('POST', '/events', [
        'eventName' => ZP_EVENTO,
        'origin' => 'api',
        'contact' => ['email' => $email],
        'properties' => [
            'nombre' => $nombre,
            'cuando' => mb_strtolower($cuando, 'UTF-8'),
            'fecha_limite' => $vence,
            'tarjeta_url' => $url,
        ],
    ]);
    return $url;
}

/** Genera la tarjeta de cada cliente y dispara el evento en Omnisend (la automatización envía el correo). */
function zp_enviar_del_dia($hoy)
{
    $reg = zp_registro();
    $res = [];
    foreach (zp_lista_del_dia($hoy, zp_contactos(true)) as $p) {
        $clave = $p['email'] . '|' . $p['cumple'];
        if (isset($reg[$clave])) {
            $res[] = $p + ['estado' => 'ya enviado'];
            continue;
        }
        try {
            zp_enviar_tarjeta($p['email'], $p['nombre'], $p['cuando'], $p['vence'], $p['cumple']);
            $reg[$clave] = current_time('mysql');
            update_option('zp_cumple_enviados', $reg, false);
            $res[] = $p + ['estado' => 'enviado'];
        } catch (Exception $e) {
            $res[] = $p + ['estado' => 'error: ' . $e->getMessage()];
        }
    }
    update_option('zp_cumple_ultimo', ['fecha' => current_time('mysql'), 'resultado' => $res], false);
    return $res;
}

/* ---------- tarea diaria (9:00 a. m. hora de Colombia) ---------- */
function zp_programar_cumpleanos()
{
    wp_clear_scheduled_hook('zp_cumpleanos_diario');
    $hora = new DateTimeImmutable('today 09:00', wp_timezone());
    if ($hora < zp_hoy()) {
        $hora = $hora->modify('+1 day');
    }
    wp_schedule_event($hora->getTimestamp(), 'daily', 'zp_cumpleanos_diario');
}

function zp_cumpleanos_tarea()
{
    if (!get_option('zp_cumple_activo')) {
        return; // se enciende en Ajustes cuando el correo de Omnisend esté listo
    }
    zp_enviar_del_dia(zp_hoy()->setTime(0, 0));
}
