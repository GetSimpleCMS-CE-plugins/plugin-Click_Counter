(function () {
	'use strict';

	function getClientToken() {
		var key = 'gscc_client_token';
		try {
			var token = window.localStorage.getItem(key);
			if (!token) {
				token = 'gscc-' + Date.now() + '-' + Math.random().toString(36).slice(2);
				window.localStorage.setItem(key, token);
			}
			return token;
		} catch (e) {
			if (!window.__gsccSessionToken) {
				window.__gsccSessionToken = 'gscc-session-' + Date.now() + '-' + Math.random().toString(36).slice(2);
			}
			return window.__gsccSessionToken;
		}
	}

	/**
	 * Fires the click ping without blocking or delaying the link's own
	 * default behavior (navigation/download proceeds normally).
	 * navigator.sendBeacon() is preferred because it's specifically
	 * designed to survive the page unloading immediately after - a
	 * plain fetch() can get cancelled mid-flight in that scenario.
	 */
	function trackClick(id) {
		var params = new URLSearchParams();
		params.set('gscc_action', 'click');
		params.set('object_id', id);
		params.set('client_token', getClientToken());
		var body = params.toString();

		if (navigator.sendBeacon) {
			navigator.sendBeacon(window.location.href, body);
		} else {
			fetch(window.location.href, {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body,
				keepalive: true
			}).catch(function () {});
		}
	}

	/**
	 * Scans for any element carrying data-gsc-id and wires up click
	 * tracking - works for shortcode/template-tag-generated links AND
	 * any existing link/button that just has the attribute added
	 * directly, including content inserted after page load.
	 */
	function init(root) {
		root = root || document;
		root.querySelectorAll('[data-gsc-id]:not([data-gsc-bound])').forEach(function (el) {
			el.setAttribute('data-gsc-bound', '1');
			el.addEventListener('click', function () {
				trackClick(el.getAttribute('data-gsc-id'));
			});
		});
	}

	/**
	 * Read-only batch count lookup for custom displays - e.g. showing a
	 * live count next to a JS-rendered link. Returns a promise resolving
	 * to { id: count }.
	 */
	function getCounts(ids) {
		var params = new URLSearchParams();
		params.set('gscc_action', 'counts');
		params.set('ids', Array.isArray(ids) ? ids.join(',') : ids);

		return fetch(window.location.href, {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: params.toString()
		})
			.then(function (res) { return res.json(); })
			.then(function (result) { return (result && result.ok) ? result.counts : {}; })
			.catch(function () { return {}; });
	}

	/**
	 * Ranked "popular downloads" data for custom displays. Returns a
	 * promise resolving to an array of { id, count, url, label } sorted
	 * by count descending. url/label are null for IDs that were only
	 * ever tracked via a bare data-gsc-id attribute (never rendered
	 * through the shortcode/template tag, so the plugin never saw
	 * their URL).
	 */
	function getTop(limit) {
		var params = new URLSearchParams();
		params.set('gscc_action', 'top');
		params.set('limit', limit || 5);

		return fetch(window.location.href, {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: params.toString()
		})
			.then(function (res) { return res.json(); })
			.then(function (result) { return (result && result.ok) ? result.top : []; })
			.catch(function () { return []; });
	}

	window.GSClicks = {
		init: init,
		getCounts: getCounts,
		getTop: getTop,
		trackClick: trackClick
	};

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { init(); });
	} else {
		init();
	}
})();
