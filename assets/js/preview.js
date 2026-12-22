/**
 * Hoverbuy live preview. Loaded only on an admin's nonce-checked preview page inside the settings
 * screen's frame: applies the unsaved settings that the settings screen posts to this window.
 */
( () => {
	'use strict';
	const cfg = window.hoverbuyPreview;
	const bar = document.getElementById( 'hoverbuy-bar' );
	if ( ! cfg || ! bar || window.parent === window ) {
		return;
	}
	const button = bar.querySelector( '.hoverbuy-bar__button' );
	const buy = bar.querySelector( '[data-hoverbuy-buy-now]' );
	const saved = document.getElementById( 'hoverbuy-bar-inline-css' );
	const parts = [ 'image', 'title', 'rating', 'stock', 'price', 'quantity' ];

	const apply = ( s ) => {
		if ( saved ) {
			saved.disabled = true; // The posted values replace the saved design CSS.
		}
		const vars = {
			'--hoverbuy-bg': s.bg_color,
			'--hoverbuy-text': s.text_color,
			'--hoverbuy-btn-bg': s.button_bg,
			'--hoverbuy-btn-color': s.button_color,
			'--hoverbuy-border': s.border_color,
			'--hoverbuy-radius': '' !== s.radius && undefined !== s.radius ? parseInt( s.radius, 10 ) + 'px' : '',
			'--hoverbuy-z': parseInt( s.z_index, 10 ) || 9990,
		};
		Object.keys( vars ).forEach( ( name ) => {
			const value = String( vars[ name ] || '' );
			if ( /^(#[0-9a-f]{3,8}|\d+(px)?)$/i.test( value ) ) {
				bar.style.setProperty( name, value );
			} else {
				bar.style.removeProperty( name );
			}
		} );
		const top = 'top' === s.position;
		const flags = {
			'hoverbuy-bar--top': top,
			'hoverbuy-bar--bottom': ! top,
			'hoverbuy-bar--compact': !! s.compact_mobile,
			'hoverbuy-bar--shadow': !! s.shadow,
			'hoverbuy-bar--plain': ! s.theme_button,
			'hoverbuy-bar--btn-bg': !! s.button_bg,
			'hoverbuy-bar--btn-color': !! s.button_color,
			'hoverbuy-bar--radius': '' !== s.radius && undefined !== s.radius,
		};
		Object.keys( flags ).forEach( ( name ) => bar.classList.toggle( name, flags[ name ] ) );
		[ button, buy ].forEach( ( el ) => el && ( cfg.themeClasses || [] ).forEach( ( name ) => el.classList.toggle( name, !! s.theme_button ) ) );
		parts.forEach( ( name ) => {
			const el = bar.querySelector( '[data-hoverbuy-part="' + name + '"]' );
			if ( el ) {
				el.hidden = ! s[ 'show_' + name ];
			}
		} );
		if ( window.hoverbuyBar ) {
			window.hoverbuyBar.position = top ? 'top' : 'bottom';
			window.hoverbuyBar.i18n.add = ( s.button_label || '' ).trim() || cfg.productLabel;
			if ( button && 'choose' !== bar.getAttribute( 'data-hoverbuy-state' ) ) {
				button.textContent = window.hoverbuyBar.i18n.add;
			}
			window.hoverbuyBar.buyNow = !! s.buy_now && !! buy;
			window.hoverbuyBar.i18n.buyNow = ( s.buy_now_label || '' ).trim() || cfg.buyNowLabel;
			if ( buy ) {
				buy.textContent = window.hoverbuyBar.i18n.buyNow;
				if ( bar.hoverbuyShowBuy ) {
					bar.hoverbuyShowBuy();
				}
			}
		}
		window.dispatchEvent( new Event( 'resize' ) ); // Let the bar re-measure its position.
	};

	window.addEventListener( 'message', ( event ) => {
		if ( event.origin !== cfg.origin || event.source !== window.parent ) {
			return;
		}
		const data = event.data || {};
		if ( 'hoverbuy:settings' === data.type && data.settings && 'object' === typeof data.settings ) {
			apply( data.settings );
		}
	} );
	window.parent.postMessage( { type: 'hoverbuy:ready' }, cfg.origin );
} )();
