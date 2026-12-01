<?php if (!defined('ABSPATH')) { exit; }

if (!empty($_GET['nuevo'])) :
    $cats = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false, 'orderby' => 'name']); ?>
<h1>Agregar producto</h1>
<p class="zp-sub">Llena los datos y dale a “Publicar”. El perfume aparece en la página y en WordPress.</p>
<?php zp_form('producto_nuevo', true); ?>
  <div class="zp-caja">
    <h2>El perfume</h2>
    <label for="zp-nombre">Nombre</label>
    <input id="zp-nombre" name="nombre" placeholder="Ej: Sauvage Dior Eau de Parfum" required>
    <div style="height:14px"></div>
    <div class="zp-fila">
      <div><label for="zp-cat">Categoría</label>
        <select id="zp-cat" name="categoria[]" multiple size="7">
          <?php foreach ($cats as $c) : ?><option value="<?php echo (int) $c->term_id; ?>"><?php echo esc_html($c->name); ?></option><?php endforeach; ?>
        </select>
        <span class="zp-peque">Mantén Ctrl para elegir varias.</span></div>
      <div><label for="zp-foto">Foto</label><input id="zp-foto" type="file" name="foto" accept="image/*">
        <div style="height:14px"></div>
        <label for="zp-estado">¿Cómo queda?</label>
        <select id="zp-estado" name="estado"><option value="publish">Publicado (se ve en la página)</option><option value="draft">Borrador (no se ve todavía)</option></select></div>
    </div>
    <div style="height:14px"></div>
    <label for="zp-desc">Descripción</label>
    <textarea id="zp-desc" name="descripcion" rows="4" placeholder="Notas, familia olfativa, para quién es…"></textarea>
  </div>
  <div class="zp-caja">
    <h2>Tamaños</h2>
    <p class="zp-peque" style="margin-top:-6px">Pon el costo y el panel calcula el precio, o escribe el precio directamente.</p>
    <div id="zp-tamanos">
      <div class="zp-fila zp-tam">
        <div><label>Tamaño (ml)</label><input name="ml[]" inputmode="numeric" value="100" list="zp-mls"></div>
        <div><label>Costo</label><input name="costo[]" inputmode="numeric" placeholder="Opcional" data-sugerir></div>
        <div><label>Precio en la página</label><input name="precio[]" inputmode="numeric"></div>
        <div><label>Unidades</label><input name="stock[]" inputmode="numeric" placeholder="Opcional"></div>
        <button type="button" class="zp-boton claro chico" data-quitar-tam>Quitar</button>
      </div>
    </div>
    <datalist id="zp-mls"><?php foreach ([30, 50, 75, 80, 90, 100, 125, 150, 200, 1000] as $m) : ?><option><?php echo $m; ?></option><?php endforeach; ?></datalist>
    <button type="button" class="zp-boton claro chico" data-otro-tam>+ Otro tamaño</button>
  </div>
  <button class="zp-boton oro">Publicar producto</button>
</form>

<?php else :
    $q = sanitize_text_field(wp_unslash($_GET['q'] ?? ''));
    $filas = [];
    if ($q !== '') {
        $nq = zp_limpiar($q);
        foreach (zp_catalogo() as $f) {
            if (strpos(zp_limpiar($f['nombre']), $nq) !== false) {
                $filas[] = $f;
                if (count($filas) >= 200) {
                    break;
                }
            }
        }
    } ?>
<div class="zp-fila" style="align-items:center;margin-bottom:20px">
  <div><h1>Productos</h1><p class="zp-sub" style="margin:0">Busca un perfume o agrega uno nuevo a la página.</p></div>
  <a class="zp-boton oro chico" href="<?php echo esc_url(zp_url('productos', ['nuevo' => 1])); ?>">+ Agregar producto</a>
</div>
<form class="zp-caja zp-fila" method="get" action="<?php echo esc_url(zp_url()); ?>">
  <input type="hidden" name="seccion" value="productos">
  <div><label for="zp-q">Buscar en la tienda</label><input id="zp-q" name="q" value="<?php echo esc_attr($q); ?>" placeholder="Ej: Sauvage, 212, Lattafa…"></div>
  <button class="zp-boton chico">Buscar</button>
</form>
<?php if ($q !== '') : ?>
  <?php zp_form('stock', false, 'data-ajax="stock"'); ?>
  <input type="hidden" name="q" value="<?php echo esc_attr($q); ?>">
  <div class="zp-tabla"><table>
    <thead><tr><th>Foto</th><th>Producto</th><th>Tamaño</th><th class="num">Precio</th><th>Disponible</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($filas as $f) :
        $hay = $f['stock'] !== 'outofstock';
        $img = get_post_thumbnail_id($f['id']) ?: get_post_thumbnail_id($f['padre']); ?>
      <tr><td><?php if ($img) : ?><img class="zp-foto" src="<?php echo esc_url(wp_get_attachment_image_url($img, 'medium')); ?>"
            data-grande="<?php echo esc_url(wp_get_attachment_image_url($img, 'large')); ?>" alt="<?php echo esc_attr($f['nombre']); ?>" loading="lazy">
          <?php else : ?><span class="zp-peque">sin foto</span><?php endif; ?></td>
        <td><?php echo esc_html($f['nombre']); ?></td><td><?php echo esc_html($f['tamano'] ?: '—'); ?></td>
        <td class="num"><?php echo esc_html(zp_pesos($f['precio'])); ?></td>
        <td style="white-space:nowrap"><?php echo $hay ? '<span class="zp-chip verde">Disponible</span>' : '<span class="zp-chip rojo">Agotado</span>'; ?>
          <button class="zp-boton claro chico" style="margin-left:6px;padding:4px 10px;font-size:13px" name="cambio" value="<?php echo (int) $f['id'] . ($hay ? ':agotado' : ':disponible'); ?>">
            <?php echo $hay ? 'Marcar agotado' : 'Marcar disponible'; ?></button></td>
        <td><?php if (current_user_can('edit_post', $f['padre'])) : ?><a class="zp-peque" href="<?php echo esc_url(get_edit_post_link($f['padre'])); ?>">editar en WordPress</a>
          <?php else : ?><a class="zp-peque" target="_blank" rel="noopener" href="<?php echo esc_url(get_permalink($f['padre'])); ?>">ver en la página</a><?php endif; ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$filas) : ?><tr><td colspan="6">No encontré “<?php echo esc_html($q); ?>”.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  </form>
<?php endif; ?>
<?php endif; ?>
