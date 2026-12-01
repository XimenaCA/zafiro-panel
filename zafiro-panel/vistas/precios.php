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
    $cuenta = ['seguro' => 0, 'revisar' => 0, 'nada' => 0];
    foreach ($pend['filas'] as $f) {
        $cuenta[$f['nivel'] ?? ($f['tienda'] ? 'seguro' : 'nada')]++;
    }
    $ver = $cuenta['revisar'] ? 'revisar' : 'seguro'; ?>
  <?php zp_form('precios_aplicar', false, 'data-cambios'); ?>
  <input type="hidden" name="cambios_json" value="[]">
  <h2 style="margin:0 0 4px">2. Revisa y sube</h2>
  <p class="zp-peque" style="margin:0 0 12px"><?php echo esc_html($pend['archivo']); ?> · <?php echo count($pend['filas']); ?> renglones (sin licores<?php echo !empty($pend['descartados']) ? ' y sin ' . (int) $pend['descartados'] . ' descartados antes' : ''; ?>). <b>Nada cambia en la página hasta el último paso.</b></p>
  <div class="zp-pasos">
    <div><b>Paso 1 · Para revisar (<?php echo (int) $cuenta['revisar']; ?>)</b><span>Miren la foto y escojan cuál producto de la página es. Si no está, escojan “Ninguno”. El panel lo recuerda para la próxima lista.</span></div>
    <div><b>Paso 2 · Seguros (<?php echo (int) $cuenta['seguro']; ?>)</b><span>Ya están marcados los que cambian de precio. Solo desmarquen alguno si no quieren subirlo.</span></div>
    <div><b>Paso 3 · Subir</b><span>Abajo, en la barra verde, “Subir a la página”. Sale un aviso con cuántos precios se cambiaron.</span></div>
  </div>

  <div class="zp-fila" style="margin-bottom:10px;align-items:center">
    <nav class="zp-pestanas">
      <a href="#" data-ver-nivel="revisar" class="<?php echo $ver === 'revisar' ? 'activo' : ''; ?>">Para revisar (<?php echo (int) $cuenta['revisar']; ?>)</a>
      <a href="#" data-ver-nivel="seguro" class="<?php echo $ver === 'seguro' ? 'activo' : ''; ?>">Seguros (<?php echo (int) $cuenta['seguro']; ?>)</a>
      <a href="#" data-ver-nivel="nada">No están en la página (<?php echo (int) $cuenta['nada']; ?>)</a>
    </nav>
    <input placeholder="Buscar…" class="zp-corto" data-filtrar="#zp-tabla-precios">
  </div>
  <div class="zp-nota-nada zp-fila" style="display:none;align-items:center;margin-bottom:10px">
    <p class="zp-peque" style="margin:0">Estos vienen en la lista pero <b>no están en la página</b>. Si no los van a traer (por ejemplo, hace mucho no llegan), denle <b>Descartar</b> y no vuelven a salir. Si alguno sí está en la página, búsquenlo en el recuadro.</p>
    <button type="button" class="zp-boton claro chico" data-descartar-todos>Descartar todos los que se ven</button>
  </div>
  <div class="zp-tabla"><table id="zp-tabla-precios" data-nivel-activo="<?php echo esc_attr($ver); ?>">
    <thead><tr><th><input type="checkbox" data-marcar-todo aria-label="Marcar todos los que se ven"></th>
      <th>En la lista</th><th>En la página</th><th class="num">Costo</th><th class="num">Precio actual</th><th class="num">Precio nuevo</th></tr></thead>
    <tbody>
    <?php foreach ($pend['filas'] as $i => $f) :
        $nivel = $f['nivel'] ?? ($f['tienda'] ? 'seguro' : 'nada');
        $t = $f['tienda'];
        $agotado = $t && ($t['stock'] ?? '') === 'outofstock';
        $marcar = $nivel === 'seguro' && (int) $f['actual'] !== (int) $f['nuevo'] && !$agotado; ?>
      <tr data-nivel="<?php echo esc_attr($nivel); ?>" <?php echo $nivel !== $ver ? 'style="display:none"' : ''; ?>>
        <td><input type="checkbox" class="zp-marca-fila" data-i="<?php echo (int) $i; ?>" <?php checked($marcar); ?>></td>
        <td><?php echo esc_html($f['texto']); ?></td>
        <td>
          <?php if ($nivel === 'nada') : ?>
            <span class="zp-chip gris">no está en la página</span>
            <button type="button" class="zp-boton claro chico" data-descartar="<?php echo (int) $i; ?>" style="padding:3px 10px;font-size:13px">Descartar</button>
          <?php else : ?>
            <div style="display:flex;gap:10px;align-items:flex-start">
            <?php $foto_ini = $nivel === 'seguro' ? zp_foto($t['id'], $t['padre']) : ''; ?>
            <img class="zp-foto zp-foto-mini" data-i="<?php echo (int) $i; ?>" src="<?php echo esc_url($foto_ini ?: 'data:,'); ?>" alt="<?php echo esc_attr($nivel === 'seguro' ? $t['nombre'] : ''); ?>" <?php echo $foto_ini ? '' : 'style="visibility:hidden"'; ?>>
            <div style="flex:1">
            <select class="zp-opcion" data-i="<?php echo (int) $i; ?>" data-original="<?php echo $nivel === 'seguro' ? (int) $t['id'] : ''; ?>" aria-label="Producto de la página">
              <?php if ($nivel === 'revisar') : ?><option value="">— ¿Cuál es? Escojan —</option><?php endif; ?>
              <?php foreach ($f['opciones'] as $o) : ?>
                <option value="<?php echo (int) $o['id']; ?>" data-img="<?php echo esc_url(zp_foto($o['id'], $o['padre'])); ?>" data-agotado="<?php echo ($o['stock'] ?? '') === 'outofstock' ? 1 : 0; ?>" <?php selected($nivel === 'seguro' && (int) $o['id'] === (int) $t['id']); ?>>
                  <?php echo esc_html($o['nombre'] . ($o['tamano'] ? ' · ' . $o['tamano'] : '') . ' · ' . zp_pesos($o['precio']) . (($o['stock'] ?? '') === 'outofstock' ? ' · AGOTADO' : '')); ?></option>
              <?php endforeach; ?>
              <option value="0">Ninguno: no está en la página</option>
            </select>
            <?php if (!empty($f['recordado'])) : ?><span class="zp-peque">✓ confirmado antes</span><?php endif; ?>
            <?php if ($agotado && $nivel === 'seguro') : ?><span class="zp-chip rojo">agotado en la página</span><?php endif; ?>
            <div class="zp-estado-fila zp-peque" data-i="<?php echo (int) $i; ?>"></div>
            </div></div>
          <?php endif; ?>
          <?php if ($nivel !== 'seguro') : ?>
            <input class="zp-buscar-prod" list="zp-catalogo" data-i="<?php echo (int) $i; ?>" placeholder="Buscar el producto en la página…" style="margin-top:6px;min-height:34px;padding:4px 8px">
          <?php endif; ?>
        </td>
        <td class="num"><?php echo esc_html(zp_pesos($f['costo'])); ?></td>
        <td class="num"><?php echo $nivel === 'seguro' ? esc_html(zp_pesos($f['actual'])) : '—'; ?></td>
        <td class="num"><input class="zp-precio" data-i="<?php echo (int) $i; ?>" value="<?php echo (int) $f['nuevo']; ?>" inputmode="numeric"></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <datalist id="zp-catalogo">
    <?php foreach (zp_catalogo() as $c) : ?>
      <option data-id="<?php echo (int) $c['id']; ?>" value="<?php echo esc_attr($c['nombre'] . ($c['tamano'] ? ' · ' . $c['tamano'] : '') . ' · #' . $c['id']); ?>"></option>
    <?php endforeach; ?>
  </datalist>
  <div class="zp-barra-fija">
    <span id="zp-resumen">Calculando…</span>
    <button class="zp-boton oro">Subir a la página</button>
  </div>
  </form>
  <?php zp_form('precios_descartar', false, 'style="margin:12px 0 80px"'); ?><button class="zp-boton claro chico">Descartar esta lista</button></form>
<?php endif; ?>
