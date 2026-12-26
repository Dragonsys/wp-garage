/**
 * Dragonsys Garage Registry - front end.
 *
 * Loaded in the footer only on the pages that show garage content. It tidies up
 * what the display templates print: it links bare web addresses, turns the list
 * fields into lists and video tiles, groups modifications by category, adds units,
 * hides empty rows and sections, opens photos and videos in a lightbox, and runs
 * the vehicle filter on the Timeslips page. Every block guards against running
 * twice, so a page that still carries an older inline copy is not doubled up.
 */

/* Lists, video tiles, modification groups and units on the vehicle page. */
(function () {
	if (window.__drRich) { return; }
	window.__drRich = 1;
	var AMP = '&';

	function clean(u) {
		while (u.length > 1) {
			var c = u.slice(-1);
			if ('.,;:!)'.indexOf(c) > -1) { u = u.slice(0, -1); } else { break; }
		}
		return u;
	}

	function lines(el) {
		var html = el.innerHTML;
		html = html.replace(/<\/p>\s*<p[^>]*>/gi, '<br>');
		html = html.replace(/<\/?p[^>]*>/gi, '');
		var parts = html.split(/<br\s*\/?>/i);
		var out = [];
		for (var i = 0; i < parts.length; i++) {
			var d = document.createElement('div');
			d.innerHTML = parts[i];
			var t = d.textContent.replace(/ /g, ' ').trim();
			if (!t) { continue; }
			var m = t.match(/https?:\/\/\S+/);
			var url = m ? clean(m[0]) : '';
			var title = m ? t.slice(0, m.index) : t;
			title = title.replace(/[\s|:–—-]+$/, '').trim();
			if (url) { if (!title) { title = url; } }
			out.push({ title: title, url: url });
		}
		return out;
	}

	function doLinks() {
		var els = document.querySelectorAll('.dr-links');
		for (var i = 0; i < els.length; i++) {
			var el = els[i];
			if (el.getAttribute('data-dr-done')) { continue; }
			el.setAttribute('data-dr-done', '1');
			var items = lines(el);
			if (!items.length) { el.innerHTML = ''; continue; }
			var ul = document.createElement('ul');
			ul.className = 'dr-linklist';
			for (var j = 0; j < items.length; j++) {
				var li = document.createElement('li');
				if (items[j].url) {
					var a = document.createElement('a');
					a.href = items[j].url;
					a.target = '_blank';
					a.rel = 'noopener';
					a.textContent = items[j].title;
					li.appendChild(a);
				} else {
					li.textContent = items[j].title;
				}
				ul.appendChild(li);
			}
			el.innerHTML = '';
			el.appendChild(ul);
		}
	}

	function ytId(u) {
		var re = new RegExp('(?:youtu\\.be/|[?' + AMP + ']v=|/embed/|/shorts/|/live/)([A-Za-z0-9_-]{6,})');
		var m = u.match(re);
		return m ? m[1] : '';
	}

	function doVideos() {
		var els = document.querySelectorAll('.dr-videos');
		for (var i = 0; i < els.length; i++) {
			var el = els[i];
			if (el.getAttribute('data-dr-done')) { continue; }
			el.setAttribute('data-dr-done', '1');
			var items = lines(el);
			var frag = document.createDocumentFragment();
			var n = 0;
			for (var j = 0; j < items.length; j++) {
				var url = items[j].url;
				if (!url) { continue; }
				var title = items[j].title === url ? '' : items[j].title;
				var a = document.createElement('a');
				a.className = 'dr-vid dr-play';
				a.href = url;
				a.target = '_blank';
				a.rel = 'noopener';
				var id = ytId(url);
				if (id) {
					a.setAttribute('data-yt', id);
					var im = document.createElement('img');
					im.loading = 'lazy';
					im.alt = title || 'Video';
					im.src = 'https://i.ytimg.com/vi/' + id + '/hqdefault.jpg';
					a.appendChild(im);
				} else {
					a.setAttribute('data-file', url);
					var vd = document.createElement('video');
					vd.src = url + '#t=0.5';
					vd.preload = 'metadata';
					vd.muted = true;
					vd.setAttribute('playsinline', '');
					a.appendChild(vd);
				}
				var pl = document.createElement('span');
				pl.className = 'dr-vidplay';
				a.appendChild(pl);
				if (title) {
					var cp = document.createElement('span');
					cp.className = 'dr-vidcap';
					cp.textContent = title;
					a.appendChild(cp);
				}
				frag.appendChild(a);
				n++;
			}
			el.innerHTML = '';
			if (n) { el.appendChild(frag); }
		}
	}

	function bit(el) {
		if (!el) { return null; }
		var txt = el.textContent.replace(/\s+/g, ' ').trim();
		if (!txt) { return null; }
		var u = (el.getAttribute('data-href') || '').trim();
		if (!u) { return document.createTextNode(txt); }
		if (!/^https?:/i.test(u)) { u = 'https://' + u.replace(/^\/+/, ''); }
		var a = document.createElement('a');
		a.href = u;
		a.target = '_blank';
		a.rel = 'noopener';
		a.textContent = txt;
		return a;
	}

	function piece(src) {
		var me = src.querySelector('.dr-mfr');
		var pe = src.querySelector('.dr-part');
		var mt = me ? me.textContent.replace(/\s+/g, ' ').trim() : '';
		var pt = pe ? pe.textContent.replace(/\s+/g, ' ').trim() : '';
		if (mt) { if (pt) { if (pt.toLowerCase().indexOf(mt.toLowerCase()) === 0) { me = null; } } }
		var m = bit(me);
		var p = bit(pe);
		if (!m) { if (!p) { return null; } }
		var li = document.createElement('li');
		if (m) { li.appendChild(m); }
		if (m) { if (p) { li.appendChild(document.createTextNode(' ')); } }
		if (p) { li.appendChild(p); }
		return li;
	}

	function doUnits() {
		var els = document.querySelectorAll('.dr-unit');
		for (var i = 0; i < els.length; i++) {
			var el = els[i];
			if (el.getAttribute('data-dr-done')) { continue; }
			el.setAttribute('data-dr-done', '1');
			var txt = el.textContent.replace(/ /g, ' ').replace(/\s+/g, ' ').trim();
			if (!txt) { continue; }
			if (!/[0-9]\s*$/.test(txt)) { continue; }
			var u = el.getAttribute('data-unit') || '';
			var pm = u.match(/\(([^)]+)\)/);
			if (pm) { u = pm[1]; }
			if (!u) { continue; }
			if (u === 'F') { u = String.fromCharCode(176) + 'F'; }
			var s = document.createElement('span');
			s.className = 'dr-uom';
			s.textContent = u;
			el.textContent = txt;
			el.appendChild(document.createTextNode(' '));
			el.appendChild(s);
		}
	}

	function doBullets() {
		var els = document.querySelectorAll('.dr-bullets');
		for (var i = 0; i < els.length; i++) {
			var el = els[i];
			if (el.getAttribute('data-dr-done')) { continue; }
			el.setAttribute('data-dr-done', '1');
			var html = el.innerHTML;
			html = html.replace(/<\/p>\s*<p[^>]*>/gi, '<br>');
			html = html.replace(/<\/?p[^>]*>/gi, '');
			var parts = html.split(/<br\s*\/?>/i);
			var ul = document.createElement('ul');
			ul.className = 'dr-itemlist';
			var n = 0;
			for (var j = 0; j < parts.length; j++) {
				var probe = document.createElement('div');
				probe.innerHTML = parts[j];
				if (!probe.textContent.replace(/ /g, ' ').trim()) { continue; }
				var li = document.createElement('li');
				li.innerHTML = parts[j];
				ul.appendChild(li);
				n++;
			}
			el.innerHTML = '';
			if (n) { el.appendChild(ul); }
		}
	}

	function doMods() {
		var wraps = document.querySelectorAll('.dr-mods');
		for (var w = 0; w < wraps.length; w++) {
			var wrap = wraps[w];
			if (wrap.getAttribute('data-dr-done')) { continue; }
			var items = wrap.querySelectorAll('.dr-mod');
			if (!items.length) { continue; }
			wrap.setAttribute('data-dr-done', '1');
			var order = [];
			var map = {};
			for (var i = 0; i < items.length; i++) {
				var it = items[i];
				var cat = (it.getAttribute('data-cat') || '').trim();
				if (!cat) { cat = 'Other'; }
				if (!map[cat]) { map[cat] = []; order.push(cat); }
				map[cat].push(it);
			}
			var frag = document.createDocumentFragment();
			for (var c = 0; c < order.length; c++) {
				var sec = document.createElement('section');
				sec.className = 'dr-modgroup';
				var h = document.createElement('h4');
				h.textContent = order[c];
				sec.appendChild(h);
				var ul = document.createElement('ul');
				var list = map[order[c]];
				for (var j = 0; j < list.length; j++) {
					var li = piece(list[j]);
					if (li) { ul.appendChild(li); }
				}
				sec.appendChild(ul);
				frag.appendChild(sec);
			}
			wrap.innerHTML = '';
			wrap.appendChild(frag);
		}
	}

	function chip(d) {
		var s = document.createElement('span');
		s.className = 'dr-dist';
		s.textContent = d;
		return s;
	}

	function doSlips() {
		var cells = document.querySelectorAll('.dr-dateonly');
		for (var i = 0; i < cells.length; i++) {
			var c = cells[i];
			if (c.getAttribute('data-dr-done')) { continue; }
			c.setAttribute('data-dr-done', '1');
			var tx = c.textContent.replace(/\s+/g, ' ').trim();
			c.textContent = tx.replace(/\s+\d{1,2}:\d{2}\s*([ap]m)?$/i, '');
		}
		var picks = document.querySelectorAll('.dr-pick');
		for (var k = 0; k < picks.length; k++) {
			var pc = picks[k];
			if (pc.getAttribute('data-dr-done')) { continue; }
			pc.setAttribute('data-dr-done', '1');
			var q = (pc.getAttribute('data-q') || '').trim();
			var e = (pc.getAttribute('data-e') || '').trim();
			var v = q;
			var d = '1/4';
			if (!q) { v = e; d = '1/8'; }
			if (!v) { continue; }
			pc.textContent = v;
			pc.appendChild(chip(d));
		}
		var vals = document.querySelectorAll('.dr-val');
		for (var n = 0; n < vals.length; n++) {
			var vc = vals[n];
			if (vc.getAttribute('data-dr-done')) { continue; }
			vc.setAttribute('data-dr-done', '1');
			if (!vc.textContent.replace(/\s+/g, ' ').trim()) { continue; }
			vc.appendChild(chip(vc.getAttribute('data-dist') || ''));
		}
	}

	function run() {
		doLinks();
		doVideos();
		doBullets();
		doMods();
		doSlips();
		doUnits();
	}

	run();
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); }
})();

/* Turn bare web addresses in the page text into links. */
(function () {
	var SEL = '.dr-vehicle,.dr-track,.dr-ref,.dr-slip,.dr-result';
	var RE = /https?:\/\/[^\s<>]+/g;

	function strip(u) {
		while (u.length && /[.,;:!?)]/.test(u.slice(-1))) { u = u.slice(0, -1); }
		return u;
	}

	function run() {
		document.querySelectorAll(SEL).forEach(function (root) {
			var w = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
			var list = [];
			var n;
			while ((n = w.nextNode())) {
				if (n.nodeValue && n.nodeValue.indexOf('http') > -1) {
					var p = n.parentNode;
					var skip = false;
					while (p && p !== root) {
						var tn = p.nodeName;
						if (tn === 'A' || tn === 'SCRIPT' || tn === 'STYLE') { skip = true; break; }
						p = p.parentNode;
					}
					if (!skip) { list.push(n); }
				}
			}
			list.forEach(function (t) {
				var s = t.nodeValue;
				var frag = document.createDocumentFragment();
				var last = 0;
				var m;
				var found = false;
				RE.lastIndex = 0;
				while ((m = RE.exec(s)) !== null) {
					found = true;
					if (m.index > last) { frag.appendChild(document.createTextNode(s.slice(last, m.index))); }
					var url = strip(m[0]);
					var a = document.createElement('a');
					a.href = url;
					a.target = '_blank';
					a.rel = 'noopener';
					a.textContent = url;
					frag.appendChild(a);
					last = m.index + url.length;
				}
				if (last < s.length) { frag.appendChild(document.createTextNode(s.slice(last))); }
				if (found) { t.parentNode.replaceChild(frag, t); }
			});
		});
	}

	run();
})();

/* Open a photo in a lightbox. */
(function () {
	if (window.__drLB) { return; }
	window.__drLB = 1;
	var ov = null;

	function onKey(e) {
		if (e.key === 'Escape') { shut(); }
	}

	function shut() {
		if (ov) {
			ov.parentNode.removeChild(ov);
			ov = null;
			document.removeEventListener('keydown', onKey);
		}
	}

	document.addEventListener('click', function (e) {
		var a = e.target && e.target.closest ? e.target.closest('.dr-photo') : null;
		if (!a) { return; }
		if (e.metaKey || e.ctrlKey || e.shiftKey || e.button) { return; }
		e.preventDefault();
		shut();
		ov = document.createElement('div');
		ov.className = 'dr-lightbox';
		var im = document.createElement('img');
		im.src = a.getAttribute('href');
		var t = a.querySelector('img');
		if (t) { im.alt = t.getAttribute('alt') || ''; }
		ov.appendChild(im);
		var b = document.createElement('button');
		b.className = 'dr-lb-close';
		b.setAttribute('aria-label', 'Close');
		b.textContent = '×';
		ov.appendChild(b);
		ov.addEventListener('click', shut);
		document.body.appendChild(ov);
		document.addEventListener('keydown', onKey);
	});
})();

/* Link a table cell to the address held in its data-href. */
(function () {
	if (window.__drLnk) { return; }
	window.__drLnk = 1;

	function run() {
		var cells = document.querySelectorAll('td.dr-lnk[data-href]');
		for (var i = 0; i < cells.length; i++) {
			var c = cells[i];
			var u = (c.getAttribute('data-href') || '').trim();
			if (!u) { continue; }
			if (c.querySelector('a')) { continue; }
			if (!/^https?:/i.test(u)) { u = 'https://' + u.replace(/^\/+/, ''); }
			var txt = c.textContent.trim();
			if (!txt) { continue; }
			var a = document.createElement('a');
			a.href = u;
			a.target = '_blank';
			a.rel = 'noopener';
			a.textContent = txt;
			c.textContent = '';
			c.appendChild(a);
		}
	}

	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { run(); }
})();

/* Hide empty rows and the sections that have nothing in them. */
(function () {
	if (window.__drTidy) { return; }
	window.__drTidy = 1;

	function txt(el) {
		return el.textContent.replace(/ /g, ' ').replace(/\s+/g, ' ').trim();
	}

	function hasStuff(el) {
		if (el.tagName === 'TABLE') {
			var rows = el.querySelectorAll('tbody tr');
			var live = 0;
			for (var i = 0; i < rows.length; i++) {
				if (rows[i].getAttribute('data-dr-hidden') !== '1') { live++; }
			}
			return live > 0;
		}
		if (el.querySelector) {
			if (el.querySelector('img,a,iframe,video')) { return true; }
		}
		return txt(el).length > 0;
	}

	function run() {
		var i;
		var j;
		var specRows = document.querySelectorAll('table.dr-specs tr, table.dr-spec tr');
		for (i = 0; i < specRows.length; i++) {
			var tr = specRows[i];
			var td = tr.querySelector('td');
			if (!td) { continue; }
			var empty = false;
			if (txt(td).length === 0) {
				if (!td.querySelector('img,a,iframe')) { empty = true; }
			}
			if (empty) {
				tr.setAttribute('data-dr-hidden', '1');
				tr.style.display = 'none';
			}
		}
		var heads = document.querySelectorAll('.dr-vehicle h3, .dr-track h3, .dr-ref h3');
		for (i = 0; i < heads.length; i++) {
			var h = heads[i];
			var block = [];
			var n = h.nextElementSibling;
			while (n) {
				if (n.tagName === 'H3') { break; }
				block.push(n);
				n = n.nextElementSibling;
			}
			var keep = false;
			for (j = 0; j < block.length; j++) {
				if (hasStuff(block[j])) { keep = true; break; }
			}
			if (!keep) {
				h.style.display = 'none';
				for (j = 0; j < block.length; j++) { block[j].style.display = 'none'; }
			}
		}
	}

	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { run(); }
})();

/* The timeslip page: units, empty rows, empty columns and empty sections. */
(function () {
	if (window.__drSlipTidy) { return; }
	window.__drSlipTidy = 1;

	function txt(el) {
		return el.textContent.replace(/ /g, ' ').replace(/\s+/g, ' ').trim();
	}

	function has(el) {
		if (el.getAttribute) { if (el.getAttribute('data-dr-hidden') === '1') { return false; } }
		if (el.tagName === 'TABLE') {
			var rows = el.querySelectorAll('tr');
			var live = 0;
			for (var i = 0; i < rows.length; i++) {
				if (rows[i].parentNode.tagName === 'THEAD') { continue; }
				if (rows[i].getAttribute('data-dr-hidden') !== '1') { live++; }
			}
			return live > 0;
		}
		if (el.querySelector) { if (el.querySelector('img,a,iframe,video')) { return true; } }
		return txt(el).length > 0;
	}

	function doUnits() {
		var els = document.querySelectorAll('.dr-unit');
		for (var i = 0; i < els.length; i++) {
			var el = els[i];
			if (el.getAttribute('data-dr-done')) { continue; }
			el.setAttribute('data-dr-done', '1');
			var text = el.textContent.replace(/ /g, ' ').replace(/\s+/g, ' ').trim();
			if (!text) { continue; }
			if (!/[0-9]\s*$/.test(text)) { continue; }
			var u = el.getAttribute('data-unit') || '';
			if (!u) { continue; }
			if (u === 'F') { u = String.fromCharCode(176) + 'F'; }
			var s = document.createElement('span');
			s.className = 'dr-uom';
			s.textContent = u;
			el.textContent = text;
			el.appendChild(document.createTextNode(' '));
			el.appendChild(s);
		}
	}

	function run() {
		doUnits();
		var roots = document.querySelectorAll('.dr-slip');
		for (var r = 0; r < roots.length; r++) {
			var root = roots[r];
			var i;
			var j;
			var rows = root.querySelectorAll('table.dr-head tr');
			for (i = 0; i < rows.length; i++) {
				var td = rows[i].querySelector('td');
				if (!td) { continue; }
				if (txt(td).length === 0) {
					if (!td.querySelector('img,a,iframe')) {
						rows[i].setAttribute('data-dr-hidden', '1');
						rows[i].style.display = 'none';
					}
				}
			}
			var incs = root.querySelectorAll('table.dr-inc');
			for (i = 0; i < incs.length; i++) {
				var tbl = incs[i];
				var heads = tbl.querySelectorAll('thead th');
				var body = tbl.querySelectorAll('tbody tr');
				var kept = 0;
				for (var c = 0; c < heads.length; c++) {
					var used = false;
					for (var b = 0; b < body.length; b++) {
						var cell = body[b].children[c];
						if (cell) { if (txt(cell).length > 0) { used = true; break; } }
					}
					if (used) { kept++; continue; }
					heads[c].style.display = 'none';
					for (var b2 = 0; b2 < body.length; b2++) {
						var cc = body[b2].children[c];
						if (cc) { cc.style.display = 'none'; }
					}
				}
				if (kept === 0) {
					tbl.setAttribute('data-dr-hidden', '1');
					tbl.style.display = 'none';
				}
			}
			var hs = root.querySelectorAll('h3');
			for (i = 0; i < hs.length; i++) {
				var h3 = hs[i];
				var block = [];
				var n = h3.nextElementSibling;
				while (n) {
					if (n.tagName === 'H3') { break; }
					block.push(n);
					n = n.nextElementSibling;
				}
				var keep = false;
				for (j = 0; j < block.length; j++) {
					if (has(block[j])) { keep = true; break; }
				}
				if (!keep) {
					h3.style.display = 'none';
					for (j = 0; j < block.length; j++) { block[j].style.display = 'none'; }
				}
			}
		}
	}

	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { run(); }
})();

/* Play a video from the vehicle page in a lightbox. */
(function () {
	if (window.__drVLB) { return; }
	window.__drVLB = 1;
	var AMP = '&';
	var ov = null;

	function onKey(e) {
		if (e.key === 'Escape') { shut(); }
	}

	function shut() {
		if (ov) {
			if (ov.parentNode) { ov.parentNode.removeChild(ov); }
			ov = null;
			document.removeEventListener('keydown', onKey);
		}
	}

	document.addEventListener('click', function (e) {
		var a = null;
		if (e.target) { if (e.target.closest) { a = e.target.closest('.dr-play'); } }
		if (!a) { return; }
		if (e.metaKey || e.ctrlKey || e.shiftKey || e.button) { return; }
		e.preventDefault();
		shut();
		ov = document.createElement('div');
		ov.className = 'dr-lightbox dr-lb-video';
		var box = document.createElement('div');
		box.className = 'dr-lbbox';
		var yt = a.getAttribute('data-yt');
		if (yt) {
			var f = document.createElement('iframe');
			f.src = 'https://www.youtube-nocookie.com/embed/' + yt + '?autoplay=1' + AMP + 'rel=0' + AMP + 'modestbranding=1';
			f.setAttribute('allow', 'accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture');
			f.setAttribute('allowfullscreen', '');
			f.setAttribute('title', 'Video');
			box.appendChild(f);
		} else {
			var v = document.createElement('video');
			v.src = a.getAttribute('data-file') || a.getAttribute('href');
			v.controls = true;
			v.autoplay = true;
			v.setAttribute('playsinline', '');
			box.appendChild(v);
		}
		ov.appendChild(box);
		var b = document.createElement('button');
		b.className = 'dr-lb-close';
		b.setAttribute('aria-label', 'Close');
		b.textContent = '×';
		ov.appendChild(b);
		ov.addEventListener('click', function (ev) {
			if (ev.target === ov || ev.target === b) { shut(); }
		});
		document.body.appendChild(ov);
		document.addEventListener('keydown', onKey);
	});
})();

/* The Timeslips page: a vehicle picker that filters the table. */
(function () {
	function run() {
		var body = document.getElementById('dr-slipbody');
		var sel = document.getElementById('dr-vehsel');
		if (!body || !sel) { return; }
		// An older copy of this page ran the same code inline; leave its work alone.
		if (sel.options.length > 1 || sel.getAttribute('data-dr-done')) { return; }
		sel.setAttribute('data-dr-done', '1');

		var rows = body.querySelectorAll('tr');
		var cnt = document.getElementById('dr-slipcount');
		var back = document.getElementById('dr-backlink');
		var seen = {};
		var opts = [];
		var i;

		for (i = 0; i < rows.length; i++) {
			var s = rows[i].getAttribute('data-veh') || '';
			var cell = rows[i].querySelector('.dr-vehcell');
			var n = '';
			if (cell) {
				var nk = cell.getAttribute('data-nick') || '';
				if (nk) { cell.textContent = nk; }
				n = cell.textContent.replace(/\s+/g, ' ').trim();
			}
			if (s) {
				if (!seen[s]) { seen[s] = n || s; opts.push(s); }
			}
		}

		opts.sort(function (a, b) { return seen[a].localeCompare(seen[b]); });
		for (var j = 0; j < opts.length; j++) {
			var o = document.createElement('option');
			o.value = opts[j];
			o.textContent = seen[opts[j]];
			sel.appendChild(o);
		}

		function apply(v) {
			var shown = 0;
			for (var k = 0; k < rows.length; k++) {
				var m = true;
				if (v) { m = (rows[k].getAttribute('data-veh') === v); }
				rows[k].style.display = m ? '' : 'none';
				if (m) { shown++; }
			}
			cnt.textContent = shown + (shown === 1 ? ' run' : ' runs');
			if (v) {
				back.style.display = '';
				back.href = '/vehicle/' + v + '/';
				back.textContent = 'Back to ' + (seen[v] || 'vehicle');
			} else {
				back.style.display = 'none';
			}
		}

		var q = '';
		try { q = new URLSearchParams(window.location.search).get('car') || ''; } catch (err) { q = ''; }
		if (q) { if (!seen[q]) { q = ''; } }
		sel.value = q;
		apply(q);
		sel.addEventListener('change', function () {
			var v = sel.value;
			apply(v);
			var u = window.location.pathname;
			if (v) { u = u + '?car=' + encodeURIComponent(v); }
			try { window.history.replaceState(null, '', u); } catch (err) { /* The address bar is cosmetic. */ }
		});
	}

	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { run(); }
})();
