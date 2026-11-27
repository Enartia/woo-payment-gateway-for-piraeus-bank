/* global jQuery */
( function ( $ ) {
	'use strict';

	function toggleCardholderField() {
		var selected = $( 'form.checkout input[name="payment_method"]:checked' ).val();
		var $field = $( '#cardholder_name_field' );

		if ( selected === 'piraeusbank_gateway' ) {
			$field.show();
			var input = document.getElementById( 'cardholder_name' );
			if ( input ) {
				input.scrollIntoView( { behavior: 'smooth', block: 'center', inline: 'nearest' } );
			}
		} else {
			$field.hide();
		}
	}

	$( document.body ).on( 'updated_checkout', toggleCardholderField );
	$( document.body ).on( 'change', 'form.checkout input[name="payment_method"]', toggleCardholderField );
}( jQuery ) );
