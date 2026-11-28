<?php
/**
 * Plugin Name: BrandDad Sales Assistant Restore
 * Description: Restores the approved BrandDad AI conversation inside the existing Social assistant dialog when a later presentation layer removes it.
 * Version: 0.1.0
 * Author: BrandDad
 *
 * Secure design:
 * - Public presentation repair only; no checkout, payment, account, entitlement, or order behavior changes.
 * - Runs only on the exact BrandDad Social hosts and uses one fixed HTTPS Suite URL.
 * - Accepts no visitor-controlled URL, selector, HTML, identity, token, or session context.
 * - Reuses the existing launcher/dialog and never creates a second floating assistant.
 */

defined( 'ABSPATH' ) || exit;

define( 'BDS_SALES_ASSISTANT_RESTORE_VERSION', '0.1.0' );
define( 'BDS_SALES_ASSISTANT_SUITE_URL', 'https://ai.branddad.social/toolsets/e49a28ba-e73c-4c4e-b945-92018cd47034' );

/** Return true only on the public BrandDad Social installation. */
function bds_sales_assistant_restore_is_social() {
	$host = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	$host = strtolower( rtrim( $host, '.' ) );
	return in_array( $host, array( 'branddad.social', 'www.branddad.social' ), true );
}

/**
 * Restore only the conversation body inside the already-rendered dialog.
 *
 * The live regression replaces this exact section with unrelated product copy,
 * while the approved launcher, dialog shell, and contact links remain valid.
 */
function bds_sales_assistant_restore_markup() {
	if ( is_admin() || ! bds_sales_assistant_restore_is_social() ) {
		return;
	}

	$suite_url  = esc_url( BDS_SALES_ASSISTANT_SUITE_URL );
	$privacy_url = esc_url( home_url( '/privacy-policy/' ) );
	?>
	<style id="bds-sales-assistant-restore-css" data-version="<?php echo esc_attr( BDS_SALES_ASSISTANT_RESTORE_VERSION ); ?>">
		#bds-sales-preview-dialog #bds-formwise-sales{display:block!important;margin:.75rem 0 0!important;padding:0!important;background:transparent!important}
		#bds-sales-preview-dialog #bds-formwise-sales iframe{display:block!important;width:100%!important;height:clamp(20rem,58dvh,36rem)!important;min-height:20rem!important;margin:0!important;border:0!important;border-radius:.75rem!important;background:#fff!important}
		#bds-sales-preview-dialog #bds-formwise-sales .bds-formwise-privacy{margin:.65rem 0 .25rem!important;color:#52677d!important;font-size:.78rem!important;line-height:1.45!important}
		@media(max-width:520px){#bds-sales-preview-dialog #bds-formwise-sales iframe{height:clamp(22rem,64dvh,38rem)!important}}
	</style>
	<script id="bds-sales-assistant-restore-js">
	(function(){
	  'use strict';
	  var suiteUrl=<?php echo wp_json_encode( $suite_url ); ?>;
	  var privacyUrl=<?php echo wp_json_encode( $privacy_url ); ?>;
	  var selector='#bds-sales-preview-dialog #bds-formwise-sales';

	  function createAssistant(){
	    var section=document.querySelector(selector);
	    if(!section)return false;

	    var existing=section.querySelector('iframe');
	    if(existing&&existing.getAttribute('src')===suiteUrl){
	      section.setAttribute('data-bds-assistant-restored','ready');
	      return true;
	    }

	    var heading=document.createElement('h3');
	    heading.className='screen-reader-text';
	    heading.textContent='BrandDad AI Sales Assistant';

	    var frame=document.createElement('iframe');
	    frame.src=suiteUrl;
	    frame.title='BrandDad AI Sales Assistant';
	    frame.loading='lazy';
	    frame.referrerPolicy='strict-origin-when-cross-origin';
	    frame.setAttribute('sandbox','allow-forms allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox');
	    frame.setAttribute('allow','clipboard-write');

	    var privacy=document.createElement('p');
	    privacy.className='bds-formwise-privacy';
	    privacy.appendChild(document.createTextNode('Please keep passwords, payment details, and other sensitive information out of chat. '));
	    var privacyLink=document.createElement('a');
	    privacyLink.href=privacyUrl;
	    privacyLink.textContent='Privacy policy';
	    privacy.appendChild(privacyLink);

	    section.replaceChildren(heading,frame,privacy);
	    section.setAttribute('aria-labelledby','bds-sales-assistant-restore-title');
	    heading.id='bds-sales-assistant-restore-title';
	    section.setAttribute('data-bds-assistant-restored','ready');
	    return true;
	  }

	  function startRepair(){
	    createAssistant();
	    var root=document.getElementById('bds-sales-preview-dialog')||document.body;
	    if(!root||typeof MutationObserver==='undefined')return;
	    var observer=new MutationObserver(function(){createAssistant();});
	    observer.observe(root,{childList:true,subtree:true});
	    window.setTimeout(function(){observer.disconnect();createAssistant();},12000);
	  }

	  if(document.readyState==='loading'){
	    document.addEventListener('DOMContentLoaded',startRepair,{once:true});
	  }else{
	    startRepair();
	  }
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'bds_sales_assistant_restore_markup', PHP_INT_MAX );

