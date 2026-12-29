<?php if (!defined('ABSPATH')) { exit; }
$etapas = zp_pedido_etapas();
$ver = sanitize_key($_GET['ver'] ?? '');
$ver = isset($etapas[$ver]) ? $ver : 'nuevo';
$q = trim(sanitize_text_field(wp_unslash($_GET['q'] ?? '')));
$pagina = max(1, (int) ($_GET['pag'] ?? 1));
$paginas = 1;
$abiertos = zp_pedidos_abiertos();
if ($q !== '') {
    $pedidos = zp_pedidos_buscar($q);
} elseif (isset($abiertos[$ver])) {
    $pedidos = $abiertos[$ver];
} else {
    ['pedidos' => $pedidos, 'paginas' => $paginas] = zp_pedidos_cerrados($ver, $pagina);
} ?>
<h1>Pedidos</h1>
<p class="zp-sub">Toquen un pedido para ver toda la información.</p>

<div class="zp-fila" style="align-items:center;margin-bottom:16px">
  <div class="zp-pestanas" style="flex-wrap:wrap">
    <?php foreach ($etapas as $k => $nombre) : ?>
      <a href="<?php echo esc_url(zp_url('pedidos', ['ver' => $k])); ?>" class="<?php echo $q === '' && $k === $ver ? 'activo' : ''; ?>"><?php echo esc_html($nombre); ?><?php
        if (isset($abiertos[$k])) : ?> (<span data-cuenta="<?php echo esc_attr($k); ?>"><?php echo count($abiertos[$k]); ?></span>)<?php endif; ?></a>
    <?php endforeach; ?>
  </div>
  <form method="get" action="<?php echo esc_url(zp_url()); ?>" style="display:flex;gap:8px;min-width:260px">
    <input type="hidden" name="seccion" value="pedidos">
    <input name="q" value="<?php echo esc_attr($q); ?>" aria-label="Buscar pedido" placeholder="Número, nombre, celular o correo">
    <button class="zp-boton chico">Buscar</button>
  </form>
</div>

<?php if (!$pedidos) : ?>
  <div class="zp-caja"><?php echo $q !== '' ? 'No encontré pedidos con “' . esc_html($q) . '”.' : 'No hay pedidos aquí.'; ?></div>
<?php endif; ?>

<?php foreach ($pedidos as $o) :
    $etapa = zp_pedido_etapa($o);
    [$pago, $color] = zp_pedido_pago($o);
    $nombre = trim($o->get_formatted_billing_full_name());
    $tel = $o->get_billing_phone();
    $doc = $o->get_meta('_billing_numero_de_documento');
    $recibe = trim($o->get_formatted_shipping_full_name());
    $envio = zp_direccion($o, 'shipping') ?: zp_direccion($o, 'billing');
    $factura = zp_direccion($o, 'billing');
    $total = function ($n) { return esc_html(zp_pesos(round((float) $n))); }; ?>
<details class="zp-caja zp-pedido" data-etapa="<?php echo esc_attr($etapa); ?>">
  <summary>
    <b>#<?php echo esc_html($o->get_order_number()); ?></b>
    <span class="zp-ped-quien"><b><?php echo esc_html($nombre ?: 'Sin nombre'); ?></b>
      <small><?php echo esc_html($o->get_date_created() ? $o->get_date_created()->date_i18n('j M Y, g:i a') : ''); ?> · <?php echo esc_html($o->get_shipping_city() ?: $o->get_billing_city()); ?> · <?php echo (int) $o->get_item_count(); ?> <?php echo (int) $o->get_item_count() === 1 ? 'producto' : 'productos'; ?></small></span>
    <?php if ($q !== '') : ?><span class="zp-chip gris"><?php echo esc_html(['nuevo' => 'Nuevo', 'proceso' => 'En proceso', 'finalizado' => 'Finalizado', 'cancelado' => 'Cancelado'][$etapa]); ?></span><?php endif; ?>
    <?php if ($etapa !== 'cancelado' || $q === '') : ?><span class="zp-chip <?php echo esc_attr($color); ?>"><?php echo esc_html($pago); ?></span><?php endif; ?>
    <b class="zp-ped-total"><?php echo $total($o->get_total()); ?></b>
  </summary>

  <?php if ($o->get_customer_note()) : ?><div class="zp-aviso info"><b>Nota del cliente:</b> <?php echo nl2br(esc_html($o->get_customer_note())); ?></div><?php endif; ?>

  <table class="zp-ped-items"><tbody>
  <?php foreach ($o->get_items() as $it) :
      $p = $it->get_product();
      $foto = $p ? zp_foto($p->get_id(), $p->get_parent_id()) : ''; ?>
    <tr><td style="width:80px"><?php if ($foto) : ?><img class="zp-foto zp-foto-mini" src="<?php echo esc_url($foto); ?>" data-grande="<?php echo esc_url(wp_get_attachment_image_url($p->get_image_id(), 'large') ?: $foto); ?>" alt="<?php echo esc_attr($it->get_name()); ?>" loading="lazy"><?php endif; ?></td>
      <td><b><?php echo esc_html($it->get_name()); ?></b>
        <?php foreach ($it->get_formatted_meta_data('_', true) as $m) : ?><div class="zp-peque"><?php echo esc_html(wp_strip_all_tags($m->display_key . ': ' . $m->display_value)); ?></div><?php endforeach; ?>
        <?php if ($p && $p->get_sku()) : ?><div class="zp-peque">Ref: <?php echo esc_html($p->get_sku()); ?></div><?php endif; ?></td>
      <td class="num"><?php echo (int) $it->get_quantity(); ?> × <?php echo $total($o->get_item_total($it, true)); ?></td>
      <td class="num"><b><?php echo $total($o->get_line_total($it, true)); ?></b></td></tr>
  <?php endforeach; ?>
  </tbody></table>

  <div class="zp-ped-datos">
    <div><h2>Cliente</h2>
      <p><?php echo esc_html($nombre); ?>
      <?php if ($doc) : ?><br>Documento: <?php echo esc_html($doc); ?><?php endif; ?>
      <?php if ($tel) : ?><br>Celular: <a href="tel:<?php echo esc_attr(preg_replace('/[^\d+]/', '', $tel)); ?>"><?php echo esc_html($tel); ?></a>
        · <a target="_blank" rel="noopener" href="https://wa.me/<?php echo esc_attr(zp_whatsapp_numero($tel)); ?>">WhatsApp</a><?php endif; ?>
      <br><?php echo esc_html($o->get_billing_email()); ?></p></div>
    <div><h2>Entrega</h2>
      <p><b><?php echo esc_html($o->get_shipping_method() ?: 'Sin método de envío'); ?></b>
      <?php if ($recibe && $recibe !== $nombre) : ?><br>Recibe: <?php echo esc_html($recibe); ?><?php endif; ?>
      <?php if ($o->get_shipping_phone() && $o->get_shipping_phone() !== $tel) : ?><br>Celular: <?php echo esc_html($o->get_shipping_phone()); ?><?php endif; ?>
      <br><?php echo esc_html($envio); ?>
      <?php if ($factura !== $envio) : ?><br><span class="zp-peque">Facturación: <?php echo esc_html($factura); ?></span><?php endif; ?></p></div>
    <div><h2>Pago</h2>
      <p><?php echo esc_html(trim($o->get_payment_method_title()) ?: 'Sin método de pago'); ?> · <?php echo esc_html($pago); ?>
      <?php if ($o->get_date_paid()) : ?><br>Pagado el <?php echo esc_html($o->get_date_paid()->date_i18n('j M Y, g:i a')); ?><?php endif; ?>
      <?php if ($o->get_meta('_bold_reference')) : ?><br><span class="zp-peque">Referencia Bold: <?php echo esc_html($o->get_meta('_bold_reference')); ?></span><?php endif; ?>
      <br>Productos: <?php echo $total($o->get_subtotal()); ?>
      <?php if ((float) $o->get_discount_total()) : ?><br>Descuento: -<?php echo $total($o->get_discount_total()); ?><?php echo $o->get_coupon_codes() ? ' (' . esc_html(implode(', ', $o->get_coupon_codes())) . ')' : ''; ?><?php endif; ?>
      <br>Envío: <?php echo (float) $o->get_shipping_total() ? $total($o->get_shipping_total()) : 'gratis'; ?>
      <?php foreach ($o->get_fees() as $fee) : ?><br><?php echo esc_html($fee->get_name()); ?>: <?php echo $total($fee->get_total()); ?><?php endforeach; ?>
      <?php if ((float) $o->get_total_tax()) : ?><br>Impuestos: <?php echo $total($o->get_total_tax()); ?><?php endif; ?>
      <?php if ((float) $o->get_total_refunded()) : ?><br>Reembolsado: -<?php echo $total($o->get_total_refunded()); ?><?php endif; ?>
      <br><b>Total: <?php echo $total($o->get_total()); ?></b></p></div>
  </div>

  <?php $notas = wc_get_order_notes(['order_id' => $o->get_id()]);
  if ($notas) : ?>
  <details class="zp-ped-historia"><summary>Historial del pedido (<?php echo count($notas); ?>)</summary>
    <?php foreach ($notas as $n) : ?><div class="zp-peque"><?php echo esc_html($n->date_created->date_i18n('j M, g:i a') . ' · ' . html_entity_decode(wp_strip_all_tags($n->content))); ?></div><?php endforeach; ?>
  </details>
  <?php endif; ?>

  <?php if (isset($abiertos[$etapa])) : ?>
    <?php zp_form('pedido', false, 'data-ajax="pedido" class="zp-ped-botones"'); ?>
      <input type="hidden" name="id" value="<?php echo (int) $o->get_id(); ?>">
      <?php if ($etapa === 'nuevo') : ?>
        <button class="zp-boton oro" name="etapa" value="proceso">Pasar a en proceso</button>
      <?php endif; ?>
      <button class="zp-boton <?php echo $etapa === 'nuevo' ? 'claro' : 'oro'; ?>" name="etapa" value="finalizado"
        data-confirmar="<?php echo esc_attr(($pago === 'Pagado' ? '' : 'OJO: este pedido aparece como “' . $pago . '”. ') . '¿Finalizar el pedido #' . $o->get_order_number() . '? Queda como Completado y al cliente le llega el correo de pedido completado, si la tienda lo tiene activo.'); ?>">Finalizar</button>
      <?php if ($etapa === 'proceso') : ?><button class="zp-boton claro" name="etapa" value="nuevo">Devolver a nuevos</button><?php endif; ?>
    </form>
  <?php endif; ?>
</details>
<?php endforeach; ?>

<?php if ($paginas > 1) : ?>
<div class="zp-pestanas" style="align-items:center">
  <?php if ($pagina > 1) : ?><a href="<?php echo esc_url(zp_url('pedidos', ['ver' => $ver, 'pag' => $pagina - 1])); ?>">← Más recientes</a><?php endif; ?>
  <span class="zp-peque">Página <?php echo (int) $pagina; ?> de <?php echo (int) $paginas; ?></span>
  <?php if ($pagina < $paginas) : ?><a href="<?php echo esc_url(zp_url('pedidos', ['ver' => $ver, 'pag' => $pagina + 1])); ?>">Más antiguos →</a><?php endif; ?>
</div>
<?php endif; ?>
