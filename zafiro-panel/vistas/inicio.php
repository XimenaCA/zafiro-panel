<?php if (!defined('ABSPATH')) { exit; }
$usuario = wp_get_current_user(); ?>
<h1>Hola<?php echo $usuario->first_name ? ', ' . esc_html($usuario->first_name) : ''; ?></h1>
<p class="zp-sub">¿Qué vas a hacer hoy?</p>
<div class="zp-rejilla">
  <a class="zp-tarjeta" href="<?php echo esc_url(zp_url('precios')); ?>"><b>Subir lista de precios</b><span>Sube la lista con los costos y el panel calcula el precio de la página.</span></a>
  <a class="zp-tarjeta" href="<?php echo esc_url(zp_url('productos', ['nuevo' => 1])); ?>"><b>Agregar producto</b><span>Nombre, foto y tamaños. Queda publicado en la página.</span></a>
  <a class="zp-tarjeta" href="<?php echo esc_url(zp_url('comparador')); ?>"><b>Comparar proveedores</b><span>Sube varias listas y mira quién tiene cada perfume más barato.</span></a>
  <?php $np = zp_alertas_pendientes(); ?>
  <a class="zp-tarjeta" href="<?php echo esc_url(zp_url('nuevos')); ?>"><b>Productos nuevos<?php echo $np ? ' <span class="zp-globo">' . (int) $np . '</span>' : ''; ?></b><span>Lo que traen los proveedores y no está en la página.</span></a>
  <a class="zp-tarjeta" href="<?php echo esc_url(zp_url('cumpleanos')); ?>"><b>Cumpleaños</b><span>Quién cumple esta semana y su tarjeta.</span></a>
</div>
