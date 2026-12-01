<?php if (!defined('ABSPATH')) { exit; }
$usuario = wp_get_current_user();
$semana = zp_semana();
$tareas = zp_tareas_semana();
$hechas = count(array_intersect_key($semana['tareas'], $tareas));
$lunes = new DateTimeImmutable($semana['lunes'], wp_timezone()); ?>
<h1>Hola<?php echo $usuario->first_name ? ', ' . esc_html($usuario->first_name) : ''; ?></h1>
<p class="zp-sub">¿Qué vas a hacer hoy?</p>

<?php if ($semana['supervisor'] !== '') : ?>
<div class="zp-caja">
  <div class="zp-fila" style="align-items:center;margin-bottom:10px">
    <div><h2 style="margin:0">Semana del <?php echo esc_html(wp_date('j \d\e F', $lunes->getTimestamp())); ?> · Supervisor: <?php echo esc_html($semana['supervisor']); ?></h2>
      <span class="zp-peque"><?php echo (int) $hechas; ?> de <?php echo count($tareas); ?> tareas cumplidas</span></div>
  </div>
  <?php foreach ($tareas as $k => [$nombre, $seccion, $ayuda]) : $f = $semana['tareas'][$k] ?? null; ?>
    <div class="zp-persona">
      <span><?php echo $f ? '<span class="zp-chip verde">✓ hecho</span>' : '<span class="zp-chip">pendiente</span>'; ?>
        <a href="<?php echo esc_url(zp_url($seccion)); ?>"><b><?php echo esc_html($nombre); ?></b></a>
        <span class="zp-peque">· <?php echo $f ? esc_html(wp_date('l j, g:i a', strtotime($f))) : esc_html($ayuda); ?></span></span>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="zp-rejilla">
  <a class="zp-tarjeta" href="<?php echo esc_url(zp_url('precios')); ?>"><b>Subir lista de precios</b><span>Sube la lista con los costos y el panel calcula el precio de la página.</span></a>
  <a class="zp-tarjeta" href="<?php echo esc_url(zp_url('productos', ['nuevo' => 1])); ?>"><b>Agregar producto</b><span>Nombre, foto y tamaños. Queda publicado en la página.</span></a>
  <a class="zp-tarjeta" href="<?php echo esc_url(zp_url('comparador')); ?>"><b>Comparar proveedores</b><span>Sube varias listas y mira quién tiene cada perfume más barato.</span></a>
  <?php $np = zp_alertas_pendientes(); ?>
  <a class="zp-tarjeta" href="<?php echo esc_url(zp_url('nuevos')); ?>"><b>Productos nuevos<?php echo $np ? ' <span class="zp-globo">' . (int) $np . '</span>' : ''; ?></b><span>Lo que traen los proveedores y no está en la página.</span></a>
  <?php $na = zp_agotados_con_oferta(); ?>
  <a class="zp-tarjeta" href="<?php echo esc_url(zp_url('agotados')); ?>"><b>Agotados<?php echo $na ? ' <span class="zp-globo verde">' . (int) $na . '</span>' : ''; ?></b><span>Los agotados de la página y si algún proveedor ya los tiene.</span></a>
  <a class="zp-tarjeta" href="<?php echo esc_url(zp_url('cumpleanos')); ?>"><b>Cumpleaños</b><span>Quién cumple esta semana y su tarjeta.</span></a>
</div>

<?php
$anteriores = array_filter(zp_semanas(), function ($s, $k) { return $k !== zp_semana_clave() && $s['supervisor'] !== ''; }, ARRAY_FILTER_USE_BOTH);
if ($anteriores) : ?>
<details class="zp-caja" style="margin-top:20px">
  <summary><b>Semanas anteriores</b></summary>
  <table style="margin-top:10px">
    <thead><tr><th>Semana del</th><th>Supervisor</th><?php foreach ($tareas as [$n]) : ?><th><?php echo esc_html($n); ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php foreach (array_slice($anteriores, 0, 12, true) as $s) : ?>
      <tr><td><?php echo esc_html(wp_date('j M', strtotime($s['lunes']))); ?></td><td><?php echo esc_html($s['supervisor']); ?></td>
        <?php foreach (array_keys($tareas) as $k) : ?><td><?php echo !empty($s['tareas'][$k]) ? '<span class="zp-chip verde">✓</span>' : '<span class="zp-chip rojo">no</span>'; ?></td><?php endforeach; ?></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</details>
<?php endif; ?>
