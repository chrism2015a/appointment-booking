(function () {
	'use strict';

	function pad(n) {
		return n < 10 ? '0' + n : '' + n;
	}

	function initWizard(container) {
		var monthNames = abpFront.i18n.monthNames;

		var calendarPanel = container.querySelector('.abp-panel-calendar');
		var timesPanel = container.querySelector('.abp-panel-times');
		var formPanel = container.querySelector('.abp-panel-form');
		var calTitle = container.querySelector('.abp-cal-title');
		var calBody = container.querySelector('.abp-calendar tbody');
		var slotList = container.querySelector('.abp-slot-list');
		var selectedDayEl = container.querySelector('.abp-selected-day');
		var selectedSlotEl = container.querySelector('.abp-selected-slot');
		var messages = container.querySelector('.abp-messages');
		var form = container.querySelector('.abp-form');
		var submitBtn = form.querySelector('.abp-submit');
		var steps = container.querySelectorAll('.abp-steps .abp-step');

		var now = new Date();
		var viewYear = now.getFullYear();
		var viewMonth = now.getMonth(); // 0-based

		var selectedDate = null;
		var selectedTime = null;
		var monthCache = {};

		function showMessage(text, type) {
			messages.innerHTML = '<p class="abp-msg abp-msg-' + type + '"></p>';
			messages.querySelector('.abp-msg').textContent = text;
		}

		function clearMessage() {
			messages.innerHTML = '';
		}

		function showPanel(n) {
			[calendarPanel, timesPanel, formPanel].forEach(function (p, i) {
				p.hidden = i + 1 !== n;
			});
			steps.forEach(function (s) {
				var step = parseInt(s.getAttribute('data-step'), 10);
				s.classList.toggle('is-active', step === n);
				s.classList.toggle('is-done', step < n);
			});
			container.scrollIntoView({ behavior: 'smooth', block: 'start' });
		}

		function pad2(n) {
			return pad(n);
		}

		function dateKey(y, m, d) {
			return y + '-' + pad2(m + 1) + '-' + pad2(d);
		}

		function renderCalendar(availability) {
			calTitle.textContent = monthNames[viewMonth] + ' ' + viewYear;
			calBody.innerHTML = '';

			var firstDow = new Date(viewYear, viewMonth, 1).getDay();
			var daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
			var todayStr = dateKey(now.getFullYear(), now.getMonth(), now.getDate());

			var row = document.createElement('tr');
			var cell;

			for (var i = 0; i < firstDow; i++) {
				cell = document.createElement('td');
				row.appendChild(cell);
			}

			for (var day = 1; day <= daysInMonth; day++) {
				if ((firstDow + day - 1) % 7 === 0 && day > 1) {
					calBody.appendChild(row);
					row = document.createElement('tr');
				}

				var key = dateKey(viewYear, viewMonth, day);
				var count = availability && typeof availability[key] !== 'undefined' ? availability[key] : null;
				var open = count !== null && count > 0;

				cell = document.createElement('td');
				var btn = document.createElement('button');
				btn.type = 'button';
				btn.className = 'abp-day';
				btn.textContent = day;
				btn.setAttribute('data-date', key);

				if (key === todayStr) {
					btn.classList.add('is-today');
				}
				if (key === selectedDate) {
					btn.classList.add('is-selected');
				}
				if (!open) {
					btn.disabled = true;
					btn.classList.add('is-closed');
					btn.title = abpFront.i18n.closed;
				} else {
					btn.addEventListener('click', onDayClick);
				}

				cell.appendChild(btn);
				row.appendChild(cell);
			}

			calBody.appendChild(row);
		}

		function fetchMonth() {
			var cacheKey = viewYear + '-' + viewMonth;
			if (monthCache[cacheKey]) {
				renderCalendar(monthCache[cacheKey]);
				return;
			}

			var url = abpFront.ajaxUrl + '?action=abp_get_month&year=' + viewYear + '&month=' + (viewMonth + 1) + '&nonce=' + encodeURIComponent(abpFront.nonce);

			fetch(url, { credentials: 'same-origin' })
				.then(function (res) { return res.json(); })
				.then(function (res) {
					if (res.success) {
						monthCache[cacheKey] = res.data.availability;
						renderCalendar(res.data.availability);
					} else {
						renderCalendar(null);
					}
				})
				.catch(function () {
					renderCalendar(null);
				});
		}

		function onDayClick(e) {
			selectedDate = e.currentTarget.getAttribute('data-date');
			selectedTime = null;

			container.querySelectorAll('.abp-day').forEach(function (b) {
				b.classList.toggle('is-selected', b.getAttribute('data-date') === selectedDate);
			});

			fetchSlots(selectedDate);
		}

		function fetchSlots(date) {
			slotList.innerHTML = '<p class="abp-muted">' + abpFront.i18n.loading + '</p>';

			var url = abpFront.ajaxUrl + '?action=abp_get_slots&date=' + encodeURIComponent(date) + '&nonce=' + encodeURIComponent(abpFront.nonce);

			fetch(url, { credentials: 'same-origin' })
				.then(function (res) { return res.json(); })
				.then(function (res) {
					if (!res.success || !res.data.slots.length) {
						slotList.innerHTML = '<p class="abp-muted">' + abpFront.i18n.noSlots + '</p>';
					} else {
						renderSlots(res.data.slots);
					}
					showPanel(2);
					selectedDayEl.textContent = abpFront.i18n.dayLabel + ' ' + formatDateLong(date);
				})
				.catch(function () {
					slotList.innerHTML = '<p class="abp-muted">' + abpFront.i18n.error + '</p>';
					showPanel(2);
				});
		}

		function renderSlots(slots) {
			slotList.innerHTML = '';
			var grid = document.createElement('div');
			grid.className = 'abp-slots-grid';

			slots.forEach(function (time) {
				var btn = document.createElement('button');
				btn.type = 'button';
				btn.className = 'abp-slot';
				btn.textContent = time;
				btn.addEventListener('click', function () {
					selectedTime = time;
					form.querySelector('[name="appointment_date"]').value = selectedDate;
					form.querySelector('[name="appointment_time"]').value = selectedTime;
					selectedSlotEl.textContent = abpFront.i18n.slotLabel + ' ' + formatDateLong(selectedDate) + ' ' + abpFront.i18n.at + ' ' + selectedTime;
					clearMessage();
					showPanel(3);
				});
				grid.appendChild(btn);
			});

			slotList.appendChild(grid);
		}

		function formatDateLong(dateStr) {
			var parts = dateStr.split('-');
			var d = new Date(parts[0], parts[1] - 1, parts[2]);
			return abpFront.i18n.weekDays[d.getDay()] + ', ' + d.getDate() + ' ' + monthNames[d.getMonth()] + ' ' + d.getFullYear();
		}

		container.querySelector('.abp-cal-prev').addEventListener('click', function () {
			viewMonth--;
			if (viewMonth < 0) { viewMonth = 11; viewYear--; }
			fetchMonth();
		});

		container.querySelector('.abp-cal-next').addEventListener('click', function () {
			viewMonth++;
			if (viewMonth > 11) { viewMonth = 0; viewYear++; }
			fetchMonth();
		});

		container.querySelector('.abp-back-to-calendar').addEventListener('click', function () {
			showPanel(1);
		});

		container.querySelector('.abp-back-to-times').addEventListener('click', function () {
			if (selectedDate) {
				fetchSlots(selectedDate);
			} else {
				showPanel(1);
			}
		});

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			clearMessage();
			submitBtn.disabled = true;
			var originalLabel = submitBtn.textContent;
			submitBtn.textContent = abpFront.i18n.submitting;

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
						showMessage(res.data.message, 'success');
						form.reset();
						selectedDate = null;
						selectedTime = null;
						showPanel(1);
						monthCache = {};
						fetchMonth();
					} else {
						showMessage((res.data && res.data.message) ? res.data.message : abpFront.i18n.error, 'error');
					}
				})
				.catch(function () {
					showMessage(abpFront.i18n.error, 'error');
				})
				.finally(function () {
					submitBtn.disabled = false;
					submitBtn.textContent = originalLabel;
				});
		});

		fetchMonth();
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.abp-booking-form').forEach(initWizard);
	});
})();