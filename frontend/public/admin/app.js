/* Tchikou Pro – appli du barbier (PWA). Aucune clé secrète ici : le jeton vient de la connexion. */
(function () {
	'use strict';

	var API = '/wp?rest_route=/tb/v1/';
	var KEY = 'tb-pro-token';
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

	/* ---------- Langue ---------- */
	var T = {
		fr: {
			loginSub: 'Espace du barbier', user: 'Identifiant ou e-mail', pass: 'Mot de passe', signIn: 'Se connecter',
			next: 'À venir', past: 'Historique', walkTitle: 'Client au salon',
			walkSub: 'Client venu sans rendez-vous : la coupe compte tout de suite sur sa carte fidélité.',
			service: 'Service', phone: 'Téléphone', nameOpt: 'Prénom (facultatif)', cutDone: 'Coupe faite',
			loyTitle: 'Cartes fidélité', searchPhone: 'Chercher un numéro', pricesTitle: 'Services et prix',
			pricesSub: 'Change un prix puis appuie sur Enregistrer. Le site se met à jour tout de suite.',
			addSvc: '+ Ajouter un service', save: 'Enregistrer', hoursTitle: 'Horaires et infos',
			open: 'Ouverture', close: 'Fermeture', closedDays: 'Jours fermés', step: 'Minutes entre deux créneaux',
			wa: 'WhatsApp du salon', address: 'Adresse', maps: 'Lien Google Maps',
			tabRdv: 'RDV', tabSalon: 'Salon', tabFid: 'Fidélité', tabPrix: 'Prix', tabHeures: 'Horaires',
			days: ['Dim', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'],
			today: "Aujourd'hui", tomorrow: 'Demain', none: 'Aucun rendez-vous pour le moment.',
			noneCards: 'Aucune carte pour le moment.', loading: 'Chargement…',
			st: { pending: 'En attente', confirmed: 'Confirmé', done: 'Coupe faite', cancelled: 'Annulé' },
			confirm: 'Confirmer', done: 'Coupe faite', cancel: 'Annuler', call: 'Appeler',
			cancelQ: 'Annuler ce rendez-vous ?', freeCut: 'Coupe offerte 🎁', walkin: 'Au salon',
			stamps: 'Fidélité', cuts: 'coupes', freeUsed: 'offertes',
			waMsg: function (b) { return 'Bonjour ' + b.name + ', ici Tchikou Barber. Votre rendez-vous du ' + b.dateTxt + ' à ' + b.time + ' est confirmé. À bientôt !'; },
			svcName: 'Nom', price: 'Prix (DH)', dur: 'Durée (min)', visible: 'Visible', loy: 'Fidélité', del: 'Supprimer',
			delQ: 'Supprimer ce service ?', saved: 'Enregistré ✔', err: 'Erreur, réessaie.',
			net: 'Pas de connexion internet.', badLogin: 'Identifiant (ou e-mail) ou mot de passe incorrect.', locked: 'Trop de tentatives. Réessaie dans 15 minutes.', noRole: "Ce compte n'a pas accès à l'espace barbier.",
			expired: 'Session expirée, reconnecte-toi.', walkOk: function (s, g) { return 'Enregistré ✔ Carte : ' + s + '/' + g; },
			walkFree: 'Enregistré ✔ Cette coupe est offerte 🎁', logoutQ: 'Se déconnecter ?', logout: 'Sortir', newSvc: 'Nouveau service', freeNext: 'prochaine offerte'
		},
		ar: {
			loginSub: 'فضاء الحلاق', user: 'اسم المستخدم ولا الإيميل', pass: 'كلمة السر', signIn: 'دخول',
			next: 'المواعيد الجاية', past: 'السجل', walkTitle: 'زبون فالمحل',
			walkSub: 'زبون جا بلا موعد: الحسانة كتحسب ليه دغيا فبطاقة الوفاء.',
			service: 'الخدمة', phone: 'رقم الهاتف', nameOpt: 'الاسم (اختياري)', cutDone: 'تسالات الحسانة',
			loyTitle: 'بطاقات الوفاء', searchPhone: 'قلب على رقم', pricesTitle: 'الخدمات والأثمنة',
			pricesSub: 'بدل الثمن ومن بعد ورك على تسجيل. السيت كيتبدل دغيا.',
			addSvc: '+ زيد خدمة', save: 'تسجيل', hoursTitle: 'الأوقات والمعلومات',
			open: 'الحلان', close: 'السدان', closedDays: 'أيام السدان', step: 'الدقائق بين موعد وموعد',
			wa: 'واتساب المحل', address: 'العنوان', maps: 'رابط Google Maps',
			tabRdv: 'المواعيد', tabSalon: 'المحل', tabFid: 'الوفاء', tabPrix: 'الأثمنة', tabHeures: 'الأوقات',
			days: ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'],
			today: 'اليوم', tomorrow: 'غدا', none: 'ما كاين حتى موعد دابا.',
			noneCards: 'ما كاينة حتى بطاقة دابا.', loading: 'كيتشارجا…',
			st: { pending: 'كيتسنى', confirmed: 'مأكد', done: 'تسالات', cancelled: 'ملغي' },
			confirm: 'أكد', done: 'تسالات', cancel: 'ألغي', call: 'عيط',
			cancelQ: 'واش تلغي هاد الموعد؟', freeCut: 'حسانة فابور 🎁', walkin: 'فالمحل',
			stamps: 'الوفاء', cuts: 'حسانات', freeUsed: 'فابور',
			waMsg: function (b) { return 'السلام ' + b.name + '، معاك Tchikou Barber. الموعد ديالك نهار ' + b.dateTxt + ' مع ' + b.time + ' مأكد. مرحبا بيك!'; },
			svcName: 'الاسم', price: 'الثمن (درهم)', dur: 'المدة (دقيقة)', visible: 'باين', loy: 'الوفاء', del: 'حيد',
			delQ: 'واش تحيد هاد الخدمة؟', saved: 'تسجل ✔', err: 'وقع مشكل، عاود.',
			net: 'ما كاينش الأنترنت.', badLogin: 'اسم المستخدم (ولا الإيميل) ولا كلمة السر غالطين.', locked: 'بزاف ديال المحاولات. عاود من بعد 15 دقيقة.', noRole: 'هاد الحساب ما عندوش الحق فالتطبيق.',
			expired: 'سالات الجلسة، دخل من جديد.', walkOk: function (s, g) { return 'تسجل ✔ البطاقة: ' + s + '/' + g; },
			walkFree: 'تسجل ✔ هاد الحسانة فابور 🎁', logoutQ: 'واش تخرج؟', logout: 'خروج', newSvc: 'خدمة جديدة', freeNext: 'الجاية فابور'
		}
	};
	var lang = localStorage.getItem('tb-lang') === 'ar' ? 'ar' : 'fr';
	var t = function (k) { return T[lang][k]; };

	function applyLang() {
		document.documentElement.lang = lang;
		document.documentElement.dir = lang === 'ar' ? 'rtl' : 'ltr';
		$$('[data-i18n]').forEach(function (el) { var v = t(el.getAttribute('data-i18n')); if (typeof v === 'string') el.textContent = v; });
		$$('[data-i18n-ph]').forEach(function (el) { el.placeholder = t(el.getAttribute('data-i18n-ph')); });
		$$('[data-lang-btn]').forEach(function (b) { b.textContent = lang === 'ar' ? 'FR' : 'عربي'; });
		buildDays();
	}
	$$('[data-lang-btn]').forEach(function (b) {
		b.addEventListener('click', function () {
			lang = lang === 'ar' ? 'fr' : 'ar';
			localStorage.setItem('tb-lang', lang);
			applyLang();
			if (state.token) { renderRdv(); renderLoy(); renderSvc(); fillServiceSelect(); }
		});
	});

	/* ---------- API ---------- */
	var state = { token: localStorage.getItem(KEY) || '', rdvView: 'next', rdv: null, cards: null, settings: null, goal: 5, today: '' };

	function api(path, opts) {
		opts = opts || {};
		var headers = { 'Accept': 'application/json' };
		if (state.token) headers['X-TB-Token'] = state.token;
		if (opts.body) headers['Content-Type'] = 'application/json';
		var url = API + path.replace('?', '&');
		return fetch(url, { method: opts.method || 'GET', headers: headers, body: opts.body ? JSON.stringify(opts.body) : undefined, cache: 'no-store', credentials: 'omit' })
			.catch(function () { throw new Error(t('net')); })
			.then(function (r) {
				return r.json().catch(function () { return {}; }).then(function (j) {
					if (path === 'app/login' && !r.ok) {
						var k = { locked: 'locked', rate: 'locked', role: 'noRole' }[j.code] || 'badLogin';
						throw new Error(lang === 'ar' || !j.message ? t(k) : j.message);
					}
					if (r.status === 401 || r.status === 403) { logoutLocal(t('expired')); throw new Error(t('expired')); }
					if (!r.ok) throw new Error(lang === 'ar' ? t('err') : (j.message || t('err')));
					return j;
				});
			});
	}

	function msg(el, text, ok) { el.textContent = text || ''; el.className = 'msg' + (ok ? ' ok' : text ? ' bad' : ''); }

	/* ---------- Connexion ---------- */
	function showLogin(text) {
		$('#app').hidden = true; $('#login').hidden = false;
		msg($('#loginMsg'), text || '');
	}
	function showApp() {
		$('#login').hidden = true; $('#app').hidden = false;
		$('#who').textContent = localStorage.getItem('tb-pro-name') || '';
		openTab(localStorage.getItem('tb-pro-tab') || 'rdv');
	}
	function logoutLocal(text) {
		state.token = ''; localStorage.removeItem(KEY);
		showLogin(text);
	}

	$('#loginForm').addEventListener('submit', function (e) {
		e.preventDefault();
		var f = e.target, btn = f.querySelector('button');
		btn.disabled = true; msg($('#loginMsg'), t('loading'), true);
		api('app/login', { method: 'POST', body: { username: f.username.value.trim(), password: f.password.value } })
			.then(function (j) {
				state.token = j.token; localStorage.setItem(KEY, j.token);
				localStorage.setItem('tb-pro-name', j.name || '');
				f.password.value = ''; msg($('#loginMsg'), '');
				showApp();
			})
			.catch(function (err) { msg($('#loginMsg'), err.message); })
			.then(function () { btn.disabled = false; });
	});

	$('#logout').addEventListener('click', function () {
		if (!confirm(t('logoutQ'))) return;
		api('app/logout', { method: 'POST', body: {} }).catch(function () {}).then(function () { logoutLocal(''); });
	});

	/* ---------- Onglets ---------- */
	var loaded = {};
	function openTab(name) {
		if (!$('[data-view="' + name + '"]')) name = 'rdv';
		$$('.view').forEach(function (v) { v.hidden = v.getAttribute('data-view') !== name; });
		$$('.tabs button').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-tab') === name); });
		localStorage.setItem('tb-pro-tab', name);
		window.scrollTo(0, 0);
		if (name === 'rdv') loadRdv();
		if (name === 'fid') loadLoy();
		if ((name === 'prix' || name === 'heures' || name === 'salon') && !loaded.settings) loadSettings();
	}
	$$('.tabs button').forEach(function (b) { b.addEventListener('click', function () { openTab(b.getAttribute('data-tab')); }); });

	/* ---------- Dates ---------- */
	function dateTxt(d) {
		if (d === state.today) return t('today');
		var x = new Date(d + 'T12:00:00'), tm = new Date(state.today + 'T12:00:00');
		if (state.today && (x - tm) === 864e5) return t('tomorrow');
		return T[lang].days[x.getDay()] + ' ' + x.getDate() + '/' + (x.getMonth() + 1);
	}
	function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }
	function waNum(p) { return '212' + String(p).replace(/\D/g, '').replace(/^0/, ''); }

	/* ---------- Rendez-vous ---------- */
	function loadRdv() {
		var list = $('#rdvList');
		if (!state.rdv) list.replaceChildren(el('p', 'mute center', t('loading')));
		return api('app/bookings?view=' + state.rdvView).then(function (j) {
			state.rdv = j.bookings || []; state.goal = j.goal || 5; state.today = j.today || '';
			renderRdv();
		}).catch(function (err) { list.replaceChildren(el('p', 'msg bad center', err.message)); });
	}
	function renderRdv() {
		var list = $('#rdvList');
		if (!state.rdv) return;
		if (!state.rdv.length) { list.replaceChildren(el('p', 'mute center empty', t('none'))); return; }
		var frag = document.createDocumentFragment(), cur = '';
		state.rdv.forEach(function (b) {
			if (b.date !== cur) { cur = b.date; frag.appendChild(el('h3', 'day', dateTxt(b.date))); }
			frag.appendChild(rdvCard(b));
		});
		list.replaceChildren(frag);
	}
	function rdvCard(b) {
		var c = el('article', 'card rdv st-' + b.status);
		var head = el('div', 'rhead');
		head.appendChild(el('span', 'time', b.time));
		var mid = el('div', 'rmid');
		mid.appendChild(el('b', null, b.name || '—'));
		mid.appendChild(el('span', 'mute', b.service + (b.free ? '' : ' · ' + b.price + (lang === 'ar' ? ' درهم' : ' DH'))));
		head.appendChild(mid);
		head.appendChild(el('span', 'badge', b.source === 'walkin' ? t('walkin') : t('st')[b.status] || b.status));
		c.appendChild(head);

		var info = el('div', 'rinfo');
		info.appendChild(el('a', 'phone', b.phone)).href = 'tel:' + b.phone;
		if (b.free) info.appendChild(el('span', 'gift', t('freeCut')));
		else info.appendChild(stampsEl(b.stamps));
		c.appendChild(info);

		if (b.status === 'pending' || b.status === 'confirmed') {
			var act = el('div', 'acts');
			if (b.status === 'pending') act.appendChild(btn(t('confirm'), 'blue', function () { setStatus(b, 'confirmed'); }));
			act.appendChild(btn(t('done'), 'red', function () { setStatus(b, 'done'); }));
			var wa = el('a', 'btn wa', 'WhatsApp');
			wa.href = 'https://wa.me/' + waNum(b.phone) + '?text=' + encodeURIComponent(t('waMsg')({ name: b.name, dateTxt: dateTxt(b.date), time: b.time }));
			wa.target = '_blank'; wa.rel = 'noopener';
			act.appendChild(wa);
			act.appendChild(btn(t('cancel'), 'ghost', function () { if (confirm(t('cancelQ'))) setStatus(b, 'cancelled'); }));
			c.appendChild(act);
		}
		return c;
	}
	function stampsEl(n) {
		var w = el('span', 'stamps');
		w.setAttribute('aria-label', t('stamps') + ' ' + n + '/' + state.goal);
		for (var i = 0; i < state.goal; i++) w.appendChild(el('i', i < n ? 'on' : ''));
		w.appendChild(el('small', null, n >= state.goal ? t('freeNext') : n + '/' + state.goal));
		return w;
	}
	function btn(text, cls, fn) { var b = el('button', 'btn ' + cls, text); b.type = 'button'; b.addEventListener('click', fn); return b; }
	function setStatus(b, status) {
		api('app/bookings/' + b.id, { method: 'POST', body: { status: status } })
			.then(loadRdv).catch(function (err) { alert(err.message); });
	}
	$$('.seg [data-rdv]').forEach(function (b) {
		b.addEventListener('click', function () {
			state.rdvView = b.getAttribute('data-rdv'); state.rdv = null;
			$$('.seg [data-rdv]').forEach(function (x) { x.classList.toggle('on', x === b); });
			loadRdv();
		});
	});
	$('#refresh').addEventListener('click', loadRdv);
	setInterval(function () {
		if (state.token && document.visibilityState === 'visible' && !$('[data-view="rdv"]').hidden && state.rdvView === 'next') loadRdv();
	}, 60000);
	document.addEventListener('visibilitychange', function () {
		if (state.token && document.visibilityState === 'visible' && !$('[data-view="rdv"]').hidden) loadRdv();
	});

	/* ---------- Client au salon ---------- */
	function fillServiceSelect() {
		var sel = $('#walkForm select'); if (!state.settings) return;
		var keep = sel.value;
		sel.replaceChildren();
		state.settings.services.filter(function (s) { return +s.active; }).forEach(function (s) {
			var o = el('option', null, s.name + ' – ' + s.price + (lang === 'ar' ? ' درهم' : ' DH'));
			o.value = s.id; sel.appendChild(o);
		});
		if (keep) sel.value = keep;
	}
	$('#walkForm').addEventListener('submit', function (e) {
		e.preventDefault();
		var f = e.target, b = f.querySelector('button[type=submit]'), m = $('#walkMsg');
		b.disabled = true; msg(m, t('loading'), true);
		api('app/walkin', { method: 'POST', body: { service: f.service.value, phone: f.phone.value, name: f.name.value } })
			.then(function (j) {
				msg(m, j.free ? t('walkFree') : t('walkOk')(j.stamps, j.goal), true);
				f.phone.value = ''; f.name.value = ''; state.cards = null;
			})
			.catch(function (err) { msg(m, err.message); })
			.then(function () { b.disabled = false; });
	});

	/* ---------- Fidélité ---------- */
	function loadLoy() {
		if (!state.cards) $('#loyList').replaceChildren(el('p', 'mute center', t('loading')));
		api('app/loyalty').then(function (j) { state.cards = j.cards || []; state.goal = j.goal || state.goal; renderLoy(); })
			.catch(function (err) { $('#loyList').replaceChildren(el('p', 'msg bad center', err.message)); });
	}
	function renderLoy() {
		if (!state.cards) return;
		var q = $('#loySearch').value.replace(/\D/g, '');
		var rows = state.cards.filter(function (c) { return !q || String(c.phone).indexOf(q) !== -1; });
		if (!rows.length) { $('#loyList').replaceChildren(el('p', 'mute center empty', t('noneCards'))); return; }
		var frag = document.createDocumentFragment();
		rows.forEach(function (c) {
			var a = el('article', 'card loy');
			var l = el('div');
			var p = el('a', 'phone', c.phone); p.href = 'tel:' + c.phone; l.appendChild(p);
			l.appendChild(el('span', 'mute', c.total + ' ' + t('cuts') + ' · ' + c.free_used + ' ' + t('freeUsed')));
			a.appendChild(l);
			a.appendChild(stampsEl(+c.stamps));
			frag.appendChild(a);
		});
		$('#loyList').replaceChildren(frag);
	}
	$('#loySearch').addEventListener('input', renderLoy);

	/* ---------- Réglages ---------- */
	function loadSettings() {
		return api('app/settings').then(function (j) {
			state.settings = j; loaded.settings = true;
			renderSvc(); fillServiceSelect(); fillSettings();
		}).catch(function (err) { msg($('#svcMsg'), err.message); msg($('#setMsg'), err.message); });
	}

	function renderSvc() {
		if (!state.settings) return;
		var frag = document.createDocumentFragment();
		state.settings.services.forEach(function (s, i) {
			var c = el('div', 'card svc' + (+s.active ? '' : ' off'));
			var name = input('text', s.name, t('svcName')); name.maxLength = 80;
			name.addEventListener('input', function () { s.name = name.value; });
			c.appendChild(wrap(t('svcName'), name, 'full'));
			var price = input('number', s.price, t('price')); price.min = 0; price.inputMode = 'numeric';
			price.addEventListener('input', function () { s.price = +price.value || 0; });
			c.appendChild(wrap(t('price'), price));
			var dur = input('number', s.duration, t('dur')); dur.min = 5; dur.max = 240; dur.step = 5; dur.inputMode = 'numeric';
			dur.addEventListener('input', function () { s.duration = +dur.value || 30; });
			c.appendChild(wrap(t('dur'), dur));
			var row = el('div', 'checks');
			row.appendChild(check(t('visible'), +s.active, function (v) { s.active = v ? 1 : 0; c.classList.toggle('off', !v); }));
			row.appendChild(check(t('loy'), +s.loyalty, function (v) { s.loyalty = v ? 1 : 0; }));
			row.appendChild(btn(t('del'), 'ghost small', function () {
				if (!confirm(t('delQ'))) return;
				state.settings.services.splice(i, 1); renderSvc();
			}));
			c.appendChild(row);
			frag.appendChild(c);
		});
		$('#svcList').replaceChildren(frag);
	}
	function input(type, val, label) { var i = document.createElement('input'); i.type = type; i.value = val; i.setAttribute('aria-label', label); return i; }
	function wrap(label, inp, cls) { var l = el('label', cls || ''); l.appendChild(el('span', null, label)); l.appendChild(inp); return l; }
	function check(label, on, fn) {
		var l = el('label', 'chk'), i = document.createElement('input');
		i.type = 'checkbox'; i.checked = !!on; i.addEventListener('change', function () { fn(i.checked); });
		l.appendChild(i); l.appendChild(el('span', null, label)); return l;
	}
	$('#addSvc').addEventListener('click', function () {
		if (!state.settings) return;
		state.settings.services.push({ name: t('newSvc'), price: 50, duration: 30, loyalty: 0, active: 1 });
		renderSvc();
		var last = $('#svcList .svc:last-child input'); if (last) { last.focus(); last.select(); }
	});
	$('#saveSvc').addEventListener('click', function () {
		if (!state.settings) return;
		var b = this, m = $('#svcMsg');
		b.disabled = true; msg(m, t('loading'), true);
		api('app/settings', { method: 'POST', body: { services: state.settings.services } })
			.then(function () { msg(m, t('saved'), true); loaded.settings = false; return loadSettings(); })
			.catch(function (err) { msg(m, err.message); })
			.then(function () { b.disabled = false; });
	});

	function buildDays() {
		var box = $('#days'); if (!box) return;
		var closed = state.settings ? state.settings.closedDays : [];
		box.replaceChildren();
		[1, 2, 3, 4, 5, 6, 0].forEach(function (d) {
			var l = el('label', 'day-chip'), i = document.createElement('input');
			i.type = 'checkbox'; i.name = 'closed'; i.value = d; i.checked = closed.indexOf(d) !== -1;
			i.addEventListener('change', function () {
				if (!state.settings) return;
				state.settings.closedDays = $$('#days input:checked').map(function (x) { return +x.value; });
			});
			l.appendChild(i); l.appendChild(el('span', null, T[lang].days[d])); box.appendChild(l);
		});
	}
	function fillSettings() {
		var s = state.settings, f = $('#setForm');
		['open', 'close', 'step', 'whatsapp', 'address', 'maps', 'instagram', 'tiktok'].forEach(function (k) { f[k].value = s[k] == null ? '' : s[k]; });
		buildDays();
	}
	$('#setForm').addEventListener('submit', function (e) {
		e.preventDefault();
		var f = e.target, b = f.querySelector('button[type=submit]'), m = $('#setMsg');
		var body = { closedDays: $$('#days input:checked').map(function (x) { return +x.value; }) };
		['open', 'close', 'step', 'whatsapp', 'address', 'maps', 'instagram', 'tiktok'].forEach(function (k) { body[k] = f[k].value.trim(); });
		b.disabled = true; msg(m, t('loading'), true);
		api('app/settings', { method: 'POST', body: body })
			.then(function () { msg(m, t('saved'), true); loaded.settings = false; return loadSettings(); })
			.catch(function (err) { msg(m, err.message); })
			.then(function () { b.disabled = false; });
	});

	/* ---------- Démarrage ---------- */
	applyLang();
	if (state.token) showApp(); else showLogin('');
	if ('serviceWorker' in navigator) {
		window.addEventListener('load', function () { navigator.serviceWorker.register('/admin/sw.js', { scope: '/admin/' }).catch(function () {}); });
	}
})();
