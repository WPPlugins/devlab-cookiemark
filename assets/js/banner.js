/**
 * DevLab Cookiemark: shows the notice until it is accepted.
 *
 * Plain JavaScript, no dependencies, no network requests. The only thing it
 * stores is one first-party cookie, written when the visitor accepts.
 */
( function () {
	'use strict';

	var banner = null;
	var button = null;
	var name = 'devlab_lgpd_accepted';
	var days = 180;
	var path = '/';

	/**
	 * Whether the "accepted" cookie is present. The name is compared in full,
	 * so a cookie such as "other_devlab_lgpd_accepted" does not count.
	 *
	 * @return {boolean}
	 */
	function hasAccepted() {
		try {
			var cookies = document.cookie ? document.cookie.split( ';' ) : [];

			for ( var i = 0; i < cookies.length; i++ ) {
				if ( cookies[ i ].replace( /^\s+/, '' ).indexOf( name + '=' ) === 0 ) {
					return true;
				}
			}
		} catch ( error ) {
			// Cookies blocked: behave as "not accepted yet".
		}

		return false;
	}

	/**
	 * Remembers the acceptance for about six months.
	 *
	 * @return {void}
	 */
	function remember() {
		var cookie = name + '=1; max-age=' + ( days * 86400 ) + '; path=' + path + '; SameSite=Lax';

		if ( 'https:' === window.location.protocol ) {
			cookie += '; Secure';
		}

		try {
			document.cookie = cookie;
		} catch ( error ) {
			// Cookies blocked: the notice only disappears for this page view.
		}
	}

	/**
	 * Removes the banner from the page.
	 *
	 * @return {void}
	 */
	function remove() {
		if ( banner && banner.parentNode ) {
			banner.parentNode.removeChild( banner );
		}
	}

	/**
	 * Records the acceptance and closes the banner.
	 *
	 * @return {void}
	 */
	function accept() {
		remember();
		remove();
	}

	/**
	 * Puts the focus on the accept button, but only when nothing else has it,
	 * so a keyboard or screen reader user can answer straight away without the
	 * notice taking the focus away from a field the page focused on its own.
	 *
	 * @return {void}
	 */
	function focusButton() {
		var active = document.activeElement;

		if ( ! button || ! banner || ! banner.parentNode || banner.hidden ) {
			return;
		}

		if ( active && active !== document.body && active !== document.documentElement ) {
			return;
		}

		try {
			button.focus( { preventScroll: true } );
		} catch ( error ) {
			button.focus();
		}
	}

	/**
	 * Shows the banner now, and decides about the focus once the page has been
	 * parsed and has applied its own autofocus.
	 *
	 * @return {void}
	 */
	function show() {
		banner.hidden = false;

		// The next animation frame comes after the page applied its own
		// autofocus. A browser tab in the background may not run frames, so a
		// short timer covers that case; whichever fires first wins.
		var settle = function () {
			var done = false;
			var once = function () {
				if ( ! done ) {
					done = true;
					focusButton();
				}
			};

			if ( window.requestAnimationFrame ) {
				window.requestAnimationFrame( once );
			}

			window.setTimeout( once, 250 );
		};

		if ( 'loading' === document.readyState ) {
			document.addEventListener( 'DOMContentLoaded', settle );
		} else {
			settle();
		}
	}

	/**
	 * Finds the banner and wires it up. Runs at once when the banner is already
	 * in the page, or as soon as the page has been parsed.
	 *
	 * @return {void}
	 */
	function init() {
		banner = document.getElementById( 'devlab-lgpd-banner' );

		if ( ! banner ) {
			return;
		}

		button = banner.querySelector( '.devlab-lgpd-banner__button' );
		name = banner.getAttribute( 'data-cookie' ) || name;
		days = parseInt( banner.getAttribute( 'data-days' ), 10 ) || days;
		path = banner.getAttribute( 'data-path' ) || path;

		if ( hasAccepted() ) {
			remove();
			return;
		}

		if ( button ) {
			button.addEventListener( 'click', accept );
		}

		// Escape accepts and closes the banner, but only while the focus is inside it.
		banner.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key || 'Esc' === event.key ) {
				accept();
			}
		} );

		// A page restored from the back/forward cache may be older than the cookie.
		window.addEventListener( 'pageshow', function ( event ) {
			if ( event.persisted && hasAccepted() ) {
				remove();
			}
		} );

		show();
	}

	if ( document.getElementById( 'devlab-lgpd-banner' ) || 'loading' !== document.readyState ) {
		init();
	} else {
		document.addEventListener( 'DOMContentLoaded', init );
	}
}() );
