<?php if (!defined('ABSPATH')) { exit; }
$estados = zp_bono_estados();
$colores = ['activo' => 'verde', 'usado' => 'gris', 'vencido' => 'rojo', 'desactivado' => 'rojo'];
$uno = ['activo' => 'Activo', 'usado' => 'Usado', 'vencido' => 'Vencido', 'desactivado' => 'Desactivado'];

if (!empty($_GET['nuevo'])) :
    $f = get_transient('zp_bono_form_' . get_current_user_id()) ?: [];
    delete_transient('zp_bono_form_' . get_current_user_id()); ?>
<h1>Crear bono de regalo</h1>
<p class="zp-sub">El panel hace la tarjeta y el código. Vence en un año.</p>
<?php zp_form('bono_nuevo', false, 'class="zp-caja" style="max-width:640px"'); ?>
  <div class="zp-fila">
    <div><label for="zp-b-para">¿Para quién es?</label><input id="zp-b-para" name="para" maxlength="60" required value="<?php echo esc_attr($f['para'] ?? ''); ?>"></div>
    <div><label for="zp-b-monto">Monto</label><input id="zp-b-monto" name="monto" inputmode="numeric" placeholder="Ej: 200.000" required value="<?php echo !empty($f['monto']) ? esc_attr(number_format($f['monto'], 0, ',', '.')) : ''; ?>"></div>
  </div>
  <div style="height:14px"></div>
  <label for="zp-b-de">De parte de (opcional, sale en la tarjeta)</label><input id="zp-b-de" name="de" maxlength="60" value="<?php echo esc_attr($f['de'] ?? ''); ?>">
  <div style="height:14px"></div>
  <div class="zp-fila">
    <div><label for="zp-b-tel">Celular</label><input id="zp-b-tel" name="tel" type="tel" value="<?php echo esc_attr($f['tel'] ?? ''); ?>"></div>
    <div><label for="zp-b-email">Correo</label><input id="zp-b-email" name="email" type="email" value="<?php echo esc_attr($f['email'] ?? ''); ?>"></div>
  </div>
  <p class="zp-peque">Con uno de los dos basta. Ahí se envía el bono.</p>
  <button class="zp-boton oro">Crear bono</button>
  <a class="zp-boton claro" href="<?php echo esc_url(zp_url('bonos')); ?>">Volver</a>
</form>

<?php elseif ($c = zp_bono((int) ($_GET['id'] ?? 0))) :
    $estado = zp_bono_estado($c);
    $saldo = (float) $c->get_amount('edit');
    try {
        $tarjeta = zp_bono_tarjeta($c);
    } catch (Throwable $e) {
        $tarjeta = '';
        printf('<div class="zp-aviso error">No pude hacer la tarjeta: %s</div>', esc_html($e->getMessage()));
    } ?>
<p><a href="<?php echo esc_url(zp_url('bonos')); ?>">← Todos los bonos</a></p>
<h1>Bono para <?php echo esc_html($c->get_meta('_zp_para')); ?> <span class="zp-chip <?php echo esc_attr($colores[$estado]); ?>"><?php echo esc_html($uno[$estado]); ?></span></h1>
<p class="zp-sub">Código <b><?php echo esc_html(zp_bono_codigo($c)); ?></b> · vence el <?php echo esc_html(zp_bono_vence($c)); ?></p>
<div class="zp-bono">
  <div>
    <?php if ($tarjeta) : ?><img src="<?php echo esc_url($tarjeta); ?>" alt="Tarjeta del bono de regalo"><?php endif; ?>
  </div>
  <div>
    <div class="zp-caja">
      <div class="zp-peque">Le queda</div>
      <b style="font-size:28px"><?php echo esc_html(zp_pesos($saldo)); ?></b>
      <?php if ($saldo < (float) $c->get_meta('_zp_bono')) : ?><span class="zp-peque">de <?php echo esc_html(zp_pesos($c->get_meta('_zp_bono'))); ?></span><?php endif; ?>
      <p class="zp-peque" style="margin:8px 0 0"><?php echo esc_html(implode(' · ', array_filter([$c->get_meta('_zp_de') ? 'De parte de ' . $c->get_meta('_zp_de') : '', $c->get_meta('_zp_tel'), $c->get_meta('_zp_email')]))); ?></p>
    </div>
    <?php if ($tarjeta && $estado === 'activo') : ?>
    <?php [$texto_envio, $color_envio, $por_wa] = zp_bono_envio($c);
    $envio = $c->get_meta('_zp_envio');
    $email = $c->get_meta('_zp_email'); ?>
    <div class="zp-caja"><h2>Enviar el bono <span class="zp-chip <?php echo esc_attr($color_envio); ?>"><?php echo esc_html($texto_envio); ?></span></h2>
      <?php if ($envio === 'correo') : ?>
        <div class="zp-aviso info"><b>¿Le llegó el correo?</b> Confírmenlo con el cliente.
          <?php zp_form('bono', false, 'class="zp-ped-botones" style="padding:8px 0 0"'); ?><input type="hidden" name="id" value="<?php echo (int) $c->get_id(); ?>">
            <button class="zp-boton chico" name="hacer" value="llego">Sí le llegó</button>
            <button class="zp-boton claro chico" name="hacer" value="nollego">No le llegó</button></form></div>
      <?php elseif ($envio === 'fallo') : ?>
        <div class="zp-aviso error"><b>El correo no le llegó.</b> Este bono se debe enviar por WhatsApp.</div>
      <?php endif; ?>
      <div class="zp-ped-botones" style="padding:0;align-items:flex-end">
        <?php zp_form('bono', false, 'target="_blank" class="zp-ped-precio" onsubmit="setTimeout(function(){location.reload()},4000)"'); ?><input type="hidden" name="id" value="<?php echo (int) $c->get_id(); ?>">
          <?php if (!$c->get_meta('_zp_tel')) : ?><label style="width:170px">Celular<input name="tel" type="tel" required></label><?php endif; ?>
          <button class="zp-boton <?php echo $por_wa || !$email ? 'oro' : 'claro'; ?>" name="hacer" value="whatsapp">Enviar por WhatsApp</button></form>
        <?php if ($email) : zp_form('bono'); ?><input type="hidden" name="id" value="<?php echo (int) $c->get_id(); ?>"><button class="zp-boton <?php echo $por_wa || $envio ? 'claro' : 'oro'; ?>" name="hacer" value="correo"><?php echo $envio === 'correo' || $envio === 'fallo' ? 'Reenviar correo' : 'Enviar por correo'; ?></button></form><?php endif; ?>
        <a class="zp-boton claro" download="bono-zafiro.jpg" href="<?php echo esc_url($tarjeta); ?>">Descargar tarjeta</a>
      </div></div>
    <div class="zp-caja"><h2>Lo usó por WhatsApp o en el local</h2>
      <?php zp_form('bono', false, 'class="zp-fila"'); ?><input type="hidden" name="id" value="<?php echo (int) $c->get_id(); ?>">
        <div><label for="zp-b-usado">¿Cuánto usó?</label><input id="zp-b-usado" name="usado" inputmode="numeric" required value="<?php echo esc_attr(number_format($saldo, 0, ',', '.')); ?>"></div>
        <button class="zp-boton" name="hacer" value="redimir">Marcar como usado</button>
      </form>
      <p class="zp-peque" style="margin-bottom:0">Si usó menos, el resto le queda guardado en el mismo código.</p></div>
    <?php endif; ?>
    <?php if ($estado !== 'usado') : ?>
      <?php zp_form('bono'); ?><input type="hidden" name="id" value="<?php echo (int) $c->get_id(); ?>">
        <?php if ($estado === 'desactivado') : ?><button class="zp-boton claro" name="hacer" value="activar">Activar otra vez</button>
        <?php else : ?><button class="zp-boton claro" name="hacer" value="desactivar" onclick="return confirm('¿Desactivar este bono? El código deja de servir en la página.')">Desactivar bono</button><?php endif; ?>
      </form>
    <?php endif; ?>
    <div class="zp-caja" style="margin-top:20px"><h2>Historial</h2>
      <?php foreach (array_reverse($c->get_meta('_zp_historia') ?: []) as [$cuando, $texto, $quien]) : ?>
        <div class="zp-peque"><?php echo esc_html(mysql2date('j M Y, g:i a', $cuando) . ' · ' . $texto . ($quien ? ' · ' . $quien : '')); ?></div>
      <?php endforeach; ?></div>
  </div>
</div>

<?php else :
    $ver = sanitize_key($_GET['ver'] ?? '');
    $ver = isset($estados[$ver]) ? $ver : 'activo';
    $por = array_fill_keys(array_keys($estados), []);
    foreach (zp_bonos() as $b) {
        $por[zp_bono_estado($b)][] = $b;
    } ?>
<div class="zp-fila" style="align-items:center;margin-bottom:20px">
  <div><h1>Bonos de regalo</h1><p class="zp-sub" style="margin:0">Creen un bono, envíenlo y miren cuáles siguen activos.</p></div>
  <a class="zp-boton oro chico" href="<?php echo esc_url(zp_url('bonos', ['nuevo' => 1])); ?>">+ Crear bono</a>
</div>
<?php if (!wc_coupons_enabled()) : ?><div class="zp-aviso error">Los cupones están apagados en WooCommerce, así que los códigos no sirven en la página. Se encienden en WooCommerce → Ajustes → General.</div><?php endif; ?>
<div class="zp-fila" style="align-items:center;margin-bottom:16px">
  <div class="zp-pestanas" style="flex-wrap:wrap">
    <?php foreach ($estados as $k => $n) : ?><a class="<?php echo $k === $ver ? 'activo' : ''; ?>" href="<?php echo esc_url(zp_url('bonos', ['ver' => $k])); ?>"><?php echo esc_html($n . ' (' . count($por[$k]) . ')'); ?></a><?php endforeach; ?>
  </div>
  <input class="zp-corto" aria-label="Buscar bono" placeholder="Nombre, código, celular…" data-filtrar="#zp-tabla-bonos">
</div>
<?php if (!$por[$ver]) : ?><div class="zp-caja">No hay bonos aquí.</div>
<?php else : ?>
<div class="zp-tabla"><table id="zp-tabla-bonos">
  <thead><tr><th>Para</th><th>Código</th><th>Contacto</th><th class="num">Valor</th><th class="num">Le queda</th><th>Vence</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($por[$ver] as $b) : ?>
    <tr><td><b><?php echo esc_html($b->get_meta('_zp_para')); ?></b><?php if ($b->get_meta('_zp_de')) : ?><div class="zp-peque">de <?php echo esc_html($b->get_meta('_zp_de')); ?></div><?php endif; ?></td>
      <td style="white-space:nowrap"><?php echo esc_html(zp_bono_codigo($b)); ?></td>
      <td class="zp-peque"><?php echo esc_html(implode(' · ', array_filter([$b->get_meta('_zp_tel'), $b->get_meta('_zp_email')]))); ?><?php if ($ver === 'activo') : [$t, $col] = zp_bono_envio($b); ?><br><span class="zp-chip <?php echo esc_attr($col); ?>"><?php echo esc_html($t); ?></span><?php endif; ?></td>
      <td class="num"><?php echo esc_html(zp_pesos($b->get_meta('_zp_bono'))); ?></td>
      <td class="num"><b><?php echo esc_html(zp_pesos($b->get_amount('edit'))); ?></b></td>
      <td class="zp-peque"><?php echo esc_html(zp_bono_vence($b)); ?></td>
      <td><a class="zp-boton claro chico" href="<?php echo esc_url(zp_url('bonos', ['id' => $b->get_id()])); ?>">Abrir</a></td></tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
<?php endif; ?>
