/* Tchikou Barber – page publique sur Vercel (français + arabe).
   Les données (services, prix, horaires, réservations, fidélité) viennent de WordPress via l'API du plugin.
   La réservation passe par /api/book (fonction Vercel) qui prévient aussi le barbier sur son téléphone. */
(function () {
	'use strict';
	var API = window.TB_API || '';
	var root = document.querySelector('.tb');
	if (!root || !API) { return; }

	/* ---------- Textes FR / AR ---------- */
	var T = {
		fr: {
			announce: '5 coupes = la 6e offerte · réserve en ligne en 30 secondes',
			navServices: 'Services', navLoyalty: 'Fidélité', navContact: 'Contact', navBook: 'Réserver',
			chip: 'Barber shop à', h1a: 'Ta coupe,', h1b: 'ton style,', h1c: 'sans attendre.',
			lead: 'Dégradés, barbe, soins visage et kératine. Choisis ton créneau en ligne et viens directement, ou écris-nous sur WhatsApp.',
			leadStrong: "La qualité d'un grand salon, les prix du quartier.",
			ctaBook: 'Réserver mon créneau', ctaPrices: 'Voir les prix',
			statPrice: 'la prestation', statFree: '6e coupe offerte', statCard: 'carte fidélité',
			swipe: "Glisse pour changer d'univers",
			servTitle: 'Tous nos services,', servTitle2: 'un seul fauteuil.',
			servSub: 'Prix affichés, sans surprise. Choisis un service et réserve directement.',
			loading: 'Chargement des prix…',
			loyTitle: '5 coupes = la 6e offerte',
			loyText: "Ta carte fidélité est liée à ton numéro de téléphone. Pas d'appli, pas de carte à perdre.",
			yourPhone: 'Ton numéro', seeCard: 'Voir ma carte',
			instaTitle: 'Toutes nos coupes sont sur Instagram',
			instaText: 'Dégradés, barbes, avant/après : les dernières réalisations sont postées chaque semaine.',
			instaBtn: 'Voir sur Instagram',
			bookTitle: 'Réserve ton créneau',
			bookText: 'Seuls les horaires libres sont proposés. Le salon te confirme sur WhatsApp.',
			f1: '1. Service', f2: '2. Jour', f3: '3. Heure', f4: '4. Prénom', f5: '5. Téléphone',
			chooseService: 'Choisis un service', pickFirst: "Choisis d'abord un service et un jour.",
			confirm: 'Confirmer ma réservation',
			findUs: 'Nous trouver', addrL: 'Adresse :', hoursL: 'Horaires :', maps: 'Ouvrir dans Google Maps',
			waBtn: 'Écrire sur WhatsApp', waFloat: 'Écris-nous', credit: "Photos d'illustration : Unsplash",
			langBtn: 'عربي', from: 'dès', min: 'min', loyaltyCounts: 'compte pour la fidélité', book: 'Réserver',
			everyDay: 'Tous les jours', closedOn: 'fermé le', and: 'et', d7: '7j/7',
			days: ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'],
			noPrices: 'Les prix ne sont pas disponibles pour le moment. Écris-nous sur WhatsApp ou Instagram.',
			loadingSlots: 'Chargement…', noSlot: 'Aucun créneau libre ce jour-là. Essaie un autre jour.',
			slotsErr: 'Impossible de charger les créneaux.', pickTime: 'Choisis une heure.', sending: 'Envoi…',
			booked: "C'est réservé ! Le salon te confirmera sur WhatsApp.", error: 'Erreur, réessaie.',
			cardFree: 'Bravo ! Ta prochaine coupe est offerte.',
			cardCount: function (n, g) { return 'Tu as ' + n + ' coupe(s) sur ' + g + '. Encore ' + (g - n) + ' avant la coupe offerte.'; }
		},
		ar: {
			announce: '5 حسانات = السادسة فابور · احجز أونلاين ف 30 ثانية',
			navServices: 'الخدمات', navLoyalty: 'الوفاء', navContact: 'اتصل بنا', navBook: 'احجز',
			chip: 'حلاق ف', h1a: 'حسانتك،', h1b: 'ستيلك،', h1c: 'بلا تسناية.',
			lead: 'ديغرادي، اللحية، العناية بالوجه والكيراتين. اختار الوقت ديالك أونلاين وجي نيشان، ولا صيفط لينا ف واتساب.',
			leadStrong: 'جودة صالون كبير، بثمن الحومة.',
			ctaBook: 'احجز الوقت ديالي', ctaPrices: 'شوف الأثمنة',
			statPrice: 'للخدمة', statFree: 'السادسة فابور', statCard: 'بطاقة الوفاء',
			swipe: 'دوز باش تبدل',
			servTitle: 'كاع الخدمات ديالنا،', servTitle2: 'ف كرسي واحد.',
			servSub: 'الأثمنة واضحة، بلا مفاجآت. اختار الخدمة واحجز نيشان.',
			loading: 'كنجيبو الأثمنة…',
			loyTitle: '5 حسانات = السادسة فابور',
			loyText: 'بطاقة الوفاء مربوطة برقم التيليفون ديالك. بلا تطبيق، بلا كارطة تضيع.',
			yourPhone: 'الرقم ديالك', seeCard: 'شوف البطاقة ديالي',
			instaTitle: 'كاع الحسانات ديالنا كاينين ف إنستغرام',
			instaText: 'ديغرادي، لحية، قبل وبعد: كل سيمانة كنزيدو خدمات جداد.',
			instaBtn: 'شوف ف إنستغرام',
			bookTitle: 'احجز الوقت ديالك',
			bookText: 'غير الأوقات الخاوية اللي كيبانو. الصالون غادي يأكد معاك ف واتساب.',
			f1: '1. الخدمة', f2: '2. النهار', f3: '3. الساعة', f4: '4. السمية', f5: '5. التيليفون',
			chooseService: 'اختار خدمة', pickFirst: 'اختار الخدمة والنهار الأول.',
			confirm: 'أكد الحجز ديالي',
			findUs: 'فين كاينين', addrL: 'العنوان:', hoursL: 'الأوقات:', maps: 'حل ف Google Maps',
			waBtn: 'صيفط لينا ف واتساب', waFloat: 'كتب لينا', credit: 'صور توضيحية: Unsplash',
			langBtn: 'FR', from: 'من', min: 'دقيقة', loyaltyCounts: 'كتحسب ف الوفاء', book: 'احجز',
			everyDay: 'كل نهار', closedOn: 'مسدود نهار', and: 'و', d7: '7/7',
			days: ['الحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'],
			noPrices: 'الأثمنة ما كايناش دابا. كتب لينا ف واتساب ولا إنستغرام.',
			loadingSlots: 'كنجيبو الأوقات…', noSlot: 'ما كاين حتى وقت خاوي هاد النهار. جرب نهار آخر.',
			slotsErr: 'ما قدرناش نجيبو الأوقات.', pickTime: 'اختار الساعة.', sending: 'كنصيفطو…',
			booked: 'تم الحجز! الصالون غادي يأكد معاك ف واتساب.', error: 'وقع مشكل، عاود جرب.',
			cardFree: 'مبروك! الحسانة الجاية فابور.',
			cardCount: function (n, g) { return 'عندك ' + n + ' من ' + g + ' حسانات. باقي ' + (g - n) + ' وتكون الجاية فابور.'; }
		}
	};

	/* Noms des services en arabe (par identifiant). Un nouveau service garde son nom français. */
	var SERVICES_AR = {
		s1: 'حسانة رجال / ديغرادي', s2: 'حسانة الدراري', s3: 'اللحية', s4: 'حلاقة بالفوطة السخونة',
		s5: 'حسانة + لحية', s6: 'الكونتور بوحدهم', s7: 'شامبوان + ماساج', s8: 'الشمع (الحواجب، النيف، الوذنين)',
		s9: 'عناية + حسانة', s10: 'عناية بالوجه (ماسك كحل)', s11: 'باك العرس', s12: 'ميش / ديكولوراسيون',
		s13: 'بروتين / كيراتين'
	};

	/* Photos d'illustration gratuites (Unsplash), en attendant les vraies photos du salon. */
	var IMG = function (id, w) { return 'https://images.unsplash.com/photo-' + id + '?w=' + w + '&h=' + w + '&fit=crop&auto=format&q=75'; };
	var P = {
		fade: '1640301133857-c4bc5789c1bb', beard: '1599011176306-4a96f1516d4d', mask: '1728949202477-bad2935775cb',
		mask2: '1734120273696-596f96658db9', iron: '1780504542350-5078d4080081', razor: '1599351431202-1e0f0137899a',
		cut: '1635273051937-a0ddef9573b6', comb: '1647140655214-e4a2d914971f', shop: '1759134198561-e2041049419c',
		chair: '1792523227995-9ac04cf1d94d', lux: '1773904215697-e6c21fc27ac2'
	};
	var SERVICE_PHOTO = {
		s1: P.fade, s2: P.cut, s3: P.beard, s4: P.razor, s5: P.comb, s6: P.cut, s7: P.shop, s8: P.mask2,
		s9: P.fade, s10: P.mask, s11: P.lux, s12: P.chair, s13: P.iron
	};

	/* Les 5 cartes « univers » : [FR, AR, grand mot, sous-titre FR, sous-titre AR, prix, couleur carte, fond, texte, photo] */
	var UNIVERS = [
		// [titre FR, titre AR, grand mot, sous-titre FR, sous-titre AR, id du service (prix lu dans WordPress), couleurs…, photo]
		['Dégradé', 'ديغرادي', 'FADE', 'Coupe signature', 'الحسانة ديالنا', 's1', '#c81e34', '#5c0f1a', '#fff', P.fade],
		['Barbe', 'اللحية', 'BEARD', 'Taille + contours', 'تقادة + كونتور', 's3', '#2349b8', '#11255e', '#fff', P.beard],
		['Soin visage', 'عناية بالوجه', 'GLOW', 'Masque noir', 'ماسك كحل', 's10', '#ffffff', '#3a3a46', '#141418', P.mask],
		['Kératine', 'كيراتين', 'SHINE', 'Cheveux lisses et brillants', 'شعر ملس وكيلمع', 's13', '#8f1424', '#3d0a12', '#fff', P.iron],
		['Pack 3ris', 'باك العرس', '3RIS', 'Coupe, barbe et soin', 'حسانة، لحية وعناية', 's11', '#1d1d24', '#0f0f12', '#fff', P.razor]
	];
	var TOPS = ['#d7263d', '#2f5bd3', '#0f0f12'];

	var lang = 'fr';
	try { lang = localStorage.getItem('tb-lang') === 'ar' ? 'ar' : 'fr'; } catch (e) { /* stockage bloqué */ }
	var qLang = new URLSearchParams(location.search).get('lang');
	if (qLang === 'ar' || qLang === 'fr') { lang = qLang; }
	var t = function (k) { return T[lang][k]; };
	var DATA = null;

	function url(path, params) {
		var u = API + path;
		if (params) { u += (u.indexOf('?') > -1 ? '&' : '?') + new URLSearchParams(params).toString(); }
		return u;
	}
	function el(tag, cls, text) {
		var e = document.createElement(tag);
		if (cls) { e.className = cls; }
		if (text !== undefined) { e.textContent = text; }
		return e;
	}
	function https(u) { return /^https:\/\//.test(u || '') ? u : ''; }
	var h = function (x) { return String(x || '').replace(':00', 'h').replace(':', 'h'); };
	var sName = function (s) { return lang === 'ar' && SERVICES_AR[s.id] ? SERVICES_AR[s.id] : s.name; };

	/* Messages d'erreur du serveur (en français) traduits en arabe. */
	function trErr(msg) {
		if (lang !== 'ar') { return msg; }
		var m = String(msg || '');
		if (/créneau/.test(m)) { return 'هاد الوقت تخدا. اختار وقت آخر.'; }
		if (/Trop de tentatives/.test(m)) { return 'بزاف ديال المحاولات. عاود من بعد ساعة ولا كتب لينا ف واتساب.'; }
		if (/2 rendez-vous/.test(m)) { return 'عندك 2 مواعيد جايين. تواصل مع الصالون ف واتساب.'; }
		if (/[Nn]uméro|téléphone/.test(m)) { return 'رقم التيليفون ماشي صحيح (مثلا 06 12 34 56 78).'; }
		if (/prénom/.test(m)) { return 'كتب السمية ديالك.'; }
		return t('error');
	}

	/* ---------- Langue : textes fixes de la page ---------- */
	function applyLang() {
		var html = document.documentElement;
		html.lang = lang;
		html.dir = lang === 'ar' ? 'rtl' : 'ltr';
		root.querySelectorAll('[data-i18n]').forEach(function (n) {
			var v = t(n.dataset.i18n);
			if (typeof v === 'string') { n.textContent = v; }
		});
		document.getElementById('tb-lang').textContent = t('langBtn');
		if (DATA) { render(DATA); }
	}
	document.getElementById('tb-lang').addEventListener('click', function () {
		lang = lang === 'fr' ? 'ar' : 'fr';
		try { localStorage.setItem('tb-lang', lang); } catch (e) { /* stockage bloqué */ }
		applyLang();
	});

	document.getElementById('tb-year').textContent = new Date().getFullYear();

	/* ---------- Contenu qui vient de WordPress ---------- */
	function render(d) {
		var services = d.services || [];
		var closed = (d.closedDays || []).map(function (n) { return t('days')[n]; });
		var min = services.length ? Math.min.apply(null, services.map(function (s) { return s.price; })) : 0;
		var txt = {
			address: d.address || 'Oued Fès, Fès',
			min: t('from') + ' ' + min + (lang === 'ar' ? ' درهم' : ' DH'),
			hoursShort: (closed.length ? '' : t('d7') + ' · ') + h(d.open) + '–' + h(d.close),
			hours: t('everyDay') + ' ' + h(d.open) + ' – ' + h(d.close) + (closed.length ? (lang === 'ar' ? '، ' : ', ') + t('closedOn') + ' ' + closed.join(' ' + t('and') + ' ') : '')
		};
		root.querySelectorAll('[data-f]').forEach(function (n) { n.textContent = txt[n.dataset.f]; });

		/* Liens */
		var wa = d.whatsapp ? 'https://wa.me/' + String(d.whatsapp).replace(/\D/g, '') : '';
		root.querySelectorAll('[data-link=wa]').forEach(function (a) { if (wa) { a.href = wa; a.hidden = false; } });
		['instagram', 'tiktok'].forEach(function (k) {
			var a = root.querySelector('[data-link=' + k + ']');
			if (https(d[k])) { a.href = d[k]; } else { a.hidden = true; }
		});
		if (https(d.maps)) {
			var m = root.querySelector('[data-link=maps]');
			m.querySelector('a').href = d.maps;
			m.hidden = false;
		}

		/* Photo d'accueil choisie dans WordPress */
		var hero = root.querySelector('.tb-hero');
		if (https(d.hero)) {
			hero.classList.add('tb-has-photo');
			hero.style.setProperty('--tb-hero', 'url("' + encodeURI(d.hero) + '")');
		}

		/* Ruban défilant */
		var mq = document.getElementById('tb-marquee');
		mq.textContent = '';
		for (var k = 0; k < 2; k++) {
			services.slice(0, 8).forEach(function (s) { mq.appendChild(el('span', '', sName(s))); });
			var ar = el('span', 'tb-ar', 'تشيكو باربر');
			ar.lang = 'ar';
			mq.appendChild(ar);
		}

		/* Cartes univers : photo choisie dans WordPress, sinon photo d'illustration */
		var track = document.getElementById('tb-track');
		track.textContent = '';
		UNIVERS.forEach(function (u, i) {
			var title = lang === 'ar' ? u[1] : u[0];
			var b = el('button', 'tb-ucard' + (i === 0 ? ' tb-active' : ''));
			b.type = 'button';
			b.dataset.title = title;
			b.dataset.word = u[2];
			b.dataset.bg = u[7];
			b.style.background = u[6];
			b.style.color = u[8];
			var pic = el('span', 'tb-upic');
			var img = el('img');
			img.src = https((d.photos || [])[i]) || IMG(u[9], 600);
			img.alt = title;
			img.loading = i < 2 ? 'eager' : 'lazy';
			img.decoding = 'async';
			pic.appendChild(img);
			var line = el('span', 'tb-uline');
			line.appendChild(el('strong', '', title));
			var svc = services.filter(function (s) { return s.id === u[5]; })[0];
			if (svc) { line.appendChild(el('em', '', svc.price + ' DH')); }
			b.appendChild(pic);
			b.appendChild(el('span', 'tb-usub', lang === 'ar' ? u[4] : u[3]));
			b.appendChild(line);
			track.appendChild(b);
		});
		var sec = root.querySelector('.tb-univers');
		sec.style.background = UNIVERS[0][7];
		sec.querySelector('.tb-bigword').textContent = UNIVERS[0][2];
		sec.querySelector('.tb-utitle').textContent = lang === 'ar' ? UNIVERS[0][1] : UNIVERS[0][0];

		/* Cartes services avec photo */
		var grid = document.getElementById('tb-grid');
		grid.textContent = '';
		var sel = root.querySelector('.tb-book [name=service]');
		var keep = sel.value;
		sel.textContent = '';
		var o0 = el('option', '', t('chooseService'));
		o0.value = '';
		sel.appendChild(o0);
		services.forEach(function (s, n) {
			var c = el('article', 'tb-scard');
			c.style.setProperty('--top', TOPS[n % 3]);
			var ph = el('div', 'tb-sphoto');
			var im = el('img');
			im.src = IMG(SERVICE_PHOTO[s.id] || P.shop, 640).replace('h=640', 'h=400');
			im.alt = '';
			im.loading = 'lazy';
			im.decoding = 'async';
			ph.appendChild(im);
			ph.appendChild(el('span', 'tb-snum', String(n + 1).padStart(2, '0')));
			c.appendChild(ph);
			var body = el('div', 'tb-sbody');
			body.appendChild(el('h3', '', sName(s)));
			body.appendChild(el('p', 'tb-smeta', s.duration + ' ' + t('min') + (s.loyalty ? ' · ' + t('loyaltyCounts') : '')));
			var foot = el('div', 'tb-sfoot');
			foot.appendChild(el('b', '', s.price + ' DH'));
			var a = el('a', 'tb-btn tb-small', t('book'));
			a.href = '#tb-reserver';
			a.dataset.service = s.id;
			foot.appendChild(a);
			body.appendChild(foot);
			c.appendChild(body);
			grid.appendChild(c);
			var o = el('option', '', sName(s) + ' – ' + s.price + ' DH');
			o.value = s.id;
			sel.appendChild(o);
		});
		sel.value = keep;
		bindDynamic();
	}

	var api = {};
	function bindDynamic() {
		/* Cartes univers : la couleur de fond et le grand mot changent avec la carte choisie */
		var sec = root.querySelector('.tb-univers');
		var cards = Array.prototype.slice.call(sec.querySelectorAll('.tb-ucard'));
		var word = sec.querySelector('.tb-bigword');
		var title = sec.querySelector('.tb-utitle');
		api.cur = 0;
		api.pick = function (i, scroll) {
			api.cur = (i + cards.length) % cards.length;
			cards.forEach(function (c, k) { c.classList.toggle('tb-active', k === api.cur); });
			var c = cards[api.cur];
			sec.style.background = c.dataset.bg;
			word.textContent = c.dataset.word;
			title.textContent = c.dataset.title;
			if (scroll) { c.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' }); }
		};
		cards.forEach(function (c, k) { c.addEventListener('click', function () { api.pick(k, false); }); });
		root.querySelectorAll('[data-service]').forEach(function (a) {
			a.addEventListener('click', function () {
				var sel = root.querySelector('.tb-book [name=service]');
				sel.value = a.dataset.service;
				if (api.loadSlots) { api.loadSlots(); }
			});
		});
	}
	root.querySelectorAll('.tb-arrow').forEach(function (b) {
		b.addEventListener('click', function () {
			if (!api.pick) { return; }
			var dir = Number(b.dataset.dir) * (lang === 'ar' ? -1 : 1);
			api.pick(api.cur + dir, true);
		});
	});

	applyLang();

	fetch(url('public'))
		.then(function (r) { if (!r.ok) { throw new Error(); } return r.json(); })
		.then(function (d) { DATA = d; render(d); start(d); })
		.catch(function () {
			var g = document.getElementById('tb-grid');
			g.textContent = '';
			g.appendChild(el('p', 'tb-sub', t('noPrices')));
		});

	function postJSON(u, data) {
		return fetch(u, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify(data)
		}).then(function (r) {
			return r.json().catch(function () { return {}; }).then(function (j) {
				if (!r.ok) { throw new Error(trErr(j && j.message ? j.message : '')); }
				return j;
			});
		});
	}

	function start(TB) {
		/* ---- Carte fidélité ---- */
		var lf = root.querySelector('.tb-loyal');
		var lmsg = root.querySelector('.tb-lmsg');
		var stamps = root.querySelectorAll('.tb-stamps span');
		lf.addEventListener('submit', function (e) {
			e.preventDefault();
			lmsg.textContent = '…';
			postJSON(url('loyalty'), { phone: lf.querySelector('input').value }).then(function (j) {
				stamps.forEach(function (s, k) { s.classList.toggle('tb-full', k < j.stamps); });
				lmsg.textContent = j.stamps >= j.goal ? t('cardFree') : t('cardCount')(j.stamps, j.goal);
			}).catch(function (err) { lmsg.textContent = err.message; });
		});

		/* ---- Réservation ---- */
		var bf = root.querySelector('.tb-book');
		var box = bf.querySelector('.tb-slots');
		var bmsg = bf.querySelector('.tb-bmsg');
		var dateIn = bf.querySelector('[name=date]');
		var chosen = '';

		function ymd(d) {
			return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
		}
		var today = TB.today ? new Date(TB.today + 'T12:00:00') : new Date();
		var last = new Date(today.getTime());
		last.setDate(today.getDate() + (TB.maxDays || 30));
		dateIn.min = ymd(today);
		dateIn.max = ymd(last);
		dateIn.value = ymd(today);

		function note(text) {
			box.textContent = '';
			box.appendChild(el('p', 'tb-mute', text));
		}

		function loadSlots() {
			chosen = '';
			var service = bf.elements.service.value;
			if (!service || !dateIn.value) { note(t('pickFirst')); return; }
			note(t('loadingSlots'));
			fetch(url('slots', { service: service, date: dateIn.value }))
				.then(function (r) { return r.json(); })
				.then(function (j) {
					var slots = (j && j.slots) || [];
					if (!slots.length) { note(t('noSlot')); return; }
					box.textContent = '';
					slots.forEach(function (x) {
						var b = el('button', 'tb-slot', x);
						b.type = 'button';
						b.dir = 'ltr';
						b.setAttribute('aria-pressed', 'false');
						b.addEventListener('click', function () {
							chosen = x;
							box.querySelectorAll('.tb-slot').forEach(function (y) { y.setAttribute('aria-pressed', String(y === b)); });
						});
						box.appendChild(b);
					});
				})
				.catch(function () { note(t('slotsErr')); });
		}
		api.loadSlots = loadSlots;
		bf.elements.service.addEventListener('change', loadSlots);
		dateIn.addEventListener('change', loadSlots);

		var sending = false;
		bf.addEventListener('submit', function (e) {
			e.preventDefault();
			if (sending) { return; }
			bmsg.className = 'tb-bmsg';
			if (!chosen) { bmsg.classList.add('tb-err'); bmsg.textContent = t('pickTime'); return; }
			sending = true;
			bmsg.textContent = t('sending');
			var sid = bf.elements.service.value;
			var svc = (DATA.services || []).filter(function (s) { return s.id === sid; })[0];
			postJSON('/api/book', {
				service: sid,
				serviceName: svc ? svc.name : sid,
				date: dateIn.value,
				time: chosen,
				name: bf.elements['name'].value,
				phone: bf.elements.phone.value,
				website: bf.elements.website.value
			}).then(function () {
				bmsg.classList.add('tb-ok');
				bmsg.textContent = t('booked');
				bf.reset();
				dateIn.value = ymd(today);
				note(t('pickFirst'));
				chosen = '';
			}).catch(function (err) {
				bmsg.classList.add('tb-err');
				bmsg.textContent = err.message;
				loadSlots();
			}).then(function () { sending = false; });
		});
	}
})();
