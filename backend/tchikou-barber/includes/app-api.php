<?php
/**
 * API de l'appli du barbier (tchikou-barber.vercel.app/admin).
 * Connexion avec le compte WordPress (rôle Barbier ou admin), puis un jeton secret
 * est envoyé dans l'en-tête X-TB-Token. Le jeton est stocké haché, valable 30 jours.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const TB_TOKEN_DAYS = 30;

/** Crée un jeton pour un utilisateur. Renvoie « id.secret ». */
function tb_token_create( $user_id ) {
	$secret = bin2hex( random_bytes( 32 ) );
	$tokens = (array) get_user_meta( $user_id, 'tb_tokens', true );
	$now    = time();
	// On garde seulement les jetons encore valides, 5 appareils au maximum.
	$tokens = array_filter( $tokens, function ( $exp ) use ( $now ) { return (int) $exp > $now; } );
	arsort( $tokens );
	$tokens = array_slice( $tokens, 0, 4, true );
	$tokens[ hash( 'sha256', $secret ) ] = $now + TB_TOKEN_DAYS * DAY_IN_SECONDS;
	update_user_meta( $user_id, 'tb_tokens', $tokens );
	return $user_id . '.' . $secret;
}

/** Vérifie le jeton de la requête. Renvoie l'utilisateur ou null. */
function tb_token_user( WP_REST_Request $r ) {
	$raw = (string) $r->get_header( 'x_tb_token' );
	if ( ! preg_match( '/^(\d+)\.([a-f0-9]{64})$/', $raw, $m ) ) {
		return null;
	}
	$user = get_user_by( 'id', (int) $m[1] );
	if ( ! $user || ! user_can( $user, 'tb_manage' ) ) {
		return null;
	}
	$tokens = (array) get_user_meta( $user->ID, 'tb_tokens', true );
	$h      = hash( 'sha256', $m[2] );
	if ( empty( $tokens[ $h ] ) || (int) $tokens[ $h ] < time() ) {
		return null;
	}
	return $user;
}

function tb_app_can( WP_REST_Request $r ) {
	$u = tb_token_user( $r );
	if ( ! $u ) {
		return new WP_Error( 'auth', 'Connecte-toi.', array( 'status' => 401 ) );
	}
	wp_set_current_user( $u->ID );
	return true;
}

/** Réponse JSON jamais mise en cache. */
function tb_nocache( $data ) {
	$res = rest_ensure_response( $data );
	$res->header( 'Cache-Control', 'no-store' );
	return $res;
}

function tb_booking_out( $b ) {
	$card = tb_loyalty( $b['phone'] );
	return array(
		'id'      => (int) $b['id'],
		'service' => $b['service_name'],
		'price'   => (int) $b['price'],
		'date'    => $b['bdate'],
		'time'    => substr( $b['btime'], 0, 5 ),
		'name'    => $b['name'],
		'phone'   => $b['phone'],
		'status'  => $b['status'],
		'source'  => $b['source'],
		'free'    => ! empty( $b['is_free'] ),
		'stamps'  => (int) $card['stamps'],
	);
}

add_action(
	'rest_api_init',
	function () {
		$ns = 'tb/v1';

		/* Connexion */
		register_rest_route(
			$ns,
			'/app/login',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $r ) {
					if ( ! tb_rate_ok( 'applogin', 20 ) ) {
						return new WP_Error( 'rate', 'Trop de tentatives. Réessaie dans une heure.', array( 'status' => 429 ) );
					}
					$login = trim( (string) $r['username'] );
					// Accepte l'identifiant OU l'adresse e-mail.
					if ( is_email( $login ) ) {
						$by_mail = get_user_by( 'email', $login );
						if ( $by_mail ) {
							$login = $by_mail->user_login;
						}
					}
					$user = wp_authenticate( sanitize_user( $login ), (string) $r['password'] );
					if ( is_wp_error( $user ) ) {
						if ( 'tb_locked' === $user->get_error_code() ) {
							return new WP_Error( 'locked', 'Trop de tentatives. Réessaie dans 15 minutes.', array( 'status' => 429 ) );
						}
						return new WP_Error( 'login', 'Identifiant ou mot de passe incorrect.', array( 'status' => 401 ) );
					}
					if ( ! user_can( $user, 'tb_manage' ) ) {
						return new WP_Error( 'role', 'Ce compte n\'a pas accès à l\'espace barbier.', array( 'status' => 403 ) );
					}
					return tb_nocache(
						array(
							'token' => tb_token_create( $user->ID ),
							'name'  => $user->display_name,
							'admin' => user_can( $user, 'manage_options' ),
						)
					);
				},
			)
		);

		/* Diagnostic : l'en-tête X-TB-Token arrive-t-il jusqu'à WordPress ? */
		register_rest_route(
			$ns,
			'/app/ping',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $r ) {
					return tb_nocache( array( 'header' => '' !== (string) $r->get_header( 'x_tb_token' ) ) );
				},
			)
		);

		/* Déconnexion : supprime le jeton de cet appareil */
		register_rest_route(
			$ns,
			'/app/logout',
			array(
				'methods'             => 'POST',
				'permission_callback' => 'tb_app_can',
				'callback'            => function ( WP_REST_Request $r ) {
					$parts  = explode( '.', (string) $r->get_header( 'x_tb_token' ) );
					$tokens = (array) get_user_meta( get_current_user_id(), 'tb_tokens', true );
					unset( $tokens[ hash( 'sha256', $parts[1] ?? '' ) ] );
					update_user_meta( get_current_user_id(), 'tb_tokens', $tokens );
					return tb_nocache( array( 'ok' => true ) );
				},
			)
		);

		/* Rendez-vous à venir ou historique */
		register_rest_route(
			$ns,
			'/app/bookings',
			array(
				'methods'             => 'GET',
				'permission_callback' => 'tb_app_can',
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$t     = tb_table( 'bookings' );
					$today = tb_now()->format( 'Y-m-d' );
					if ( 'past' === $r['view'] ) {
						$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE status IN ('done','cancelled') OR bdate < %s ORDER BY bdate DESC, btime DESC LIMIT 100", $today ), ARRAY_A );
					} else {
						$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE bdate >= %s AND status IN ('pending','confirmed') ORDER BY bdate, btime LIMIT 200", $today ), ARRAY_A );
					}
					return tb_nocache(
						array(
							'today'    => $today,
							'goal'     => TB_LOYALTY_GOAL,
							'bookings' => array_map( 'tb_booking_out', (array) $rows ),
						)
					);
				},
			)
		);

		/* Confirmer / coupe faite / annuler */
		register_rest_route(
			$ns,
			'/app/bookings/(?P<id>\d+)',
			array(
				'methods'             => 'POST',
				'permission_callback' => 'tb_app_can',
				'callback'            => function ( WP_REST_Request $r ) {
					$status = sanitize_key( (string) $r['status'] );
					if ( ! in_array( $status, array( 'confirmed', 'done', 'cancelled' ), true ) ) {
						return new WP_Error( 'status', 'Action inconnue.', array( 'status' => 400 ) );
					}
					if ( ! tb_set_status( (int) $r['id'], $status ) ) {
						return new WP_Error( 'status', 'Action impossible.', array( 'status' => 400 ) );
					}
					return tb_nocache( array( 'ok' => true ) );
				},
			)
		);

		/* Client venu sans rendez-vous */
		register_rest_route(
			$ns,
			'/app/walkin',
			array(
				'methods'             => 'POST',
				'permission_callback' => 'tb_app_can',
				'callback'            => function ( WP_REST_Request $r ) {
					$id = tb_add_walk_in( sanitize_text_field( (string) $r['service'] ), (string) $r['phone'], sanitize_text_field( (string) $r['name'] ) );
					if ( is_wp_error( $id ) ) {
						$id->add_data( array( 'status' => 400 ) );
						return $id;
					}
					global $wpdb;
					$free = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT is_free FROM ' . tb_table( 'bookings' ) . ' WHERE id = %d', $id ) );
					$card = tb_loyalty( tb_phone( (string) $r['phone'] ) );
					return tb_nocache( array( 'ok' => true, 'free' => (bool) $free, 'stamps' => (int) $card['stamps'], 'goal' => TB_LOYALTY_GOAL ) );
				},
			)
		);

		/* Cartes fidélité */
		register_rest_route(
			$ns,
			'/app/loyalty',
			array(
				'methods'             => 'GET',
				'permission_callback' => 'tb_app_can',
				'callback'            => function () {
					global $wpdb;
					$rows = $wpdb->get_results( 'SELECT phone, stamps, total, free_used, updated_at FROM ' . tb_table( 'loyalty' ) . ' ORDER BY updated_at DESC LIMIT 300', ARRAY_A );
					return tb_nocache( array( 'goal' => TB_LOYALTY_GOAL, 'cards' => $rows ) );
				},
			)
		);

		/* Réglages : services, prix, horaires, jours fermés, infos */
		register_rest_route(
			$ns,
			'/app/settings',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => 'tb_app_can',
					'callback'            => function () {
						$s = tb_settings();
						return tb_nocache(
							array(
								'services'   => tb_services( false ),
								'open'       => $s['open'],
								'close'      => $s['close'],
								'closedDays' => array_map( 'intval', (array) $s['closed_days'] ),
								'step'       => (int) $s['step'],
								'whatsapp'   => $s['whatsapp'] ? '0' . substr( $s['whatsapp'], 3 ) : '',
								'address'    => $s['address'],
								'maps'       => $s['maps'],
								'instagram'  => $s['instagram'],
								'tiktok'     => $s['tiktok'],
							)
						);
					},
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => 'tb_app_can',
					'callback'            => function ( WP_REST_Request $r ) {
						$b = (array) $r->get_json_params();
						if ( isset( $b['services'] ) && is_array( $b['services'] ) ) {
							$out = array();
							$max = 0;
							foreach ( tb_services( false ) as $s ) {
								$max = max( $max, (int) substr( $s['id'], 1 ) );
							}
							foreach ( array_slice( $b['services'], 0, 60 ) as $row ) {
								$name = sanitize_text_field( (string) ( $row['name'] ?? '' ) );
								if ( '' === $name ) {
									continue;
								}
								$id    = isset( $row['id'] ) && preg_match( '/^s\d{1,3}$/', (string) $row['id'] ) ? $row['id'] : 's' . ( ++$max );
								$out[] = array(
									'id'       => $id,
									'name'     => mb_substr( $name, 0, 80 ),
									'duration' => max( 5, min( 240, absint( $row['duration'] ?? 30 ) ) ),
									'price'    => min( 100000, absint( $row['price'] ?? 0 ) ),
									'loyalty'  => empty( $row['loyalty'] ) ? 0 : 1,
									'active'   => empty( $row['active'] ) ? 0 : 1,
								);
							}
							update_option( 'tb_services', $out );
						}
						if ( isset( $b['open'] ) ) {
							$cur  = tb_settings();
							$time = function ( $v, $def ) {
								$v = sanitize_text_field( (string) $v );
								return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $v ) ? $v : $def;
							};
							$wa = preg_replace( '/\D+/', '', (string) ( $b['whatsapp'] ?? '' ) );
							if ( preg_match( '/^0[5-7]\d{8}$/', $wa ) ) {
								$wa = '212' . substr( $wa, 1 );
							} elseif ( ! preg_match( '/^212[5-7]\d{8}$/', $wa ) ) {
								$wa = '';
							}
							$url = function ( $v ) {
								$v = esc_url_raw( (string) $v );
								return 0 === strpos( $v, 'https://' ) ? $v : '';
							};
							update_option(
								'tb_settings',
								array(
									'open'        => $time( $b['open'], $cur['open'] ),
									'close'       => $time( $b['close'] ?? '', $cur['close'] ),
									'closed_days' => array_values( array_intersect( array_map( 'intval', (array) ( $b['closedDays'] ?? array() ) ), array( 0, 1, 2, 3, 4, 5, 6 ) ) ),
									'step'        => max( 10, min( 120, absint( $b['step'] ?? 30 ) ) ),
									'whatsapp'    => $wa,
									'address'     => mb_substr( sanitize_text_field( (string) ( $b['address'] ?? '' ) ), 0, 200 ),
									'maps'        => $url( $b['maps'] ?? '' ),
									'instagram'   => $url( $b['instagram'] ?? '' ),
									'tiktok'      => $url( $b['tiktok'] ?? '' ),
								)
							);
						}
						return tb_nocache( array( 'ok' => true ) );
					},
				),
			)
		);
	}
);
