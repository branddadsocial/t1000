<?php
/** Front page template for the explicitly enabled staging redesign. */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class('branddad-directory-redesign'); ?>>
<?php
// Intentionally omit wp_body_open() on this replacement template. The existing
// Directory stack attaches the legacy homepage to that hook; firing it would
// render the old experience around the redesign.
?>
<?php
// Render directly so site-wide shortcode filters cannot splice the legacy
// homepage modules into the replacement experience.
echo \BrandDad\DirectoryExperience\render_home(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
?>
<?php wp_footer(); ?>
</body>
</html>

