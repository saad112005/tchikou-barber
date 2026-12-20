<?php
/**
 * Réservations, créneaux libres, fidélité et API utilisée par la page publique.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const TB_MAX_DAYS = 30; // on peut réserver jusqu'à 30 jours à l'avance.

/** Rendez-vous actifs (pas annulés) d'une journée. */
function tb_day_bookings( $date ) {
	global $wpdb;
	return $wpdb->get_results(
		$wpdb->prepare(
			'SELECT btime, duration FROM ' . tb_table( 'bookings' ) . " WHERE bdate = %s AND status IN ('pending','confirmed') AND slot_lock = 1",
			$date
		),
		ARRAY_A
	);
}

function tb_minutes( $hhmm ) {
	$p = explode( ':', $hhmm );
	return (int) $p[0] * 60 + (int) ( $p[1] ?? 0 );
}

/** Créneaux libres pour une date (Y-m-d) et une durée en minutes. */
function tb_free_slots( $date, $duration ) {
	$set = tb_settings();
	$tz  = wp_timezone();
	$day = DateTime::createFromFormat( '!Y-m-d', $date, $tz );
	if ( ! $day || $day->format( 'Y-m-d' ) !== $date ) {
		return array();
	}
	$today = tb_now();
	$diff  = (int) $today->setTime( 0, 0 )->diff( $day )->format( '%r%a' );
	if ( $diff < 0 || $diff > TB_MAX_DAYS ) {
		return array();
	}
	if ( in_array( (int) $day->format( 'w' ), array_map( 'intval', (array) $set['closed_days'] ), true ) ) {
		return array();
	}

	$open  = tb_minutes( $set['open'] );
	$close = tb_minutes( $set['close'] );
	$step  = max( 10, (int) $set['step'] );
	$busy  = array();
	foreach ( tb_day_bookings( $date ) as $b ) {
		$s      = tb_minutes( substr( $b['btime'], 0, 5 ) );
		$busy[] = array( $s, $s + (int) $b['duration'] );
	}

	$min_start = -1;
	if ( 0 === $diff ) {
		$now       = tb_now();
		$min_start = (int) $now->format( 'G' ) * 60 + (int) $now->format( 'i' ) + 15;
	}

	$slots = array();
	for ( $t = $open; $t + $duration <= $close; $t += $step ) {
		if ( $t < $min_start ) {
			continue;
		}
		$free = true;
		foreach ( $busy as $b ) {
			if ( $t < $b[1] && $t + $duration > $b[0] ) {
				$free = false;
				break;
			}
		}
		if ( $free ) {
			$slots[] = sprintf( '%02d:%02d', intdiv( $t, 60 ), $t % 60 );
		}
	}
	return $slots;
}

/** Crée un rendez-vous depuis le site. Renvoie l'id ou un WP_Error. */
function tb_create_booking( $service_id, $date, $time, $name, $phone ) {
	global $wpdb;
	$service = tb_service( $service_id );
	if ( ! $service || empty( $service['active'] ) ) {
		return new WP_Error( 'service', 'Service introuvable.' );
	}
	$phone = tb_phone( $phone );
	if ( ! $phone ) {
		return new WP_Error( 'phone', 'Numéro de téléphone invalide (ex. 06 12 34 56 78).' );
	}
	$name = trim( sanitize_text_field( $name ) );
	if ( '' === $name || mb_strlen( $name ) > 60 ) {
		return new WP_Error( 'name', 'Indique ton prénom.' );
	}
	if ( ! in_array( $time, tb_free_slots( $date, (int) $service['duration'] ), true ) ) {
		return new WP_Error( 'slot', 'Ce créneau vient d\'être pris. Choisis-en un autre.' );
	}
	// Pas plus de 2 rendez-vous à venir par numéro, pour éviter les abus.
	$upcoming = (int) $wpdb->get_var(
		$wpdb->prepare(
			'SELECT COUNT(*) FROM ' . tb_table( 'bookings' ) . " WHERE phone = %s AND bdate >= %s AND status IN ('pending','confirmed')",
			$phone,
			tb_now()->format( 'Y-m-d' )
		)
	);
	if ( $upcoming >= 2 ) {
		return new WP_Error( 'limit', 'Tu as déjà 2 rendez-vous à venir. Contacte le salon sur WhatsApp.' );
	}

	$ok = $wpdb->insert(
		tb_table( 'bookings' ),
		array(
			'service_id'   => $service['id'],
			'service_name' => $service['name'],
			'price'        => (int) $service['price'],
			'duration'     => (int) $service['duration'],
			'bdate'        => $date,
			'btime'        => $time . ':00',
			'name'         => $name,
			'phone'        => $phone,
			'status'       => 'pending',
			'source'       => 'site',
			'slot_lock'    => 1,
			'created_at'   => tb_now()->format( 'Y-m-d H:i:s' ),
		),
		array( '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s' )
	);
	if ( ! $ok ) {
		return new WP_Error( 'slot', 'Ce créneau vient d\'être pris. Choisis-en un autre.' );
	}
	$id = (int) $wpdb->insert_id;

	wp_mail(
		get_option( 'admin_email' ),
		'Nouveau rendez-vous : ' . $service['name'],
		sprintf( "%s (%s)\n%s le %s à %s\n\nGérer : %s", $name, $phone, $service['name'], $date, $time, admin_url( 'admin.php?page=tb-bookings' ) )
	);
	return $id;
}

/** Fiche fidélité d'un numéro. */
function tb_loyalty( $phone ) {
	global $wpdb;
	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . tb_table( 'loyalty' ) . ' WHERE phone = %s', $phone ), ARRAY_A );
	return $row ? $row : array( 'phone' => $phone, 'stamps' => 0, 'total' => 0, 'free_used' => 0 );
}

/**
 * Marque un rendez-vous « fait » et met à jour la carte fidélité.
 * Après TB_LOYALTY_GOAL coupes payées, la coupe suivante est offerte et la carte repart à zéro.
 */
function tb_mark_done( $id ) {
	global $wpdb;
	$t = tb_table( 'bookings' );
	$b = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ), ARRAY_A );
	if ( ! $b || ! in_array( $b['status'], array( 'pending', 'confirmed' ), true ) ) {
		return false;
	}
	$service = tb_service( $b['service_id'] );
	$is_free = 0;
	if ( $service && ! empty( $service['loyalty'] ) ) {
		$card = tb_loyalty( $b['phone'] );
		if ( (int) $card['stamps'] >= TB_LOYALTY_GOAL ) {
			$is_free = 1;
			$stamps  = 0;
			$free    = (int) $card['free_used'] + 1;
		} else {
			$stamps = (int) $card['stamps'] + 1;
			$free   = (int) $card['free_used'];
		}
		$wpdb->replace(
			tb_table( 'loyalty' ),
			array(
				'phone'      => $b['phone'],
				'stamps'     => $stamps,
				'total'      => (int) $card['total'] + 1,
				'free_used'  => $free,
				'updated_at' => tb_now()->format( 'Y-m-d H:i:s' ),
			),
			array( '%s', '%d', '%d', '%d', '%s' )
		);
	}
	// slot_lock passe à NULL : le créneau n'est plus bloquant une fois la coupe faite.
	$wpdb->query( $wpdb->prepare( "UPDATE $t SET status = 'done', is_free = %d, slot_lock = NULL WHERE id = %d", $is_free, $id ) );
	return true;
}

function tb_set_status( $id, $status ) {
	global $wpdb;
	if ( 'done' === $status ) {
		return tb_mark_done( $id );
	}
	if ( ! in_array( $status, array( 'confirmed', 'cancelled' ), true ) ) {
		return false;
	}
	$lock = 'cancelled' === $status ? null : 1;
	return false !== $wpdb->update(
		tb_table( 'bookings' ),
		array( 'status' => $status, 'slot_lock' => $lock ),
		array( 'id' => (int) $id ),
		array( '%s', '%d' ),
		array( '%d' )
	);
}

/** Client sans rendez-vous, ajouté au salon : crée une coupe faite tout de suite. */
function tb_add_walk_in( $service_id, $phone, $name ) {
	global $wpdb;
	$service = tb_service( $service_id );
	$phone   = tb_phone( $phone );
	if ( ! $service || ! $phone ) {
		return new WP_Error( 'bad', 'Service ou numéro invalide.' );
	}
	$now = tb_now();
	$wpdb->insert(
		tb_table( 'bookings' ),
		array(
			'service_id'   => $service['id'],
			'service_name' => $service['name'],
			'price'        => (int) $service['price'],
			'duration'     => (int) $service['duration'],
			'bdate'        => $now->format( 'Y-m-d' ),
			'btime'        => $now->format( 'H:i:s' ),
			'name'         => $name ? sanitize_text_field( $name ) : 'Client salon',
			'phone'        => $phone,
			'status'       => 'confirmed',
			'source'       => 'salon',
			'slot_lock'    => null,
			'created_at'   => $now->format( 'Y-m-d H:i:s' ),
		)
	);
	$id = (int) $wpdb->insert_id;
	tb_mark_done( $id );
	return $id;
}

/* ---------- API pour la page publique ---------- */

/** Limite simple par adresse IP : $max actions par heure. */
function tb_rate_ok( $key, $max ) {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0';
	// Le site Vercel passe par un proxy : la vraie adresse du client est la première de X-Forwarded-For.
	if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
		$first = trim( explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) )[0] );
		if ( filter_var( $first, FILTER_VALIDATE_IP ) ) {
			$ip = $first;
		}
	}
	$k   = 'tb_rl_' . $key . '_' . md5( $ip );
	$hit = (int) get_transient( $k );
	if ( $hit >= $max ) {
		return false;
	}
	set_transient( $k, $hit + 1, HOUR_IN_SECONDS );
	return true;
}

add_action(
	'rest_api_init',
	function () {
		/* Infos du salon pour le site Vercel (page publique séparée de WordPress). */
		register_rest_route(
			'tb/v1',
			'/public',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function () {
					$set    = tb_settings();
					$photos = array_map( 'absint', explode( ',', (string) get_option( 'tb_photos', '' ) ) );
					$img    = function ( $id, $size ) {
						$u = $id ? wp_get_attachment_image_url( $id, $size ) : '';
						return $u ? $u : '';
					};
					$res = rest_ensure_response(
						array(
							'services'   => array_map(
								function ( $s ) {
									return array(
										'id'       => $s['id'],
										'name'     => $s['name'],
										'duration' => (int) $s['duration'],
										'price'    => (int) $s['price'],
										'loyalty'  => ! empty( $s['loyalty'] ),
									);
								},
								tb_services()
							),
							'open'       => $set['open'],
							'close'      => $set['close'],
							'closedDays' => array_map( 'intval', (array) $set['closed_days'] ),
							'whatsapp'   => $set['whatsapp'],
							'address'    => $set['address'],
							'maps'       => $set['maps'],
							'instagram'  => $set['instagram'],
							'tiktok'     => $set['tiktok'],
							'goal'       => TB_LOYALTY_GOAL,
							'maxDays'    => TB_MAX_DAYS,
							'today'      => tb_now()->format( 'Y-m-d' ),
							'hero'       => $img( absint( get_option( 'tb_hero', 0 ) ), 'full' ),
							'photos'     => array_map(
								function ( $id ) use ( $img ) {
									return $img( $id, 'medium_large' );
								},
								array_slice( array_pad( $photos, 5, 0 ), 0, 5 )
							),
						)
					);
					$res->header( 'Cache-Control', 'no-store' );
					return $res;
				},
			)
		);

		register_rest_route(
			'tb/v1',
			'/slots',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array(
					'date'    => array( 'required' => true, 'type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$' ),
					'service' => array( 'required' => true, 'type' => 'string', 'pattern' => '^s\d{1,3}$' ),
				),
				'callback'            => function ( WP_REST_Request $r ) {
					$s = tb_service( $r['service'] );
					if ( ! $s || empty( $s['active'] ) ) {
						return new WP_Error( 'service', 'Service introuvable.', array( 'status' => 400 ) );
					}
					return array( 'slots' => tb_free_slots( $r['date'], (int) $s['duration'] ) );
				},
			)
		);

		register_rest_route(
			'tb/v1',
			'/book',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $r ) {
					if ( '' !== (string) $r['website'] ) { // champ piège anti-robot.
						return array( 'ok' => true );
					}
					if ( ! tb_rate_ok( 'book', 5 ) ) {
						return new WP_Error( 'rate', 'Trop de tentatives. Réessaie dans une heure ou écris-nous sur WhatsApp.', array( 'status' => 429 ) );
					}
					$id = tb_create_booking(
						sanitize_text_field( (string) $r['service'] ),
						sanitize_text_field( (string) $r['date'] ),
						sanitize_text_field( (string) $r['time'] ),
						(string) $r['name'],
						(string) $r['phone']
					);
					if ( is_wp_error( $id ) ) {
						$id->add_data( array( 'status' => 400 ) );
						return $id;
					}
					return array( 'ok' => true );
				},
			)
		);

		register_rest_route(
			'tb/v1',
			'/loyalty',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $r ) {
					if ( ! tb_rate_ok( 'loyalty', 20 ) ) {
						return new WP_Error( 'rate', 'Trop de tentatives, réessaie plus tard.', array( 'status' => 429 ) );
					}
					$phone = tb_phone( (string) $r['phone'] );
					if ( ! $phone ) {
						return new WP_Error( 'phone', 'Numéro invalide.', array( 'status' => 400 ) );
					}
					$c = tb_loyalty( $phone );
					return array( 'stamps' => (int) $c['stamps'], 'goal' => TB_LOYALTY_GOAL );
				},
			)
		);
	}
);
