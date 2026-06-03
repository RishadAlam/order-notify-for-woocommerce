/* =====================================================================
   Order Notify for WooCommerce — Documentation interactions
   Vanilla JS, no dependencies. Progressive enhancement only.
   ===================================================================== */
(function () {
	'use strict';

	var prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var $ = function (sel, ctx) { return (ctx || document).querySelector(sel); };
	var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); };

	/* ---- Theme toggle ------------------------------------------------ */
	var SUN = '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.5 1.5M17.5 17.5L19 19M5 19l1.5-1.5M17.5 6.5L19 5"/>';
	var MOON = '<path d="M21 12.8A9 9 0 1111.2 3 7 7 0 0021 12.8z"/>';
	var root = document.documentElement;
	var themeIcon = $('#themeIcon');

	function applyTheme(t) {
		root.setAttribute('data-theme', t);
		if (themeIcon) { themeIcon.innerHTML = t === 'dark' ? MOON : SUN; }
		try { localStorage.setItem('onfw-docs-theme', t); } catch (e) {}
	}
	(function initTheme() {
		var saved = null;
		try { saved = localStorage.getItem('onfw-docs-theme'); } catch (e) {}
		if (!saved) { saved = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'; }
		applyTheme(saved);
	})();
	var tBtn = $('#themeToggle');
	if (tBtn) {
		tBtn.addEventListener('click', function () {
			applyTheme(root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark');
		});
	}

	/* ---- Mobile sidebar --------------------------------------------- */
	var sidebar = $('#sidebar');
	var scrim = $('#scrim');
	var menuBtn = $('#menuToggle');
	function setMenu(open) {
		if (!sidebar) { return; }
		sidebar.classList.toggle('open', open);
		if (scrim) { scrim.classList.toggle('open', open); }
		if (menuBtn) { menuBtn.setAttribute('aria-expanded', String(open)); }
	}
	if (menuBtn) { menuBtn.addEventListener('click', function () { setMenu(!sidebar.classList.contains('open')); }); }
	if (scrim) { scrim.addEventListener('click', function () { setMenu(false); }); }

	/* ---- Scrollspy + read progress ---------------------------------- */
	var links = $$('.sidebar__link');
	var linkMap = {};
	links.forEach(function (a) {
		var id = a.getAttribute('href').slice(1);
		linkMap[id] = a;
		a.addEventListener('click', function () { setMenu(false); });
	});
	var sections = $$('.doc-section, .hero');
	if ('IntersectionObserver' in window && sections.length) {
		var spy = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) {
				if (en.isIntersecting) {
					var id = en.target.id;
					links.forEach(function (l) { l.classList.remove('is-active'); });
					if (linkMap[id]) { linkMap[id].classList.add('is-active'); }
				}
			});
		}, { rootMargin: '-45% 0px -50% 0px', threshold: 0 });
		sections.forEach(function (s) { spy.observe(s); });
	}
	var progress = $('#readProgress');
	function updateProgress() {
		if (!progress) { return; }
		var h = document.documentElement;
		var max = h.scrollHeight - h.clientHeight;
		var pct = max > 0 ? (h.scrollTop / max) * 100 : 0;
		progress.style.width = pct + '%';
	}
	window.addEventListener('scroll', updateProgress, { passive: true });
	updateProgress();

	/* ---- Search filter (sidebar) ------------------------------------ */
	var search = $('#search');
	if (search) {
		search.addEventListener('input', function () {
			var q = this.value.trim().toLowerCase();
			links.forEach(function (a) {
				var hit = a.textContent.toLowerCase().indexOf(q) !== -1;
				a.style.display = (q === '' || hit) ? '' : 'none';
			});
			$$('.sidebar__group').forEach(function (g) {
				var anyVisible = $$('.sidebar__link', g).some(function (a) { return a.style.display !== 'none'; });
				g.style.display = anyVisible ? '' : 'none';
			});
		});
		search.addEventListener('keydown', function (e) {
			if (e.key === 'Enter') {
				var first = links.filter(function (a) { return a.style.display !== 'none'; })[0];
				if (first) { window.location.hash = first.getAttribute('href'); setMenu(false); }
			}
		});
	}

	/* ---- Copy buttons on code blocks -------------------------------- */
	var COPY = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 012-2h10"/></svg>';
	var TICK = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>';
	$$('.code-block').forEach(function (block) {
		var btn = document.createElement('button');
		btn.className = 'copy-btn';
		btn.type = 'button';
		btn.setAttribute('aria-label', 'Copy code');
		btn.innerHTML = COPY;
		btn.addEventListener('click', function () {
			var code = $('code', block);
			var text = code ? code.textContent : '';
			var done = function () {
				btn.classList.add('copied');
				btn.innerHTML = TICK;
				setTimeout(function () { btn.classList.remove('copied'); btn.innerHTML = COPY; }, 1600);
			};
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(text).then(done, fallback);
			} else { fallback(); }
			function fallback() {
				var ta = document.createElement('textarea');
				ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0';
				document.body.appendChild(ta); ta.select();
				try { document.execCommand('copy'); done(); } catch (e) {}
				document.body.removeChild(ta);
			}
		});
		block.appendChild(btn);
	});

	/* ---- Lightbox ---------------------------------------------------- */
	var lb = $('#lightbox');
	var lbImg = $('#lightboxImg');
	var lbClose = $('#lightboxClose');
	function openLb(src, alt) {
		if (!lb) { return; }
		lbImg.src = src; lbImg.alt = alt || '';
		lb.classList.add('open');
	}
	function closeLb() { if (lb) { lb.classList.remove('open'); lbImg.src = ''; lbImg.alt = ''; } }
	$$('figure.shot .shot__img, figure.shot .shot__zoom').forEach(function (el) {
		el.addEventListener('click', function () {
			var img = el.tagName === 'IMG' ? el : $('img', el.closest('figure'));
			if (img) { openLb(img.src, img.alt); }
		});
	});
	if (lbClose) { lbClose.addEventListener('click', closeLb); }
	if (lb) { lb.addEventListener('click', function (e) { if (e.target === lb) { closeLb(); } }); }
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeLb(); } });

	/* ---- Tutorial players ------------------------------------------- */
	$$('.tutorial').forEach(function (tut) {
		var slides = $$('.tutorial__slide', tut);
		if (!slides.length) { return; }
		var dotsWrap = $('.tutorial__dots', tut);
		var bar = $('.tutorial__bar > i', tut);
		var playBtn = $('.t-play', tut);
		var interval = parseInt(tut.getAttribute('data-interval'), 10) || 5500;
		var autoplay = tut.getAttribute('data-autoplay') === 'true' && !prefersReduced;
		var idx = 0;
		var playing = false;
		var timer = null;

		var PLAY = '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><polygon points="7 5 19 12 7 19"/></svg>';
		var PAUSE = '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="5" width="4" height="14"/><rect x="14" y="5" width="4" height="14"/></svg>';

		// build dots
		slides.forEach(function (_, i) {
			var d = document.createElement('button');
			d.type = 'button';
			d.setAttribute('aria-label', 'Go to step ' + (i + 1));
			d.setAttribute('role', 'tab');
			d.setAttribute('aria-selected', 'false');
			d.addEventListener('click', function () { stop(); show(i); });
			dotsWrap.appendChild(d);
		});
		var dots = $$('button', dotsWrap);

		function restartBar() {
			if (!bar || prefersReduced) { return; }
			bar.classList.remove('run');
			bar.style.animationDuration = interval + 'ms';
			void bar.offsetWidth; // reflow
			bar.classList.add('run');
		}
		function clearBar() { if (bar) { bar.classList.remove('run'); bar.style.width = '0'; } }

		function show(i) {
			idx = (i + slides.length) % slides.length;
			slides.forEach(function (s, n) { s.classList.toggle('active', n === idx); });
			dots.forEach(function (d, n) {
				d.setAttribute('aria-selected', String(n === idx));
				d.classList.toggle('active', n === idx);
			});
			if (playing) { schedule(); restartBar(); }
		}
		function schedule() {
			clearTimeout(timer);
			timer = setTimeout(function () { show(idx + 1); }, interval);
		}
		function play() {
			playing = true;
			if (playBtn) { playBtn.innerHTML = PAUSE; }
			schedule(); restartBar();
		}
		function stop() {
			playing = false;
			clearTimeout(timer);
			clearBar();
			if (playBtn) { playBtn.innerHTML = PLAY; }
		}

		if (playBtn) {
			playBtn.addEventListener('click', function () { playing ? stop() : play(); });
		}
		var prev = $('.t-prev', tut), next = $('.t-next', tut);
		if (prev) { prev.addEventListener('click', function () { stop(); show(idx - 1); }); }
		if (next) { next.addEventListener('click', function () { stop(); show(idx + 1); }); }

		show(0);
		if (!playBtn) { return; }
		playBtn.innerHTML = PLAY;

		// autoplay only while visible
		if ('IntersectionObserver' in window) {
			var io = new IntersectionObserver(function (entries) {
				entries.forEach(function (en) {
					if (en.isIntersecting) { if (autoplay && !playing) { play(); } }
					else if (playing) { stop(); }
				});
			}, { threshold: 0.4 });
			io.observe(tut);
		} else if (autoplay) { play(); }
	});
})();
