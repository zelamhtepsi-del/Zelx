/*
 * Asiya Bareeva — progressive enhancement only; every link and page works without this file.
 * 1. Mobile menu. 2. Catalogue filtering without reload (real URLs, history, back/forward).
 * 3. Zoom of artwork photographs in a native <dialog>. 4. Background video with poster.
 * 5. Loading screen: fades out once the page has loaded (shown at least ~1.4 s, at most 2.5 s).
 * 6. Home slideshow. 7. Artwork photographs: thumbnails show the photo in the frame. 8. Project strip.
 */
(function () {
	'use strict';

	/* 1. Mobile menu: an overlay below the fixed-height header, nothing below moves. */
	var header = document.querySelector('[data-header]');
	var toggle = document.querySelector('[data-menu-toggle]');
	if (header && toggle) {
		var setOpen = function (open) {
			if (open) header.setAttribute('data-open', ''); else header.removeAttribute('data-open');
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		};
		toggle.addEventListener('click', function () { setOpen(!header.hasAttribute('data-open')); });
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && header.hasAttribute('data-open')) { setOpen(false); toggle.focus(); }
		});
	}

	/* 2. Catalogue: swap only the #catalog region; the last click wins. */
	var catalog = document.querySelector('[data-catalog]');
	var nav = document.querySelector('[data-catalog-nav]');
	if (catalog && nav && window.fetch && window.DOMParser && window.history.pushState) {
		var controller = null;
		var title = document.querySelector('[data-catalog-title]');

		var apply = function (doc, url) {
			var next = doc.querySelector('[data-catalog]');
			var nextNav = doc.querySelector('[data-catalog-nav]');
			var nextTitle = doc.querySelector('[data-catalog-title]');
			if (!next || !nextNav) { window.location.href = url; return; }
			catalog.innerHTML = next.innerHTML;
			catalog.setAttribute('data-title', next.getAttribute('data-title') || '');
			nav.innerHTML = nextNav.innerHTML;
			if (title && nextTitle) title.textContent = nextTitle.textContent;
			document.title = doc.title;
			var canonical = document.querySelector('link[rel="canonical"]');
			var nextCanonical = doc.querySelector('link[rel="canonical"]');
			if (canonical && nextCanonical) canonical.href = nextCanonical.href;
			var langs = document.querySelectorAll('a.lang');
			var nextLangs = doc.querySelectorAll('a.lang');
			for (var l = 0; l < langs.length && l < nextLangs.length; l++) langs[l].href = nextLangs[l].href;
		};

		var load = function (url, push) {
			if (controller) controller.abort();
			controller = new AbortController();
			var signal = controller.signal;
			catalog.setAttribute('aria-busy', 'true');
			fetch(url, { signal: signal, credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
				.then(function (response) {
					if (!response.ok) throw new Error(String(response.status));
					return response.text();
				})
				.then(function (html) {
					if (signal.aborted) return;
					var doc = new DOMParser().parseFromString(html, 'text/html');
					// One frame: the old results stay until the new ones are ready.
					requestAnimationFrame(function () {
						if (signal.aborted) return;
						apply(doc, url);
						if (push) history.pushState({ catalog: true }, '', url);
						catalog.removeAttribute('aria-busy');
						var top = nav.getBoundingClientRect().top;
						if (top < 0) nav.scrollIntoView({ block: 'start' });
					});
				})
				.catch(function (error) {
					if (error && error.name === 'AbortError') return;
					window.location.href = url; // fall back to a normal page load
				});
		};

		document.addEventListener('click', function (e) {
			var link = e.target.closest && e.target.closest('a[data-catalog-link]');
			if (!link || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
			if (link.origin !== location.origin) return;
			e.preventDefault();
			if (link.href === location.href) return;
			load(link.href, true);
		});
		history.replaceState({ catalog: true }, '', location.href);
		window.addEventListener('popstate', function (e) {
			if (e.state && e.state.catalog) load(location.href, false);
		});
	}

	/* 3. Zoom: native dialog, Esc closes, arrows move between photographs of the page. */
	var dialog = document.querySelector('[data-zoom-dialog]');
	var links = Array.prototype.slice.call(document.querySelectorAll('[data-zoom-link]'));
	if (dialog && typeof dialog.showModal === 'function' && links.length) {
		var image = dialog.querySelector('[data-zoom-image]');
		var index = 0;
		var opener = null;
		var show = function (i) {
			index = (i + links.length) % links.length;
			var source = links[index].querySelector('img');
			image.removeAttribute('src');
			image.width = Number(source.getAttribute('data-zoom-width')) || source.naturalWidth;
			image.height = Number(source.getAttribute('data-zoom-height')) || source.naturalHeight;
			image.alt = source.alt;
			image.src = source.getAttribute('data-zoom') || links[index].href;
		};
		links.forEach(function (link, i) {
			link.addEventListener('click', function (e) {
				if (e.metaKey || e.ctrlKey || e.shiftKey) return;
				e.preventDefault();
				opener = link;
				show(i);
				dialog.showModal();
			});
		});
		dialog.addEventListener('click', function (e) {
			if (e.target === dialog || e.target.closest('[data-zoom-close]')) dialog.close();
		});
		dialog.addEventListener('keydown', function (e) {
			if (links.length < 2) return;
			if (e.key === 'ArrowRight') { e.preventDefault(); show(index + 1); }
			if (e.key === 'ArrowLeft') { e.preventDefault(); show(index - 1); }
		});
		dialog.addEventListener('close', function () {
			image.removeAttribute('src');
			if (opener) opener.focus();
		});
	}

	/* 4. Video: choose the mobile or desktop file, fade in only once it really plays. */
	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	Array.prototype.forEach.call(document.querySelectorAll('.video'), function (box) {
		var video = box.querySelector('video');
		var button = box.querySelector('.video__toggle');
		if (!video) return;
		var mobile = window.matchMedia('(max-width: 639px)').matches;
		var src = (mobile && video.getAttribute('data-src-mobile')) || video.getAttribute('data-src');
		if (!src) return;
		var label = function () {
			if (!button) return;
			button.textContent = video.paused ? button.getAttribute('data-label-play') : button.getAttribute('data-label-pause');
		};
		video.addEventListener('playing', function () { box.classList.add('is-playing'); label(); });
		video.addEventListener('pause', label);
		video.src = src;
		if (button) {
			button.hidden = false;
			button.addEventListener('click', function () {
				if (video.paused) video.play(); else video.pause();
			});
		}
		if (reduceMotion) { label(); return; }
		video.preload = 'auto';
		var playing = video.play();
		if (playing && playing.catch) playing.catch(label);
	});

	/* 5. Loading screen (once per visit): long enough to see the logo drawn, never longer than 2.5 s. */
	var loader = document.querySelector('[data-loader]');
	var root = document.documentElement;
	if (loader && root.classList.contains('is-loading')) {
		var quiet = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		var minimum = quiet ? 600 : 1400;
		var done = false;
		var hide = function () {
			if (done) return;
			done = true;
			loader.classList.add('is-done');
			window.setTimeout(function () { root.classList.remove('is-loading'); loader.remove(); }, quiet ? 0 : 400);
		};
		var elapsed = function () { return window.performance && performance.now ? performance.now() : 0; };
		var ready = function () { window.setTimeout(hide, Math.max(0, minimum - elapsed())); };
		if (document.readyState === 'complete') ready(); else window.addEventListener('load', ready);
		window.setTimeout(hide, Math.max(0, 2500 - elapsed()));
	}

	var pad = function (n) { return (n < 10 ? '0' : '') + n; };

	/* 6. Home slideshow: ← →, keyboard, a slow automatic change (not with reduced motion). */
	var slides = document.querySelector('[data-slides]');
	if (slides) {
		var items = slides.querySelectorAll('[data-slide]');
		var caption = slides.querySelector('[data-slide-caption]');
		var counter = slides.querySelector('[data-slide-index]');
		var dots = slides.querySelectorAll('[data-slide-dots] i');
		var controls = slides.querySelector('[data-slide-controls]');
		var current = 0;
		var timer = null;
		var still = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		var go = function (i) {
			items[current].classList.remove('is-on');
			items[current].setAttribute('aria-hidden', 'true');
			items[current].setAttribute('tabindex', '-1');
			if (dots[current]) dots[current].classList.remove('is-on');
			current = (i + items.length) % items.length;
			var item = items[current];
			item.classList.add('is-on');
			item.removeAttribute('aria-hidden');
			item.removeAttribute('tabindex');
			if (dots[current]) dots[current].classList.add('is-on');
			if (counter) counter.textContent = pad(current + 1);
			if (caption) {
				caption.textContent = item.getAttribute('data-title');
				var project = item.getAttribute('data-project');
				if (project) {
					var span = document.createElement('span');
					span.textContent = ' · ' + project;
					caption.appendChild(span);
				}
			}
		};
		var restart = function () {
			if (timer) window.clearInterval(timer);
			if (!still) timer = window.setInterval(function () { go(current + 1); }, 6000);
		};
		if (items.length > 1 && controls) {
			controls.classList.remove('is-idle');
			slides.querySelector('[data-slide-prev]').addEventListener('click', function () { go(current - 1); restart(); });
			slides.querySelector('[data-slide-next]').addEventListener('click', function () { go(current + 1); restart(); });
			slides.addEventListener('keydown', function (e) {
				if (e.key === 'ArrowLeft') { go(current - 1); restart(); }
				if (e.key === 'ArrowRight') { go(current + 1); restart(); }
			});
			slides.addEventListener('mouseenter', function () { if (timer) window.clearInterval(timer); });
			slides.addEventListener('mouseleave', restart);
			restart();
		}
	}

	/* 7. Artwork: a thumbnail shows its photograph in the frame (the link still opens the full image). */
	var stage = document.querySelector('[data-stage]');
	if (stage) {
		var frame = stage.querySelector('[data-stage-frame]');
		var stageItems = stage.querySelectorAll('[data-stage-item]');
		var thumbs = stage.querySelectorAll('[data-stage-thumb]');
		var index = stage.querySelector('[data-stage-index]');
		Array.prototype.forEach.call(thumbs, function (thumb) {
			thumb.addEventListener('click', function (e) {
				if (e.metaKey || e.ctrlKey || e.shiftKey) return;
				e.preventDefault();
				var n = Number(thumb.getAttribute('data-stage-thumb'));
				Array.prototype.forEach.call(stageItems, function (item, i) { item.classList.toggle('is-on', i === n); });
				Array.prototype.forEach.call(thumbs, function (t, i) {
					t.classList.toggle('is-on', i === n);
					if (i === n) t.setAttribute('aria-current', 'true'); else t.removeAttribute('aria-current');
				});
				frame.style.setProperty('--ratio', stageItems[n].getAttribute('data-ratio'));
				if (index) index.textContent = String(n + 1);
			});
		});
	}

	/* 8. Project strip: ← → scroll by one photograph; the counter and bar follow the scroll. */
	var strip = document.querySelector('[data-strip]');
	var stripNav = document.querySelector('[data-strip-nav]');
	if (strip && stripNav) {
		var cells = strip.children;
		var stripIndex = stripNav.querySelector('[data-strip-index]');
		var stripBar = stripNav.querySelector('[data-strip-bar]');
		var at = function () {
			var left = strip.scrollLeft;
			var best = 0;
			for (var c = 0; c < cells.length; c++) if (cells[c].offsetLeft - strip.offsetLeft <= left + 4) best = c;
			if (strip.scrollLeft + strip.clientWidth >= strip.scrollWidth - 4) best = cells.length - 1;
			return best;
		};
		var update = function () {
			var n = at();
			stripIndex.textContent = pad(n + 1);
			stripBar.style.setProperty('--progress', ((n + 1) / cells.length * 100) + '%');
		};
		var move = function (step) {
			var n = Math.max(0, Math.min(cells.length - 1, at() + step));
			strip.scrollTo({ left: cells[n].offsetLeft - strip.offsetLeft, behavior: 'smooth' });
		};
		if (strip.scrollWidth > strip.clientWidth + 4) {
			stripNav.classList.remove('is-idle');
			stripNav.querySelector('[data-strip-prev]').addEventListener('click', function () { move(-1); });
			stripNav.querySelector('[data-strip-next]').addEventListener('click', function () { move(1); });
			strip.addEventListener('scroll', function () { window.requestAnimationFrame(update); }, { passive: true });
		}
	}
})();
