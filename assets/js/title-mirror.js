/**
 * Edit screens for vehicles, modifications and timeslips: mirror the name built from the Pods fields into the editor title as
 * you type, so a new post is not left empty and Publish is not stuck until a title is typed by hand.
 *
 * garageRegistryTitle.type is the post type being edited. It is handed over from PHP.
 */
( function () {
	var TYPE = ( window.garageRegistryTitle && window.garageRegistryTitle.type ) || '';

	function val( name ) {
		var el = document.getElementsByName( 'pods_meta_' + name )[ 0 ];
		return el ? el.value.trim() : '';
	}

	function manufacturer() {
		var el = document.getElementsByName( 'pods_meta_mod_mfg' )[ 0 ];
		if ( ! el ) { return ''; }
		if ( 'SELECT' === el.tagName ) { return ( ( el.options[ el.selectedIndex ] || {} ).text || '' ).trim(); }
		return el.value.trim();
	}

	function desired() {
		if ( 'vehicle' === TYPE ) {
			var parts = [ val( 'year' ), val( 'make' ), val( 'model' ) ];
			var out = [];
			for ( var k = 0; k < parts.length; k++ ) {
				if ( parts[ k ] ) { out.push( parts[ k ] ); }
			}
			return out.join( ' ' );
		}

		var part = val( 'mod_part' );
		if ( ! part ) { return ''; }

		var mfr = manufacturer();
		if ( ! mfr ) { return part; }
		if ( 0 === part.toLowerCase().indexOf( mfr.toLowerCase() ) ) { return part; }
		return mfr + ' ' + part;
	}

	function sync() {
		if ( ! window.wp || ! wp.data || ! wp.data.select( 'core/editor' ) ) { return; }

		var want = desired();
		if ( ! want ) { return; }

		var current = wp.data.select( 'core/editor' ).getEditedPostAttribute( 'title' );
		if ( current === want ) { return; }
		wp.data.dispatch( 'core/editor' ).editPost( { title: want } );
	}

	var watch = 'vehicle' === TYPE ? [ 'year', 'make', 'model' ] : [ 'mod_part', 'mod_mfg' ];

	document.addEventListener( 'input', function ( e ) {
		if ( ! e.target || ! e.target.name ) { return; }
		for ( var i = 0; i < watch.length; i++ ) {
			if ( e.target.name === 'pods_meta_' + watch[ i ] ) {
				sync();
				return;
			}
		}
	} );
}() );
