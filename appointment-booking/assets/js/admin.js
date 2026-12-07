/**
 * Appointment Booking — admin panel scripts.
 *
 * - Photo media frame on the appointment detail page.
 * - Appointment calendar: click-to-book modal with live slot availability.
 */
( function () {
	'use strict';

	/* ------------------------------------------------------------------ */
	/* Photo picker (appointment detail)                                   */
	/* ------------------------------------------------------------------ */

	var mediaButtons = document.querySelectorAll( '.abp-upload-photo' );
	if ( mediaButtons.length && typeof wp === 'object' && wp.media ) {
		var frame;

		mediaButtons.forEach( function ( button ) {
			button.addEventListener( 'click', function ( event ) {
				event.preventDefault();

				if ( frame ) {
					frame.open();
					return;
				}

				frame = wp.media( {
					title: ( window.abpAdmin && abpAdmin.i18n && abpAdmin.i18n.mediaTitle ) || 'Select photo',
					button: { text: ( window.abpAdmin && abpAdmin.i18n && abpAdmin.i18n.button ) || 'Use this photo' },
					multiple: false,
					library: { type: 'image' },
				} );

				frame.on( 'select', function () {
					var attachment = frame.state().get( 'selection' ).first().toJSON();
					var target = document.querySelector( '.abp-photo-url' );
					if ( target ) {
						target.value = attachment.url;
					}
				} );

				frame.open();
			} );
		} );
	}

	/* ------------------------------------------------------------------ */
	/* Appointment calendar                                                */
	/* ------------------------------------------------------------------ */

	var calendarRoot = document.querySelector( '.abp-calendar-wrap' );
	if ( ! calendarRoot ) {
		return;
	}

	var modal = calendarRoot.querySelector( '#abp-cal-modal' );
	if ( ! modal ) {
		return;
	}

	var dateInput = modal.querySelector( 'input[name="appointment_date"]' );
	var timeSelect = modal.querySelector( '#abp-cal-time' );
	var staffSelect = modal.querySelector( '#abp-cal-staff-select' );
	var serviceSelect = modal.querySelector( '#abp-cal-service' );
	var durationInput = modal.querySelector( '#abp-cal-duration' );
	var dateLabel = modal.querySelector( '.abp-cal-modal-date' );

	function pad( n ) {
		return ( n < 10 ? '0' : '' ) + n;
	}

	function toMinutes( time ) {
		var parts = String( time ).split( ':' );
		return ( parseInt( parts[ 0 ], 10 ) || 0 ) * 60 + ( parseInt( parts[ 1 ], 10 ) || 0 );
	}

	function minutesToTime( minutes ) {
		return pad( Math.floor( minutes / 60 ) % 24 ) + ':' + pad( minutes % 60 );
	}

	function fillTimes( dateStr, staffId, duration ) {
		if ( ! dateStr ) {
			return;
		}

		var query = new URLSearchParams( {
			action: 'abp_get_slots',
			date: dateStr,
			duration: duration || 30,
		} );

		timeSelect.innerHTML = '<option value="">' + ( window.abpAdmin && abpAdmin.i18n && abpAdmin.i18n.loadingSlots || 'Loading…' ) + '</option>';

		var endpoint = ( window.abpAdmin && abpAdmin.ajaxUrl ) ? abpAdmin.ajaxUrl : ( 'ajaxurl' in window ? ajaxurl : '' );
		endpoint += ( endpoint.indexOf( '?' ) === -1 ? '?' : '&' ) + query.toString();

		fetch( endpoint, {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: staffId ? 'staff_id=' + encodeURIComponent( staffId ) : '',
		} )
			.then( function ( res ) { return res.json(); } )
			.then( function ( res ) {
				timeSelect.innerHTML = '';
				var slots = ( res && res.success && res.data && res.data.slots ) || [];
				if ( ! slots.length ) {
					var opt = document.createElement( 'option' );
					opt.value = '';
					opt.textContent = ( window.abpAdmin && abpAdmin.i18n && abpAdmin.i18n.noSlots ) || 'No available times';
					timeSelect.appendChild( opt );
					return;
				}
				slots.forEach( function ( time ) {
					var opt = document.createElement( 'option' );
					opt.value = time;
					opt.textContent = time;
					timeSelect.appendChild( opt );
				} );
			} )
			.catch( function () {
				timeSelect.innerHTML = '';
				var opt = document.createElement( 'option' );
				opt.value = '';
				opt.textContent = ( window.abpAdmin && abpAdmin.i18n && abpAdmin.i18n.error ) || 'Error loading times';
				timeSelect.appendChild( opt );
			} );
	}

	function openModal( dateStr ) {
		dateInput.value = dateStr;
		dateLabel.textContent = dateStr;
		timeSelect.innerHTML = '';
		modal.hidden = false;
		document.body.classList.add( 'abp-cal-modal-open' );

		var firstInput = modal.querySelector( 'input[name="customer_name"]' );
		if ( firstInput ) {
			firstInput.focus();
		}
	}

	function closeModal() {
		modal.hidden = true;
		document.body.classList.remove( 'abp-cal-modal-open' );
	}

	calendarRoot.addEventListener( 'click', function ( event ) {
		var addBtn = event.target.closest( '.abp-cal-add' );
		if ( addBtn ) {
			openModal( addBtn.getAttribute( 'data-date' ) );
			return;
		}
		if ( event.target.closest( '[data-close]' ) ) {
			closeModal();
		}
	} );

	document.addEventListener( 'keydown', function ( event ) {
		if ( 'Escape' === event.key && ! modal.hidden ) {
			closeModal();
		}
	} );

	if ( staffSelect ) {
		staffSelect.addEventListener( 'change', function () {
			fillTimes( dateInput.value, staffSelect.value, durationInput.value );
		} );
	}

	if ( serviceSelect ) {
		serviceSelect.addEventListener( 'change', function () {
			var option = serviceSelect.options[ serviceSelect.selectedIndex ];
			var duration = option && option.getAttribute( 'data-duration' );
			if ( duration ) {
				durationInput.value = duration;
			}
			fillTimes( dateInput.value, staffSelect ? staffSelect.value : 0, durationInput.value );
		} );
	}

	if ( durationInput ) {
		durationInput.addEventListener( 'change', function () {
			fillTimes( dateInput.value, staffSelect ? staffSelect.value : 0, durationInput.value );
		} );
	}
}() );