/* Tchikou Barber – page publique sur Vercel.
   Les données (services, prix, horaires, réservations, fidélité) viennent de WordPress via l'API du plugin. */
(function () {
	'use strict';
	var API = window.TB_API || '';
	var root = document.querySelector('.tb');
	if (!root || !API) { return; }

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
	var h = function (t) { return String(t || '').replace(':00', 'h').replace(':', 'h'); };

	/* Les 5 cartes « univers » (inspirées du post Instagram) */
	var UNIVERS = [
		['Dégradé', 'FADE', 'Coupe signature', 30, '#c81e34', '#5c0f1a', '#fff'],
		['Barbe', 'BEARD', 'Taille + contours', 20, '#2349b8', '#11255e', '#fff'],
		['Soin visage', 'GLOW', 'Masque noir', 100, '#ffffff', '#3a3a46', '#141418'],
		['Kératine', 'SHINE', 'Cheveux lisses et brillants', 200, '#8f1424', '#3d0a12', '#fff'],
		['Pack 3ris', '3RIS', 'Coupe, barbe et soin', 120, '#1d1d24', '#0f0f12', '#fff']
	];
	var TOPS = ['#d7263d', '#2f5bd3', '#0f0f12'];
	var DAYS = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];

	document.getElementById('tb-year').textContent = new Date().getFullYear();

	function render(d) {
		var services = d.services || [];
		var closed = (d.closedDays || []).map(function (n) { return DAYS[n]; });
		var min = services.length ? Math.min.apply(null, services.map(function (s) { return s.price; })) : 0;
		var txt = {
			address: d.address || 'Oued Fès, Fès',
			min: 'dès ' + min + ' DH',
			hoursShort: (closed.length ? '' : '7j/7 · ') + h(d.open) + '–' + h(d.close),
			hours: 'Tous les jours ' + h(d.open) + ' – ' + h(d.close) + (closed.length ? ', fermé le ' + closed.join(' et ') : '')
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

		/* Photo d'accueil */
		var hero = root.querySelector('.tb-hero');
		if (https(d.hero)) {
			hero.classList.add('tb-has-photo');
			hero.style.setProperty('--tb-hero', 'url("' + encodeURI(d.hero) + '")');
		}

		/* Ruban défilant */
		var mq = document.getElementById('tb-marquee');
		for (var k = 0; k < 2; k++) {
			services.slice(0, 8).forEach(function (s) { mq.appendChild(el('span', '', s.name)); });
			var ar = el('span', 'tb-ar', 'تشيكو باربر');
			ar.lang = 'ar';
			mq.appendChild(ar);
		}

		/* Cartes univers */
		var track = document.getElementById('tb-track');
		UNIVERS.forEach(function (u, i) {
			var b = el('button', 'tb-ucard' + (i === 0 ? ' tb-active' : ''));
			b.type = 'button';
			b.dataset.title = u[0];
			b.dataset.word = u[1];
			b.dataset.bg = u[5];
			b.style.background = u[4];
			b.style.color = u[6];
			var pic = el('span', 'tb-upic');
			var src = https((d.photos || [])[i]);
			if (src) {
				var img = el('img');
				img.src = src;
				img.alt = u[0];
				img.loading = 'lazy';
				pic.appendChild(img);
			} else {
				pic.textContent = u[0];
			}
			var line = el('span', 'tb-uline');
			line.appendChild(el('strong', '', u[0]));
			line.appendChild(el('em', '', u[3] + ' DH'));
			b.appendChild(pic);
			b.appendChild(el('span', 'tb-usub', u[2]));
			b.appendChild(line);
			track.appendChild(b);
		});

		/* Cartes services */
		var grid = document.getElementById('tb-grid');
		grid.textContent = '';
		var sel = root.querySelector('.tb-book [name=service]');
		services.forEach(function (s, n) {
			var c = el('article', 'tb-scard');
			c.style.setProperty('--top', TOPS[n % 3]);
			c.appendChild(el('div', 'tb-snum', String(n + 1).padStart(2, '0')));
			c.appendChild(el('h3', '', s.name));
			c.appendChild(el('p', 'tb-smeta', s.duration + ' min' + (s.loyalty ? ' · compte pour la fidélité' : '')));
			var foot = el('div', 'tb-sfoot');
			foot.appendChild(el('b', '', s.price + ' DH'));
			var a = el('a', 'tb-btn tb-small', 'Réserver');
			a.href = '#tb-reserver';
			a.dataset.service = s.id;
			foot.appendChild(a);
			c.appendChild(foot);
			grid.appendChild(c);
			var o = el('option', '', s.name + ' – ' + s.price + ' DH');
			o.value = s.id;
			sel.appendChild(o);
		});
	}

	fetch(url('public'))
		.then(function (r) { if (!r.ok) { throw new Error(); } return r.json(); })
		.then(function (d) { render(d); start(d); })
		.catch(function () {
			document.getElementById('tb-grid').textContent = '';
			document.getElementById('tb-grid').appendChild(el('p', 'tb-sub', 'Les prix ne sont pas disponibles pour le moment. Écris-nous sur WhatsApp ou Instagram.'));
		});

	function start(TB) {
		function post(path, data) {
			return fetch(url(path), {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify(data)
			}).then(function (r) {
				return r.json().then(function (j) {
					if (!r.ok) { throw new Error(j && j.message ? j.message : 'Erreur, réessaie.'); }
					return j;
				});
			});
		}

		/* ---- Cartes univers : la couleur de fond et le grand mot changent avec la carte choisie ---- */
		var sec = root.querySelector('.tb-univers');
		if (sec) {
			var cards = Array.prototype.slice.call(sec.querySelectorAll('.tb-ucard'));
			var word = sec.querySelector('.tb-bigword');
			var title = sec.querySelector('.tb-utitle');
			var cur = 0;
			var pick = function (i, scroll) {
				cur = (i + cards.length) % cards.length;
				cards.forEach(function (c, k) { c.classList.toggle('tb-active', k === cur); });
				var c = cards[cur];
				sec.style.background = c.dataset.bg;
				word.textContent = c.dataset.word;
				title.textContent = c.dataset.title;
				if (scroll) { c.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' }); }
			};
			cards.forEach(function (c, k) { c.addEventListener('click', function () { pick(k, false); }); });
			sec.querySelectorAll('.tb-arrow').forEach(function (b) {
				b.addEventListener('click', function () { pick(cur + Number(b.dataset.dir), true); });
			});
		}

		/* ---- Carte fidélité ---- */
		var lf = root.querySelector('.tb-loyal');
		if (lf) {
			var lmsg = root.querySelector('.tb-lmsg');
			var stamps = root.querySelectorAll('.tb-stamps span');
			lf.addEventListener('submit', function (e) {
				e.preventDefault();
				lmsg.textContent = '…';
				post('loyalty', { phone: lf.querySelector('input').value }).then(function (j) {
					stamps.forEach(function (s, k) { s.classList.toggle('tb-full', k < j.stamps); });
					lmsg.textContent = j.stamps >= j.goal
						? 'Bravo ! Ta prochaine coupe est offerte.'
						: 'Tu as ' + j.stamps + ' coupe(s) sur ' + j.goal + '. Encore ' + (j.goal - j.stamps) + ' avant la coupe offerte.';
				}).catch(function (err) { lmsg.textContent = err.message; });
			});
		}

		/* ---- Réservation ---- */
		var bf = root.querySelector('.tb-book');
		if (!bf) { return; }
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
			var p = document.createElement('p');
			p.className = 'tb-mute';
			p.textContent = text;
			box.appendChild(p);
		}

		function loadSlots() {
			chosen = '';
			var service = bf.elements.service.value;
			if (!service || !dateIn.value) { note("Choisis d'abord un service et un jour."); return; }
			note('Chargement…');
			fetch(url('slots', { service: service, date: dateIn.value }))
				.then(function (r) { return r.json(); })
				.then(function (j) {
					var slots = (j && j.slots) || [];
					if (!slots.length) { note('Aucun créneau libre ce jour-là. Essaie un autre jour.'); return; }
					box.textContent = '';
					slots.forEach(function (t) {
						var b = document.createElement('button');
						b.type = 'button';
						b.className = 'tb-slot';
						b.textContent = t;
						b.setAttribute('aria-pressed', 'false');
						b.addEventListener('click', function () {
							chosen = t;
							box.querySelectorAll('.tb-slot').forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); });
						});
						box.appendChild(b);
					});
				})
				.catch(function () { note('Impossible de charger les créneaux.'); });
		}
		bf.elements.service.addEventListener('change', loadSlots);
		root.querySelectorAll('[data-service]').forEach(function (a) {
			a.addEventListener('click', function () {
				bf.elements.service.value = a.dataset.service;
				loadSlots();
			});
		});
		dateIn.addEventListener('change', loadSlots);

		var sending = false;
		bf.addEventListener('submit', function (e) {
			e.preventDefault();
			if (sending) { return; }
			bmsg.className = 'tb-bmsg';
			if (!chosen) { bmsg.classList.add('tb-err'); bmsg.textContent = 'Choisis une heure.'; return; }
			sending = true;
			bmsg.textContent = 'Envoi…';
			post('book', {
				service: bf.elements.service.value,
				date: dateIn.value,
				time: chosen,
				name: bf.elements['name'].value,
				phone: bf.elements.phone.value,
				website: bf.elements.website.value
			}).then(function () {
				bmsg.classList.add('tb-ok');
				bmsg.textContent = 'C\'est réservé ! Le salon te confirmera sur WhatsApp.';
				bf.reset();
				dateIn.value = ymd(today);
				note("Choisis d'abord un service et un jour.");
				chosen = '';
			}).catch(function (err) {
				bmsg.classList.add('tb-err');
				bmsg.textContent = err.message;
				loadSlots();
			}).then(function () { sending = false; });
		});
	}
})();
