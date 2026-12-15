<?php
/**
 * Plugin Name: BrandDad Directory Form Contrast
 * Description: Readable white/blue contrast on Directory add-listing, registration, account, dashboard, and listing-editor chrome (Add Media, Visual, Code, Paragraph). Does not replace look-lock, catalog, launch, featured, menu chrome, revenue, or jap.
 * Version: 0.1.0
 * Author: BrandDad Social
 *
 * Deploy: directory.branddad.social wp-content/mu-plugins/bds-directory-form-contrast-mu.php
 *
 * Secure design:
 * - Identity: none. Public CSS only.
 * - AuthZ: HTTP_HOST allowlist. Request bytes never enter the stylesheet.
 * - Output: static CSS. Selectors match Directorist forms and wp_editor chrome only.
 * - Ingestion: none.
 * - Secrets: none.
 * - Must not overwrite look-lock 0.1.49 / catalog 0.4.0 / launch 0.5.26 / featured 0.2.54 / menu chrome 1.0.21 / revenue 0.2.60 / jap 0.3.2-hard.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'BDS_DIR_FORM_CONTRAST_VER' ) ) {
	return;
}

define( 'BDS_DIR_FORM_CONTRAST_VER', '0.1.0' );

/**
 * @return string
 */
function bds_dir_form_contrast_host() {
	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : '';
	$host = preg_replace( '/[\r\n\x00\t].*/', '', $host );
	$host = preg_replace( '/:\d+$/', '', (string) $host );
	return is_string( $host ) ? $host : '';
}

/**
 * @return bool
 */
function bds_dir_form_contrast_is_directory() {
	return in_array(
		bds_dir_form_contrast_host(),
		array( 'directory.branddad.social', 'www.directory.branddad.social' ),
		true
	);
}

/**
 * Approved Directory Experience colors. Primary blue is WCAG AA on white.
 *
 * @return string
 */
function bds_dir_form_contrast_css() {
	return <<<'CSS'
#bds-dir-form-contrast{display:none}
.directorist-form-group{
display:block;
width:100%;
margin:12px 0
}
.directorist-authentication,
.directorist-authentication-form,
.directorist-add-listing-wrapper,
.directorist-add-listing-form,
#directorist-add-listing-form,
.directorist-form-section,
.directorist-form-group,
.directorist-user-dashboard,
.directorist-user-dashboard__contents,
.directorist-author-profile-wrap,
.directorist-author-listing-type,
.directorist-pricing-plan,
.directorist-content-active .directorist-add-listing-form,
.wp-editor-wrap,
.wp-editor-container,
.wp-editor-tools,
.wp-editor-tabs,
.wp-media-buttons,
.mce-panel,
.mce-toolbar,
.mce-tinymce,
.mce-top-part,
.mce-container-body,
.quicktags-toolbar,
.select2-container .select2-selection,
.select2-dropdown,
.select2-results{
background:#fff!important;
background-image:none!important;
color:#10243a!important;
color-scheme:light
}
.directorist-authentication h1,
.directorist-authentication h2,
.directorist-authentication h3,
.directorist-authentication p,
.directorist-authentication label,
.directorist-authentication .directorist-form-label,
.directorist-form-group label,
.directorist-form-group .directorist-form-label,
.directorist-form-label,
.directorist-add-listing-form label,
.directorist-add-listing-form p,
.directorist-add-listing-form h1,
.directorist-add-listing-form h2,
.directorist-add-listing-form h3,
.directorist-add-listing-form legend,
.directorist-user-dashboard label,
.directorist-user-dashboard p,
.directorist-user-dashboard h1,
.directorist-user-dashboard h2,
.directorist-user-dashboard a.directorist-listing-title,
.wp-editor-wrap label,
.wp-media-buttons-icon,
.mce-txt,
.mce-label{
color:#10243a!important
}
.directorist-authentication a,
.directorist-add-listing-form a,
.directorist-user-dashboard a,
.directorist-author-profile-wrap a,
.directorist-pricing-plan a{
color:#0668d8!important
}
.directorist-authentication :is(input,select,textarea):not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]):not([type="hidden"]),
.directorist-add-listing-form :is(input,select,textarea):not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]):not([type="hidden"]),
.directorist-user-dashboard :is(input,select,textarea):not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]):not([type="hidden"]),
.directorist-form-group :is(input,select,textarea):not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]):not([type="hidden"]),
.wp-editor-container textarea,
.wp-editor-area,
.select2-container .select2-selection,
.select2-search__field{
background:#fff!important;
color:#10243a!important;
border:1px solid #9eb1c7!important;
caret-color:#10243a
}
.directorist-authentication :is(input,select,textarea)::placeholder,
.directorist-add-listing-form :is(input,select,textarea)::placeholder,
.directorist-user-dashboard :is(input,select,textarea)::placeholder,
.directorist-form-group :is(input,select,textarea)::placeholder,
.directorist-authentication :is(input,select,textarea)::-webkit-input-placeholder,
.directorist-add-listing-form :is(input,select,textarea)::-webkit-input-placeholder{
color:#52677d!important;
opacity:1!important
}
.directorist-authentication :is(button,input[type="submit"],input[type="button"],.directorist-btn,.directorist-btn-primary,.directorist-btn-dark,.directorist-btn-success,.directorist-authentication__form__btn,.theme-btn),
.directorist-add-listing-form :is(button[type="submit"],input[type="submit"],.directorist-btn,.directorist-btn-primary,.directorist-btn-dark,.directorist-form-submit__btn,.listing_submit_btn),
.directorist-user-dashboard :is(button[type="submit"],input[type="submit"],.directorist-btn,.directorist-btn-primary),
.directorist-pricing-plan :is(.directorist-btn,.directorist-btn-primary,button,a.directorist-btn),
.directorist-social-login a,
.directorist-social-login button,
.atbd_social_login a,
.atbdp-social-login a,
.atbd_director_social_wrap a.facebook,
a.facebook.directorist-btn,
.directorist-authentication a[href*="facebook"],
.directorist-authentication a[class*="facebook"],
.directorist-authentication button[class*="facebook"]{
display:inline-flex!important;
align-items:center;
justify-content:center;
gap:8px;
margin:0 0 16px;
padding:10px 16px;
background:#0668d8!important;
background-image:none!important;
border:1px solid #0668d8!important;
color:#fff!important;
text-decoration:none!important
}
.directorist-authentication :is(button,input[type="submit"],.directorist-btn,.directorist-authentication__form__btn)[disabled],
.directorist-add-listing-form :is(button,input[type="submit"],.directorist-btn)[disabled]{
background:#e8eef5!important;
border-color:#c5d2e0!important;
color:#526070!important
}
.wp-media-buttons .button,
.wp-media-buttons .insert-media,
.wp-media-buttons .add_media,
#insert-media-button,
.wp-switch-editor,
.wp-editor-tabs button,
.wp-editor-tabs a,
.wp-editor-tabs .wp-switch-editor,
.mce-toolbar .mce-btn,
.mce-toolbar .mce-btn button,
.mce-toolbar .mce-menubtn,
.mce-toolbar .mce-listbox,
.mce-toolbar .mce-listbox button,
.mce-toolbar .mce-open,
.mce-toolbar .mce-colorbutton,
.quicktags-toolbar input,
.quicktags-toolbar .ed_button,
.quicktags-toolbar .button,
.wp-core-ui .wp-editor-wrap .button,
.wp-core-ui .wp-editor-wrap .button-small{
display:inline-flex!important;
align-items:center;
justify-content:center;
width:auto!important;
background:#fff!important;
background-image:none!important;
color:#10243a!important;
border:1px solid #0668d8!important;
box-shadow:none!important;
text-shadow:none!important;
min-height:36px
}
.wp-switch-editor.switch-tmce,
.wp-switch-editor.switch-html,
#insert-media-button,
.mce-toolbar .mce-listbox button,
.mce-toolbar .mce-listbox .mce-txt{
font-weight:700
}
.tmce-active .wp-switch-editor.switch-tmce,
.html-active .wp-switch-editor.switch-html,
.wp-switch-editor[aria-pressed="true"]{
background:#0668d8!important;
border-color:#0668d8!important;
color:#fff!important
}
.mce-toolbar .mce-btn button,
.mce-toolbar .mce-ico,
.mce-caret,
.wp-media-buttons-icon:before{
color:#10243a!important
}
.tmce-active .wp-switch-editor.switch-tmce,
.html-active .wp-switch-editor.switch-html{
color:#fff!important
}
.select2-results__option{color:#10243a!important;background:#fff!important}
.select2-results__option--highlighted,
.select2-results__option[aria-selected="true"]{
background:#0668d8!important;
color:#fff!important
}
.directorist-authentication :is(input[type="checkbox"],input[type="radio"]),
.directorist-add-listing-form :is(input[type="checkbox"],input[type="radio"]),
.directorist-form-group :is(input[type="checkbox"],input[type="radio"]){
accent-color:#0668d8
}
.bdd-dashboard-hub,
.bdd-dashboard-hub__actions{
background:#fff!important;
color:#10243a!important
}
.bdd-dashboard-hub__actions :is(a,button){
background:#0668d8!important;
border:1px solid #0668d8!important;
color:#fff!important
}
.directorist-authentication :is(button,a,input,select,textarea,.directorist-btn):focus-visible,
.directorist-add-listing-form :is(button,a,input,select,textarea,.directorist-btn):focus-visible,
.directorist-user-dashboard :is(button,a,input,select,textarea,.directorist-btn):focus-visible,
.wp-editor-wrap :is(button,a,input,select,textarea):focus-visible,
#insert-media-button:focus-visible,
.wp-switch-editor:focus-visible,
.mce-toolbar .mce-btn:focus-visible{
outline:3px solid #0668d8!important;
outline-offset:2px!important
}
@media(max-width:640px){
.directorist-authentication :is(button,input[type="submit"],.directorist-btn,.directorist-authentication__form__btn),
.directorist-add-listing-form :is(button[type="submit"],input[type="submit"],.directorist-btn),
.directorist-social-login a,
#insert-media-button,
.wp-switch-editor{
width:100%;
min-height:44px;
box-sizing:border-box
}
.wp-editor-tabs{display:flex;gap:8px;flex-wrap:wrap}
}
CSS;
}

/**
 * @return void
 */
function bds_dir_form_contrast_print() {
	static $printed = false;
	if ( $printed || is_admin() || ! bds_dir_form_contrast_is_directory() ) {
		return;
	}
	$printed = true;
	echo '<style id="bds-dir-form-contrast" data-version="' . esc_attr( BDS_DIR_FORM_CONTRAST_VER ) . '">' . bds_dir_form_contrast_css() . '</style>';
}

if ( function_exists( 'add_action' ) ) {
	add_action( 'wp_head', 'bds_dir_form_contrast_print', 99 );
	add_action( 'wp_footer', 'bds_dir_form_contrast_print', 4 );
}
