/**
 * The Library — one window for everything that can be browsed and added while editing a page.
 *
 * The builder toolbar shows a single "Library" link. Its window has one tab per library:
 * Layouts (this extension), Templates (Template Library), Effects (Animation Engine) and
 * Shortcodes (the element picker). This file owns only the window: the header, the search
 * box, the tabs, opening and closing. Each library draws its own tab.
 *
 * A library adds its tab on the builder's init event:
 *
 *   if ( window.upwLibrary ) {
 *     window.upwLibrary.add( data, {
 *       id: 'effects', label: 'Effects', order: 30, hint: 'What this tab does',
 *       placeholder: 'Search effects…',            // leave out together with search()
 *       mount:  function ( $pane, api ) {},        // once, the first time the tab is shown
 *       show:   function ( fresh ) {},             // every time; fresh = first time since the window opened
 *       hide:   function () {},                    // another tab was picked, or the window closed
 *       close:  function () {},                    // the window closed
 *       search: function ( query ) {},             // lower-case text from the shared search box
 *       escape: function () {}                     // return true when Esc was used up inside the tab
 *     } );
 *   }
 *
 * api.open( id ) opens the window on a tab, api.close() closes it. A library that finds no
 * window.upwLibrary (an older page builder) keeps its own toolbar button and its own window.
 */
( function ( $, cfg ) {
	'use strict';

	var l10n = ( cfg && cfg.l10n ) || {};
	var STORE = 'upwLibraryTab';
	var serial = 0;

	function esc( s ) {
		return String( s == null ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	function remembered() { try { return window.localStorage.getItem( STORE ); } catch ( e ) { return null; } }
	function remember( id ) { try { window.localStorage.setItem( STORE, id ); } catch ( e ) {} }

	/** One window per builder on the screen. */
	function create() {
		var uid = 'upw-lib-' + ( ++serial );
		var tabs = [];            // sorted by order
		var $overlay = null, $search = null;
		var current = null;       // the tab on show
		var query = '';
		var lastFocus = null;
		var isOpen = false;

		function byId( id ) { return tabs.filter( function ( t ) { return t.id === id; } )[ 0 ]; }

		function build() {
			var buttons = '', panes = '';
			tabs.forEach( function ( t ) {
				buttons += '<button type="button" role="tab" class="upw-lib__tab" id="' + uid + '-tab-' + t.id + '" aria-controls="' + uid + '-' + t.id + '" data-tab="' + esc( t.id ) + '">' + esc( t.label ) + '</button>';
				panes += '<div role="tabpanel" class="upw-lib__pane" id="' + uid + '-' + t.id + '" aria-labelledby="' + uid + '-tab-' + t.id + '" data-pane="' + esc( t.id ) + '" hidden>' +
					( t.hint ? '<p class="upw-lib__hint">' + esc( t.hint ) + '</p>' : '' ) +
					'<div class="upw-lib__content"></div></div>';
			} );

			$overlay = $(
				'<div class="upw-lib" hidden>' +
					'<div class="upw-lib__window" role="dialog" aria-modal="true" aria-labelledby="' + uid + '-title">' +
						'<div class="upw-lib__head">' +
							'<h2 id="' + uid + '-title">' + esc( l10n.title || 'Library' ) + '</h2>' +
							'<div class="upw-lib__tabs' + ( tabs.length < 2 ? ' is-single' : '' ) + '" role="tablist" aria-label="' + esc( l10n.title || 'Library' ) + '">' + buttons + '</div>' +
							'<input type="search" class="upw-lib__search" autocomplete="off">' +
							'<button type="button" class="upw-lib__close" aria-label="' + esc( l10n.close || 'Close' ) + '">&times;</button>' +
						'</div>' +
						panes +
					'</div>' +
				'</div>'
			);

			$search = $overlay.find( '.upw-lib__search' );

			$overlay.on( 'mousedown', function ( ev ) { if ( ev.target === $overlay[ 0 ] ) { close(); } } );
			$overlay.find( '.upw-lib__close' ).on( 'click', close );
			$overlay.on( 'click', '.upw-lib__tab', function () {
				var id = this.getAttribute( 'data-tab' );
				remember( id );
				show( byId( id ) );
			} );
			// Arrow keys move between the tabs.
			$overlay.on( 'keydown', '.upw-lib__tab', function ( ev ) {
				var step = { ArrowRight: 1, ArrowLeft: -1 }[ ev.key ];
				if ( ! step ) { return; }
				ev.preventDefault();
				if ( document.documentElement.dir === 'rtl' ) { step = -step; }
				var next = tabs[ ( tabs.indexOf( current ) + step + tabs.length ) % tabs.length ];
				$overlay.find( '.upw-lib__tab[data-tab="' + next.id + '"]' ).trigger( 'click' ).trigger( 'focus' );
			} );
			$search.on( 'input', function () {
				query = $.trim( this.value ).toLowerCase();
				if ( current && current.search ) { current.search( query ); }
			} );
			// Enter in the search box must never submit the page's own form.
			$overlay.on( 'keydown', 'input', function ( ev ) { if ( ev.key === 'Enter' ) { ev.preventDefault(); } } );

			$( document.body ).append( $overlay );
		}

		function onKey( ev ) {
			if ( ev.key === 'Escape' ) {
				ev.stopPropagation();
				if ( ! ( current && current.escape && current.escape() ) ) { close(); }
				return;
			}
			if ( ev.key !== 'Tab' ) { return; }
			// Keep the keyboard inside the window.
			var $f = $overlay.find( 'a[href], button, input, select, textarea, [tabindex="0"]' ).filter( ':visible:not(:disabled):not([tabindex="-1"])' );
			if ( ! $f.length ) { return; }
			var first = $f[ 0 ], last = $f[ $f.length - 1 ], at = document.activeElement;
			if ( ! $overlay[ 0 ].contains( at ) || ( ! ev.shiftKey && at === last ) ) { ev.preventDefault(); first.focus(); }
			else if ( ev.shiftKey && at === first ) { ev.preventDefault(); last.focus(); }
		}

		function show( tab ) {
			if ( ! tab || tab === current ) { return; }
			if ( current && current.hide ) { current.hide(); }
			current = tab;

			$overlay.find( '.upw-lib__tab' ).each( function () {
				var on = this.getAttribute( 'data-tab' ) === tab.id;
				$( this ).toggleClass( 'is-active', on ).attr( { 'aria-selected': on ? 'true' : 'false', tabindex: on ? 0 : -1 } );
			} );
			var $pane = null;
			$overlay.find( '.upw-lib__pane' ).each( function () {
				var on = this.getAttribute( 'data-pane' ) === tab.id;
				this.hidden = ! on;
				if ( on ) { $pane = $( this ); }
			} );

			var label = tab.placeholder || l10n.search || 'Search…';
			$search.prop( 'hidden', ! tab.search ).attr( { placeholder: label, 'aria-label': label } );

			if ( ! tab._mounted ) {
				tab._mounted = true;
				tab.mount( $pane.find( '.upw-lib__content' ), api );
			}
			var fresh = ! tab._seen;
			tab._seen = true;
			if ( tab.show ) { tab.show( fresh ); }
			if ( tab.search ) { tab.search( query ); } // what was typed follows you from tab to tab
		}

		/** Open on a tab; without one, on the tab used last (the first tab when there is none). */
		function open( id ) {
			if ( ! tabs.length || isOpen ) { return; }
			if ( ! $overlay ) { build(); }
			isOpen = true;
			lastFocus = document.activeElement;
			query = '';
			$search.val( '' );
			tabs.forEach( function ( t ) { t._seen = false; } );
			$overlay.prop( 'hidden', false );
			$( document.body ).addClass( 'upw-lib-open' );
			document.addEventListener( 'keydown', onKey, true );
			show( byId( id ) || byId( remembered() ) || tabs[ 0 ] );
			$overlay.find( '.upw-lib__tab.is-active' ).trigger( 'focus' );
		}

		function close() {
			if ( ! isOpen ) { return; }
			isOpen = false;
			if ( current && current.hide ) { current.hide(); }
			current = null;
			tabs.forEach( function ( t ) { if ( t._seen && t.close ) { t.close(); } } );
			$overlay.prop( 'hidden', true );
			$( document.body ).removeClass( 'upw-lib-open' );
			document.removeEventListener( 'keydown', onKey, true );
			if ( lastFocus && lastFocus.focus ) { lastFocus.focus(); }
		}

		var api = {
			open: open,
			close: close,
			count: function () { return tabs.length; },
			add: function ( tab ) {
				if ( byId( tab.id ) ) { return; }
				tabs.push( tab );
				tabs.sort( function ( a, b ) { return ( a.order || 50 ) - ( b.order || 50 ); } );
			}
		};
		return api;
	}

	/** The window that belongs to a builder (the data of its init event). */
	function forBuilder( data ) {
		var $tools = data.$headerTools;
		var api = $tools.data( 'upwLibrary' );
		if ( ! api ) {
			api = create();
			$tools.data( 'upwLibrary', api );
		}
		return api;
	}

	window.upwLibrary = {
		/** Add a tab; returns the window, or null when this builder has no toolbar. */
		add: function ( data, tab ) {
			if ( ! data || ! data.$headerTools || ! data.$headerTools.length ) { return null; }
			var api = forBuilder( data );
			api.add( tab );
			return api;
		}
	};

	$( document.body ).on( 'fw:option-type:builder:init', function ( e, data ) {
		if ( ! data || ! data.builder || data.builder.get( 'type' ) !== 'page-builder' || ! data.$headerTools ) { return; }

		// After every library has added its tab.
		setTimeout( function () {
			var api = forBuilder( data );
			// One tab only (Layouts) is what Insert Section opens already.
			if ( api.count() < 2 || data.$headerTools.find( '.upw-lib-container' ).length ) { return; }

			var $link = $(
				'<div class="upw-lib-container fw-pull-right">' +
					'<a class="upw-lib-btn" href="#" role="button" aria-haspopup="dialog">' +
						'<i class="dashicons dashicons-screenoptions" aria-hidden="true"></i>' + esc( l10n.title || 'Library' ) +
					'</a>' +
				'</div>'
			);
			$link.on( 'click', '.upw-lib-btn', function ( ev ) { ev.preventDefault(); api.open(); } );
			data.$headerTools.removeClass( 'fw-hidden' ).append( $link );
		}, 0 );
	} );
} )( jQuery, window._fw_page_builder_library );
