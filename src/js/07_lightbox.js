/*
 * The large view (replaces GLightbox): a click on an enlargeable image
 * (a.glightbox) opens it, with the images of its group (data-gallery) to
 * page through – arrows, arrow keys, swiping. Options from the media's
 * effects: opening out of the image (data-fx-lightbox="grow"), paging with
 * a slide that follows the finger (data-fx-slide), thumbnails below
 * (data-fx-thumbs). Without them: fading, as before.
 */
(function () {
	var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var de = (document.documentElement.lang || '').slice(0, 2) === 'de';
	var words = de
		? { view: 'Großansicht', prev: 'Vorheriges Bild', next: 'Nächstes Bild', close: 'Schließen', image: 'Bild' }
		: { view: 'Large view', prev: 'Previous image', next: 'Next image', close: 'Close', image: 'Image' };

	var lb, stage, track, cap, prevBtn, nextBtn, closeBtn, thumbs;
	var items = [], idx = 0, opts = {}, opener = null, busy = false;

	var build = function () {
		lb = document.createElement('div');
		lb.className = 'pwlb';
		lb.hidden = true;
		lb.setAttribute('role', 'dialog');
		lb.setAttribute('aria-modal', 'true');
		lb.setAttribute('aria-label', words.view);
		lb.innerHTML = '<div class="pwlb-stage"><div class="pwlb-track"></div></div>'
			+ '<p class="pwlb-cap" aria-live="polite"></p>'
			+ '<button type="button" class="pwlb-btn pwlb-prev" aria-label="' + words.prev + '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>'
			+ '<button type="button" class="pwlb-btn pwlb-next" aria-label="' + words.next + '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>'
			+ '<button type="button" class="pwlb-btn pwlb-close" aria-label="' + words.close + '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>'
			+ '<div class="pwlb-thumbs"></div>';
		document.body.appendChild(lb);
		stage = lb.querySelector('.pwlb-stage');
		track = lb.querySelector('.pwlb-track');
		cap = lb.querySelector('.pwlb-cap');
		prevBtn = lb.querySelector('.pwlb-prev');
		nextBtn = lb.querySelector('.pwlb-next');
		closeBtn = lb.querySelector('.pwlb-close');
		thumbs = lb.querySelector('.pwlb-thumbs');
		prevBtn.addEventListener('click', function () { go(idx - 1); });
		nextBtn.addEventListener('click', function () { go(idx + 1); });
		closeBtn.addEventListener('click', close);
		// a click beside the image closes
		stage.addEventListener('click', function (e) { if (!moved && e.target.tagName !== 'IMG') close(); });
		dragging();
	};

	// the image's place in its slide: fitted, as the CSS does (max-width/height)
	var fit = function (w, h) {
		var el = track.querySelector('.pwlb-slide[data-i="' + idx + '"]') || stage;
		var r = el.getBoundingClientRect();
		var cs = getComputedStyle(el);
		var pw = r.width - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight);
		var ph = r.height - parseFloat(cs.paddingTop) - parseFloat(cs.paddingBottom);
		var k = Math.min(pw / w, ph / h, 1e9);
		var W = w * k, H = h * k;
		return { left: r.left + parseFloat(cs.paddingLeft) + (pw - W) / 2, top: r.top + parseFloat(cs.paddingTop) + (ph - H) / 2, width: W, height: H };
	};

	var slideHtml = function (item, i) {
		return '<figure class="pwlb-slide" data-i="' + i + '"><img alt="' + (item.alt || '').replace(/"/g, '&quot;') + '"' + (Math.abs(i - idx) <= 1 ? ' src="' + item.href + '"' : ' data-src="' + item.href + '"') + ' draggable="false"></figure>';
	};

	var render = function () {
		var swipe = opts.swipe;
		lb.classList.toggle('is-swipe', swipe);
		lb.classList.toggle('has-thumbs', opts.thumbs && items.length > 1);
		lb.classList.toggle('is-single', items.length < 2);
		track.innerHTML = swipe ? items.map(slideHtml).join('') : slideHtml(items[idx], idx);
		thumbs.innerHTML = opts.thumbs && items.length > 1 ? items.map(function (item, i) {
			return '<button type="button" class="pwlb-thumb" aria-label="' + words.image + ' ' + (i + 1) + '"><img src="' + item.thumb + '" alt=""></button>';
		}).join('') : '';
		[].forEach.call(thumbs.children, function (b, i) { b.addEventListener('click', function () { go(i); }); });
	};

	var update = function (animate) {
		// (neighbours loaded)
		[].forEach.call(track.querySelectorAll('img[data-src]'), function (img) {
			var i = +img.parentNode.getAttribute('data-i');
			if (Math.abs(i - idx) <= 1) { img.src = img.getAttribute('data-src'); img.removeAttribute('data-src'); }
		});
		if (opts.swipe) {
			track.classList.toggle('no-anim', !animate || reduce);
			track.style.transform = 'translateX(' + (-idx * 100) + '%)';
		}
		cap.textContent = items[idx].caption || '';
		prevBtn.hidden = idx === 0;
		nextBtn.hidden = idx === items.length - 1;
		[].forEach.call(thumbs.children, function (b, i) {
			if (i === idx) { b.setAttribute('aria-current', 'true'); b.scrollIntoView({ block: 'nearest', inline: 'center' }); } else b.removeAttribute('aria-current');
		});
	};

	var go = function (i) {
		if (i < 0 || i >= items.length || i === idx) return update(true);
		idx = i;
		if (!opts.swipe) {
			track.innerHTML = slideHtml(items[idx], idx);
			var slide = track.firstChild;
			if (!reduce) slide.classList.add('is-fading');
		}
		update(true);
	};

	// the flying picture: from the thumbnail to its place, or back
	var fly = function (from, to, src, radius, done) {
		var f = document.createElement('img');
		f.className = 'pwlb-fly';
		f.src = src;
		f.alt = '';
		var set = function (r, rad) { f.style.left = r.left + 'px'; f.style.top = r.top + 'px'; f.style.width = r.width + 'px'; f.style.height = r.height + 'px'; f.style.borderRadius = rad; };
		set(from, radius[0]);
		document.body.appendChild(f);
		f.getBoundingClientRect();
		requestAnimationFrame(function () {
			set(to, radius[1]);
			var end = function () { f.removeEventListener('transitionend', end); if (f.parentNode) f.parentNode.removeChild(f); done(); };
			f.addEventListener('transitionend', end);
			setTimeout(end, 600);
		});
	};

	var open = function (a) {
		if (!lb) build();
		var group = a.getAttribute('data-gallery');
		var links = group ? [].slice.call(document.querySelectorAll('a.glightbox[data-gallery="' + group.replace(/"/g, '\\"') + '"]')) : [a];
		items = links.map(function (l) {
			var img = l.querySelector('img');
			return { link: l, href: l.getAttribute('href'), caption: l.getAttribute('data-description') || '', alt: img ? img.alt : '', thumb: img ? (img.currentSrc || img.src) : l.getAttribute('href'), img: img };
		});
		idx = Math.max(0, links.indexOf(a));
		var gallery = a.closest('[data-field="gallery"]');
		opts = {
			grow: !reduce && !!a.closest('[data-fx-lightbox="grow"]'),
			swipe: !!(gallery && gallery.hasAttribute('data-fx-slide')),
			thumbs: !!(gallery && gallery.hasAttribute('data-fx-thumbs')),
		};
		opener = a;
		render();
		lb.hidden = false;
		document.documentElement.classList.add('pwlb-open');
		update(false);
		var item = items[idx];
		if (opts.grow && item.img && item.img.naturalWidth) {
			// the stage's image hidden while the picture flies there
			lb.classList.add('is-growing');
			requestAnimationFrame(function () { lb.classList.add('is-shown'); });
			var from = item.img.getBoundingClientRect();
			var fig = item.img.closest('figure');
			var radius = fig ? getComputedStyle(fig).borderRadius : '0px';
			fly(from, fit(item.img.naturalWidth, item.img.naturalHeight), item.thumb, [radius, '6px'], function () { lb.classList.remove('is-growing'); });
			item.img.style.visibility = 'hidden';
			setTimeout(function () { item.img.style.visibility = ''; }, 450);
		} else {
			requestAnimationFrame(function () { lb.classList.add('is-shown'); });
		}
		closeBtn.focus({ preventScroll: true });
	};

	var close = function () {
		if (!lb || lb.hidden || busy) return;
		busy = true;
		var item = items[idx];
		var finish = function () {
			lb.hidden = true;
			lb.classList.remove('is-shown', 'is-growing');
			track.innerHTML = '';
			document.documentElement.classList.remove('pwlb-open');
			busy = false;
			if (opener && document.contains(opener)) opener.focus({ preventScroll: true });
		};
		var r = item.img && !item.link.closest('[hidden]') ? item.img.getBoundingClientRect() : null;
		var big = track.querySelector('.pwlb-slide[data-i="' + idx + '"] img') || track.querySelector('img');
		if (opts.grow && r && r.width && big && big.complete && big.naturalWidth && r.bottom > 0 && r.top < window.innerHeight) {
			var from = big.getBoundingClientRect();
			lb.classList.add('is-growing');
			lb.classList.remove('is-shown');
			item.img.style.visibility = 'hidden';
			var fig = item.img.closest('figure');
			fly(from, r, big.currentSrc || big.src, ['6px', fig ? getComputedStyle(fig).borderRadius : '0px'], function () { item.img.style.visibility = ''; finish(); });
		} else {
			lb.classList.remove('is-shown');
			setTimeout(finish, reduce ? 0 : 200);
		}
	};

	// swiping (and dragging with a mouse when the slide follows)
	var startX = null, startY = 0, dx = 0, moved = false;
	var dragging = function () {
		stage.addEventListener('pointerdown', function (e) {
			if (items.length < 2 || (e.pointerType === 'mouse' && !opts.swipe)) return;
			startX = e.clientX; startY = e.clientY; dx = 0; moved = false;
			if (opts.swipe) track.classList.add('no-anim');
		});
		stage.addEventListener('pointermove', function (e) {
			if (startX === null) return;
			dx = e.clientX - startX;
			if (Math.abs(dx) > 6 && Math.abs(dx) > Math.abs(e.clientY - startY)) {
				moved = true;
				if (opts.swipe) track.style.transform = 'translateX(calc(' + (-idx * 100) + '% + ' + dx + 'px))';
			}
		});
		var end = function () {
			if (startX === null) return;
			startX = null;
			if (moved && Math.abs(dx) > 50) go(idx + (dx < 0 ? 1 : -1)); else update(true);
			setTimeout(function () { moved = false; }, 0);
		};
		stage.addEventListener('pointerup', end);
		stage.addEventListener('pointercancel', end);
		stage.addEventListener('pointerleave', end);
	};

	document.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('a.glightbox');
		if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey) return;
		e.preventDefault();
		open(a);
	});
	document.addEventListener('keydown', function (e) {
		if (!lb || lb.hidden) return;
		if (e.key === 'Escape') { e.preventDefault(); close(); }
		else if (e.key === 'ArrowLeft') go(idx - 1);
		else if (e.key === 'ArrowRight') go(idx + 1);
		else if (e.key === 'Tab') {
			// (the focus stays in the large view)
			var f = [].slice.call(lb.querySelectorAll('button')).filter(function (b) { return !b.hidden && b.offsetParent; });
			if (!f.length) return;
			var i = f.indexOf(document.activeElement);
			e.preventDefault();
			f[(i + (e.shiftKey ? -1 : 1) + f.length) % f.length].focus();
		}
	});

	window.pwLightbox = { open: open, close: close };
})();
