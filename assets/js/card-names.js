/**
 * Garage cards on the front end: show the nickname as the card name, and hide the Year/Make/Model line when it would only
 * repeat the name above it.
 */
( function () {
	var names = document.querySelectorAll( '.dr-card-name' );

	for ( var i = 0; i < names.length; i++ ) {
		var el = names[ i ];
		var nick = ( el.getAttribute( 'data-nick' ) || '' ).trim();
		if ( nick ) { el.textContent = nick; }

		var card = el.closest ? el.closest( '.dr-card' ) : null;
		if ( ! card ) { continue; }

		var ymm = card.querySelector( '.dr-card-ymm' );
		if ( ! ymm ) { continue; }

		var a = el.textContent.replace( /\s+/g, ' ' ).trim().toLowerCase();
		var b = ymm.textContent.replace( /\s+/g, ' ' ).trim().toLowerCase();
		if ( a === b ) { ymm.style.display = 'none'; }
	}
}() );
