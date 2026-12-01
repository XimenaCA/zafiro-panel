<?php
/**
 * Usuarios del panel (rol "Asesor Zafiro"): los crea un administrador desde Ajustes.
 * WordPress le manda a cada uno un correo para que ponga su propia contraseña.
 */
if (!defined('ABSPATH')) {
    exit;
}

function zp_asesores()
{
    return get_users(['role' => ZP_ROL, 'orderby' => 'display_name']);
}

add_action('admin_post_zp_usuario_nuevo', function () {
    zp_verificar('usuario_nuevo', 'manage_options');
    $nombre = sanitize_text_field(wp_unslash($_POST['nombre'] ?? ''));
    $correo = sanitize_email(wp_unslash($_POST['correo'] ?? ''));
    $usuario = sanitize_user(wp_unslash($_POST['usuario'] ?? ''), true);
    if (!$nombre || !is_email($correo) || !$usuario) {
        zp_aviso('Pon nombre, usuario y un correo válido.', 'error');
        zp_volver('ajustes');
    }
    if (username_exists($usuario) || email_exists($correo)) {
        zp_aviso('Ya existe un usuario con ese nombre de usuario o ese correo.', 'error');
        zp_volver('ajustes');
    }
    $id = wp_insert_user([
        'user_login' => $usuario,
        'user_email' => $correo,
        'display_name' => $nombre,
        'first_name' => $nombre,
        'user_pass' => wp_generate_password(24, true, true),
        'role' => ZP_ROL,
        'show_admin_bar_front' => 'false',
    ]);
    if (is_wp_error($id)) {
        zp_aviso('No pude crear el usuario: ' . $id->get_error_message(), 'error');
        zp_volver('ajustes');
    }
    wp_new_user_notification($id, null, 'user'); // correo para que ponga su contraseña
    zp_aviso("Usuario creado. Le llegó un correo a $correo para que ponga su contraseña. Entra en " . zp_url() . '.');
    zp_volver('ajustes');
});

add_action('admin_post_zp_usuario_quitar', function () {
    zp_verificar('usuario_quitar', 'manage_options');
    $u = get_user_by('id', (int) ($_POST['id'] ?? 0));
    if ($u && in_array(ZP_ROL, (array) $u->roles, true)) {
        $u->remove_role(ZP_ROL);
        zp_aviso($u->display_name . ' ya no tiene acceso al panel.');
    }
    zp_volver('ajustes');
});
