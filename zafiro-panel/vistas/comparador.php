<?php if (!defined('ABSPATH')) { exit; }
$res = zp_leer('comparacion');
$tipos = '.xlsx,.xlsm,.csv,.pdf,.docx,.txt'; ?>
<h1>Comparar proveedores</h1>
<p class="zp-sub">Sube lo que necesitan y las listas de los proveedores (Excel, PDF, Word o texto). El panel arma el cuadro con el precio de cada uno y avisa de los productos que no están en la página.</p>

<?php zp_form('comparar', true, 'class="zp-caja" data-pdf'); ?>
  <h2>1. Lo que necesitamos <span class="zp-peque" style="font-weight:400">(opcional)</span></h2>
  <div class="zp-lista" style="margin-bottom:22px">
    <label for="zp-pedido-texto">Escríbanlo o péguenlo aquí, un perfume por renglón (si quieren, con la cantidad: “Sauvage EDP 100ml x2”)</label>
    <textarea id="zp-pedido-texto" name="pedido_texto" rows="4" placeholder="Sauvage Dior EDP 100ml x2&#10;CK One 200ml x3&#10;Good Girl 80ml"></textarea>
    <div class="zp-archivo-opcional"><span class="zp-peque">o suban un archivo:</span>
      <input type="file" name="pedido" accept="<?php echo esc_attr($tipos); ?>"><textarea name="texto_pdf_pedido" hidden></textarea></div>
    <span class="zp-peque">Si no ponen nada aquí, el panel compara todo lo que traen los proveedores.</span>
  </div>

  <h2>2. Listas de los proveedores</h2>
  <?php $lt = zp_leer('lista_tienda'); if ($lt) : ?>
    <label class="zp-check" style="margin-bottom:10px"><input type="checkbox" name="incluir_lista" value="1">
      Incluir nuestra lista de precios cargada: <b><?php echo esc_html($lt['nombre']); ?></b> (<?php echo esc_html(mysql2date('j M', $lt['fecha'])); ?>)</label>
  <?php endif; ?>
  <p class="zp-peque" style="margin-top:-6px">Para cada proveedor: peguen el mensaje de WhatsApp en el recuadro, suban el archivo (Excel, PDF, Word o texto) o suban las fotos de la lista. Con las fotos, el texto que se lee aparece en el recuadro para que lo revisen antes de comparar.</p>
  <?php ob_start(); ?>
    <div class="zp-proveedor">
      <div class="zp-fila" style="align-items:center;margin-bottom:8px">
        <div class="zp-corto"><input name="proveedor[]" value="%NOMBRE%" placeholder="Nombre del proveedor" aria-label="Proveedor"></div>
        <span></span>
        <button type="button" class="zp-boton claro chico" data-quitar>Quitar</button>
      </div>
      %GUARDADA%
      <textarea name="texto_lista[]" rows="4" placeholder="Peguen aquí la lista o el mensaje del proveedor&#10;Ej: Sauvage Dior EDP 100ml 520.000&#10;CK One 200ml 145mil"></textarea>
      <div class="zp-archivo-opcional"><span class="zp-peque">o suban un archivo:</span>
        <input type="file" name="archivo[]" accept="<?php echo esc_attr($tipos); ?>"><textarea name="texto_pdf[]" hidden></textarea></div>
      <div class="zp-archivo-opcional"><span class="zp-peque">o fotos de la lista:</span>
        <input type="file" accept="image/*" multiple data-fotos aria-label="Fotos de la lista">
        <span class="zp-peque zp-ocr-estado"></span></div>
    </div>
  <?php $molde = ob_get_clean(); ?>
  <div id="zp-listas">
    <?php $guardadas = zp_leer('listas_prov') ?: [];
    $provs_form = $guardadas ? array_keys($guardadas) : ['Victor', 'Brandon', 'David'];
    foreach ($provs_form as $n) {
        $g = $guardadas[$n] ?? null;
        $aviso = !empty($g['items']) ? '<div class="zp-aviso ok" style="padding:6px 10px;margin:0 0 8px">Lista guardada: <b>' . esc_html($g['origen']) . '</b> · '
            . esc_html(mysql2date('j M, g:i a', $g['fecha'])) . ' · ' . count($g['items']) . ' renglones. Se usa sola; si llega una nueva, péguenla o súbanla y la reemplaza.</div>' : '';
        echo str_replace(['%NOMBRE%', '%GUARDADA%'], [esc_attr($n), $aviso], $molde);
    } ?>
  </div>
  <template id="zp-molde"><?php echo str_replace(['%NOMBRE%', '%GUARDADA%'], '', $molde); ?></template>
  <div class="zp-fila" style="margin-top:6px">
    <button type="button" class="zp-boton claro chico" data-agregar-lista>+ Agregar otro proveedor</button>
    <span></span>
    <button class="zp-boton oro chico">Comparar</button>
  </div>
</form>

<?php if ($res) :
    $provs = $res['proveedores']; ?>
  <?php foreach ($res['avisos'] as $a) : ?><div class="zp-aviso error"><?php echo esc_html($a); ?></div><?php endforeach; ?>
  <?php if (!empty($res['volvieron'])) : ?>
    <div class="zp-aviso ok"><b><?php echo (int) $res['volvieron']; ?></b> <?php echo $res['volvieron'] === 1 ? 'perfume agotado ya lo tiene' : 'perfumes agotados ya los tiene'; ?> algún proveedor otra vez.
      <a href="<?php echo esc_url(zp_url('agotados')); ?>">Ver agotados</a></div>
  <?php endif; ?>
  <?php if (!empty($res['nuevos'])) : ?>
    <div class="zp-aviso info">Hay <b><?php echo (int) $res['nuevos']; ?></b> <?php echo $res['nuevos'] === 1 ? 'producto nuevo' : 'productos nuevos'; ?> en estas listas que no están en la página.
      <a href="<?php echo esc_url(zp_url('nuevos')); ?>">Revisarlos</a></div>
  <?php endif; ?>
  <p class="zp-peque" style="margin:0 0 14px"><?php echo esc_html(mysql2date('j M Y, g:i a', $res['fecha'])); ?> ·
    <?php echo esc_html(implode(' · ', array_map(function ($p, $n) { return "$p: $n renglones"; }, array_keys($res['conteo']), $res['conteo']))); ?></p>

  <?php if (!empty($res['pedido'])) :
      $sin = count(array_filter($res['pedido'], function ($p) { return !$p['proveedor']; })); ?>
  <div class="zp-fila" style="margin-bottom:12px;align-items:center">
    <div><h2 style="margin:0">Cuadro del pedido</h2>
      <span class="zp-peque"><?php echo (int) $res['pedido_total']; ?> productos pedidos<?php echo $sin ? ' · ' . $sin . ' sin proveedor' : ''; ?> · el más barato de cada uno en verde</span></div>
    <?php zp_form('comparar_excel', false, 'class="zp-chico"'); ?><input type="hidden" name="pedido" value="1"><button class="zp-boton chico">Descargar cuadro</button></form>
  </div>
  <div class="zp-tabla" style="margin-bottom:28px">
  <table>
    <thead><tr><th>Lo que necesitamos</th><th class="num">Cant.</th><th class="num">ml</th>
      <?php foreach ($provs as $p) : ?><th class="num"><?php echo esc_html($p); ?></th><?php endforeach; ?>
      <th>Comprar a</th><th class="num">Ahorro</th></tr></thead>
    <tbody>
    <?php foreach ($res['pedido'] as $p) : $varios = count($p['precios']) > 1; ?>
      <tr>
        <td><?php echo esc_html($p['pedido']); ?>
          <?php if ($p['textos']) : ?><details><summary>cómo lo escribe cada uno</summary><?php foreach ($p['textos'] as $t) : ?><div class="zp-peque"><?php echo esc_html($t); ?></div><?php endforeach; ?></details><?php endif; ?></td>
        <td class="num"><?php echo $p['cantidad'] ? (int) $p['cantidad'] : ''; ?></td>
        <td class="num"><?php echo $p['ml'] ? (int) $p['ml'] : '—'; ?></td>
        <?php foreach ($provs as $prov) : ?>
          <td class="num <?php echo ($p['proveedor'] === $prov) ? 'mejor' : ''; ?>"><?php echo isset($p['precios'][$prov]) ? esc_html(zp_pesos($p['precios'][$prov])) : '<span class="zp-peque">—</span>'; ?></td>
        <?php endforeach; ?>
        <td><?php if (!$p['proveedor']) : ?><span class="zp-chip rojo">nadie lo tiene</span>
            <?php else : ?><span class="zp-chip verde"><?php echo esc_html($p['proveedor']); ?></span><?php endif; ?></td>
        <td class="num"><?php echo $varios && $p['ahorro'] ? esc_html(zp_pesos($p['ahorro'] * max(1, (int) $p['cantidad']))) : ''; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php endif; ?>

  <details <?php echo empty($res['pedido']) ? 'open' : ''; ?>>
  <summary style="font-size:15px;color:var(--tinta);margin-bottom:10px"><b>Comparación completa</b> · <?php echo count($res['grupos']); ?> perfumes distintos en todas las listas</summary>
  <div class="zp-fila" style="margin-bottom:12px;align-items:center">
    <input placeholder="Buscar perfume…" class="zp-corto" data-filtrar="#zp-tabla-comp">
    <span></span>
    <?php zp_form('comparar_excel', false, 'class="zp-chico"'); ?><button class="zp-boton claro chico">Descargar todo</button></form>
  </div>
  <div class="zp-tabla">
  <table id="zp-tabla-comp">
    <thead><tr><th>Perfume</th><th class="num">ml</th>
      <?php foreach ($provs as $p) : ?><th class="num"><?php echo esc_html($p); ?></th><?php endforeach; ?>
      <th>Más barato</th><th class="num">Diferencia</th></tr></thead>
    <tbody>
    <?php foreach ($res['grupos'] as $g) : $varios = count($g['precios']) > 1; ?>
      <tr>
        <td><?php echo esc_html($g['nombre']); ?>
          <details><summary>cómo lo escribe cada uno</summary><?php foreach ($g['textos'] as $t) : ?><div class="zp-peque"><?php echo esc_html($t); ?></div><?php endforeach; ?></details></td>
        <td class="num"><?php echo $g['ml'] ? (int) $g['ml'] : '—'; ?></td>
        <?php foreach ($provs as $p) : ?>
          <td class="num <?php echo ($varios && $p === $g['proveedor']) ? 'mejor' : ''; ?>"><?php echo isset($g['precios'][$p]) ? esc_html(zp_pesos($g['precios'][$p])) : ''; ?></td>
        <?php endforeach; ?>
        <td><?php if ($varios) : ?><span class="zp-chip verde"><?php echo esc_html($g['proveedor']); ?></span><?php else : ?><span class="zp-chip gris">solo <?php echo esc_html($g['proveedor']); ?></span><?php endif; ?></td>
        <td class="num"><?php echo $g['ahorro'] ? esc_html(zp_pesos($g['ahorro'])) : ''; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  </details>
<?php endif; ?>
