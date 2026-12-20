<?php
/**
 * Page publique : shortcode [tchikou_barber] + modèle de page « Tchikou – pleine page ».
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Modèle de page sans en-tête ni pied du thème. */
add_filter(
	'theme_page_templates',
	function ( $t ) {
		$t['tb-full.php'] = 'Tchikou – pleine page';
		return $t;
	}
);
add_filter(
	'template_include',
	function ( $tpl ) {
		if ( is_page() && 'tb-full.php' === get_page_template_slug() ) {
			return TB_DIR . 'templates/full.php';
		}
		return $tpl;
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_register_style( 'tb-fonts', 'https://fonts.googleapis.com/css2?family=Jost:wght@500;600;700&family=Inter:wght@400;600&family=Aref+Ruqaa:wght@700&display=swap', array(), null );
		wp_register_style( 'tb-site', TB_URL . 'assets/site.css', array( 'tb-fonts' ), filemtime( TB_DIR . 'assets/site.css' ) );
		wp_register_script( 'tb-site', TB_URL . 'assets/site.js', array(), filemtime( TB_DIR . 'assets/site.js' ), true );
	}
);

/* Les 5 cartes « univers » (inspirées du post Instagram). La photo vient de la bibliothèque de médias. */
function tb_univers() {
	return array(
		array( 'Dégradé', 'FADE', 'Coupe signature', 30, '#c81e34', '#5c0f1a', '#fff' ),
		array( 'Barbe', 'BEARD', 'Taille + contours', 20, '#2349b8', '#11255e', '#fff' ),
		array( 'Soin visage', 'GLOW', 'Masque noir', 100, '#ffffff', '#3a3a46', '#141418' ),
		array( 'Kératine', 'SHINE', 'Cheveux lisses et brillants', 200, '#8f1424', '#3d0a12', '#fff' ),
		array( 'Pack 3ris', '3RIS', 'Coupe, barbe et soin', 120, '#1d1d24', '#0f0f12', '#fff' ),
	);
}

add_shortcode( 'tchikou_barber', 'tb_render_home' );

function tb_render_home() {
	wp_enqueue_style( 'tb-site' );
	wp_enqueue_script( 'tb-site' );
	$set      = tb_settings();
	$services = tb_services();
	wp_add_inline_script(
		'tb-site',
		'window.TB=' . wp_json_encode(
			array(
				'api'      => esc_url_raw( rest_url( 'tb/v1/' ) ),
				'goal'     => TB_LOYALTY_GOAL,
				'maxDays'  => TB_MAX_DAYS,
				'services' => array_map(
					function ( $s ) {
						return array( 'id' => $s['id'], 'name' => $s['name'], 'price' => (int) $s['price'] );
					},
					$services
				),
			)
		) . ';',
		'before'
	);

	$logo   = TB_URL . 'assets/logo.png';
	$wa     = $set['whatsapp'] ? 'https://wa.me/' . $set['whatsapp'] : '#contact';
	$photos = array_map( 'absint', explode( ',', (string) get_option( 'tb_photos', '' ) ) );
	$day    = array( 'dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi' );
	$closed = array_map(
		function ( $n ) use ( $day ) {
			return $day[ (int) $n ];
		},
		(array) $set['closed_days']
	);
	$hours  = 'Tous les jours ' . str_replace( ':', 'h', $set['open'] ) . ' – ' . str_replace( ':', 'h', $set['close'] ) . ( $closed ? ', fermé le ' . implode( ' et ', $closed ) : '' );

	$hero_id  = absint( get_option( 'tb_hero', 0 ) );
	$hero_url = $hero_id ? wp_get_attachment_image_url( $hero_id, 'full' ) : '';
	$min      = $services ? min( array_map( function ( $s ) { return (int) $s['price']; }, $services ) ) : 0;
	$open7    = empty( $set['closed_days'] );
	$tops     = array( '#d7263d', '#2f5bd3', '#0f0f12' );

	ob_start();
	?>
<div class="tb">
	<div class="tb-announce"><span><?php echo (int) TB_LOYALTY_GOAL; ?> coupes = la <?php echo (int) TB_LOYALTY_GOAL + 1; ?>e offerte · réserve en ligne en 30 secondes</span></div>

	<header id="tb-top" class="tb-hero<?php echo $hero_url ? ' tb-has-photo' : ''; ?>" style="<?php echo esc_attr( $hero_url ? '--tb-hero:url(' . $hero_url . ')' : '--tb-logo:url(' . $logo . ')' ); ?>">
		<nav class="tb-nav">
			<a class="tb-brand" href="#tb-top"><img src="<?php echo esc_url( $logo ); ?>" alt="" width="40" height="40"><span class="tb-bname">Tchikou <b>Barber</b></span><span class="tb-ar tb-bar" lang="ar">تشيكو باربر</span></a>
			<div class="tb-links">
				<a href="#tb-services">Services</a>
				<a href="#tb-fidelite">Fidélité</a>
				<a href="#tb-contact">Contact</a>
				<a class="tb-navcta" href="#tb-reserver">Réserver</a>
			</div>
		</nav>
		<div class="tb-in tb-hero-in">
			<p class="tb-chip"><i></i> Barber shop à <?php echo esc_html( $set['address'] ); ?></p>
			<h1>Ta coupe,<br><span class="tb-accent">ton style,</span><br>sans attendre.</h1>
			<p class="tb-lead">Dégradés, barbe, soins visage et kératine. Choisis ton créneau en ligne et viens directement, ou écris-nous sur WhatsApp. <strong>La qualité d'un grand salon, les prix du quartier.</strong></p>
			<div class="tb-row">
				<a class="tb-btn tb-red" href="#tb-reserver">Réserver mon créneau</a>
				<a class="tb-btn tb-glass" href="#tb-services">Voir les prix</a>
			</div>
			<div class="tb-stats">
				<div><b>dès <?php echo (int) $min; ?> DH</b><span>la prestation</span></div>
				<div><b><?php echo (int) TB_LOYALTY_GOAL + 1; ?>e coupe offerte</b><span>carte fidélité</span></div>
				<div><b><?php echo esc_html( ( $open7 ? '7j/7 · ' : '' ) . str_replace( ':', 'h', $set['open'] ) . '–' . str_replace( ':', 'h', $set['close'] ) ); ?></b><span>darija · français · <span lang="ar">عربية</span></span></div>
			</div>
		</div>
	</header>

	<div class="tb-marquee" aria-hidden="true"><div>
		<?php for ( $k = 0; $k < 2; $k++ ) : foreach ( array_slice( $services, 0, 8 ) as $s ) : ?>
			<span><?php echo esc_html( $s['name'] ); ?></span>
		<?php endforeach; ?><span class="tb-ar" lang="ar">تشيكو باربر</span><?php endfor; ?>
	</div></div>

	<section class="tb-univers" id="tb-univers" style="background:#5c0f1a">
		<div class="tb-bigword" aria-hidden="true">FADE</div>
		<div class="tb-in">
			<div class="tb-uhead">
				<div><p class="tb-soft">Glisse pour changer d'univers</p><h2 class="tb-utitle">Dégradé</h2></div>
				<div class="tb-row"><button type="button" class="tb-arrow" data-dir="-1" aria-label="Précédent">&#8592;</button><button type="button" class="tb-arrow tb-on" data-dir="1" aria-label="Suivant">&#8594;</button></div>
			</div>
			<div class="tb-track">
			<?php
			foreach ( tb_univers() as $i => $u ) :
				$pid = $photos[ $i ] ?? 0;
				?>
				<button type="button" class="tb-ucard<?php echo 0 === $i ? ' tb-active' : ''; ?>" data-i="<?php echo (int) $i; ?>" data-title="<?php echo esc_attr( $u[0] ); ?>" data-word="<?php echo esc_attr( $u[1] ); ?>" data-bg="<?php echo esc_attr( $u[5] ); ?>" style="background:<?php echo esc_attr( $u[4] ); ?>;color:<?php echo esc_attr( $u[6] ); ?>">
					<span class="tb-upic"><?php echo $pid ? wp_get_attachment_image( $pid, 'medium_large' ) : esc_html( $u[0] ); ?></span>
					<span class="tb-usub"><?php echo esc_html( $u[2] ); ?></span>
					<span class="tb-uline"><strong><?php echo esc_html( $u[0] ); ?></strong><em><?php echo (int) $u[3]; ?> DH</em></span>
				</button>
			<?php endforeach; ?>
			</div>
		</div>
	</section>

	<section id="tb-services" class="tb-cream">
		<div class="tb-in tb-pad">
			<div class="tb-head">
				<p class="tb-ar tb-label" lang="ar">الخدمات</p>
				<h2>Tous nos services, <span class="tb-blue-t">un seul fauteuil.</span></h2>
				<p class="tb-sub">Prix affichés, sans surprise. Choisis un service et réserve directement.</p>
			</div>
			<div class="tb-grid">
			<?php foreach ( $services as $n => $s ) : ?>
				<article class="tb-scard" style="--top:<?php echo esc_attr( $tops[ $n % 3 ] ); ?>">
					<div class="tb-snum"><?php echo esc_html( sprintf( '%02d', $n + 1 ) ); ?></div>
					<h3><?php echo esc_html( $s['name'] ); ?></h3>
					<p class="tb-smeta"><?php echo (int) $s['duration']; ?> min<?php echo ! empty( $s['loyalty'] ) ? ' · compte pour la fidélité' : ''; ?></p>
					<div class="tb-sfoot"><b><?php echo (int) $s['price']; ?> DH</b><a class="tb-btn tb-small" href="#tb-reserver" data-service="<?php echo esc_attr( $s['id'] ); ?>">Réserver</a></div>
				</article>
			<?php endforeach; ?>
			</div>
		</div>
	</section>

	<section id="tb-fidelite" class="tb-blue">
		<div class="tb-in tb-pad tb-split">
			<div>
				<p class="tb-ar tb-label tb-light-l" lang="ar">بطاقة الوفاء</p>
				<h2><?php echo (int) TB_LOYALTY_GOAL; ?> coupes = la <?php echo (int) TB_LOYALTY_GOAL + 1; ?>e offerte</h2>
				<p>Ta carte fidélité est liée à ton numéro de téléphone. Pas d'appli, pas de carte à perdre.</p>
				<form class="tb-loyal tb-row">
					<label class="tb-sr" for="tb-lphone">Ton numéro</label>
					<input id="tb-lphone" type="tel" inputmode="tel" placeholder="06 12 34 56 78" required>
					<button type="submit" class="tb-btn tb-dark">Voir ma carte</button>
				</form>
				<p class="tb-lmsg" aria-live="polite"></p>
			</div>
			<div class="tb-stamps" aria-hidden="true">
				<?php for ( $i = 1; $i <= TB_LOYALTY_GOAL + 1; $i++ ) : ?>
					<span class="<?php echo $i > TB_LOYALTY_GOAL ? 'tb-gift' : ''; ?>"><?php echo $i > TB_LOYALTY_GOAL ? (int) $i . 'e' : (int) $i; ?></span>
				<?php endfor; ?>
			</div>
		</div>
	</section>

	<section class="tb-in tb-pad tb-split" id="tb-insta">
		<div><p class="tb-ar tb-label" lang="ar">أعمالنا</p><h2>Toutes nos coupes sont sur Instagram</h2><p class="tb-mute">Dégradés, barbes, avant/après : les dernières réalisations sont postées chaque semaine.</p></div>
		<div class="tb-row">
			<?php if ( $set['instagram'] ) : ?><a class="tb-btn tb-red" href="<?php echo esc_url( $set['instagram'] ); ?>" target="_blank" rel="noopener">Voir sur Instagram</a><?php endif; ?>
			<?php if ( $set['tiktok'] ) : ?><a class="tb-btn tb-ghost" href="<?php echo esc_url( $set['tiktok'] ); ?>" target="_blank" rel="noopener">TikTok</a><?php endif; ?>
		</div>
	</section>

	<section id="tb-reserver" class="tb-grey">
		<div class="tb-in tb-pad tb-split tb-top">
			<div>
				<p class="tb-ar tb-label tb-light-l" lang="ar">احجز موعدك</p>
				<h2>Réserve ton créneau</h2>
				<p class="tb-mute">Seuls les horaires libres sont proposés. Le salon te confirme sur WhatsApp.</p>
			</div>
			<form class="tb-book">
				<label>1. Service<select name="service" required>
					<option value="">Choisis un service</option>
					<?php foreach ( $services as $s ) : ?>
						<option value="<?php echo esc_attr( $s['id'] ); ?>"><?php echo esc_html( $s['name'] . ' – ' . $s['price'] . ' DH' ); ?></option>
					<?php endforeach; ?>
				</select></label>
				<label>2. Jour<input type="date" name="date" required></label>
				<fieldset><legend>3. Heure</legend><div class="tb-slots"><p class="tb-mute">Choisis d'abord un service et un jour.</p></div></fieldset>
				<label>4. Prénom<input type="text" name="name" maxlength="60" autocomplete="given-name" required></label>
				<label>5. Téléphone<input type="tel" name="phone" inputmode="tel" autocomplete="tel" placeholder="06 12 34 56 78" required></label>
				<label class="tb-hp" aria-hidden="true">Site web<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
				<button type="submit" class="tb-btn tb-red">Confirmer ma réservation</button>
				<p class="tb-bmsg" aria-live="polite"></p>
			</form>
		</div>
	</section>

	<section id="tb-contact" class="tb-in tb-pad tb-split">
		<div>
			<p class="tb-ar tb-label" lang="ar">العنوان</p>
			<h2>Nous trouver</h2>
			<p><strong>Adresse :</strong> <?php echo esc_html( $set['address'] ); ?></p>
			<p><strong>Horaires :</strong> <?php echo esc_html( $hours ); ?></p>
			<?php if ( $set['maps'] ) : ?><p><a href="<?php echo esc_url( $set['maps'] ); ?>" target="_blank" rel="noopener">Ouvrir dans Google Maps</a></p><?php endif; ?>
		</div>
		<a class="tb-btn tb-green" href="<?php echo esc_url( $wa ); ?>">Écrire sur WhatsApp</a>
	</section>

	<footer><div class="tb-pole tb-thin"></div><div class="tb-in tb-foot">© <?php echo esc_html( gmdate( 'Y' ) ); ?> Tchikou Barber · <span lang="ar">تشيكو باربر</span></div></footer>
	<?php if ( $set['whatsapp'] ) : ?>
	<a class="tb-wa" href="<?php echo esc_url( $wa ); ?>"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 0 1-12.4 7.4L3 21l2.1-5.4A8.4 8.4 0 1 1 21 11.5z"/></svg> Écris-nous</a>
	<?php endif; ?>
</div>
	<?php
	return ob_get_clean();
}
