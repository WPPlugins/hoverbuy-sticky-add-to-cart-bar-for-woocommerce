/**
 * Hoverbuy settings screen: section tabs, colour pickers and the live preview.
 */
( function ( $ ) {
	'use strict';
	var cfg = window.hoverbuyAdmin || {};
	var $form = $( '#hoverbuy-settings-form' );
	var $tabs = $( '.hoverbuy-tabs .nav-tab' );
	var $sections = $( '.hoverbuy-section' );
	var $referer = $form.find( 'input[name="_wp_http_referer"]' );
	var referer = ( $referer.val() || '' ).split( '#' )[ 0 ];
	var frame = document.getElementById( 'hoverbuy-preview-frame' );
	var timer = null;

	// Tabs: sections stay on one form, so every section is saved together.
	function showTab( id ) {
		if ( ! $sections.filter( '[data-hoverbuy-section="' + id + '"]' ).length ) {
			id = $sections.first().data( 'hoverbuy-section' );
		}
		$sections.each( function () {
			this.hidden = $( this ).data( 'hoverbuy-section' ) !== id;
		} );
		$tabs.each( function () {
			var active = $( this ).data( 'hoverbuy-tab' ) === id;
			$( this ).toggleClass( 'nav-tab-active', active ).attr( 'aria-current', active ? 'page' : null );
		} );
		$referer.val( referer + '#hoverbuy-tab-' + id ); // Come back to the same tab after saving.
	}
	$tabs.on( 'click', function ( event ) {
		event.preventDefault();
		showTab( $( this ).data( 'hoverbuy-tab' ) );
		if ( window.history.replaceState ) {
			window.history.replaceState( null, '', '#hoverbuy-tab-' + $( this ).data( 'hoverbuy-tab' ) );
		}
	} );
	$( document.body ).addClass( 'hoverbuy-js' );
	showTab( window.location.hash.replace( '#hoverbuy-tab-', '' ) );

	// "Only products that match a rule": include rows appear only in that mode.
	function toggleInclude() {
		var selected = 'selected' === $form.find( 'input[name="hoverbuy_settings[include_mode]"]:checked' ).val();
		$form.find( '.hoverbuy-include' ).toggle( selected );
	}
	$form.on( 'change', 'input[name="hoverbuy_settings[include_mode]"]', toggleInclude );
	toggleInclude();

	// Preview: send the form's current values to the framed product page.
	function collect() {
		var settings = {};
		$form.find( '[name^="hoverbuy_settings["]' ).each( function () {
			var match = this.name.match( /^hoverbuy_settings\[([a-z_]+)\]/ );
			if ( ! match ) {
				return;
			}
			if ( 'checkbox' === this.type && ! /\[\]$/.test( this.name ) ) {
				settings[ match[ 1 ] ] = this.checked;
			} else if ( 'radio' === this.type ) {
				if ( this.checked ) {
					settings[ match[ 1 ] ] = this.value;
				}
			} else if ( ! /\[\]$/.test( this.name ) ) {
				settings[ match[ 1 ] ] = this.value;
			}
		} );
		return settings;
	}
	function send() {
		if ( frame && frame.contentWindow && cfg.homeOrigin ) {
			frame.contentWindow.postMessage( { type: 'hoverbuy:settings', settings: collect() }, cfg.homeOrigin );
		}
	}
	function queue() {
		window.clearTimeout( timer );
		timer = window.setTimeout( send, 150 );
	}
	$form.on( 'input change', queue );
	window.addEventListener( 'message', function ( event ) {
		if ( frame && event.source === frame.contentWindow && event.origin === cfg.homeOrigin && event.data && 'hoverbuy:ready' === event.data.type ) {
			send();
		}
	} );

	if ( $.fn.wpColorPicker ) {
		$( '.hoverbuy-color' ).wpColorPicker( { change: queue, clear: queue } );
	}

	$( '#hoverbuy-preview-product' ).on( 'change', function () {
		if ( frame ) {
			var id = parseInt( $( this ).val(), 10 );
			frame.src = cfg.frameUrl + ( id > 0 ? '&product=' + id : '' );
		}
	} );
	$( '.hoverbuy-preview__devices .button' ).on( 'click', function () {
		var mobile = 'mobile' === $( this ).data( 'hoverbuy-width' );
		$( '.hoverbuy-preview__frame' ).toggleClass( 'hoverbuy-preview__frame--mobile', mobile );
		$( '.hoverbuy-preview__devices .button' ).each( function () {
			$( this ).attr( 'aria-pressed', String( ( 'mobile' === $( this ).data( 'hoverbuy-width' ) ) === mobile ) );
		} );
	} );
} )( jQuery );
