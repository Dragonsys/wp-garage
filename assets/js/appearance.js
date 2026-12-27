/**
 * Garage Appearance page: keep each colour picker and its hex box in step, fill the boxes from a preset, repaint the preview,
 * and ask before the Garage look overwrites the site's templates.
 */
( function () {
	var preview = document.getElementById( 'garage-registry-look-preview' );
	var preset = document.getElementById( 'garage-registry-preset' );

	function field( kind, key ) {
		return document.querySelector( '.garage-registry-' + kind + '[data-key="' + key + '"]' );
	}

	function colour( key ) {
		var el = field( 'hex', key );
		return el ? el.value : '';
	}

	function paint() {
		if ( ! preview ) { return; }

		var bg = colour( 'bg' );
		var panel = colour( 'panel' );
		var line = colour( 'line' );
		var txt = colour( 'txt' );
		var dim = colour( 'dim' );
		var red = colour( 'red' );

		preview.style.background = bg;
		preview.style.color = txt;
		preview.style.border = '1px solid ' + line;
		preview.querySelector( '.garage-registry-p-h' ).style.color = red;
		preview.querySelectorAll( '.garage-registry-p-t tr' ).forEach( function ( row ) { row.style.background = panel; } );
		preview.querySelectorAll( '.garage-registry-p-t th, .garage-registry-p-t td' ).forEach( function ( cell ) { cell.style.borderBottom = '1px solid ' + line; } );
		preview.querySelectorAll( '.garage-registry-p-lbl' ).forEach( function ( cell ) { cell.style.color = red; } );
		preview.querySelectorAll( '.garage-registry-p-dim' ).forEach( function ( cell ) { cell.style.color = dim; } );
	}

	document.querySelectorAll( '.garage-registry-color' ).forEach( function ( picker ) {
		picker.addEventListener( 'input', function () {
			var hex = field( 'hex', picker.dataset.key );
			if ( hex ) { hex.value = picker.value; }
			paint();
		} );
	} );

	document.querySelectorAll( '.garage-registry-hex' ).forEach( function ( hex ) {
		hex.addEventListener( 'input', function () {
			var picker = field( 'color', hex.dataset.key );
			if ( picker && /^#[0-9a-fA-F]{6}$/.test( hex.value ) ) { picker.value = hex.value; }
			paint();
		} );
	} );

	if ( preset ) {
		preset.addEventListener( 'change', function () {
			if ( ! preset.value ) { return; }

			var colours = JSON.parse( preset.value );
			Object.keys( colours ).forEach( function ( key ) {
				var hex = field( 'hex', key );
				var picker = field( 'color', key );
				if ( hex ) { hex.value = colours[ key ]; }
				if ( picker ) { picker.value = colours[ key ]; }
			} );
			paint();
		} );
	}

	document.querySelectorAll( '[data-garage-registry-confirm]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function ( event ) {
			if ( ! window.confirm( button.getAttribute( 'data-garage-registry-confirm' ) ) ) {
				event.preventDefault();
			}
		} );
	} );

	paint();
}() );
