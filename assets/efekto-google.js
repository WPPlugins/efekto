/* Efekto 1.2.0: Google Ads conversions for a WooCommerce store (purchase value, currency, order id; cart; checkout).
 * Configuration comes from window.efektoGoogle (plain ids set by the plugin). Loads Google's gtag.js only when the
 * store has a Google Ads account and only after the Facebook tracking code is on (the same cookie consent). */
(function (w, d) {
	var C = w.efektoGoogle || {};
	var q = (w.efkGq = w.efkGq || []);
	if (w.efkG && w.efkG.real) {
		return;
	}
	var on = false;
	function load() {
		if (!C.tag) {
			return;
		}
		try {
			var s = d.createElement('script');
			s.async = 1;
			s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(C.tag);
			(d.head || d.documentElement).appendChild(s);
		} catch (e) {}
		w.dataLayer = w.dataLayer || [];
		w.gtag = w.gtag || function () {
			w.dataLayer.push(arguments);
		};
		w.gtag('js', new Date());
		w.gtag('config', C.tag);
	}
	function fire(k, v) {
		var st = C[k];
		if (!st || !w.gtag) {
			return;
		}
		v = v || {};
		var t = v.transaction_id ? String(v.transaction_id) : '';
		if (k === 'purchase' && t) {
			try {
				var key = 'efk_gp_' + t;
				if (w.localStorage.getItem(key)) {
					return;
				}
				w.localStorage.setItem(key, '1');
			} catch (e) {}
		}
		var p = { send_to: st };
		var n = Number(v.value);
		if (v.value != null && !isNaN(n)) {
			p.value = n;
		}
		if (v.currency) {
			p.currency = String(v.currency).toUpperCase();
		}
		if (t) {
			p.transaction_id = t;
		}
		try {
			w.gtag('event', 'conversion', p);
		} catch (e) {}
	}
	function start() {
		if (on) {
			return;
		}
		on = true;
		load();
		while (q.length) {
			var e = q.shift();
			fire(e[0], e[1]);
		}
	}
	w.efkG = function (k, v) {
		if (on) {
			fire(k, v);
		} else {
			q.push([k, v]);
		}
	};
	w.efkG.real = 1;
	var n = 0;
	(function wait() {
		if (w.fbq) {
			start();
			return;
		}
		if (n++ < 240) {
			setTimeout(wait, 500);
		}
	})();
})(window, document);
