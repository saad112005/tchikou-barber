<?php
/**
 * Plugin Name: Tchikou Barber
 * Description: Site du salon Tchikou Barber : page d'accueil, réservation en ligne, carte fidélité (5 coupes = la 6e offerte) et espace barbier.
 * Version: 1.3.0
 * Author: Saad
 * Text Domain: tchikou-barber
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TB_VERSION', '1.3.0' );
define( 'TB_FILE', __FILE__ );
define( 'TB_DIR', plugin_dir_path( __FILE__ ) );
define( 'TB_URL', plugin_dir_url( __FILE__ ) );

/* Nombre de coupes payées avant une coupe offerte. */
define( 'TB_LOYALTY_GOAL', 5 );

require_once TB_DIR . 'includes/data.php';
require_once TB_DIR . 'includes/booking.php';
require_once TB_DIR . 'includes/admin.php';
require_once TB_DIR . 'includes/front.php';
require_once TB_DIR . 'includes/app-api.php';

register_activation_hook( __FILE__, 'tb_activate' );
add_action( 'plugins_loaded', 'tb_maybe_upgrade' );

/* ---------- Sécurité du WordPress (l'hébergeur gratuit bloque l'installation de Wordfence) ---------- */

/* Pas de modification du code depuis wp-admin : un mot de passe volé ne suffit pas pour injecter du code. */
if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
	define( 'DISALLOW_FILE_EDIT', true );
}

/* XML-RPC coupé : c'est la porte préférée des robots qui testent des mots de passe. */
add_filter( 'xmlrpc_enabled', '__return_false' );

/* La version de WordPress n'est plus affichée dans le code de la page. */
remove_action( 'wp_head', 'wp_generator' );

/* Les visiteurs ne peuvent plus lister les identifiants des comptes. */
add_filter(
	'rest_endpoints',
	function ( $e ) {
		if ( ! is_user_logged_in() ) {
			unset( $e['/wp/v2/users'], $e['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $e;
	}
);
add_action(
	'template_redirect',
	function () {
		if ( isset( $_GET['author'] ) && ! is_user_logged_in() ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}
);

/* Connexion : 5 essais ratés = bloqué 15 minutes (par adresse IP). */
function tb_login_key() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0';
	return 'tb_lf_' . md5( $ip );
}
add_filter(
	'authenticate',
	function ( $user, $username ) {
		if ( '' !== (string) $username && (int) get_transient( tb_login_key() ) >= 5 ) {
			return new WP_Error( 'tb_locked', 'Trop de tentatives. Réessaie dans 15 minutes.' );
		}
		return $user;
	},
	30,
	2
);
add_action(
	'wp_login_failed',
	function () {
		set_transient( tb_login_key(), (int) get_transient( tb_login_key() ) + 1, 15 * MINUTE_IN_SECONDS );
	}
);
add_action(
	'wp_login',
	function () {
		delete_transient( tb_login_key() );
	}
);
