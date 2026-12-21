(function ($) {
	'use strict';

	function lockForm(form) {
		var $form = $(form);
		if ($form.data('mb4wpSubmitting')) {
			return false;
		}
		$form.data('mb4wpSubmitting', true);
		$form.find('button, input[type="submit"]').prop('disabled', true);
		return true;
	}

	$(function () {
		$('.mb4wp-subscribers-action').on('submit', function (event) {
			var confirmType = $(this).data('confirm');
			var i18n = window.mb4wp_subscribers_i18n || {};

			if (confirmType === 'account') {
				if (!window.confirm(i18n.confirmAccountUnsubscribe || 'Unsubscribe this address from the Mail Blaze account?')) {
					event.preventDefault();
					return false;
				}
			}

			if (confirmType === 'list') {
				if (!window.confirm(i18n.confirmListUnsubscribe || 'Unsubscribe this address from this list?')) {
					event.preventDefault();
					return false;
				}
			}

			if (!lockForm(this)) {
				event.preventDefault();
				return false;
			}

			return true;
		});

		$('.mb4wp-subscribers-search').on('submit', function (event) {
			if (!lockForm(this)) {
				event.preventDefault();
				return false;
			}
			return true;
		});
	});
})(jQuery);
