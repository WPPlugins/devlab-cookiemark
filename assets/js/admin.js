/**
 * DevLab Cookiemark: admin screen.
 *
 * - Remembers that the one-time notice was dismissed (WordPress itself hides it).
 * - Turns the colour fields into WordPress colour pickers.
 * - Keeps the preview in step with the form and warns about low contrast.
 *
 * The preview rebuilds the notice text from a small allow-list of tags, with
 * DOM methods only, so nothing typed in the form is ever parsed as markup in
 * this page.
 */
( function ( $ ) {
	'use strict';

	var config = window.devlabLgpd || {};
	var i18n = config.i18n || {};

	/* ---------- One-time notice ---------- */

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest ? event.target.closest( '.devlab-lgpd-notice .notice-dismiss' ) : null;

		if ( ! button || ! config.nonce ) {
			return;
		}

		var body = new URLSearchParams();
		body.append( 'action', 'devlab_lgpd_dismiss_notice' );
		body.append( 'nonce', config.nonce );

		fetch( config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: body
		} );
	} );

	/* ---------- Settings screen ---------- */

	var preview = document.getElementById( 'devlab-lgpd-preview' );

	if ( ! preview ) {
		return;
	}

	var HEX = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i;

	var fields = {
		text: document.getElementById( 'devlab-lgpd-text-field' ),
		button: document.getElementById( 'devlab-lgpd-button-field' ),
		privacy: document.getElementById( 'devlab-lgpd-privacy-field' ),
		bg: document.getElementById( 'devlab-lgpd-color-bg' ),
		fg: document.getElementById( 'devlab-lgpd-color-text' ),
		accent: document.getElementById( 'devlab-lgpd-color-button' )
	};
	var positions = document.querySelectorAll( 'input[name$="[position]"]' );
	var textTarget = document.getElementById( 'devlab-lgpd-preview-text' );
	var linkTarget = document.getElementById( 'devlab-lgpd-preview-link' );
	var buttonTarget = document.getElementById( 'devlab-lgpd-preview-button' );
	var contrastTarget = document.getElementById( 'devlab-lgpd-contrast' );

	/**
	 * Relative luminance of a hex colour (WCAG 2).
	 *
	 * @param {string} hex Colour like #abc or #aabbcc.
	 * @return {number}
	 */
	function luminance( hex ) {
		var value = hex.replace( '#', '' );

		if ( 3 === value.length ) {
			value = value.charAt( 0 ) + value.charAt( 0 ) + value.charAt( 1 ) + value.charAt( 1 ) + value.charAt( 2 ) + value.charAt( 2 );
		}

		var sum = 0;
		var weights = [ 0.2126, 0.7152, 0.0722 ];

		for ( var i = 0; i < 3; i++ ) {
			var channel = parseInt( value.substr( i * 2, 2 ), 16 ) / 255;
			channel = channel <= 0.03928 ? channel / 12.92 : Math.pow( ( channel + 0.055 ) / 1.055, 2.4 );
			sum += weights[ i ] * channel;
		}

		return sum;
	}

	/**
	 * Contrast ratio between two hex colours (1 to 21).
	 *
	 * @param {string} first  Hex colour.
	 * @param {string} second Hex colour.
	 * @return {number}
	 */
	function contrast( first, second ) {
		var a = luminance( first );
		var b = luminance( second );

		return ( Math.max( a, b ) + 0.05 ) / ( Math.min( a, b ) + 0.05 );
	}

	/**
	 * Same rule as the PHP side: white or near-black, whichever reads better.
	 *
	 * @param {string} background Hex colour of the button.
	 * @return {string}
	 */
	function readableText( background ) {
		return contrast( background, '#ffffff' ) >= contrast( background, '#111827' ) ? '#ffffff' : '#111827';
	}

	/**
	 * Value of a colour field, or the field's default while it is empty or
	 * still being typed.
	 *
	 * @param {HTMLInputElement} input Colour field.
	 * @return {string}
	 */
	function colorOf( input ) {
		var value = ( input.value || '' ).trim();

		return HEX.test( value ) ? value : input.getAttribute( 'data-default-color' );
	}

	/**
	 * Copies the allowed part of an HTML string into a parent node, using
	 * DOM methods only. <a> keeps a safe href, <strong> and <em> are kept,
	 * other tags are dropped and their text is kept (scripts and styles are
	 * dropped with their content).
	 *
	 * @param {Node} source Parsed node whose children are copied.
	 * @param {Node} parent Node that receives the copies.
	 * @return {void}
	 */
	function copyAllowed( source, parent ) {
		Array.prototype.forEach.call( source.childNodes, function ( child ) {
			if ( 3 === child.nodeType ) {
				parent.appendChild( document.createTextNode( child.nodeValue ) );
				return;
			}

			if ( 1 !== child.nodeType ) {
				return;
			}

			var tag = child.nodeName.toLowerCase();

			if ( 'script' === tag || 'style' === tag ) {
				return;
			}

			if ( 'a' === tag || 'strong' === tag || 'em' === tag ) {
				var copy = document.createElement( tag );

				if ( 'a' === tag ) {
					var href = child.getAttribute( 'href' ) || '';

					if ( /^(https?:\/\/|mailto:|\/|#)/i.test( href ) ) {
						copy.setAttribute( 'href', href );
					}
				}

				copyAllowed( child, copy );
				parent.appendChild( copy );
				return;
			}

			copyAllowed( child, parent );
		} );
	}

	/**
	 * Shows the contrast warnings, if any.
	 *
	 * @param {string} bg     Background colour.
	 * @param {string} fg     Text colour.
	 * @param {string} accent Button colour.
	 * @return {void}
	 */
	function checkContrast( bg, fg, accent ) {
		var messages = [];
		var textRatio = contrast( bg, fg );
		var buttonRatio = contrast( bg, accent );

		if ( textRatio < 4.5 && i18n.lowTextContrast ) {
			messages.push( i18n.lowTextContrast.replace( '%s', textRatio.toFixed( 1 ) ) );
		}

		if ( buttonRatio < 3 && i18n.lowButtonContrast ) {
			messages.push( i18n.lowButtonContrast.replace( '%s', buttonRatio.toFixed( 1 ) ) );
		}

		contrastTarget.textContent = messages.join( ' ' );
	}

	/**
	 * Redraws the preview from the current form values.
	 *
	 * @return {void}
	 */
	function update() {
		var bg = colorOf( fields.bg );
		var fg = colorOf( fields.fg );
		var accent = colorOf( fields.accent );
		var text = fields.text.value.trim() || i18n.defaultText || '';
		var label = fields.button.value.trim() || i18n.defaultButton || '';
		var hasDefaultLink = '1' === fields.privacy.getAttribute( 'data-has-default' );

		preview.style.setProperty( '--devlab-lgpd-bg', bg );
		preview.style.setProperty( '--devlab-lgpd-text', fg );
		preview.style.setProperty( '--devlab-lgpd-button', accent );
		preview.style.setProperty( '--devlab-lgpd-button-text', readableText( accent ) );

		var parsed = new DOMParser().parseFromString( text, 'text/html' );

		while ( textTarget.firstChild ) {
			textTarget.removeChild( textTarget.firstChild );
		}
		copyAllowed( parsed.body, textTarget );

		buttonTarget.textContent = label;
		linkTarget.hidden = ! ( fields.privacy.value.trim() || hasDefaultLink );

		Array.prototype.forEach.call( positions, function ( radio ) {
			if ( radio.checked ) {
				preview.classList.toggle( 'devlab-lgpd-preview--top', 'top' === radio.value );
				preview.classList.toggle( 'devlab-lgpd-preview--bottom', 'bottom' === radio.value );
			}
		} );

		checkContrast( bg, fg, accent );
	}

	[ fields.text, fields.button, fields.privacy ].forEach( function ( field ) {
		field.addEventListener( 'input', update );
	} );

	Array.prototype.forEach.call( positions, function ( radio ) {
		radio.addEventListener( 'change', update );
	} );

	$( '.devlab-lgpd-color' ).wpColorPicker( {
		change: function ( event, ui ) {
			// The picker updates the field after this callback, so set it here first.
			event.target.value = ui.color.toString();
			update();
		},
		clear: function () {
			// The field is emptied just after this callback.
			window.setTimeout( update, 0 );
		}
	} );

	[ fields.bg, fields.fg, fields.accent ].forEach( function ( field ) {
		field.addEventListener( 'input', update );
		field.addEventListener( 'change', update );
	} );

	update();
}( window.jQuery ) );
