<?php if (!defined('ABSPATH')) { exit; }
$pend = zp_leer('precios_pendiente'); ?>
<h1>Subir lista y ajustar precios</h1>
<p class="zp-sub">Sube la lista con el costo de cada perfume. El panel calcula el precio de la página y te muestra los cambios antes de subirlos.</p>

<div class="zp-rejilla" style="margin-bottom:20px">
  <div class="zp-caja" style="margin:0">
    <h2>Cómo se calcula</h2>
    <table>
      <tr><td>Costo hasta $500.000</td><td class="num">+ $30.000</td></tr>
      <tr><td>De $500.000 hasta $1.000.000</td><td class="num">+ $50.000</td></tr>
      <tr><td>De $1.000.000 en adelante</td><td class="num">+ $100.000</td></tr>
    </table>
  </div>
  <?php zp_form('precios_subir', true, 'class="zp-caja" style="margin:0" data-pdf'); ?>
    <h2>1. Sube la lista</h2>
    <label for="zp-archivo">Archivo (Excel, PDF, Word o texto)</label>
    <input id="zp-archivo" type="file" name="archivo" accept=".xlsx,.xlsm,.csv,.pdf,.docx,.txt" required>
    <textarea name="texto_pdf[]" hidden></textarea>
    <div style="height:12px"></div>
    <button class="zp-boton oro">Calcular precios</button>
  </form>
</div>

<?php if ($pend) :
    $hallados = array_filter($pend['filas'], function ($f) { return $f['tienda']; }); ?>
  <?php zp_form('precios_aplicar', false, 'data-cambios'); ?>
  <input type="hidden" name="cambios_json" value="[]">
  <div class="zp-fila" style="margin-bottom:12px;align-items:center">
    <div><h2 style="margin:0">2. Revisa y sube</h2>
      <span class="zp-peque"><?php echo esc_html($pend['archivo']); ?> · <?php echo count($pend['filas']); ?> renglones ·
        <?php echo count($hallados); ?> encontrados en la tienda · <?php echo count($pend['filas']) - count($hallados); ?> sin encontrar ·
        los agotados quedan sin marcar y no se cambia si están agotados o disponibles</span></div>
    <input placeholder="Buscar…" class="zp-corto" data-filtrar="#zp-tabla-precios">
    <button class="zp-boton oro chico" <?php disabled(!$hallados); ?>>Subir precios marcados</button>
  </div>
  <div class="zp-tabla"><table id="zp-tabla-precios">
    <thead><tr><th><input type="checkbox" checked data-marcar-todo aria-label="Marcar todos"></th>
      <th>En la lista</th><th>En la tienda</th><th class="num">Costo</th><th class="num">Precio actual</th><th class="num">Precio nuevo</th></tr></thead>
    <tbody>
    <?php foreach ($pend['filas'] as $i => $f) : $t = $f['tienda']; ?>
      <tr>
        <?php $agotado = $t && ($t['stock'] ?? '') === 'outofstock'; ?>
        <td><?php if ($t) : ?><input type="checkbox" class="zp-marca-fila" data-i="<?php echo (int) $i; ?>" <?php checked((int) $f['actual'] !== (int) $f['nuevo'] && !$agotado); ?>><?php endif; ?></td>
        <td><?php echo esc_html($f['texto']); ?></td>
        <td><?php if ($t) : ?><?php echo esc_html($t['nombre']); ?> <?php if ($t['tamano']) : ?><span class="zp-chip"><?php echo esc_html($t['tamano']); ?></span><?php endif; ?>
            <?php if ($agotado) : ?><span class="zp-chip rojo">agotado en la página</span><?php endif; ?>
            <?php else : ?><span class="zp-chip gris">no está en la tienda</span><?php endif; ?></td>
        <td class="num"><?php echo esc_html(zp_pesos($f['costo'])); ?></td>
        <td class="num"><?php echo esc_html(zp_pesos($f['actual'])); ?></td>
        <td class="num"><?php if ($t) : ?><input class="zp-precio" data-i="<?php echo (int) $i; ?>" value="<?php echo (int) $f['nuevo']; ?>" inputmode="numeric"><?php else : echo esc_html(zp_pesos($f['nuevo'])); endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  </form>
  <?php zp_form('precios_descartar', false, 'style="margin-top:12px"'); ?><button class="zp-boton claro chico">Descartar esta lista</button></form>
<?php endif; ?>
