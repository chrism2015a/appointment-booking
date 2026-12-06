(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		var forms = document.querySelectorAll('.abp-booking-form .abp-form');

		forms.forEach(function (form) {
			var messages = form.closest('.abp-booking-form').querySelector('.abp-messages');
			var submit = form.querySelector('.abp-submit');

			form.addEventListener('submit', function (e) {
				e.preventDefault();

				messages.innerHTML = '';
				submit.disabled = true;
				var originalLabel = submit.textContent;
				submit.textContent = abpFront.i18n.submitting;

				var data = new FormData(form);
				data.append('action', 'abp_book_appointment');

				fetch(abpFront.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: data
				})
					.then(function (res) { return res.json(); })
					.then(function (res) {
						if (res.success) {
							messages.innerHTML =
								'<p class="abp-msg abp-msg-success"></p>';
							messages.querySelector('.abp-msg').textContent = res.data.message;
							form.reset();
							form.closest('.abp-booking-form').scrollIntoView({ behavior: 'smooth', block: 'start' });
						} else {
							messages.innerHTML =
								'<p class="abp-msg abp-msg-error"></p>';
							messages.querySelector('.abp-msg').textContent =
								(res.data && res.data.message) ? res.data.message : abpFront.i18n.error;
						}
					})
					.catch(function () {
						messages.innerHTML =
							'<p class="abp-msg abp-msg-error"></p>';
						messages.querySelector('.abp-msg').textContent = abpFront.i18n.error;
					})
					.finally(function () {
						submit.disabled = false;
						submit.textContent = originalLabel;
					});
			});
		});
	});
})();