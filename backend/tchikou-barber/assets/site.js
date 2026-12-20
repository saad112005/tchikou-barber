/* Tchikou Barber – cartes « univers », réservation et carte fidélité. */
(function () {
	'use strict';
	var TB = window.TB || {};
	var root = document.querySelector('.tb');
	if (!root) { return; }

	function post(path, data) {
		return fetch(TB.api + path, {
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
	var today = new Date();
	var last = new Date();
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
		fetch(TB.api + 'slots' + (TB.api.indexOf('?') > -1 ? '&' : '?') + 'service=' + encodeURIComponent(service) + '&date=' + encodeURIComponent(dateIn.value))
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
			dateIn.value = ymd(new Date());
			note("Choisis d'abord un service et un jour.");
			chosen = '';
		}).catch(function (err) {
			bmsg.classList.add('tb-err');
			bmsg.textContent = err.message;
			loadSlots();
		}).then(function () { sending = false; });
	});
})();
