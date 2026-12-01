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
    <?php $lt = zp_leer('lista_tienda'); if ($lt) : ?>
      <p class="zp-peque" style="margin-top:-6px">Lista cargada: <b><?php echo esc_html($lt['nombre']); ?></b> (<?php echo esc_html(mysql2date('j M Y, g:i a', $lt['fecha'])); ?>). Cuando llegue la nueva, súbanla aquí y reemplaza a esta.</p>
    <?php endif; ?>
    <label for="zp-archivo">Archivo (Excel, PDF, Word o texto)</label>
    <input id="zp-archivo" type="file" name="archivo" accept=".xlsx,.xlsm,.csv,.pdf,.docx,.txt" required>
    <textarea name="texto_pdf[]" hidden></textarea>
    <div style="height:12px"></div>
    <button class="zp-boton oro">Calcular precios</button>
  </form>
</div>

<?php if ($pend) :
    $cuenta = ['seguro' => 0, 'revisar' => 0, 'nada' => 0];
    foreach ($pend['filas'] as $f) {
        $cuenta[$f['nivel'] ?? ($f['tienda'] ? 'seguro' : 'nada')]++;
    }
    $ver = $cuenta['revisar'] ? 'revisar' : 'seguro'; ?>
  <h2 style="margin:0 0 4px">2. Revisa y sube</h2>
  <p class="zp-peque" style="margin:0 0 12px">Nada cambia en la página hasta darle <b>“Subir a la página”</b> en la barra verde de abajo.</p>
  <div class="zp-caja zp-peque" style="padding:10px 14px">
    <b><?php echo esc_html($pend['archivo']); ?></b>: <?php echo (int) ($pend['total'] ?? count($pend['filas'])); ?> renglones →
    <b><?php echo (int) $cuenta['revisar']; ?></b> para revisar ·
    <b><?php echo (int) $cuenta['seguro']; ?></b> seguros ·
    <b><?php echo (int) $cuenta['nada']; ?></b> no están en la página
    <?php if (!empty($pend['descartados'])) : ?>· <b><?php echo (int) $pend['descartados']; ?></b> descartados antes<?php endif; ?>
    <?php if (!empty($pend['ignorados'])) : ?>· <b><?php echo (int) $pend['ignorados']; ?></b> licores e ignorados<?php endif; ?>
  </div>

  <?php if ($cuenta['nada']) : ?>
  <?php zp_form('precios_descartar_nada', false, 'class="zp-caja zp-fila" style="align-items:center;padding:12px 16px"'); ?>
    <span><b><?php echo (int) $cuenta['nada']; ?></b> productos de la lista <b>no están en la página</b>. Si no los van a traer, descártenlos y no vuelven a salir.</span>
    <button class="zp-boton claro chico">Descartar los <?php echo (int) $cuenta['nada']; ?></button>
  </form>
  <?php endif; ?>

  <?php zp_form('precios_aplicar', false, 'data-cambios'); ?>
  <input type="hidden" name="cambios_json" value="[]">
  <div class="zp-fila" style="margin-bottom:10px;align-items:center">
    <nav class="zp-pestanas">
      <a href="#" data-ver-nivel="revisar" class="<?php echo $ver === 'revisar' ? 'activo' : ''; ?>">1. Para revisar (<?php echo (int) $cuenta['revisar']; ?>)</a>
      <a href="#" data-ver-nivel="seguro" class="<?php echo $ver === 'seguro' ? 'activo' : ''; ?>">2. Seguros (<?php echo (int) $cuenta['seguro']; ?>)</a>
    </nav>
    <input placeholder="Buscar…" class="zp-corto" data-filtrar="#zp-tabla-precios">
  </div>
  <p class="zp-peque">Para revisar: escojan el producto correcto (o “Ninguno”). Seguros: ya van marcados los que cambian de precio.</p>
  <div class="zp-tabla"><table id="zp-tabla-precios">
    <thead><tr><th><input type="checkbox" data-marcar-todo aria-label="Marcar todos los que se ven"></th>
      <th>En la lista</th><th>En la página</th><th class="num">Costo</th><th class="num">Precio actual</th><th class="num">Precio nuevo</th></tr></thead>
    <tbody>
    <?php foreach ($pend['filas'] as $i => $f) :
        $nivel = $f['nivel'] ?? ($f['tienda'] ? 'seguro' : 'nada');
        if ($nivel === 'nada') {
            continue;
        }
        $t = $f['tienda'];
        $agotado = $t && ($t['stock'] ?? '') === 'outofstock';
        $marcar = $nivel === 'seguro' && (int) $f['actual'] !== (int) $f['nuevo'] && !$agotado; ?>
      <tr data-nivel="<?php echo esc_attr($nivel); ?>" <?php echo $nivel !== $ver ? 'style="display:none"' : ''; ?>>
        <td><input type="checkbox" class="zp-marca-fila" data-i="<?php echo (int) $i; ?>" <?php checked($marcar); ?>></td>
        <td><?php echo esc_html($f['texto']); ?></td>
        <td>
          <div style="display:flex;gap:10px;align-items:flex-start">
          <?php if ($nivel === 'revisar') : ?><img class="zp-foto zp-foto-mini" data-i="<?php echo (int) $i; ?>" src="data:," alt="" style="visibility:hidden"><?php endif; ?>
          <div style="flex:1">
          <select class="zp-opcion" data-i="<?php echo (int) $i; ?>" data-original="<?php echo $nivel === 'seguro' ? (int) $t['id'] : ''; ?>" aria-label="Producto de la página">
            <?php if ($nivel === 'revisar') : ?><option value="">— ¿Cuál es? Escojan —</option><?php endif; ?>
            <?php foreach ($f['opciones'] as $o) : ?>
              <option value="<?php echo (int) $o['id']; ?>" <?php if ($nivel === 'revisar') : ?>data-img="<?php echo esc_url(zp_foto($o['id'], $o['padre'])); ?>"<?php endif; ?> data-agotado="<?php echo ($o['stock'] ?? '') === 'outofstock' ? 1 : 0; ?>" <?php selected($nivel === 'seguro' && (int) $o['id'] === (int) $t['id']); ?>>
                <?php echo esc_html($o['nombre'] . ($o['tamano'] ? ' · ' . $o['tamano'] : '') . ' · ' . zp_pesos($o['precio']) . (($o['stock'] ?? '') === 'outofstock' ? ' · AGOTADO' : '')); ?></option>
            <?php endforeach; ?>
            <option value="0">Ninguno: no está en la página</option>
          </select>
          <?php if ($agotado && $nivel === 'seguro') : ?><span class="zp-chip rojo">agotado</span><?php endif; ?>
          <?php if ($nivel === 'revisar') : ?>
            <input class="zp-buscar-prod" data-i="<?php echo (int) $i; ?>" placeholder="¿No está arriba? Busquen aquí (ej: animale sport)" autocomplete="off" style="margin-top:6px;min-height:34px;padding:4px 8px">
            <div class="zp-resultados" data-i="<?php echo (int) $i; ?>"></div>
          <?php endif; ?>
          <div class="zp-estado-fila zp-peque" data-i="<?php echo (int) $i; ?>"></div>
          </div></div>
        </td>
        <td class="num"><?php echo esc_html(zp_pesos($f['costo'])); ?></td>
        <td class="num"><?php echo $nivel === 'seguro' ? esc_html(zp_pesos($f['actual'])) : '—'; ?></td>
        <td class="num"><input class="zp-precio" data-i="<?php echo (int) $i; ?>" value="<?php echo (int) $f['nuevo']; ?>" inputmode="numeric"></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="zp-barra-fija">
    <span id="zp-resumen">Calculando…</span>
    <button class="zp-boton oro">Subir a la página</button>
  </div>
  </form>
  <?php zp_form('precios_descartar', false, 'style="margin:12px 0 80px"'); ?><button class="zp-boton claro chico">Cancelar esta lista</button></form>
<?php endif; ?>
