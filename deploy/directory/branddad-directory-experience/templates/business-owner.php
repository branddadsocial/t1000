<?php
/** Branded business-owner landing template. */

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
<body <?php body_class('branddad-directory-redesign branddad-business-owner'); ?>>
<?php echo \BrandDad\DirectoryExperience\render_business_owner_page(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
<?php wp_footer(); ?>
</body>
</html>
