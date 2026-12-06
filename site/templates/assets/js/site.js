/*
 * Asiya Bareeva — progressive enhancement only; every link and page works without this file.
 * 1. Mobile menu. 2. Catalogue filtering without reload (real URLs, history, back/forward).
 * 3. Zoom of artwork photographs in a native <dialog>. 4. Background video with poster.
 * 5. Loading screen: fades out once the page has loaded (shown at least ~1.4 s, at most 2.5 s).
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
			var langs = document.querySelector('.lang');
			var nextLangs = doc.querySelector('.lang');
			if (langs && nextLangs) langs.innerHTML = nextLangs.innerHTML;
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
})();
