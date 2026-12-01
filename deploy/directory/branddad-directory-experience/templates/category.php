<?php
/** BrandDad category navigation template. */

if (!defined('ABSPATH')) {
    exit;
}

status_header(200);
nocache_headers();
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class('bdd-template-active branddad-directory-redesign'); ?>>
<?php
// This is a complete replacement template. The existing Directory stack uses
// wp_body_open to inject the legacy category experience above this one.
?>
<?php echo \BrandDad\DirectoryExperience\render_category_page(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
<?php wp_footer(); ?>
</body>
</html>
