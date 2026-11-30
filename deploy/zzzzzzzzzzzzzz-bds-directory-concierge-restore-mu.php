<?php
/**
 * Plugin Name: BrandDad Directory Concierge Restore
 * Description: Loads the approved white-label Concierge inside the existing Directory dialog when its deferred iframe remains blank.
 * Version: 0.1.0
 * Author: BrandDad
 *
 * Secure design:
 * - Directory-host-only public presentation repair; no account, listing, payment,
 *   order, entitlement, REST, database, or provider-server behavior.
 * - Uses one fixed HTTPS white-label URL and accepts no visitor-controlled URL.
 * - Reuses the exact existing dialog and iframe; never creates another launcher,
 *   dialog, or assistant frame.
 */

defined( 'ABSPATH' ) || exit;

define( 'BDS_DIRECTORY_CONCIERGE_RESTORE_VERSION', '0.1.0' );
define( 'BDS_DIRECTORY_CONCIERGE_SUITE_URL', 'https://ai.branddad.social/toolsets/32733848-06ea-47ad-bff9-4a95b9a0e3c1' );

/** Return true only for the configured BrandDad Directory installation. */
function bds_directory_concierge_restore_is_directory() {
	$host = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	$host = strtolower( rtrim( $host, '.' ) );

	return in_array( $host, array( 'directory.branddad.social', 'www.directory.branddad.social' ), true );
}

/** Restore the existing deferred Concierge iframe without adding a second UI. */
function bds_directory_concierge_restore_markup() {
	if ( is_admin() || ! bds_directory_concierge_restore_is_directory() ) {
		return;
	}

	$suite_url = esc_url( BDS_DIRECTORY_CONCIERGE_SUITE_URL );
	?>
	<style id="bds-directory-concierge-restore-css" data-version="<?php echo esc_attr( BDS_DIRECTORY_CONCIERGE_RESTORE_VERSION ); ?>">
		#bdd-ai-dialog .bdd-formwise{display:block!important;width:100%!important;background:transparent!important}
		#bdd-ai-dialog .bdd-formwise iframe{display:block!important;width:100%!important;height:clamp(24rem,62dvh,42rem)!important;min-height:24rem!important;border:0!important;border-radius:.75rem!important;background:#fff!important;color:#142438!important}
		@media(max-width:520px){#bdd-ai-dialog .bdd-formwise iframe{height:clamp(25rem,66dvh,44rem)!important;min-height:25rem!important}}
	</style>
	<script id="bds-directory-concierge-restore-js">
	(function(){
	  'use strict';
	  var suiteUrl=<?php echo wp_json_encode( $suite_url ); ?>;
	  var dialogId='bdd-ai-dialog';
	  var frameSelector='#'+dialogId+' iframe[data-bdd-formwise-deferred="1"],#'+dialogId+' iframe[title="BrandDad Directory Concierge"]';

	  function loadConcierge(){
	    var dialog=document.getElementById(dialogId);
	    if(!dialog)return false;
	    var frames=document.querySelectorAll(frameSelector);
	    if(frames.length!==1)return false;
	    var frame=frames[0];
	    frame.setAttribute('data-src',suiteUrl);
	    frame.setAttribute('referrerpolicy','strict-origin-when-cross-origin');
	    frame.setAttribute('sandbox','allow-forms allow-scripts allow-same-origin allow-popups');
	    frame.setAttribute('allow','clipboard-write');
	    if(frame.getAttribute('src')!==suiteUrl){
	      frame.setAttribute('src',suiteUrl);
	    }
	    frame.setAttribute('data-bds-concierge-restored','ready');
	    dialog.setAttribute('data-bds-concierge-restored','ready');
	    return true;
	  }

	  function startRestore(){
	    var dialog=document.getElementById(dialogId);
	    if(!dialog)return;
	    if(!dialog.hidden)loadConcierge();
	    document.addEventListener('click',function(event){
	      var target=event.target;
	      if(target&&target.closest&&target.closest('[data-bdd-ai-open]')){
	        window.setTimeout(loadConcierge,0);
	      }
	    },true);
	    if(typeof MutationObserver==='undefined')return;
	    var observer=new MutationObserver(function(){
	      if(!dialog.hidden||dialog.getAttribute('aria-hidden')==='false')loadConcierge();
	    });
	    observer.observe(dialog,{attributes:true,attributeFilter:['hidden','aria-hidden','class']});
	    window.setTimeout(function(){observer.disconnect();},12000);
	  }

	  if(document.readyState==='loading'){
	    document.addEventListener('DOMContentLoaded',startRestore,{once:true});
	  }else{
	    startRestore();
	  }
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'bds_directory_concierge_restore_markup', PHP_INT_MAX );

