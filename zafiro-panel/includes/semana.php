<?php
/**
 * Supervisor de la semana: el lunes el panel pide el nombre del supervisor y muestra sus tareas.
 * Las tareas se marcan solas cuando el panel puede comprobarlas.
 */
if (!defined('ABSPATH')) {
    exit;
}

function zp_tareas_semana()
{
    return [
        'precios' => ['Subir la lista de precios', 'precios', 'Se marca sola al subir precios a la página.'],
        'nuevos' => ['Revisar productos nuevos', 'nuevos', 'Se marca sola cuando no queda ninguno por revisar.'],
        'agotados' => ['Revisar agotados', 'agotados', 'Se marca con el botón “Ya revisé los agotados” en Agotados.'],
    ];
}

/** Clave de la semana (año y número de semana, empieza el lunes). */
function zp_semana_clave($fecha = null)
{
    return ($fecha ?: zp_hoy())->format('o-\WW');
}

function zp_semanas()
{
    return get_option('zp_semanas', []) ?: [];
}

/** La semana actual: ['supervisor' => '', 'lunes' => 'Y-m-d', 'tareas' => [clave => fecha]] */
function zp_semana()
{
    $todas = zp_semanas();
    $k = zp_semana_clave();
    if (!isset($todas[$k])) {
        $hoy = zp_hoy();
        $lunes = $hoy->modify('-' . ((int) $hoy->format('N') - 1) . ' days');
        $todas[$k] = ['supervisor' => '', 'lunes' => $lunes->format('Y-m-d'), 'tareas' => []];
        // se guardan solo las últimas 26 semanas
        krsort($todas);
        update_option('zp_semanas', array_slice($todas, 0, 26, true), false);
    }
    return $todas[$k];
}

function zp_semana_guardar($semana)
{
    $todas = zp_semanas();
    $todas[zp_semana_clave()] = $semana;
    update_option('zp_semanas', $todas, false);
}

function zp_semana_marcar($tarea)
{
    $s = zp_semana();
    if (empty($s['tareas'][$tarea])) {
        $s['tareas'][$tarea] = current_time('mysql');
        zp_semana_guardar($s);
    }
}

/** Revisa lo que se puede comprobar solo (por ahora: no quedan productos nuevos por revisar). */
function zp_semana_revisar_solas()
{
    $s = zp_semana();
    if (empty($s['tareas']['nuevos']) && zp_alertas_pendientes() === 0) {
        zp_semana_marcar('nuevos');
    }
}

/** Aviso de arriba: pide el supervisor si esta semana todavía no tiene. */
function zp_aviso_semana()
{
    $s = zp_semana();
    if ($s['supervisor'] !== '') {
        return;
    }
    $lunes = new DateTimeImmutable($s['lunes'], wp_timezone()); ?>
  <div class="zp-aviso info zp-semana-aviso">
    <?php zp_form('semana_supervisor', false, 'class="zp-fila" style="align-items:flex-end"'); ?>
      <div style="flex:2;min-width:240px">
        <b style="font-size:16px">Semana del lunes <?php echo esc_html(wp_date('j \d\e F', $lunes->getTimestamp())); ?>: ¿quién es el supervisor?</b>
        <div class="zp-peque" style="color:inherit">Tareas de la semana: <?php echo esc_html(implode(' · ', array_column(zp_tareas_semana(), 0))); ?>.</div>
      </div>
      <div style="min-width:200px"><label for="zp-supervisor">Nombre del supervisor</label><input id="zp-supervisor" name="supervisor" required></div>
      <button class="zp-boton chico">Guardar</button>
    </form>
  </div>
<?php }

add_action('admin_post_zp_semana_supervisor', function () {
    zp_verificar('semana_supervisor');
    $nombre = sanitize_text_field(wp_unslash($_POST['supervisor'] ?? ''));
    if ($nombre === '') {
        zp_aviso('Escriban el nombre del supervisor.', 'error');
    } else {
        $s = zp_semana();
        $s['supervisor'] = $nombre;
        zp_semana_guardar($s);
        zp_aviso("Listo: $nombre es el supervisor de esta semana.");
    }
    wp_safe_redirect(wp_get_referer() ?: zp_url());
    exit;
});
