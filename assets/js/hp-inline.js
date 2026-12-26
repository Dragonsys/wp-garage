/**
 * Vehicle edit screen: move the Horsepower Type dropdown onto the Horsepower row and hide its own row.
 *
 * Pods draws its fields a moment after the page loads, so the move is tried again a few times.
 */
( function () {
	function run() {
		var hp = document.getElementsByName( 'pods_meta_horsepower' )[ 0 ];
		var ty = document.getElementsByName( 'pods_meta_hp_type' )[ 0 ];
		if ( ! hp || ! ty ) { return; }

		var hpRow = hp.closest( 'tr' );
		var tyRow = ty.closest( 'tr' );
		if ( ! hpRow || ! tyRow ) { return; }
		if ( hpRow.getAttribute( 'data-garage-registry-hp' ) ) { return; }

		var hpCell = hpRow.querySelector( 'td' );
		var tyCell = tyRow.querySelector( 'td' );
		if ( ! hpCell || ! tyCell ) { return; }

		hpRow.setAttribute( 'data-garage-registry-hp', '1' );
		hpCell.className += ' garage-registry-hp-cell';
		while ( tyCell.firstChild ) { hpCell.appendChild( tyCell.firstChild ); }
		tyRow.style.display = 'none';
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', run );
	} else {
		run();
	}
	window.setTimeout( run, 600 );
	window.setTimeout( run, 1800 );
	window.setTimeout( run, 4000 );
}() );
