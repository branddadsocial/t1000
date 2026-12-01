<?php
/** BrandDad location index template. */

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
// Omit the legacy body injection because this file replaces the full page.
?>
<?php echo \BrandDad\DirectoryExperience\render_locations_page(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
<?php wp_footer(); ?>
</body>
</html>
