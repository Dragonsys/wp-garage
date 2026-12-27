/**
 * Modification edit screen: an Add New button beside the Manufacturer dropdown. Type a name and it is created and selected
 * without leaving the page.
 *
 * garageRegistryMfg.ajaxUrl and garageRegistryMfg.nonce are handed over from PHP.
 */
jQuery( function ( $ ) {
	var sel = $( '[name="pods_meta_mod_mfg"]' );
	if ( ! sel.length ) { return; }

	var btn = $( '<button type="button" class="button garage-registry-add-mfg">Add New</button>' );
	sel.after( btn );

	btn.on( 'click', function () {
		var name = window.prompt( 'New manufacturer name' );
		if ( ! name ) { return; }

		btn.prop( 'disabled', true ).text( 'Adding...' );

		$.post(
			window.garageRegistryMfg.ajaxUrl,
			{ action: 'garage_registry_add_manufacturer', name: name, nonce: window.garageRegistryMfg.nonce },
			function ( res ) {
				btn.prop( 'disabled', false ).text( 'Add New' );

				if ( ! res || ! res.success ) {
					window.alert( ( res && res.data ) ? res.data : 'Could not add that one.' );
					return;
				}

				if ( ! sel.find( 'option[value="' + res.data.id + '"]' ).length ) {
					sel.append( $( '<option>' ).val( res.data.id ).text( res.data.name ) );
				}
				sel.val( String( res.data.id ) ).trigger( 'change' );
			}
		);
	} );
} );
