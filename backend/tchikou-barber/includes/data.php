<?php
/**
 * Données : tables, rôle « Barbier », réglages par défaut et petites fonctions utiles.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function tb_table( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'tb_' . $name;
}

/** Services par défaut (prix donnés par le barbier le 20/12/2026). loyalty = compte pour la carte fidélité. */
function tb_default_services() {
	$list = array(
		array( 'Coupe homme / dégradé', 30, 30, 1 ),
		array( 'Coupe enfant', 20, 25, 1 ),
		array( 'Barbe', 20, 20, 0 ),
		array( 'Rasage serviette chaude', 25, 20, 0 ),
		array( 'Coupe + barbe', 45, 40, 1 ),
		array( 'Contours seuls', 10, 15, 0 ),
		array( 'Shampooing + massage', 15, 20, 0 ),
		array( 'Cire (sourcils, nez, oreilles)', 10, 20, 0 ),
		array( 'Soin + coupe', 60, 80, 1 ),
		array( 'Soin visage (masque noir)', 30, 100, 0 ),
		array( 'Pack mariage', 90, 120, 1 ),
		array( 'Mèches / décoloration', 60, 150, 0 ),
		array( 'Protéine / kératine', 90, 200, 0 ),
	);
	$out = array();
	foreach ( $list as $i => $s ) {
		$out[] = array(
			'id'       => 's' . ( $i + 1 ),
			'name'     => $s[0],
			'duration' => $s[1],
			'price'    => $s[2],
			'loyalty'  => $s[3],
			'active'   => 1,
		);
	}
	return $out;
}

function tb_default_settings() {
	return array(
		'open'        => '10:00',
		'close'       => '22:00',
		'closed_days' => array(), // 0 = dimanche … 6 = samedi.
		'step'        => 30,      // minutes entre deux créneaux.
		'whatsapp'    => '',      // ex. 212600000000 (sans + ni 0 au début).
		'instagram'   => 'https://www.instagram.com/barbero_tchiikouu/',
		'tiktok'      => 'https://www.tiktok.com/@tchikou_barber',
		'address'     => 'Oued Fès, Fès',
		'maps'        => '',      // lien Google Maps, plus tard.
	);
}

function tb_activate() {
	tb_create_tables();
	add_option( 'tb_services', tb_default_services() );
	add_option( 'tb_settings', tb_default_settings() );

	// Rôle « Barbier » : peut seulement gérer le salon, pas le reste de WordPress.
	add_role( 'tb_barber', 'Barbier', array( 'read' => true, 'tb_manage' => true ) );
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		$admin->add_cap( 'tb_manage' );
	}
	update_option( 'tb_db_version', TB_VERSION );
}

function tb_maybe_upgrade() {
	if ( get_option( 'tb_db_version' ) !== TB_VERSION ) {
		tb_activate();
	}
}

function tb_create_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset = $wpdb->get_charset_collate();

	// slot_lock = 1 tant que le rendez-vous est actif, NULL s'il est annulé :
	// la clé unique empêche deux rendez-vous actifs sur le même créneau.
	dbDelta(
		'CREATE TABLE ' . tb_table( 'bookings' ) . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		service_id varchar(20) NOT NULL,
		service_name varchar(190) NOT NULL,
		price int(11) NOT NULL DEFAULT 0,
		duration int(11) NOT NULL DEFAULT 30,
		bdate date NOT NULL,
		btime time NOT NULL,
		name varchar(100) NOT NULL,
		phone varchar(20) NOT NULL,
		status varchar(20) NOT NULL DEFAULT 'pending',
		is_free tinyint(1) NOT NULL DEFAULT 0,
		source varchar(20) NOT NULL DEFAULT 'site',
		slot_lock tinyint(1) DEFAULT 1,
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY slot (bdate,btime,slot_lock),
		KEY phone (phone),
		KEY bdate (bdate)
	) $charset;"
	);

	dbDelta(
		'CREATE TABLE ' . tb_table( 'loyalty' ) . " (
		phone varchar(20) NOT NULL,
		stamps int(11) NOT NULL DEFAULT 0,
		total int(11) NOT NULL DEFAULT 0,
		free_used int(11) NOT NULL DEFAULT 0,
		updated_at datetime NOT NULL,
		PRIMARY KEY  (phone)
	) $charset;"
	);
}

function tb_services( $only_active = true ) {
	$s = get_option( 'tb_services', array() );
	if ( ! is_array( $s ) ) {
		$s = array();
	}
	if ( $only_active ) {
		$s = array_values( array_filter( $s, function ( $x ) { return ! empty( $x['active'] ); } ) );
	}
	return $s;
}

function tb_service( $id ) {
	foreach ( tb_services( false ) as $s ) {
		if ( $s['id'] === $id ) {
			return $s;
		}
	}
	return null;
}

function tb_settings() {
	return wp_parse_args( (array) get_option( 'tb_settings', array() ), tb_default_settings() );
}

/** Numéro marocain normalisé : 06XXXXXXXX / 07XXXXXXXX / 05XXXXXXXX. Renvoie '' s'il est invalide. */
function tb_phone( $raw ) {
	$d = preg_replace( '/\D+/', '', (string) $raw );
	if ( strpos( $d, '00212' ) === 0 ) {
		$d = '0' . substr( $d, 5 );
	} elseif ( strpos( $d, '212' ) === 0 && strlen( $d ) === 12 ) {
		$d = '0' . substr( $d, 3 );
	}
	return preg_match( '/^0[5-7]\d{8}$/', $d ) ? $d : '';
}

/** Lien WhatsApp vers un numéro marocain normalisé. */
function tb_wa_link( $phone, $text = '' ) {
	$n = '212' . substr( $phone, 1 );
	return 'https://wa.me/' . $n . ( $text ? '?text=' . rawurlencode( $text ) : '' );
}

function tb_now() {
	return new DateTime( 'now', wp_timezone() );
}
