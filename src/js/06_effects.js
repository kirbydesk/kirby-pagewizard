/*
 * Media effects (media-effects.css): elements with data-fx-appear show once
 * in view – in a gallery one after the other, or as a wave from top left;
 * parallax while scrolling; tilting towards the pointer. Nothing with
 * "reduce motion" (then everything simply shows).
 */
(function () {
	if (!('IntersectionObserver' in window)) return;
	if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
	document.documentElement.classList.add('fx-js');

	// a gallery's place of an item: its row and column (for the wave)
	var place = function (item) {
		var gallery = item.closest('[data-field="gallery"]');
		if (!gallery) return 0;
		var items = [].slice.call(gallery.querySelectorAll('[data-fx-appear]')).filter(function (i) { return !i.hidden; });
		var lefts = [], tops = [];
		// (the layout's place: not moved by a running animation)
		items.forEach(function (i) {
			if (lefts.indexOf(i.offsetLeft) < 0) lefts.push(i.offsetLeft);
			if (tops.indexOf(i.offsetTop) < 0) tops.push(i.offsetTop);
		});
		lefts.sort(function (a, b) { return a - b; });
		tops.sort(function (a, b) { return a - b; });
		return lefts.indexOf(item.offsetLeft) + tops.indexOf(item.offsetTop);
	};

	var io = new IntersectionObserver(function (entries) {
		var shown = entries.filter(function (e) { return e.isIntersecting; }).map(function (e) { return e.target; });
		var counts = new Map();
		shown.forEach(function (el) {
			var gallery = el.closest('[data-field="gallery"]');
			if (gallery) {
				var delay;
				if (gallery.getAttribute('data-fx-order') === 'wave') {
					delay = place(el) * 110;
				} else {
					var n = counts.get(gallery) || 0;
					counts.set(gallery, n + 1);
					delay = n * 70;
				}
				el.style.setProperty('--fx-delay', delay + 'ms');
			}
			el.classList.add('fx-in');
			io.unobserve(el);
		});
	}, { threshold: 0.15, rootMargin: '0px 0px -8% 0px' });

	var watch = function () {
		document.querySelectorAll('[data-fx-appear]:not(.fx-in)').forEach(function (el) { io.observe(el); });
	};
	watch();
	// (images shown later, e.g. a gallery's "Show all")
	document.addEventListener('pw:fx-watch', watch);

	// parallax: the image moves a little slower than its frame
	var parallax = [].slice.call(document.querySelectorAll('[data-fx-motion="parallax"]'));
	if (parallax.length) {
		var ticking = false;
		var move = function () {
			ticking = false;
			var vh = window.innerHeight;
			parallax.forEach(function (el) {
				var r = el.getBoundingClientRect();
				if (r.bottom < 0 || r.top > vh) return;
				var k = Math.max(-1, Math.min(1, (r.top + r.height / 2 - vh / 2) / vh));
				var img = el.querySelector('figure > div img');
				if (img) img.style.setProperty('--fx-py', (k * -8).toFixed(2) + '%');
			});
		};
		window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(move); } }, { passive: true });
		window.addEventListener('resize', move);
		move();
	}

	// tilt: the image leans towards the pointer (a mouse only)
	document.querySelectorAll('[data-fx-hover="tilt"] figure').forEach(function (figure) {
		figure.addEventListener('pointermove', function (e) {
			if (e.pointerType !== 'mouse') return;
			var r = figure.getBoundingClientRect();
			var x = (e.clientX - r.left) / r.width - 0.5, y = (e.clientY - r.top) / r.height - 0.5;
			figure.style.transform = 'perspective(900px) rotateX(' + (-y * 8).toFixed(2) + 'deg) rotateY(' + (x * 10).toFixed(2) + 'deg) scale(1.02)';
		});
		figure.addEventListener('pointerleave', function () { figure.style.transform = ''; });
	});
})();
