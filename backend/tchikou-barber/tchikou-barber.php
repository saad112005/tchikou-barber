<?php
/**
 * Plugin Name: Tchikou Barber
 * Description: Site du salon Tchikou Barber : page d'accueil, réservation en ligne, carte fidélité (5 coupes = la 6e offerte) et espace barbier.
 * Version: 1.0.0
 * Author: Saad
 * Text Domain: tchikou-barber
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TB_VERSION', '1.1.0' );
define( 'TB_FILE', __FILE__ );
define( 'TB_DIR', plugin_dir_path( __FILE__ ) );
define( 'TB_URL', plugin_dir_url( __FILE__ ) );

/* Nombre de coupes payées avant une coupe offerte. */
define( 'TB_LOYALTY_GOAL', 5 );

require_once TB_DIR . 'includes/data.php';
require_once TB_DIR . 'includes/booking.php';
require_once TB_DIR . 'includes/admin.php';
require_once TB_DIR . 'includes/front.php';

register_activation_hook( __FILE__, 'tb_activate' );
add_action( 'plugins_loaded', 'tb_maybe_upgrade' );
