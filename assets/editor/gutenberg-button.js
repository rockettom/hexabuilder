/*
 * "Edit with HexaBuilder" button in the block editor's top toolbar (next to the list view button).
 * WordPress has no official slot there, so the button is added to the header DOM and re-added when
 * the editor re-renders it. If the header cannot be found, a panel in the document sidebar is used instead.
 */
( function ( wp ) {
	var cfg = window.hexaGutenberg || {};
	if ( ! wp || ! cfg.url ) {
		return;
	}
	var ID = 'hxb-toolbar-btn';
	var SELECTORS = [ '.editor-header__toolbar', '.edit-post-header__toolbar', '.edit-post-header-toolbar' ];

	function findToolbar() {
		for ( var i = 0; i < SELECTORS.length; i++ ) {
			var node = document.querySelector( SELECTORS[ i ] );
			if ( node ) {
				return node;
			}
		}
		return null;
	}

	function inject() {
		var bar = findToolbar();
		if ( ! bar ) {
			return false;
		}
		if ( bar.querySelector( '#' + ID ) ) {
			return true;
		}
		var a = document.createElement( 'a' );
		a.id = ID;
		a.className = 'components-button is-primary hxb-toolbar-btn';
		a.href = cfg.url;
		a.textContent = cfg.label;
		a.style.marginLeft = '8px';
		a.style.whiteSpace = 'nowrap';
		bar.appendChild( a );
		return true;
	}

	function addPanelFallback() {
		if ( ! wp.plugins || ! wp.element ) {
			return;
		}
		var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
		if ( ! Panel ) {
			return;
		}
		var el = wp.element.createElement;
		wp.plugins.registerPlugin( 'hxb-panel', {
			render: function () {
				return el(
					Panel,
					{ name: 'hxb-panel', title: 'HexaBuilder', className: 'hxb-panel' },
					el( 'a', { className: 'components-button is-primary', href: cfg.url }, cfg.label )
				);
			},
		} );
	}

	var found = inject();
	var observer = new MutationObserver( function () {
		if ( inject() ) {
			found = true;
		}
	} );
	var start = function () {
		observer.observe( document.body, { childList: true, subtree: true } );
		inject();
	};
	if ( document.body ) {
		start();
	} else {
		document.addEventListener( 'DOMContentLoaded', start );
	}

	// No toolbar after a few seconds (very different editor layout): keep the sidebar panel as a fallback.
	window.setTimeout( function () {
		if ( ! found && ! inject() ) {
			addPanelFallback();
		}
	}, 6000 );
}( window.wp ) );
