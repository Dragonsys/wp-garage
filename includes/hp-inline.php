<?php
/**
 * Horsepower type inline.
 *
 * Puts the advertised/measured dropdown on the same line as the horsepower number on the vehicle edit screen.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Puts the Horsepower Type dropdown on the same line as the Horsepower number
 * on the vehicle edit screen, and hides its own empty row.
 */
add_action( 'admin_head', function () {
	global $typenow, $post;
	$type = $typenow;
	if ( ! $type && $post ) { $type = $post->post_type; }
	if ( 'vehicle' !== $type ) { return; }
	?>
	<style>
	td.garage-registry-hp-cell{display:flex;align-items:center;gap:.75rem;flex-wrap:wrap}
	td.garage-registry-hp-cell > .pods-submittable-fields{flex:0 0 auto;margin:0}
	td.garage-registry-hp-cell input[type=text]{width:120px}
	td.garage-registry-hp-cell select{width:auto;max-width:220px}
	</style>
	<script>
	(function(){
		function run(){
			var hp = document.getElementsByName('pods_meta_horsepower')[0];
			var ty = document.getElementsByName('pods_meta_hp_type')[0];
			if(!hp){ return; }
			if(!ty){ return; }
			var hpRow = hp.closest('tr'), tyRow = ty.closest('tr');
			if(!hpRow){ return; }
			if(!tyRow){ return; }
			if(hpRow.getAttribute('data-garage-registry-hp')){ return; }
			var hpCell = hpRow.querySelector('td'), tyCell = tyRow.querySelector('td');
			if(!hpCell){ return; }
			if(!tyCell){ return; }
			hpRow.setAttribute('data-garage-registry-hp','1');
			hpCell.className += ' garage-registry-hp-cell';
			while(tyCell.firstChild){ hpCell.appendChild(tyCell.firstChild); }
			tyRow.style.display = 'none';
		}
		if(document.readyState === 'loading'){ document.addEventListener('DOMContentLoaded', run); } else { run(); }
		window.setTimeout(run, 600);
		window.setTimeout(run, 1800);
		window.setTimeout(run, 4000);
	})();
	</script>
	<?php
} );
