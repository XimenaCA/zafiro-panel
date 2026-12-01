<?php if (!defined('ABSPATH')) { exit; }
$ver = ($_GET['ver'] ?? '') === 'ignorado' ? 'ignorado' : 'pendiente';
$todas = zp_alertas();
$lista = array_filter($todas, function ($a) use ($ver) { return $a['estado'] === $ver; });
uasort($lista, function ($a, $b) { return strcmp($b['ultima'], $a['ultima']) ?: strcasecmp($a['nombre'], $b['nombre']); });
$n_pend = count(array_filter($todas, function ($a) { return $a['estado'] === 'pendiente'; }));
$n_ign = count($todas) - $n_pend; ?>
<h1>Productos nuevos</h1>
<p class="zp-sub">Perfumes que vienen en las listas de los proveedores y no están en la página. Si uno no lo van a traer, denle <b>“No lo traemos”</b> y no vuelve a salir. Cuando un producto se monta en la página, sale solo de aquí.</p>

<div class="zp-fila" style="margin-bottom:14px;align-items:center">
  <nav class="zp-pestanas">
    <a href="<?php echo esc_url(zp_url('nuevos')); ?>" class="<?php echo $ver === 'pendiente' ? 'activo' : ''; ?>">Por revisar (<?php echo (int) $n_pend; ?>)</a>
    <a href="<?php echo esc_url(zp_url('nuevos', ['ver' => 'ignorado'])); ?>" class="<?php echo $ver === 'ignorado' ? 'activo' : ''; ?>">No los traemos (<?php echo (int) $n_ign; ?>)</a>
  </nav>
  <input placeholder="Buscar…" class="zp-corto" data-filtrar="#zp-tabla-nuevos">
  <?php if ($ver === 'pendiente' && $n_pend > 1) : ?>
    <?php zp_form('alertas_estado', false, 'class="zp-chico" onsubmit="return confirm(\'¿Marcar los ' . (int) $n_pend . ' productos como “no lo traemos”?\')"'); ?>
      <input type="hidden" name="estado" value="ignorado"><input type="hidden" name="todas" value="1">
      <button class="zp-boton claro chico">Ninguno de estos lo traemos</button>
    </form>
  <?php endif; ?>
</div>

<?php if (!$lista) : ?>
  <div class="zp-caja"><?php echo $ver === 'pendiente' ? 'No hay productos nuevos por revisar. Aparecen aquí cuando comparan listas de proveedores.' : 'Todavía no han marcado productos como “no lo traemos”.'; ?></div>
<?php else : ?>
  <?php zp_form('alertas_estado'); ?>
  <input type="hidden" name="estado" value="<?php echo $ver === 'pendiente' ? 'ignorado' : 'pendiente'; ?>">
  <div class="zp-tabla"><table id="zp-tabla-nuevos">
    <thead><tr><th>Producto</th><th class="num">ml</th><th>Proveedores y precio</th><th>Visto</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($lista as $k => $a) :
        asort($a['precios']); ?>
      <tr>
        <td><?php echo esc_html($a['nombre']); ?></td>
        <td class="num"><?php echo $a['ml'] ? (int) $a['ml'] : '—'; ?></td>
        <td><?php foreach ($a['precios'] as $prov => $precio) : ?><span class="zp-chip"><?php echo esc_html($prov . ' ' . zp_pesos($precio)); ?></span> <?php endforeach; ?></td>
        <td class="zp-peque"><?php echo esc_html(mysql2date('j M', $a['ultima'])); ?></td>
        <td style="text-align:right"><button class="zp-boton <?php echo $ver === 'pendiente' ? '' : 'claro'; ?> chico" name="clave" value="<?php echo esc_attr($k); ?>">
          <?php echo $ver === 'pendiente' ? 'No lo traemos' : 'Volver a revisar'; ?></button></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  </form>
<?php endif; ?>
