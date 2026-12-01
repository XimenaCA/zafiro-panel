<?php if (!defined('ABSPATH')) { exit; }
$lista = zp_agotados_lista();
$con_oferta = count(array_filter($lista, function ($a) { return !empty($a['ofertas']); }));
$semana = zp_semana();
$hecha = !empty($semana['tareas']['agotados']); ?>
<h1>Agotados</h1>
<p class="zp-sub">Todos los perfumes agotados de la página, desde cuándo están agotados y una nota si quieren. Quedan aquí hasta que lleguen, aunque pasen meses. Cada vez que comparan listas de proveedores, el panel revisa si alguno <b>ya lo tiene otra vez</b>.</p>

<div class="zp-fila" style="margin-bottom:14px;align-items:center">
  <div class="zp-peque"><?php echo count($lista); ?> agotados<?php echo $con_oferta ? ' · <b style="color:#1d5733">' . (int) $con_oferta . ' ya los tiene algún proveedor</b>' : ''; ?></div>
  <input placeholder="Buscar…" class="zp-corto" data-filtrar="#zp-tabla-agotados">
  <?php if ($hecha) : ?>
    <span class="zp-chip verde zp-chico">✓ revisados esta semana</span>
  <?php else : ?>
    <?php zp_form('agotados_revisados', false, 'class="zp-chico"'); ?><button class="zp-boton chico">Ya revisé los agotados de esta semana</button></form>
  <?php endif; ?>
</div>

<?php zp_form('agotado_agregar', false, 'data-ajax="agregar" class="zp-caja zp-fila" style="align-items:flex-end"'); ?>
  <div style="flex:2;min-width:260px"><label for="zp-ag-prod">Agregar un agotado a mano</label>
    <input id="zp-ag-prod" name="producto" list="zp-catalogo-disp" placeholder="Escriban el perfume y escojan el tamaño…" required></div>
  <div><label for="zp-ag-nota">Nota (opcional)</label><input id="zp-ag-nota" name="nota" placeholder="Ej: llega en enero"></div>
  <button class="zp-boton chico">Marcar agotado</button>
</form>
<datalist id="zp-catalogo-disp">
  <?php foreach (zp_catalogo() as $c) : if (($c['stock'] ?? '') === 'outofstock' || !$c['precio'] || zp_es_licor($c)) { continue; } ?>
    <option value="<?php echo esc_attr($c['nombre'] . ($c['tamano'] ? ' · ' . $c['tamano'] : '') . ' · #' . $c['id']); ?>"></option>
  <?php endforeach; ?>
</datalist>

<?php if (!$lista) : ?>
  <div class="zp-caja">No hay perfumes agotados en la página.</div>
<?php else : ?>
  <?php foreach ($lista as $id => $a) : ?>
    <?php zp_form('agotado_editar', false, 'data-ajax="agotado" id="zp-ag-' . (int) $id . '"'); ?><input type="hidden" name="id" value="<?php echo (int) $id; ?>"></form>
  <?php endforeach; ?>
  <div class="zp-tabla"><table id="zp-tabla-agotados">
    <thead><tr><th>Producto</th><th>Tamaño</th><th>Agotado desde</th><th>¿Quién lo tiene?</th><th>Nota</th><th>Llegó / editar</th></tr></thead>
    <tbody>
    <?php foreach ($lista as $id => $a) :
        $dias = (int) floor((current_time('timestamp') - strtotime($a['desde'])) / DAY_IN_SECONDS); ?>
      <tr>
        <td><?php echo esc_html($a['nombre']); ?></td>
        <td><?php echo esc_html($a['tamano'] ?: '—'); ?></td>
        <td class="zp-peque" style="white-space:nowrap"><?php echo esc_html(mysql2date('j M Y', $a['desde'])); ?><br><?php echo $dias > 0 ? esc_html($dias . ($dias === 1 ? ' día' : ' días')) : 'hoy'; ?></td>
        <td><?php if (!empty($a['ofertas'])) : asort($a['ofertas']); ?>
            <?php foreach ($a['ofertas'] as $prov => $precio) : ?><span class="zp-chip verde"><?php echo esc_html($prov . ' ' . zp_pesos($precio)); ?></span> <?php endforeach; ?>
            <div class="zp-peque">visto <?php echo esc_html(mysql2date('j M', $a['visto'])); ?></div>
          <?php else : ?><span class="zp-peque">nadie todavía</span><?php endif; ?></td>
        <?php $fid = 'zp-ag-' . (int) $id; ?>
        <td style="min-width:180px"><input name="nota" form="<?php echo $fid; ?>" value="<?php echo esc_attr($a['nota']); ?>" placeholder="Ej: llega en enero" style="min-height:34px;padding:4px 8px"></td>
        <td style="min-width:230px">
          <div class="zp-tam" style="display:flex;gap:6px;margin:0">
            <input name="costo" form="<?php echo $fid; ?>" inputmode="numeric" placeholder="Costo" data-sugerir style="min-height:34px;padding:4px 8px;width:95px">
            <input name="precio[]" form="<?php echo $fid; ?>" inputmode="numeric" value="<?php echo (int) $a['precio']; ?>" title="Precio en la página" style="min-height:34px;padding:4px 8px;width:105px">
          </div>
          <div style="display:flex;gap:6px;margin-top:6px">
            <button class="zp-boton chico" form="<?php echo $fid; ?>" name="hacer" value="llego" style="padding:4px 10px" onclick="return confirm('¿Publicar como disponible con este precio?')">Llegó</button>
            <button class="zp-boton claro chico" form="<?php echo $fid; ?>" name="hacer" value="guardar" style="padding:4px 10px">Guardar</button>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
