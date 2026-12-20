<?php
/**
 * Espace barbier dans le tableau de bord WordPress (menu « Tchikou Barber »).
 * Visible par l'administrateur et par les comptes au rôle « Barbier ».
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	function () {
		add_menu_page( 'Tchikou Barber', 'Tchikou Barber', 'tb_manage', 'tb-bookings', 'tb_page_bookings', 'dashicons-admin-users', 3 );
		add_submenu_page( 'tb-bookings', 'Rendez-vous', 'Rendez-vous', 'tb_manage', 'tb-bookings', 'tb_page_bookings' );
		add_submenu_page( 'tb-bookings', 'Client au salon', 'Client au salon', 'tb_manage', 'tb-walkin', 'tb_page_walkin' );
		add_submenu_page( 'tb-bookings', 'Fidélité', 'Fidélité', 'tb_manage', 'tb-loyalty', 'tb_page_loyalty' );
		add_submenu_page( 'tb-bookings', 'Services et prix', 'Services et prix', 'tb_manage', 'tb-services', 'tb_page_services' );
		add_submenu_page( 'tb-bookings', 'Horaires et infos', 'Horaires et infos', 'tb_manage', 'tb-settings', 'tb_page_settings' );
	}
);

/* Le barbier arrive directement sur ses rendez-vous après connexion. */
add_filter(
	'login_redirect',
	function ( $to, $req, $user ) {
		if ( $user instanceof WP_User && in_array( 'tb_barber', (array) $user->roles, true ) ) {
			return admin_url( 'admin.php?page=tb-bookings' );
		}
		return $to;
	},
	10,
	3
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( false !== strpos( (string) $hook, 'tb-' ) ) {
			wp_enqueue_style( 'tb-admin', TB_URL . 'assets/admin.css', array(), filemtime( TB_DIR . 'assets/admin.css' ) );
		}
	}
);

function tb_admin_notice( $msg, $type = 'success' ) {
	printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $type ), esc_html( $msg ) );
}

function tb_check( $action ) {
	if ( ! current_user_can( 'tb_manage' ) ) {
		wp_die( 'Accès refusé.' );
	}
	check_admin_referer( $action );
}

/* ---------- Rendez-vous ---------- */

function tb_page_bookings() {
	global $wpdb;
	if ( ! current_user_can( 'tb_manage' ) ) {
		return;
	}
	if ( isset( $_POST['tb_id'], $_POST['tb_status'] ) ) {
		tb_check( 'tb_status' );
		$ok = tb_set_status( absint( $_POST['tb_id'] ), sanitize_key( wp_unslash( $_POST['tb_status'] ) ) );
		$ok ? tb_admin_notice( 'Rendez-vous mis à jour.' ) : tb_admin_notice( 'Action impossible.', 'error' );
	}

	$view  = isset( $_GET['view'] ) && 'past' === $_GET['view'] ? 'past' : 'next';
	$today = tb_now()->format( 'Y-m-d' );
	$t     = tb_table( 'bookings' );
	if ( 'next' === $view ) {
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE bdate >= %s AND status IN ('pending','confirmed') ORDER BY bdate, btime LIMIT 200", $today ), ARRAY_A );
	} else {
		$rows = $wpdb->get_results( "SELECT * FROM $t WHERE status IN ('done','cancelled') OR bdate < CURDATE() ORDER BY bdate DESC, btime DESC LIMIT 100", ARRAY_A );
	}
	$labels = array( 'pending' => 'À confirmer', 'confirmed' => 'Confirmé', 'done' => 'Fait', 'cancelled' => 'Annulé' );
	$base   = admin_url( 'admin.php?page=tb-bookings' );
	?>
	<div class="wrap tb-wrap">
		<h1>Rendez-vous</h1>
		<p class="tb-tabs">
			<a class="<?php echo 'next' === $view ? 'on' : ''; ?>" href="<?php echo esc_url( $base ); ?>">À venir</a>
			<a class="<?php echo 'past' === $view ? 'on' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'view', 'past', $base ) ); ?>">Historique</a>
		</p>
		<?php if ( ! $rows ) : ?>
			<p>Aucun rendez-vous.</p>
		<?php endif; ?>
		<div class="tb-cards">
		<?php
		foreach ( $rows as $b ) :
			$card = tb_loyalty( $b['phone'] );
			$free = (int) $card['stamps'] >= TB_LOYALTY_GOAL;
			$msg  = sprintf( 'Salam %s, ton rendez-vous chez Tchikou Barber est confirmé : %s le %s à %s.', $b['name'], $b['service_name'], date_i18n( 'd/m', strtotime( $b['bdate'] ) ), substr( $b['btime'], 0, 5 ) );
			?>
			<div class="tb-card tb-<?php echo esc_attr( $b['status'] ); ?>">
				<div class="tb-when"><?php echo esc_html( date_i18n( 'D d/m', strtotime( $b['bdate'] ) ) . ' · ' . substr( $b['btime'], 0, 5 ) ); ?></div>
				<div class="tb-who"><?php echo esc_html( $b['name'] ); ?> · <a href="<?php echo esc_url( 'tel:' . $b['phone'] ); ?>"><?php echo esc_html( $b['phone'] ); ?></a></div>
				<div><?php echo esc_html( $b['service_name'] . ' · ' . ( $b['is_free'] ? 'OFFERT' : $b['price'] . ' DH' ) ); ?></div>
				<div class="tb-badge"><?php echo esc_html( $labels[ $b['status'] ] ?? $b['status'] ); ?> · fidélité <?php echo (int) $card['stamps']; ?>/<?php echo (int) TB_LOYALTY_GOAL; ?><?php echo $free && 'next' === $view ? ' · <strong>prochaine coupe offerte</strong>' : ''; ?></div>
				<?php if ( in_array( $b['status'], array( 'pending', 'confirmed' ), true ) ) : ?>
				<form method="post" class="tb-actions">
					<?php wp_nonce_field( 'tb_status' ); ?>
					<input type="hidden" name="tb_id" value="<?php echo (int) $b['id']; ?>">
					<?php if ( 'pending' === $b['status'] ) : ?>
						<button class="button button-primary" name="tb_status" value="confirmed">Confirmer</button>
					<?php endif; ?>
					<button class="button" name="tb_status" value="done">Coupe faite</button>
					<button class="button tb-danger" name="tb_status" value="cancelled" onclick="return confirm('Annuler ce rendez-vous ?');">Annuler</button>
					<a class="button" target="_blank" rel="noopener" href="<?php echo esc_url( tb_wa_link( $b['phone'], $msg ) ); ?>">WhatsApp</a>
				</form>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
		</div>
	</div>
	<?php
}

/* ---------- Client sans rendez-vous ---------- */

function tb_page_walkin() {
	if ( ! current_user_can( 'tb_manage' ) ) {
		return;
	}
	if ( isset( $_POST['tb_phone'] ) ) {
		tb_check( 'tb_walkin' );
		$r = tb_add_walk_in(
			sanitize_text_field( wp_unslash( $_POST['tb_service'] ?? '' ) ),
			sanitize_text_field( wp_unslash( $_POST['tb_phone'] ) ),
			sanitize_text_field( wp_unslash( $_POST['tb_name'] ?? '' ) )
		);
		if ( is_wp_error( $r ) ) {
			tb_admin_notice( $r->get_error_message(), 'error' );
		} else {
			$c = tb_loyalty( tb_phone( wp_unslash( $_POST['tb_phone'] ) ) );
			tb_admin_notice( sprintf( 'Coupe enregistrée. Carte fidélité : %d/%d.', $c['stamps'], TB_LOYALTY_GOAL ) );
		}
	}
	?>
	<div class="wrap tb-wrap">
		<h1>Client au salon</h1>
		<p>Pour un client venu sans rendez-vous : la coupe est enregistrée et comptée pour sa fidélité.</p>
		<form method="post" class="tb-form">
			<?php wp_nonce_field( 'tb_walkin' ); ?>
			<label>Téléphone du client<input type="tel" name="tb_phone" required placeholder="06 12 34 56 78"></label>
			<label>Prénom (facultatif)<input type="text" name="tb_name" maxlength="60"></label>
			<label>Service<select name="tb_service">
				<?php foreach ( tb_services() as $s ) : ?>
					<option value="<?php echo esc_attr( $s['id'] ); ?>"><?php echo esc_html( $s['name'] . ' – ' . $s['price'] . ' DH' ); ?></option>
				<?php endforeach; ?>
			</select></label>
			<button class="button button-primary button-hero">Enregistrer la coupe</button>
		</form>
	</div>
	<?php
}

/* ---------- Fidélité ---------- */

function tb_page_loyalty() {
	global $wpdb;
	if ( ! current_user_can( 'tb_manage' ) ) {
		return;
	}
	$rows = $wpdb->get_results( 'SELECT * FROM ' . tb_table( 'loyalty' ) . ' ORDER BY updated_at DESC LIMIT 300', ARRAY_A );
	?>
	<div class="wrap tb-wrap">
		<h1>Fidélité</h1>
		<p>Après <?php echo (int) TB_LOYALTY_GOAL; ?> coupes, la suivante est offerte automatiquement quand tu cliques « Coupe faite ».</p>
		<table class="widefat striped">
			<thead><tr><th>Téléphone</th><th>Carte</th><th>Coupes au total</th><th>Coupes offertes</th></tr></thead>
			<tbody>
			<?php foreach ( $rows as $r ) : ?>
				<tr>
					<td><?php echo esc_html( $r['phone'] ); ?></td>
					<td><?php echo (int) $r['stamps'] . '/' . (int) TB_LOYALTY_GOAL . ( (int) $r['stamps'] >= TB_LOYALTY_GOAL ? ' – prochaine offerte' : '' ); ?></td>
					<td><?php echo (int) $r['total']; ?></td>
					<td><?php echo (int) $r['free_used']; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}

/* ---------- Services et prix ---------- */

function tb_page_services() {
	if ( ! current_user_can( 'tb_manage' ) ) {
		return;
	}
	if ( isset( $_POST['tb_svc'] ) && is_array( $_POST['tb_svc'] ) ) {
		tb_check( 'tb_services' );
		$out = array();
		$max = 0;
		foreach ( tb_services( false ) as $s ) {
			$max = max( $max, (int) substr( $s['id'], 1 ) );
		}
		foreach ( wp_unslash( $_POST['tb_svc'] ) as $row ) {
			$name = sanitize_text_field( $row['name'] ?? '' );
			if ( '' === $name || ! empty( $row['delete'] ) ) {
				continue;
			}
			$id = isset( $row['id'] ) && preg_match( '/^s\d{1,3}$/', $row['id'] ) ? $row['id'] : 's' . ( ++$max );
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
		tb_admin_notice( 'Services enregistrés. Le site est à jour.' );
	}
	$list   = tb_services( false );
	$list[] = array( 'id' => '', 'name' => '', 'duration' => 30, 'price' => '', 'loyalty' => 0, 'active' => 1 );
	?>
	<div class="wrap tb-wrap">
		<h1>Services et prix</h1>
		<p>Change un prix puis clique « Enregistrer ». La dernière ligne vide sert à ajouter un service.</p>
		<form method="post">
			<?php wp_nonce_field( 'tb_services' ); ?>
			<div class="tb-svc-list">
			<?php foreach ( $list as $i => $s ) : ?>
				<div class="tb-svc">
					<input type="hidden" name="tb_svc[<?php echo (int) $i; ?>][id]" value="<?php echo esc_attr( $s['id'] ); ?>">
					<label class="tb-wide">Nom<input type="text" name="tb_svc[<?php echo (int) $i; ?>][name]" value="<?php echo esc_attr( $s['name'] ); ?>" placeholder="Nouveau service"></label>
					<label>Prix (DH)<input type="number" min="0" name="tb_svc[<?php echo (int) $i; ?>][price]" value="<?php echo esc_attr( $s['price'] ); ?>"></label>
					<label>Durée (min)<input type="number" min="5" step="5" name="tb_svc[<?php echo (int) $i; ?>][duration]" value="<?php echo esc_attr( $s['duration'] ); ?>"></label>
					<label class="tb-check"><input type="checkbox" name="tb_svc[<?php echo (int) $i; ?>][active]" value="1" <?php checked( $s['active'] ); ?>> Visible</label>
					<label class="tb-check"><input type="checkbox" name="tb_svc[<?php echo (int) $i; ?>][loyalty]" value="1" <?php checked( $s['loyalty'] ); ?>> Compte fidélité</label>
					<?php if ( $s['id'] ) : ?>
						<label class="tb-check"><input type="checkbox" name="tb_svc[<?php echo (int) $i; ?>][delete]" value="1"> Supprimer</label>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
			</div>
			<p><button class="button button-primary button-hero">Enregistrer</button></p>
		</form>
	</div>
	<?php
}

/* ---------- Horaires et infos ---------- */

function tb_page_settings() {
	if ( ! current_user_can( 'tb_manage' ) ) {
		return;
	}
	$days = array( 1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 0 => 'Dimanche' );
	if ( isset( $_POST['tb_open'] ) ) {
		tb_check( 'tb_settings' );
		$time = function ( $v, $def ) {
			$v = sanitize_text_field( wp_unslash( $v ) );
			return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $v ) ? $v : $def;
		};
		$closed = array_map( 'intval', (array) wp_unslash( $_POST['tb_closed'] ?? array() ) );
		$wa     = preg_replace( '/\D+/', '', sanitize_text_field( wp_unslash( $_POST['tb_whatsapp'] ?? '' ) ) );
		if ( preg_match( '/^0[5-7]\d{8}$/', $wa ) ) {
			$wa = '212' . substr( $wa, 1 );
		}
		update_option(
			'tb_settings',
			array(
				'open'        => $time( $_POST['tb_open'], '10:00' ),
				'close'       => $time( $_POST['tb_close'] ?? '', '22:00' ),
				'closed_days' => array_values( array_intersect( $closed, array( 0, 1, 2, 3, 4, 5, 6 ) ) ),
				'step'        => max( 10, min( 120, absint( $_POST['tb_step'] ?? 30 ) ) ),
				'whatsapp'    => $wa,
				'instagram'   => esc_url_raw( wp_unslash( $_POST['tb_instagram'] ?? '' ) ),
				'tiktok'      => esc_url_raw( wp_unslash( $_POST['tb_tiktok'] ?? '' ) ),
				'address'     => sanitize_text_field( wp_unslash( $_POST['tb_address'] ?? '' ) ),
				'maps'        => esc_url_raw( wp_unslash( $_POST['tb_maps'] ?? '' ) ),
			)
		);
		$photos = array();
		foreach ( (array) wp_unslash( $_POST['tb_photo'] ?? array() ) as $pid ) {
			$pid      = absint( $pid );
			$photos[] = ( $pid && wp_attachment_is_image( $pid ) ) ? $pid : 0;
		}
		update_option( 'tb_photos', implode( ',', $photos ) );
		$hero = absint( $_POST['tb_hero'] ?? 0 );
		update_option( 'tb_hero', ( $hero && wp_attachment_is_image( $hero ) ) ? $hero : 0 );
		tb_admin_notice( 'Infos enregistrées.' );
	}
	$s = tb_settings();
	?>
	<div class="wrap tb-wrap">
		<h1>Horaires et infos</h1>
		<form method="post" class="tb-form">
			<?php wp_nonce_field( 'tb_settings' ); ?>
			<label>Ouverture<input type="time" name="tb_open" value="<?php echo esc_attr( $s['open'] ); ?>"></label>
			<label>Fermeture<input type="time" name="tb_close" value="<?php echo esc_attr( $s['close'] ); ?>"></label>
			<fieldset><legend>Jours fermés</legend>
				<?php foreach ( $days as $n => $d ) : ?>
					<label class="tb-check"><input type="checkbox" name="tb_closed[]" value="<?php echo (int) $n; ?>" <?php checked( in_array( $n, array_map( 'intval', (array) $s['closed_days'] ), true ) ); ?>> <?php echo esc_html( $d ); ?></label>
				<?php endforeach; ?>
			</fieldset>
			<label>Minutes entre deux créneaux<input type="number" min="10" step="5" name="tb_step" value="<?php echo (int) $s['step']; ?>"></label>
			<label>Numéro WhatsApp du salon<input type="tel" name="tb_whatsapp" value="<?php echo esc_attr( $s['whatsapp'] ? '0' . substr( $s['whatsapp'], 3 ) : '' ); ?>" placeholder="06 12 34 56 78"></label>
			<label>Adresse<input type="text" name="tb_address" value="<?php echo esc_attr( $s['address'] ); ?>"></label>
			<label>Lien Google Maps<input type="url" name="tb_maps" value="<?php echo esc_attr( $s['maps'] ); ?>" placeholder="https://maps.app.goo.gl/..."></label>
			<label>Instagram<input type="url" name="tb_instagram" value="<?php echo esc_attr( $s['instagram'] ); ?>"></label>
			<label>TikTok<input type="url" name="tb_tiktok" value="<?php echo esc_attr( $s['tiktok'] ); ?>"></label>
			<fieldset><legend>Photos des cartes (ajoute d'abord les photos dans Médias)</legend>
				<?php
				$imgs = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 60, 'post_status' => 'inherit' ) );
				$cur  = array_map( 'absint', explode( ',', (string) get_option( 'tb_photos', '' ) ) );
				?>
				<label>Grande photo d'accueil (le salon, l'enseigne…)<select name="tb_hero">
					<option value="0">Pas de photo (fond sombre)</option>
					<?php foreach ( $imgs as $im ) : ?>
						<option value="<?php echo (int) $im->ID; ?>" <?php selected( (int) get_option( 'tb_hero', 0 ), $im->ID ); ?>><?php echo esc_html( $im->post_title ); ?></option>
					<?php endforeach; ?>
				</select></label>
				<?php
				foreach ( tb_univers() as $i => $u ) :
					?>
					<label><?php echo esc_html( $u[0] ); ?><select name="tb_photo[<?php echo (int) $i; ?>]">
						<option value="0">Pas de photo</option>
						<?php foreach ( $imgs as $im ) : ?>
							<option value="<?php echo (int) $im->ID; ?>" <?php selected( $cur[ $i ] ?? 0, $im->ID ); ?>><?php echo esc_html( $im->post_title ); ?></option>
						<?php endforeach; ?>
					</select></label>
				<?php endforeach; ?>
			</fieldset>
			<button class="button button-primary button-hero">Enregistrer</button>
		</form>
	</div>
	<?php
}
