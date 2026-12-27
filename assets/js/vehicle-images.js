/**
 * Vehicle Images page: bring a freshly generated preview into view, once the page and the picture have loaded.
 */
( function () {
	var el = document.getElementById( 'garage-registry-preview' );
	if ( ! el ) { return; }

	var go = function () {
		el.scrollIntoView( { block: 'start' } );
		window.scrollBy( 0, -40 );
	};

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', go );
	} else {
		go();
	}

	var img = el.querySelector( 'img' );
	if ( img && ! img.complete ) { img.addEventListener( 'load', go ); }
}() );
