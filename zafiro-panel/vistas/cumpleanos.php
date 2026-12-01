<?php if (!defined('ABSPATH')) { exit; }
$error = null;
$contactos = [];
try {
    $contactos = zp_contactos();
} catch (Throwable $e) {
    $error = $e->getMessage();
}
$registro = zp_registro();
$hoy = zp_hoy()->setTime(0, 0);
$activo = get_option('zp_cumple_activo');
$ultimo = get_option('zp_cumple_ultimo'); ?>
<h1>Cumpleaños</h1>
<p class="zp-sub">La tarjeta sale sola cada mañana (9:00 a. m.) a los clientes suscritos que cumplen ese día. Domingos y festivos no se abre: esos cumpleaños salen el día hábil anterior diciendo “mañana”.</p>
<?php if ($error) : ?><div class="zp-aviso error">No pude leer Omnisend: <?php echo esc_html($error); ?></div><?php endif; ?>
<?php if (!$activo) : ?><div class="zp-aviso info">El envío automático está <b>apagado</b>. Se enciende en <a href="<?php echo esc_url(zp_url('ajustes')); ?>">Ajustes</a> cuando el correo de Omnisend esté listo.</div><?php endif; ?>
<?php if ($ultimo) : ?><p class="zp-peque">Último envío: <?php echo esc_html(mysql2date('j M Y, g:i a', $ultimo['fecha'])); ?> ·
  <?php echo count(array_filter($ultimo['resultado'], function ($r) { return $r['estado'] === 'enviado'; })); ?> enviadas de <?php echo count($ultimo['resultado']); ?>.</p><?php endif; ?>

<div class="zp-rejilla">
<?php for ($i = 0; $i < 8; $i++) :
    $d = $hoy->modify("+$i day");
    $abierto = zp_abierto($d);
    $lista = $abierto ? zp_lista_del_dia($d, $contactos) : []; ?>
  <div class="zp-caja" style="margin:0">
    <div class="zp-fila" style="align-items:center;margin-bottom:8px">
      <h2 style="margin:0"><?php echo $i === 0 ? 'Hoy' : esc_html(ucfirst(mb_strtolower(zp_dias_semana()[(int) $d->format('N') - 1]))); ?> <?php echo esc_html($d->format('j/n')); ?></h2>
      <?php if (!$abierto) : ?><span class="zp-chip gris zp-chico">cerrado</span><?php else : ?><span class="zp-chip zp-chico"><?php echo count($lista); ?> tarjetas</span><?php endif; ?>
    </div>
    <?php if (!$abierto) : ?><p class="zp-peque">Estos cumpleaños se felicitan el día hábil anterior.</p><?php endif; ?>
    <?php foreach ($lista as $p) :
        $ver = add_query_arg(['action' => 'zp_tarjeta', 'nombre' => $p['nombre'], 'cuando' => $p['cuando'], 'vence' => $p['vence']], admin_url('admin-post.php')); ?>
      <?php $enviada = isset($registro[$p['email'] . '|' . $p['cumple']]) || isset($registro['wa:' . $p['tel'] . '|' . $p['cumple']]); ?>
      <div class="zp-persona" style="flex-wrap:wrap">
        <span><?php echo esc_html($p['nombre'] ?: 'Para ti'); ?> <span class="zp-peque">· <?php echo esc_html(mb_strtolower($p['cuando'])); ?></span>
          <?php if ($enviada) : ?><span class="zp-chip verde">enviada</span>
          <?php elseif ($p['canal'] === 'whatsapp') : ?><span class="zp-chip" title="<?php echo esc_attr($p['motivo']); ?>">WhatsApp · <?php echo esc_html($p['motivo']); ?></span>
          <?php elseif ($p['canal'] === 'nada') : ?><span class="zp-chip rojo">sin correo ni teléfono</span><?php endif; ?></span>
        <span style="display:flex;gap:10px;align-items:center">
          <a class="zp-peque" target="_blank" rel="noopener" href="<?php echo esc_url($ver); ?>">ver tarjeta</a>
          <?php if ($p['canal'] === 'whatsapp' && $abierto && $i === 0) : ?>
            <?php zp_form('whatsapp', false, 'target="_blank" class="zp-chico"'); ?>
              <?php foreach (['email', 'tel', 'nombre', 'cuando', 'cumple', 'vence'] as $campo) : ?><input type="hidden" name="<?php echo esc_attr($campo); ?>" value="<?php echo esc_attr($p[$campo]); ?>"><?php endforeach; ?>
              <button class="zp-boton chico" style="padding:4px 10px;font-size:13px;background:#1f8f4e;border-color:#1f8f4e"><?php echo $enviada ? 'Enviar de nuevo' : 'Enviar por WhatsApp'; ?></button>
            </form>
          <?php endif; ?>
        </span>
      </div>
    <?php endforeach; ?>
  </div>
<?php endfor; ?>
</div>

<div class="zp-fila" style="margin-top:20px">
  <?php zp_form('cumple_enviar', false, 'class="zp-caja" onsubmit="return confirm(\'¿Enviar ahora las tarjetas de hoy?\')"'); ?>
    <h2>Enviar a mano</h2>
    <p class="zp-peque">Solo si el envío automático de hoy no salió. No repite a quien ya le llegó.</p>
    <button class="zp-boton">Enviar las tarjetas de hoy</button>
  </form>
  <?php zp_form('cumple_refrescar', false, 'class="zp-caja"'); ?>
    <h2>Clientes</h2>
    <p class="zp-peque"><?php echo count($contactos); ?> clientes con cumpleaños. Se actualizan solos cada 6 horas.</p>
    <button class="zp-boton claro">Actualizar ahora</button>
  </form>
</div>
