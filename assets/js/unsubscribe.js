(function () {
	'use strict';

	function refreshNonce(form) {
		if (!window.mb4wpUnsubscribe || !mb4wpUnsubscribe.ajaxUrl) {
			return;
		}

		var nonceField = form.querySelector('.mb4wp-unsubscribe-nonce');
		if (!nonceField) {
			return;
		}

		var url = mb4wpUnsubscribe.ajaxUrl + (mb4wpUnsubscribe.ajaxUrl.indexOf('?') === -1 ? '?' : '&') + 'action=mb4wp_unsubscribe_nonce';
		fetch(url, { credentials: 'same-origin' })
			.then(function (response) { return response.json(); })
			.then(function (payload) {
				if (payload && payload.success && payload.data && payload.data.nonce) {
					nonceField.value = payload.data.nonce;
				}
			})
			.catch(function () {});
	}

	function attachRecaptcha(form) {
		var siteKeyField = form.querySelector('.mb4wp-unsubscribe-site-key');
		var tokenField = form.querySelector('.mb4wp-unsubscribe-recaptcha');
		if (!siteKeyField || !tokenField || !window.grecaptcha) {
			return;
		}

		form.addEventListener('submit', function (event) {
			if (tokenField.value) {
				return;
			}
			event.preventDefault();
			window.grecaptcha.ready(function () {
				window.grecaptcha.execute(siteKeyField.value, { action: 'mb4wp_unsubscribe' }).then(function (token) {
					tokenField.value = token;
					form.submit();
				});
			});
		});
	}

	function boot() {
		var forms = document.querySelectorAll('.mb4wp-unsubscribe-form');
		for (var i = 0; i < forms.length; i++) {
			refreshNonce(forms[i]);
			attachRecaptcha(forms[i]);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
