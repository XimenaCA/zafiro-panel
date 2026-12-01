<?php if (!defined('ABSPATH')) { exit; }
$tiene_clave = (bool) get_option('zp_omnisend_clave'); ?>
<h1>Ajustes</h1>
<p class="zp-sub">Se configuran una sola vez.</p>
<?php zp_form('ajustes'); ?>
  <div class="zp-caja">
    <h2>Omnisend</h2>
    <label for="zp-clave">Llave de la API de Omnisend</label>
    <input id="zp-clave" name="omnisend_clave" type="password" autocomplete="off"
      placeholder="<?php echo $tiene_clave ? '•••••••• (guardada — escribe otra solo si quieres cambiarla)' : 'Pega aquí la llave'; ?>">
    <p class="zp-peque">Está en Omnisend → Store settings → API keys.</p>
    <div style="height:10px"></div>
    <label><input type="checkbox" name="cumple_activo" value="1" <?php checked(get_option('zp_cumple_activo')); ?>> Enviar las tarjetas de cumpleaños automáticamente cada mañana</label>
    <p class="zp-peque">Enciéndelo cuando en Omnisend ya esté creada la automatización del evento <code><?php echo esc_html(ZP_EVENTO); ?></code>.</p>
  </div>
  <div class="zp-caja">
    <h2>Marcas para el comparador</h2>
    <p class="zp-peque">Si un proveedor escribe una marca de otra forma, agrégala aquí: una por renglón, así: <code>Carolina Herrera: CH, C. Herrera</code></p>
    <textarea name="marcas_extra" rows="5"><?php echo esc_textarea(get_option('zp_marcas_extra', '')); ?></textarea>
  </div>
  <div class="zp-caja">
    <h2>Lo que el panel ignora en las listas</h2>
    <p class="zp-peque">Los licores e Ilmin ya se ignoran. Agreguen otras marcas o palabras, una por renglón o separadas por coma.</p>
    <textarea name="ignorar" rows="3" placeholder="Ej: australian gold, bronceador"><?php echo esc_textarea(get_option('zp_ignorar', '')); ?></textarea>
  </div>
  <div class="zp-caja">
    <h2>Actualizaciones del panel</h2>
    <p class="zp-peque">Versión instalada: <b><?php echo esc_html(ZP_VERSION); ?></b>. Con esta dirección el panel se actualiza solo, sin volver a subir el plugin.</p>
    <label for="zp-update">Dirección de actualizaciones</label>
    <input id="zp-update" name="update_url" type="url" value="<?php echo esc_attr(get_option('zp_update_url', '')); ?>" placeholder="https://…/zafiro-panel.json">
  </div>
  <button class="zp-boton oro">Guardar</button>
</form>
<?php if (get_option('zp_update_url')) : ?>
  <?php zp_form('revisar_version', false, 'style="margin-top:10px"'); ?><button class="zp-boton claro chico">Revisar si hay versión nueva</button></form>
<?php endif; ?>

<?php zp_form('cumple_prueba', false, 'class="zp-caja" style="margin-top:24px"'); ?>
  <h2>Probar la tarjeta de cumpleaños</h2>
  <p class="zp-peque">Manda la tarjeta <b>solo</b> al correo que escribas aquí, para revisar cómo llega. No le llega a ningún cliente.</p>
  <div class="zp-fila">
    <div><label for="zp-p-correo">Correo de prueba</label><input id="zp-p-correo" name="email" type="email" required></div>
    <div><label for="zp-p-nombre">Nombre en la tarjeta</label><input id="zp-p-nombre" name="nombre" value="Laura"></div>
    <button class="zp-boton chico" <?php disabled(!$tiene_clave); ?>>Enviar prueba</button>
  </div>
  <?php if (!$tiene_clave) : ?><p class="zp-peque">Primero guarda la llave de Omnisend.</p><?php endif; ?>
</form>

<div class="zp-caja" style="margin-top:24px">
  <h2>Usuarios del panel</h2>
  <p class="zp-peque">Los asesores entran por <b><?php echo esc_html(zp_url()); ?></b> con su propio usuario. Solo ven este panel, no el resto de WordPress.</p>
  <?php $asesores = zp_asesores(); ?>
  <?php if ($asesores) : ?>
    <table style="margin-bottom:16px">
      <thead><tr><th>Nombre</th><th>Usuario</th><th>Correo</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($asesores as $u) : ?>
        <tr><td><?php echo esc_html($u->display_name); ?></td><td><?php echo esc_html($u->user_login); ?></td><td><?php echo esc_html($u->user_email); ?></td>
          <td><?php zp_form('usuario_quitar', false, 'onsubmit="return confirm(\'¿Quitarle el acceso al panel?\')"'); ?>
            <input type="hidden" name="id" value="<?php echo (int) $u->ID; ?>"><button class="zp-boton claro chico">Quitar acceso</button></form></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php else : ?><p class="zp-peque">Todavía no hay asesores.</p><?php endif; ?>
  <?php zp_form('usuario_nuevo', false, 'class="zp-fila"'); ?>
    <div><label for="zp-u-nombre">Nombre</label><input id="zp-u-nombre" name="nombre" required></div>
    <div><label for="zp-u-usuario">Usuario</label><input id="zp-u-usuario" name="usuario" required autocomplete="off"></div>
    <div><label for="zp-u-correo">Correo</label><input id="zp-u-correo" name="correo" type="email" required></div>
    <button class="zp-boton chico">Crear usuario</button>
  </form>
  <p class="zp-peque">Al crearlo, le llega un correo para que ponga su propia contraseña.</p>
</div>
