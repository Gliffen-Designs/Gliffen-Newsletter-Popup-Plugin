/**
 * Gliffen Newsletter Popup
 *
 * Opens a modal containing the "Newsletter Popup" widget area.
 * - Auto trigger after a delay (suppressed by a cookie once shown)
 * - Any link to #popup-trigger opens it
 * - Loading a URL ending in #popup-trigger opens it
 * - window.GliffenPopup.open() / .close()
 */
( function () {
	'use strict';

	var config = window.GNP_CONFIG || {};
	var TRIGGER_HASH = config.triggerHash || '#popup-trigger';
	var COOKIE_NAME = config.cookieName || 'gnp_popup_seen';
	var FOCUSABLE = 'a[href], area[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), iframe, [tabindex]:not([tabindex="-1"]), [contenteditable="true"]';

	var popup, dialog, lastFocused, closeTimer;
	var isOpen = false;

	function setCookie( name, value, days ) {
		var cookie = name + '=' + encodeURIComponent( value ) + '; path=/; SameSite=Lax';
		if ( days > 0 ) {
			var date = new Date();
			date.setTime( date.getTime() + days * 24 * 60 * 60 * 1000 );
			cookie += '; expires=' + date.toUTCString();
		}
		if ( window.location.protocol === 'https:' ) {
			cookie += '; Secure';
		}
		document.cookie = cookie;
	}

	function getCookie( name ) {
		var parts = document.cookie ? document.cookie.split( '; ' ) : [];
		for ( var i = 0; i < parts.length; i++ ) {
			var idx = parts[ i ].indexOf( '=' );
			if ( parts[ i ].substring( 0, idx ) === name ) {
				return decodeURIComponent( parts[ i ].substring( idx + 1 ) );
			}
		}
		return null;
	}

	function emit( name ) {
		var event;
		try {
			event = new CustomEvent( name, { detail: { popup: popup } } );
		} catch ( e ) {
			event = document.createEvent( 'CustomEvent' );
			event.initCustomEvent( name, false, false, { popup: popup } );
		}
		document.dispatchEvent( event );
	}

	function focusables() {
		return Array.prototype.filter.call( dialog.querySelectorAll( FOCUSABLE ), function ( el ) {
			return el.offsetWidth > 0 || el.offsetHeight > 0 || el.getClientRects().length > 0;
		} );
	}

	function open() {
		if ( ! popup || isOpen ) {
			return;
		}
		isOpen = true;
		clearTimeout( closeTimer );
		lastFocused = document.activeElement;

		popup.hidden = false;
		popup.setAttribute( 'aria-hidden', 'false' );
		document.documentElement.classList.add( 'gnp-popup-open' );

		// Next frame so the CSS transition runs.
		window.requestAnimationFrame( function () {
			window.requestAnimationFrame( function () {
				popup.classList.add( 'is-open' );
			} );
		} );

		var items = focusables();
		// Prefer the first form field over the close button.
		var target = items.length > 1 ? items[ 1 ] : dialog;
		if ( target.tagName !== 'INPUT' && target.tagName !== 'SELECT' && target.tagName !== 'TEXTAREA' ) {
			target = dialog;
		}
		setTimeout( function () {
			target.focus( { preventScroll: true } );
		}, 50 );

		emit( 'gnp:open' );
	}

	function close() {
		if ( ! popup || ! isOpen ) {
			return;
		}
		isOpen = false;

		popup.classList.remove( 'is-open' );
		popup.setAttribute( 'aria-hidden', 'true' );
		document.documentElement.classList.remove( 'gnp-popup-open' );

		closeTimer = setTimeout( function () {
			popup.hidden = true;
		}, 300 );

		if ( lastFocused && typeof lastFocused.focus === 'function' ) {
			lastFocused.focus( { preventScroll: true } );
		}

		emit( 'gnp:close' );
	}

	function isTriggerLink( link ) {
		if ( ! link || link.hash !== TRIGGER_HASH ) {
			return false;
		}
		// Bare "#popup-trigger", or a link to this same page with the hash.
		var href = link.getAttribute( 'href' ) || '';
		if ( href.charAt( 0 ) === '#' ) {
			return true;
		}
		return link.origin === window.location.origin &&
			link.pathname.replace( /\/$/, '' ) === window.location.pathname.replace( /\/$/, '' ) &&
			link.search === window.location.search;
	}

	function clearHash() {
		if ( window.location.hash === TRIGGER_HASH && window.history && window.history.replaceState ) {
			window.history.replaceState( null, '', window.location.pathname + window.location.search );
		}
	}

	function onDocumentClick( e ) {
		var link = e.target.closest ? e.target.closest( 'a' ) : null;
		if ( isTriggerLink( link ) ) {
			e.preventDefault();
			open();
			return;
		}
		if ( isOpen && e.target.closest && e.target.closest( '[data-gnp-close]' ) && popup.contains( e.target ) ) {
			e.preventDefault();
			close();
		}
	}

	function onKeydown( e ) {
		if ( ! isOpen ) {
			return;
		}
		if ( e.key === 'Escape' || e.key === 'Esc' ) {
			close();
			return;
		}
		if ( e.key === 'Tab' ) {
			var items = focusables();
			if ( ! items.length ) {
				e.preventDefault();
				dialog.focus();
				return;
			}
			var first = items[ 0 ];
			var last = items[ items.length - 1 ];
			if ( e.shiftKey && ( document.activeElement === first || document.activeElement === dialog ) ) {
				e.preventDefault();
				last.focus();
			} else if ( ! e.shiftKey && document.activeElement === last ) {
				e.preventDefault();
				first.focus();
			}
		}
	}

	function maybeAutoTrigger() {
		if ( ! config.autoTrigger || getCookie( COOKIE_NAME ) ) {
			return;
		}
		var delay = Math.max( 0, parseInt( config.delay, 10 ) || 0 ) * 1000;
		setTimeout( function () {
			// Re-check in case it was opened/dismissed another way meanwhile.
			if ( getCookie( COOKIE_NAME ) ) {
				return;
			}
			setCookie( COOKIE_NAME, '1', parseInt( config.cookieDays, 10 ) || 0 );
			open();
		}, delay );
	}

	function init() {
		popup = document.getElementById( 'gnp-popup' );
		if ( ! popup ) {
			return;
		}
		dialog = popup.querySelector( '.gnp-popup__dialog' );

		document.addEventListener( 'click', onDocumentClick );
		document.addEventListener( 'keydown', onKeydown );

		window.addEventListener( 'hashchange', function () {
			if ( window.location.hash === TRIGGER_HASH ) {
				clearHash();
				open();
			}
		} );

		if ( window.location.hash === TRIGGER_HASH ) {
			clearHash();
			open();
		} else {
			maybeAutoTrigger();
		}
	}

	window.GliffenPopup = {
		open: open,
		close: close,
		isOpen: function () {
			return isOpen;
		}
	};

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
