<?php
/**
 * Plugin Name: BrandDad Directory Experience
 * Description: Reversible responsive homepage and navigation foundation for BrandDad Directory.
 * Version: 0.68.16
 * Author: BrandDad
 * Requires at least: 6.5
 * Requires PHP: 8.1
 */

declare(strict_types=1);

namespace BrandDad\DirectoryExperience;

if (!defined('ABSPATH')) {
    exit;
}

const VERSION = '0.68.16';
const HOME_SHORTCODE = 'branddad_directory_home';
const ENABLE_OPTION = 'branddad_directory_redesign_enabled';
const FORMWISE_SALES_SHORTCODE = 'branddad_formwise_sales';
const FORMWISE_STUDIO_SHORTCODE = 'branddad_formwise_studio';
const FORMWISE_SALES_URL = 'https://ai.branddad.social/toolsets/32733848-06ea-47ad-bff9-4a95b9a0e3c1';
const FORMWISE_STUDIO_URL = 'https://builder.formwise.ai/tools/571f6f9c-7f7a-4b44-9e32-5d5b2fe11c6e';
const FORMWISE_LEAD_URL = 'https://builder.formwise.ai/tools/3e5b5b14-9847-4243-a4ff-3ecd0ce8ecd9';
const FORMWISE_LISTING_STUDIO_URL = 'https://builder.formwise.ai/tools/4ada4e24-ac55-4a56-be18-113107cc8741';

require_once __DIR__ . '/includes/ticketing.php';

add_action('wp_enqueue_scripts', __NAMESPACE__ . '\register_assets');
add_action('wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_global_directory_assistant_assets', 90);
add_action('wp_enqueue_scripts', __NAMESPACE__ . '\remove_unused_elementor_frontend', 999);
add_action('wp_footer', __NAMESPACE__ . '\render_global_directory_assistant', 5);
add_action('wp_body_open', __NAMESPACE__ . '\render_legacy_directory_header', 20);
add_action('wp_footer', __NAMESPACE__ . '\render_legacy_directory_footer', 4);
add_action('wp_head', __NAMESPACE__ . '\render_directory_structured_data', 30);
add_action('template_redirect', __NAMESPACE__ . '\prevent_legacy_specialized_section_buffer', -1);
add_action('template_redirect', __NAMESPACE__ . '\retire_legacy_translation_route', -999);
add_action('template_redirect', __NAMESPACE__ . '\start_legacy_translation_markup_filter', -998);
add_action('wp', __NAMESPACE__ . '\reconcile_specialized_section_seo', 100);
add_action('wp_head', __NAMESPACE__ . '\render_specialized_section_meta', 29);
add_action('rest_api_init', __NAMESPACE__ . '\register_finder_route');
add_action('rest_api_init', __NAMESPACE__ . '\register_geo_route');
add_action('admin_menu', __NAMESPACE__ . '\register_admin_preview');
add_action('admin_post_branddad_directory_toggle', __NAMESPACE__ . '\handle_directory_toggle');
add_action('set_object_terms', __NAMESPACE__ . '\invalidate_directory_locations_for_terms', 10, 4);
add_action('save_post_at_biz_dir', __NAMESPACE__ . '\invalidate_directory_locations_for_listing', 10, 3);
add_action('created_term', __NAMESPACE__ . '\invalidate_directory_locations_for_term', 10, 3);
add_action('edited_term', __NAMESPACE__ . '\invalidate_directory_locations_for_term', 10, 3);
add_action('delete_term', __NAMESPACE__ . '\invalidate_directory_locations_for_term', 10, 3);
add_shortcode(HOME_SHORTCODE, __NAMESPACE__ . '\render_home');
add_shortcode(FORMWISE_SALES_SHORTCODE, __NAMESPACE__ . '\render_formwise_sales');
add_shortcode(FORMWISE_STUDIO_SHORTCODE, __NAMESPACE__ . '\render_formwise_studio');
add_filter('template_include', __NAMESPACE__ . '\maybe_use_home_template', 99);
add_filter('template_include', __NAMESPACE__ . '\maybe_use_section_template', 100);
add_filter('template_include', __NAMESPACE__ . '\maybe_use_owner_template', 101);
add_filter('template_include', __NAMESPACE__ . '\maybe_use_locations_template', 102);
add_filter('template_include', __NAMESPACE__ . '\maybe_use_category_template', 103);
add_filter('template_include', __NAMESPACE__ . '\maybe_use_categories_template', 104);
add_filter('body_class', __NAMESPACE__ . '\add_legacy_directory_chrome_class');

function retire_legacy_translation_route(): void
{
    if (!is_directory_host() || is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }

    $request_path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    if (!preg_match('#^/es(?:/|$)#i', $request_path)) {
        return;
    }

    $suffix = trim((string) preg_replace('#^/es(?:/|$)#i', '', $request_path), '/');
    $segments = $suffix === '' ? [] : array_values(array_filter(array_map('sanitize_title', explode('/', $suffix))));
    $target = home_url('/' . ($segments === [] ? '' : implode('/', $segments) . '/'));
    wp_safe_redirect($target, 302, 'BrandDad Directory');
    exit;
}

function start_legacy_translation_markup_filter(): void
{
    if (!is_directory_host() || is_admin() || wp_doing_ajax() || wp_doing_cron() || is_feed() || is_robots() || is_trackback()) {
        return;
    }
    ob_start(__NAMESPACE__ . '\filter_legacy_translation_markup');
}

function filter_legacy_translation_markup(string $html): string
{
    if ($html === '' || stripos($html, '<html') === false) {
        return $html;
    }

    $patterns = [
        '#\s*<!--\s*bdg-hreflang[^>]*-->\s*#i',
        '#\s*<link\b[^>]*\bhreflang=(?:["\'])(?:en|es|x-default)["\'][^>]*href=(?:["\'])https?://directory\.branddad\.social(?:/es)?/?["\'][^>]*/?>\s*#i',
        '#\s*<script\b[^>]*src=(?:["\'])https://translate\.google\.com/translate_a/element\.js[^"\']*["\'][^>]*>\s*</script>\s*#i',
        '#\s*<script>\s*window\.bdLcGoogleTranslateInit=.*?</script>\s*#is',
        '#\s*<div\s+id=(?:["\'])google_translate_element["\'][^>]*>\s*</div>\s*#i',
    ];

    $filtered = preg_replace($patterns, "\n", $html);
    return is_string($filtered) ? $filtered : $html;
}

function render_directory_structured_data(): void
{
    if (!is_directory_host() || !is_public_redesign_enabled() || is_admin() || is_front_page()) {
        return;
    }

    $name = '';
    $type = 'CollectionPage';
    if (is_page('all-categories')) {
        $name = 'Browse BrandDad Directory Categories by Location';
    } elseif (is_page('all-locations')) {
        $name = 'Explore BrandDad Directory Locations';
    } elseif (is_page('all-listings')) {
        $section_type = current_section_type();
        $name = (string) section_definitions()[$section_type]['title'];
    } elseif (is_page('select-your-plan')) {
        $name = 'BrandDad Directory for Business Owners';
        $type = 'WebPage';
    } elseif (requested_category_term() instanceof \WP_Term) {
        return; // The active SEO stack already emits category schema.
    } else {
        return;
    }

    $schema_url = (string) get_permalink();
    if (is_page('all-listings') && current_section_type() !== '') {
        $schema_url = add_query_arg('directory_type', current_section_type(), home_url('/all-listings/'));
    }
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => $type,
        'name' => $name,
        'url' => $schema_url,
        'isPartOf' => [
            '@type' => 'WebSite',
            'name' => 'BrandDad Directory',
            'url' => home_url('/'),
        ],
    ];
    echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

function reconcile_specialized_section_seo(): void
{
    if (!is_directory_host() || !is_public_redesign_enabled() || !is_page('all-listings') || current_section_type() === '') {
        return;
    }

    if (function_exists('bds_lseo_wp_head')) {
        remove_action('wp_head', 'bds_lseo_wp_head', 2);
    }
    add_filter('get_canonical_url', __NAMESPACE__ . '\specialized_section_canonical', 999);
    add_filter('wpseo_canonical', __NAMESPACE__ . '\specialized_section_canonical', 999);
    add_filter('rank_math/frontend/canonical', __NAMESPACE__ . '\specialized_section_canonical', 999);
    add_filter('wp_robots', __NAMESPACE__ . '\specialized_section_robots', 999);
    add_filter('document_title_parts', __NAMESPACE__ . '\specialized_section_title_parts', 999);
    add_filter('wpseo_title', __NAMESPACE__ . '\specialized_section_title', 999);
    add_filter('rank_math/frontend/title', __NAMESPACE__ . '\specialized_section_title', 999);
    add_filter('wpseo_metadesc', __NAMESPACE__ . '\specialized_section_description', 999);
    add_filter('rank_math/frontend/description', __NAMESPACE__ . '\specialized_section_description', 999);
}

function prevent_legacy_specialized_section_buffer(): void
{
    if (!is_directory_host() || !is_public_redesign_enabled() || !is_page('all-listings') || current_section_type() === '') {
        return;
    }
    if (function_exists('bds_lseo_buffer_start')) {
        remove_action('template_redirect', 'bds_lseo_buffer_start', 0);
    }

    // Remain the outermost buffer so any later legacy head filters run first.
    // The final pass below then consolidates only the conflicting specialized
    // section metadata without altering the rendered body or listing data.
    ob_start(__NAMESPACE__ . '\\filter_specialized_section_document');
}

function filter_specialized_section_document(string $html): string
{
    $type = current_section_type();
    if ($type === '' || stripos($html, '<head') === false) {
        return $html;
    }

    $section = section_definitions()[$type];
    $canonical = add_query_arg('directory_type', $type, home_url('/all-listings/'));
    $robots = specialized_section_robots([]);
    $robots_content = isset($robots['noindex']) ? 'noindex,follow' : 'index,follow';

    $patterns = [
        '#\s*<title\b[^>]*>.*?</title>\s*#is',
        '#\s*<link\b(?=[^>]*\brel=(?:["\'])canonical(?:["\']))[^>]*>\s*#i',
        '#\s*<link\b(?=[^>]*\brel=(?:["\'])alternate(?:["\']))(?=[^>]*\bhreflang=(?:["\'])(?:en|es|x-default)(?:["\']))[^>]*>\s*#i',
        '#\s*<meta\b(?=[^>]*\bname=(?:["\'])robots(?:["\']))[^>]*>\s*#i',
        '#\s*<meta\b(?=[^>]*\bname=(?:["\'])description(?:["\']))[^>]*>\s*#i',
    ];
    $filtered = preg_replace($patterns, "\n", $html);
    if (!is_string($filtered)) {
        return $html;
    }

    $head = sprintf(
        "\n<title>%s</title>\n<link rel=\"canonical\" href=\"%s\" />\n<meta name=\"robots\" content=\"%s\" />\n<meta name=\"description\" content=\"%s\" />\n",
        esc_html((string) $section['title'] . ' | BrandDad Directory'),
        esc_url($canonical),
        esc_attr($robots_content),
        esc_attr((string) $section['description'])
    );

    $consolidated = preg_replace('#(<head\b[^>]*>)#i', '$1' . $head, $filtered, 1);
    return is_string($consolidated) ? $consolidated : $html;
}

function specialized_section_canonical(string $url): string
{
    $type = current_section_type();
    return $type === '' ? $url : add_query_arg('directory_type', $type, home_url('/all-listings/'));
}

/** @param array<string, string> $parts
 *  @return array<string, string>
 */
function specialized_section_title_parts(array $parts): array
{
    $parts['title'] = specialized_section_title((string) ($parts['title'] ?? ''));
    return $parts;
}

function specialized_section_title(string $title): string
{
    $type = current_section_type();
    return $type === '' ? $title : (string) section_definitions()[$type]['title'] . ' | BrandDad Directory';
}

function specialized_section_description(string $description): string
{
    $type = current_section_type();
    return $type === '' ? $description : (string) section_definitions()[$type]['description'];
}

/** @param array<string, bool> $robots
 *  @return array<string, bool>
 */
function specialized_section_robots(array $robots): array
{
    $type = current_section_type();
    $empty_types = function_exists('bds_city_search_empty_directory_slugs')
        ? (array) bds_city_search_empty_directory_slugs()
        : [];
    $has_filter = isset($_GET['q']) || isset($_GET['in_loc']) || isset($_GET['in_cat']) || isset($_GET['scope']);
    $is_empty = $type !== '' && in_array($type, array_map('sanitize_key', $empty_types), true);
    if ($is_empty || $has_filter) {
        $robots['noindex'] = true;
        $robots['follow'] = true;
        unset($robots['index'], $robots['nofollow']);
        return $robots;
    }
    $robots['index'] = true;
    $robots['follow'] = true;
    unset($robots['noindex'], $robots['nofollow']);
    return $robots;
}

function render_specialized_section_meta(): void
{
    if (!is_directory_host() || !is_public_redesign_enabled() || !is_page('all-listings')) {
        return;
    }
    $type = current_section_type();
    if ($type === '') {
        return;
    }
    if (defined('RANK_MATH_VERSION') || defined('WPSEO_VERSION')) {
        return;
    }
    $section = section_definitions()[$type];
    echo '<meta name="description" content="' . esc_attr((string) $section['description']) . '" data-bdd-section-seo="1" />' . "\n";
}

function should_render_legacy_directory_chrome(): bool
{
    if (!is_directory_host() || !is_public_redesign_enabled() || is_admin()) {
        return false;
    }

    if (is_front_page() || is_page(['all-listings', 'all-locations', 'all-categories', 'select-your-plan'])) {
        return false;
    }

    if (requested_category_term() !== null) {
        return false;
    }

    return is_singular('at_biz_dir') || is_page([
        'dashboard',
        'search-result',
        'add-listing',
        'sign-in',
        'registration',
        'claim-your-business-listing-branddad-directory',
    ]);
}

/** @param array<int, string> $classes
 *  @return array<int, string>
 */
function add_legacy_directory_chrome_class(array $classes): array
{
    if (should_render_legacy_directory_chrome()) {
        $classes[] = 'bdd-legacy-chrome-on';
    }

    return $classes;
}

function render_legacy_directory_header(): void
{
    if (!should_render_legacy_directory_chrome()) {
        return;
    }

    wp_enqueue_style('branddad-directory-experience');
    $businesses = home_url('/all-listings/');
    $events = add_query_arg('directory_type', 'events', $businesses);
    $jobs = add_query_arg('directory_type', 'jobs-careers', $businesses);
    $classifieds = add_query_arg('directory_type', 'classifieds', $businesses);
    $account = is_user_logged_in() ? home_url('/dashboard/') : home_url('/sign-in/');
    ?>
    <div class="bdd bdd-legacy-header-wrap">
        <a class="bdd-skip" href="#main-content"><?php esc_html_e('Skip to content', 'branddad-directory'); ?></a>
        <header class="bdd-header" aria-label="BrandDad Directory">
            <div class="bdd-shell bdd-header__inner">
                <a class="bdd-brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="BrandDad Directory home"><span class="bdd-brand__mark" aria-hidden="true">BD</span><span class="bdd-brand__name">BrandDad <strong>Directory</strong></span></a>
                <nav class="bdd-nav" aria-label="Primary navigation"><a href="<?php echo esc_url($businesses); ?>">Businesses</a><a href="<?php echo esc_url($events); ?>">Events</a><a href="<?php echo esc_url($jobs); ?>">Jobs</a><a href="<?php echo esc_url($classifieds); ?>">Classifieds</a><a href="<?php echo esc_url(home_url('/select-your-plan/')); ?>">For Businesses</a></nav>
                <div class="bdd-header__actions"><a class="bdd-icon-link" href="<?php echo esc_url(home_url('/#bdd-search')); ?>" aria-label="Search">⌕</a><a class="bdd-icon-link" href="<?php echo esc_url($account); ?>" aria-label="Account">○</a><details class="bdd-add-menu"><summary class="bdd-button bdd-button--small">Add Listing</summary><nav aria-label="Add listing options"><a href="<?php echo esc_url(home_url('/add-listing/')); ?>">Add a Business</a><a href="<?php echo esc_url(add_query_arg('directory_type', 'events', home_url('/add-listing/'))); ?>">Post an Event</a><a href="<?php echo esc_url(add_query_arg('directory_type', 'jobs-careers', home_url('/add-listing/'))); ?>">Post a Job</a><a href="<?php echo esc_url(add_query_arg('directory_type', 'classifieds', home_url('/add-listing/'))); ?>">Post a Classified</a></nav></details><details class="bdd-mobile-menu"><summary aria-label="Open navigation">☰</summary><nav aria-label="Mobile navigation"><a href="<?php echo esc_url($businesses); ?>">Businesses</a><a href="<?php echo esc_url($events); ?>">Events</a><a href="<?php echo esc_url($jobs); ?>">Jobs</a><a href="<?php echo esc_url($classifieds); ?>">Classifieds</a><a href="<?php echo esc_url(home_url('/all-categories/')); ?>">Categories</a><a href="<?php echo esc_url(home_url('/all-locations/')); ?>">Locations</a><a href="<?php echo esc_url(home_url('/select-your-plan/')); ?>">For Businesses</a><a href="<?php echo esc_url($account); ?>">Account</a></nav></details></div>
            </div>
        </header>
    </div>
    <?php
}

function render_legacy_directory_footer(): void
{
    if (!should_render_legacy_directory_chrome()) {
        return;
    }

    $businesses = home_url('/all-listings/');
    ?>
    <div class="bdd bdd-legacy-footer-wrap"><footer class="bdd-footer" aria-label="BrandDad Directory footer"><div class="bdd-shell bdd-footer__grid"><div><strong>BrandDad Directory</strong><p>Discover useful businesses and opportunities—locally and worldwide.</p></div><nav aria-label="Explore the directory"><strong>Explore</strong><a href="<?php echo esc_url($businesses); ?>">Businesses</a><a href="<?php echo esc_url(add_query_arg('directory_type', 'events', $businesses)); ?>">Events</a><a href="<?php echo esc_url(add_query_arg('directory_type', 'jobs-careers', $businesses)); ?>">Jobs</a><a href="<?php echo esc_url(add_query_arg('directory_type', 'classifieds', $businesses)); ?>">Classifieds</a><a href="<?php echo esc_url(home_url('/all-categories/')); ?>">Categories</a><a href="<?php echo esc_url(home_url('/all-locations/')); ?>">Locations</a></nav><nav aria-label="Business owner links"><strong>For Businesses</strong><a href="<?php echo esc_url(home_url('/add-listing/')); ?>">Add Business</a><a href="<?php echo esc_url(home_url('/claim-your-business-listing-branddad-directory/')); ?>">Claim Business</a><a href="<?php echo esc_url(home_url('/select-your-plan/#bdd-current-plans')); ?>">Plans &amp; Features</a><a href="<?php echo esc_url(home_url('/dashboard/')); ?>">Dashboard</a></nav><nav aria-label="Company links"><strong>Company</strong><a href="<?php echo esc_url(home_url('/about-us/')); ?>">About</a><a href="<?php echo esc_url(home_url('/blog/')); ?>">Blog</a><a href="<?php echo esc_url(home_url('/contact-us/')); ?>">Contact</a></nav><nav aria-label="Support and legal links"><strong>Support</strong><a href="<?php echo esc_url(home_url('/contact-us/')); ?>">Help Center</a><a href="<?php echo esc_url(home_url('/privacy-policy-2/')); ?>">Privacy Policy</a><a href="<?php echo esc_url(home_url('/terms-and-conditions/')); ?>">Terms</a><a href="<?php echo esc_url(add_query_arg('subject', 'report-listing', home_url('/contact-us/'))); ?>">Report a Listing</a></nav></div><div class="bdd-shell bdd-footer__bottom"><span>&copy; <?php echo esc_html(wp_date('Y')); ?> BrandDad Directory</span><span>Useful local discovery, without the clutter.</span></div></footer></div>
    <?php
}

function render_directory_footer(): string
{
    $businesses = home_url('/all-listings/');
    $events = add_query_arg('directory_type', 'events', $businesses);
    $jobs = add_query_arg('directory_type', 'jobs-careers', $businesses);
    $classifieds = add_query_arg('directory_type', 'classifieds', $businesses);

    ob_start();
    ?>
    <footer class="bdd-footer" aria-label="BrandDad Directory footer"><div class="bdd-shell bdd-footer__grid"><div><strong>BrandDad Directory</strong><p>Discover useful businesses and opportunities—locally and worldwide.</p></div><nav aria-label="Explore the directory"><strong>Explore</strong><a href="<?php echo esc_url($businesses); ?>">Businesses</a><a href="<?php echo esc_url($events); ?>">Events</a><a href="<?php echo esc_url($jobs); ?>">Jobs</a><a href="<?php echo esc_url($classifieds); ?>">Classifieds</a><a href="<?php echo esc_url(home_url('/all-categories/')); ?>">Categories</a><a href="<?php echo esc_url(home_url('/all-locations/')); ?>">Locations</a></nav><nav aria-label="Business owner links"><strong>For Businesses</strong><a href="<?php echo esc_url(home_url('/add-listing/')); ?>">Add Business</a><a href="<?php echo esc_url(home_url('/claim-your-business-listing-branddad-directory/')); ?>">Claim Business</a><a href="<?php echo esc_url(home_url('/select-your-plan/#bdd-current-plans')); ?>">Plans &amp; Features</a><a href="<?php echo esc_url(home_url('/dashboard/')); ?>">Dashboard</a></nav><nav aria-label="Company links"><strong>Company</strong><a href="<?php echo esc_url(home_url('/about-us/')); ?>">About</a><a href="<?php echo esc_url(home_url('/blog/')); ?>">Blog</a><a href="<?php echo esc_url(home_url('/contact-us/')); ?>">Contact</a></nav><nav aria-label="Support and legal links"><strong>Support</strong><a href="<?php echo esc_url(home_url('/contact-us/')); ?>">Help Center</a><a href="<?php echo esc_url(home_url('/privacy-policy-2/')); ?>">Privacy Policy</a><a href="<?php echo esc_url(home_url('/terms-and-conditions/')); ?>">Terms</a><a href="<?php echo esc_url(add_query_arg('subject', 'report-listing', home_url('/contact-us/'))); ?>">Report a Listing</a></nav></div><div class="bdd-shell bdd-footer__bottom"><span>&copy; <?php echo esc_html(wp_date('Y')); ?> BrandDad Directory</span><span>Useful local discovery, without the clutter.</span></div></footer>
    <?php

    return (string) ob_get_clean();
}

function render_directory_header(string $current_type = '', bool $business_owner = false): string
{
    $businesses = home_url('/all-listings/');
    $categories = home_url('/all-categories/');
    $locations = home_url('/all-locations/');
    $events = add_query_arg('directory_type', 'events', $businesses);
    $jobs = add_query_arg('directory_type', 'jobs-careers', $businesses);
    $classifieds = add_query_arg('directory_type', 'classifieds', $businesses);
    $add = home_url('/add-listing/');
    $claim = home_url('/claim-your-business-listing-branddad-directory/');
    $plans = home_url('/select-your-plan/#bdd-current-plans');
    $dashboard = home_url('/dashboard/');
    $account = is_user_logged_in() ? $dashboard : home_url('/sign-in/');
    $help = home_url('/contact-us/');

    ob_start();
    ?>
    <header class="bdd-header" aria-label="BrandDad Directory"><div class="bdd-shell bdd-header__inner"><a class="bdd-brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="BrandDad Directory home"><span class="bdd-brand__mark" aria-hidden="true">BD</span><span class="bdd-brand__name">BrandDad <strong>Directory</strong></span></a><nav class="bdd-nav" aria-label="Primary navigation"><details class="bdd-nav-menu"><summary<?php echo $current_type === '' && !$business_owner ? ' aria-current="page"' : ''; ?>>Businesses</summary><div class="bdd-nav-menu__panel"><a href="<?php echo esc_url($businesses); ?>">Find a Business</a><a href="<?php echo esc_url($categories); ?>">Browse Categories</a><a href="<?php echo esc_url($locations); ?>">Explore Locations</a><span class="bdd-nav-menu__disabled" aria-disabled="true">Online &amp; Worldwide — verification pending</span><span class="bdd-nav-menu__disabled" aria-disabled="true">Featured Businesses — verification pending</span></div></details><a<?php echo $current_type === 'events' ? ' aria-current="page"' : ''; ?> href="<?php echo esc_url($events); ?>">Events</a><a<?php echo $current_type === 'jobs-careers' ? ' aria-current="page"' : ''; ?> href="<?php echo esc_url($jobs); ?>">Jobs</a><a<?php echo $current_type === 'classifieds' ? ' aria-current="page"' : ''; ?> href="<?php echo esc_url($classifieds); ?>">Classifieds</a><details class="bdd-nav-menu"><summary<?php echo $business_owner ? ' aria-current="page"' : ''; ?>>For Businesses</summary><div class="bdd-nav-menu__panel bdd-nav-menu__panel--right"><a href="<?php echo esc_url($add); ?>">Add Your Business</a><a href="<?php echo esc_url($claim); ?>">Claim Your Business</a><a href="<?php echo esc_url(home_url('/#bdd-how-title')); ?>">How It Works</a><a href="<?php echo esc_url($plans); ?>">Plans &amp; Features</a><a href="<?php echo esc_url($dashboard); ?>">Business Dashboard</a><a href="<?php echo esc_url($help); ?>">Help Center</a></div></details></nav><div class="bdd-header__actions"><a class="bdd-icon-link" href="<?php echo esc_url(home_url('/#bdd-search')); ?>" aria-label="Search">⌕</a><a class="bdd-icon-link" href="<?php echo esc_url($account); ?>" aria-label="Account">○</a><details class="bdd-add-menu"><summary class="bdd-button bdd-button--small">Add Listing</summary><nav aria-label="Add listing options"><a href="<?php echo esc_url($add); ?>">Add a Business</a><a href="<?php echo esc_url(add_query_arg('directory_type', 'events', $add)); ?>">Post an Event</a><a href="<?php echo esc_url(add_query_arg('directory_type', 'jobs-careers', $add)); ?>">Post a Job</a><a href="<?php echo esc_url(add_query_arg('directory_type', 'classifieds', $add)); ?>">Post a Classified</a></nav></details><details class="bdd-mobile-menu"><summary aria-label="Open navigation">☰</summary><nav aria-label="Mobile navigation"><details class="bdd-mobile-menu__group"><summary>Businesses</summary><div><a href="<?php echo esc_url($businesses); ?>">Find a Business</a><a href="<?php echo esc_url($categories); ?>">Browse Categories</a><a href="<?php echo esc_url($locations); ?>">Explore Locations</a></div></details><a href="<?php echo esc_url($events); ?>">Events</a><a href="<?php echo esc_url($jobs); ?>">Jobs</a><a href="<?php echo esc_url($classifieds); ?>">Classifieds</a><details class="bdd-mobile-menu__group"><summary>For Businesses</summary><div><a href="<?php echo esc_url($add); ?>">Add Your Business</a><a href="<?php echo esc_url($claim); ?>">Claim Your Business</a><a href="<?php echo esc_url($plans); ?>">Plans &amp; Features</a><a href="<?php echo esc_url($dashboard); ?>">Business Dashboard</a><a href="<?php echo esc_url($help); ?>">Help Center</a></div></details><a href="<?php echo esc_url($account); ?>">Account</a><strong class="bdd-mobile-menu__label">Add a listing</strong><a href="<?php echo esc_url($add); ?>">Add a Business</a><a href="<?php echo esc_url(add_query_arg('directory_type', 'events', $add)); ?>">Post an Event</a><a href="<?php echo esc_url(add_query_arg('directory_type', 'jobs-careers', $add)); ?>">Post a Job</a><a href="<?php echo esc_url(add_query_arg('directory_type', 'classifieds', $add)); ?>">Post a Classified</a></nav></details></div></div></header>
    <?php

    return (string) ob_get_clean();
}

function register_assets(): void
{
    $base_url = plugin_dir_url(__FILE__);

    wp_register_style(
        'branddad-directory-experience',
        $base_url . 'assets/directory.css',
        [],
        VERSION
    );

    wp_register_script(
        'branddad-directory-finder',
        $base_url . 'assets/finder.js',
        [],
        VERSION,
        true
    );

    wp_register_script(
        'branddad-directory-assistant-dialog',
        $base_url . 'assets/assistant-dialog.js',
        [],
        VERSION,
        true
    );

    wp_register_script(
        'branddad-category-results',
        $base_url . 'assets/category-results.js',
        [],
        VERSION,
        true
    );

    wp_register_script(
        'branddad-location-first-categories',
        $base_url . 'assets/location-first-categories.js',
        [],
        VERSION,
        true
    );

    wp_register_script(
        'branddad-results-context',
        $base_url . 'assets/results-context.js',
        [],
        VERSION,
        true
    );

    wp_register_script(
        'branddad-listing-studio',
        $base_url . 'assets/listing-studio.js',
        [],
        VERSION,
        true
    );

    wp_register_script(
        'branddad-owner-dashboard',
        $base_url . 'assets/owner-dashboard.js',
        [],
        VERSION,
        true
    );

    wp_register_script(
        'branddad-listing-profile',
        $base_url . 'assets/listing-profile.js',
        [],
        VERSION,
        true
    );

    wp_register_script(
        'branddad-visibility-toolkit',
        $base_url . 'assets/visibility-toolkit.js',
        [],
        VERSION,
        true
    );

    wp_register_script(
        'branddad-offering-studio',
        $base_url . 'assets/offering-studio.js',
        [],
        VERSION,
        true
    );

    wp_register_script(
        'branddad-creator-profile-studio',
        $base_url . 'assets/creator-profile-studio.js',
        [],
        VERSION,
        true
    );

    if (is_page('dashboard')) {
        wp_enqueue_style('branddad-directory-experience');
        wp_enqueue_script('branddad-owner-dashboard');
    }

    if (is_page('search-result')) {
        wp_enqueue_style('branddad-directory-experience');
        wp_enqueue_script('branddad-results-context');
        wp_localize_script('branddad-results-context', 'BrandDadResultsContext', [
            'categoriesUrl' => esc_url_raw(home_url('/all-categories/')),
            'locationsUrl' => esc_url_raw(home_url('/all-locations/')),
        ]);
    }

    if (is_singular('at_biz_dir')) {
        wp_enqueue_style('branddad-directory-experience');
        wp_enqueue_script('branddad-listing-profile');
    }
}

/**
 * The replacement templates do not render Elementor widgets. Loading its
 * frontend bundle here adds weight and currently throws because its page
 * configuration is not printed by these custom templates.
 */
function remove_unused_elementor_frontend(): void
{
    if (!is_directory_host() || !is_public_redesign_enabled()) {
        return;
    }

    if (!is_front_page() && !is_page(['all-listings', 'all-locations', 'all-categories', 'select-your-plan']) && requested_category_term() === null) {
        return;
    }

    wp_dequeue_script('elementor-frontend');
    wp_dequeue_script('jquery-masonry');
    wp_dequeue_script('masonry');
    wp_dequeue_script('imagesloaded');
    wp_dequeue_script('woocommerce-analytics-client');

    // These legacy bundles style or power modules that replacement templates
    // intentionally do not render. Keep them on Directorist forms and profiles.
    foreach (['bqucss-used-css-inline', 'bds-dpo', 'bds-ai-finder', 'bds-gift-card-faces', 'bds-dir-front-compose', 'bds-bv-platform'] as $handle) {
        wp_dequeue_style($handle);
    }
    foreach (['bds-ai-finder', 'bds-dpo', 'bds-tp', 'bds-gbp-card', 'bds-dir-front-compose', 'bds-home-browse', 'bds-gift-slider'] as $handle) {
        wp_dequeue_script($handle);
    }
}

function register_finder_route(): void
{
    register_rest_route('branddad-directory/v1', '/find', [
        // FormWise uses JSON POST so multi-word and non-ASCII search values do
        // not depend on a third party's query-string encoding. This remains a
        // read-only search operation; GET is retained for normal Directory use.
        'methods' => ['GET', 'POST'],
        'callback' => __NAMESPACE__ . '\find_published_listings',
        'permission_callback' => '__return_true',
        'args' => [
            'q' => [
                'type' => 'string',
                'required' => false,
                'maxLength' => 80,
                'sanitize_callback' => 'sanitize_text_field',
            ],
            'location' => [
                'type' => 'string',
                'required' => false,
                'maxLength' => 80,
                'sanitize_callback' => 'sanitize_text_field',
            ],
            'type' => [
                'type' => 'string',
                'required' => false,
                'enum' => ['', 'business', 'businesses', 'events', 'jobs-careers', 'classifieds'],
                'sanitize_callback' => 'sanitize_key',
            ],
            'location_id' => [
                'type' => 'integer',
                'required' => false,
                'minimum' => 1,
                'sanitize_callback' => 'absint',
            ],
            'category_id' => [
                'type' => 'integer',
                'required' => false,
                'minimum' => 1,
                'sanitize_callback' => 'absint',
            ],
            'scope' => [
                'type' => 'string',
                'required' => false,
                'enum' => ['', 'physical', 'service-area', 'online', 'worldwide'],
                'sanitize_callback' => 'sanitize_key',
            ],
        ],
    ]);
}

/**
 * Resolve an approximate visitor location without exposing the visitor's IP to
 * browser JavaScript. The upstream URL is fixed, responses are minimized, and
 * both per-visitor caching and a global hourly budget protect the free service.
 */
function register_geo_route(): void
{
    register_rest_route('branddad-directory/v1', '/geo', [
        'methods' => 'GET',
        'callback' => __NAMESPACE__ . '\detect_request_location',
        'permission_callback' => '__return_true',
    ]);
}

function detect_request_location()
{
	$valid_ip = request_public_ip();
	if ($valid_ip === '') {
        return new \WP_Error('location_unavailable', 'Approximate location is unavailable.', ['status' => 503]);
    }

    $cache_key = 'bdd_geo_' . hash_hmac('sha256', $valid_ip, wp_salt('auth'));
    $cached = get_transient($cache_key);
    if (is_array($cached)) {
        if (!empty($cached['unavailable'])) {
            return new \WP_Error('location_unavailable', 'Approximate location is unavailable.', ['status' => 503]);
        }
        return rest_ensure_response($cached);
    }

    $budget_key = 'bdd_geo_budget_' . gmdate('YmdH');
    $budget_used = max(0, (int) get_transient($budget_key));
    if ($budget_used >= 120) {
        return new \WP_Error('location_budget_reached', 'Approximate location is temporarily unavailable.', ['status' => 503]);
    }
    set_transient($budget_key, $budget_used + 1, HOUR_IN_SECONDS + 60);

    $response = wp_safe_remote_get(
        'https://ipapi.co/' . rawurlencode($valid_ip) . '/json/',
        [
            'timeout' => 4,
            'redirection' => 0,
            'headers' => ['Accept' => 'application/json'],
            'limit_response_size' => 16384,
        ]
    );
    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
        set_transient($cache_key, ['unavailable' => true], 15 * MINUTE_IN_SECONDS);
        return new \WP_Error('location_unavailable', 'Approximate location is unavailable.', ['status' => 503]);
    }

    $payload = json_decode((string) wp_remote_retrieve_body($response), true);
    $city = sanitize_text_field((string) ($payload['city'] ?? ''));
    $region = sanitize_text_field((string) ($payload['region'] ?? ''));
    $country = sanitize_text_field((string) ($payload['country_name'] ?? ''));
    $city = function_exists('mb_substr') ? mb_substr($city, 0, 80) : substr($city, 0, 80);
    $region = function_exists('mb_substr') ? mb_substr($region, 0, 80) : substr($region, 0, 80);
    $country = function_exists('mb_substr') ? mb_substr($country, 0, 80) : substr($country, 0, 80);
    if ($city === '') {
        set_transient($cache_key, ['unavailable' => true], 15 * MINUTE_IN_SECONDS);
        return new \WP_Error('location_unavailable', 'Approximate location is unavailable.', ['status' => 503]);
    }

    $location = [
        'city' => $city,
        'region' => $region,
        'country' => $country,
    ];
    set_transient($cache_key, $location, 12 * HOUR_IN_SECONDS);
    return rest_ensure_response($location);
}

/**
 * Return a public client IP for approximate-location display only. Proxy
 * headers are intentionally never used for authentication, authorization, or
 * billing. Every candidate must parse as a public IP before it can reach the
 * fixed ipapi.co endpoint.
 */
function request_public_ip(): string
{
	$candidates = [];
	foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP'] as $key) {
		if (!empty($_SERVER[$key])) {
			$candidates[] = (string) $_SERVER[$key];
		}
	}
	if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
		$candidates = array_merge($candidates, explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']));
	}
	$candidates[] = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

	foreach (array_slice($candidates, 0, 8) as $candidate) {
		$valid_ip = filter_var(
			trim((string) $candidate),
			FILTER_VALIDATE_IP,
			FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
		);
		if (is_string($valid_ip) && $valid_ip !== '') {
			return $valid_ip;
		}
	}

	return '';
}

function finder_rate_limit_key(): string
{
    $principal = is_user_logged_in()
        ? 'user:' . (string) get_current_user_id()
        : 'ip:' . sanitize_text_field((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    return 'bdd_find_rate_' . hash('sha256', wp_salt('nonce') . '|' . $principal);
}

function finder_rate_limit_allows_request(): bool
{
    $key = finder_rate_limit_key();
    $count = (int) get_transient($key);
    if ($count >= 60) {
        return false;
    }
    set_transient($key, $count + 1, MINUTE_IN_SECONDS);
    return true;
}

function verified_service_scope(int $listing_id): string
{
    $scope = sanitize_key((string) get_post_meta($listing_id, '_bdd_service_scope', true));
    return in_array($scope, ['physical', 'service-area', 'online', 'worldwide'], true) ? $scope : 'physical';
}

function has_verified_online_listings(): bool
{
    $cached = get_transient('bdd_has_online_scope');
    if ($cached === '1' || $cached === '0') {
        return $cached === '1';
    }
    $matches = get_posts([
        'post_type' => 'at_biz_dir',
        'post_status' => 'publish',
        'posts_per_page' => 1,
        'fields' => 'ids',
        'no_found_rows' => true,
        'meta_query' => [[
            'key' => '_bdd_service_scope',
            'value' => ['online', 'worldwide'],
            'compare' => 'IN',
        ]],
    ]);
    $available = $matches !== [];
    set_transient('bdd_has_online_scope', $available ? '1' : '0', 10 * MINUTE_IN_SECONDS);
    return $available;
}

function find_published_listings(\WP_REST_Request $request): \WP_REST_Response
{
    if (!finder_rate_limit_allows_request()) {
        return new \WP_REST_Response(['results' => [], 'message' => 'Too many searches. Please wait a minute and try again.'], 429);
    }
    $query = sanitize_text_field((string) $request->get_param('q'));
    $location = sanitize_text_field((string) $request->get_param('location'));
    $requested_type = sanitize_key((string) $request->get_param('type'));
    $location_id = absint($request->get_param('location_id'));
    $category_id = absint($request->get_param('category_id'));
    $scope = sanitize_key((string) $request->get_param('scope'));
    $query = function_exists('mb_substr') ? mb_substr($query, 0, 80) : substr($query, 0, 80);
    $location = function_exists('mb_substr') ? mb_substr($location, 0, 80) : substr($location, 0, 80);

    $allowed_types = [
        '' => '',
        'business' => 'businesses',
        'businesses' => 'businesses',
        'events' => 'events',
        'jobs-careers' => 'jobs-careers',
        'classifieds' => 'classifieds',
    ];
    if (!array_key_exists($requested_type, $allowed_types)) {
        return new \WP_REST_Response(['results' => [], 'message' => 'Choose a valid Directory content type.'], 400);
    }
    $type = $allowed_types[$requested_type];

    if ($query === '' && $location === '' && $location_id === 0 && $category_id === 0 && $scope === '') {
        return new \WP_REST_Response(['results' => [], 'message' => 'Enter a service, business, or location.'], 200);
    }

    $cache_key = 'bdd_find_' . md5(strtolower(VERSION . '|' . $query . '|' . $location . '|' . $type . '|' . $location_id . '|' . $category_id . '|' . $scope));
    $cached = get_transient($cache_key);
    if (is_array($cached)) {
        return new \WP_REST_Response($cached, 200);
    }

    $args = [
        'post_type' => 'at_biz_dir',
        'post_status' => 'publish',
        'posts_per_page' => 12,
        'no_found_rows' => true,
        'ignore_sticky_posts' => true,
        's' => $query,
    ];

    $tax_query = [];
    $location_taxonomy = 'at_biz_dir-location';
    if ($location_id > 0 && taxonomy_exists($location_taxonomy)) {
        $location_term = get_term($location_id, $location_taxonomy);
        if (!$location_term instanceof \WP_Term) {
            return new \WP_REST_Response(['results' => [], 'message' => 'Choose a valid Directory location.'], 400);
        }
        $tax_query[] = [
            'taxonomy' => $location_taxonomy,
            'field' => 'term_id',
            'terms' => [$location_id],
            'include_children' => true,
        ];
    } elseif ($location !== '' && taxonomy_exists($location_taxonomy)) {
        $terms = get_terms([
            'taxonomy' => $location_taxonomy,
            'hide_empty' => true,
            'search' => $location,
            'number' => 12,
            'fields' => 'ids',
        ]);
        if (!is_wp_error($terms) && $terms !== []) {
            $tax_query[] = [
                'taxonomy' => $location_taxonomy,
                'field' => 'term_id',
                'terms' => array_map('absint', $terms),
                'include_children' => true,
            ];
        } else {
            return new \WP_REST_Response(['results' => [], 'message' => 'No published listings were found in that location.'], 200);
        }
    }

    $category_taxonomy = 'at_biz_dir-category';
    if ($category_id > 0 && taxonomy_exists($category_taxonomy)) {
        $category_term = get_term($category_id, $category_taxonomy);
        if (!$category_term instanceof \WP_Term) {
            return new \WP_REST_Response(['results' => [], 'message' => 'Choose a valid Directory category.'], 400);
        }
        $tax_query[] = [
            'taxonomy' => $category_taxonomy,
            'field' => 'term_id',
            'terms' => [$category_id],
            'include_children' => true,
        ];
    }

    $type_taxonomy = 'atbdp_listing_types';
    if ($type !== '' && taxonomy_exists($type_taxonomy)) {
        if ($type === 'businesses') {
            $excluded_terms = get_terms([
                'taxonomy' => $type_taxonomy,
                'hide_empty' => false,
                'slug' => ['events', 'jobs-careers', 'classifieds'],
                'fields' => 'ids',
            ]);
            if (!is_wp_error($excluded_terms) && $excluded_terms !== []) {
                $tax_query[] = [
                    'taxonomy' => $type_taxonomy,
                    'field' => 'term_id',
                    'terms' => array_map('absint', $excluded_terms),
                    'operator' => 'NOT IN',
                ];
            }
        } else {
            $type_term = get_term_by('slug', $type, $type_taxonomy);
            if (!$type_term instanceof \WP_Term) {
                return new \WP_REST_Response(['results' => [], 'message' => 'No published records are configured for that content type.'], 200);
            }
            $tax_query[] = [
                'taxonomy' => $type_taxonomy,
                'field' => 'term_id',
                'terms' => [absint($type_term->term_id)],
            ];
        }
    }

    if ($tax_query !== []) {
        $args['tax_query'] = count($tax_query) > 1
            ? array_merge(['relation' => 'AND'], $tax_query)
            : $tax_query;
    }
    if ($scope !== '') {
        $args['meta_query'] = [[
            'key' => '_bdd_service_scope',
            'value' => $scope,
            'compare' => '=',
        ]];
    }

    $listing_query = new \WP_Query($args);
    $ranked_results = [];
    foreach ($listing_query->posts as $post) {
        $locations = taxonomy_exists($location_taxonomy)
            ? wp_get_post_terms((int) $post->ID, $location_taxonomy, ['fields' => 'names'])
            : [];
        $record_types = taxonomy_exists($type_taxonomy)
            ? wp_get_post_terms((int) $post->ID, $type_taxonomy, ['fields' => 'names'])
            : [];
        $categories = taxonomy_exists($category_taxonomy)
            ? wp_get_post_terms((int) $post->ID, $category_taxonomy, ['fields' => 'names'])
            : [];
        $result = [
            'title' => sanitize_text_field(get_the_title($post)),
            'url' => esc_url_raw(get_permalink($post)),
            'excerpt' => wp_trim_words(wp_strip_all_tags(get_the_excerpt($post)), 24, '…'),
            'locations' => is_wp_error($locations) ? [] : array_values(array_map('sanitize_text_field', $locations)),
            'type' => is_wp_error($record_types) || $record_types === [] ? '' : sanitize_text_field((string) $record_types[0]),
            'categories' => is_wp_error($categories) ? [] : array_values(array_map('sanitize_text_field', array_slice($categories, 0, 3))),
            'scope' => verified_service_scope((int) $post->ID),
            'image' => esc_url_raw((string) get_the_post_thumbnail_url($post, 'medium')),
        ];
        $normalized_query = strtolower(trim($query));
        $title_text = strtolower($result['title']);
        $type_text = strtolower($result['type']);
        $category_text = strtolower(implode(' ', $result['categories']));
        $excerpt_text = strtolower($result['excerpt']);
        $relevance = 0;
        if ($normalized_query === '') {
            $relevance = 1;
        } else {
            $relevance += strpos($title_text, $normalized_query) !== false ? 4 : 0;
            $relevance += strpos($category_text, $normalized_query) !== false ? 4 : 0;
            $relevance += strpos($type_text, $normalized_query) !== false ? 2 : 0;
            $relevance += strpos($excerpt_text, $normalized_query) !== false ? 1 : 0;
        }
        $ranked_results[] = ['score' => $relevance, 'record' => $result];
    }

    usort($ranked_results, static fn(array $left, array $right): int => $right['score'] <=> $left['score']);
    $results = array_values(array_map(
        static fn(array $item): array => $item['record'],
        array_filter(
            $ranked_results,
            static fn(array $item): bool => $query === '' || $item['score'] >= 1
        )
    ));

    $payload = [
        'results' => $results,
        'message' => $results === [] ? 'No published listings matched. Try a broader search.' : '',
    ];
    set_transient($cache_key, $payload, MINUTE_IN_SECONDS);

    return new \WP_REST_Response($payload, 200);
}

function maybe_use_home_template(string $template): string
{
    if (!is_front_page() || !is_directory_host() || !is_public_redesign_enabled()) {
        return $template;
    }

    $candidate = plugin_dir_path(__FILE__) . 'templates/front-page.php';

    return is_readable($candidate) ? $candidate : $template;
}

function maybe_use_section_template(string $template): string
{
    if (is_front_page() || !is_page('all-listings') || !is_directory_host() || !is_public_redesign_enabled()) {
        return $template;
    }

    $bypass = isset($_GET['bdd_legacy']) && sanitize_text_field(wp_unslash($_GET['bdd_legacy'])) === '1';
    if ($bypass) {
        return $template;
    }

    $type = isset($_GET['directory_type']) ? sanitize_key(wp_unslash($_GET['directory_type'])) : '';
    if (!array_key_exists($type, section_definitions())) {
        return $template;
    }

    $candidate = plugin_dir_path(__FILE__) . 'templates/directory-section.php';

    return is_readable($candidate) ? $candidate : $template;
}

function maybe_use_owner_template(string $template): string
{
    if (!is_page('select-your-plan') || !is_directory_host() || !is_public_redesign_enabled()) {
        return $template;
    }

    $bypass = isset($_GET['bdd_legacy']) && sanitize_text_field(wp_unslash($_GET['bdd_legacy'])) === '1';
    if ($bypass) {
        return $template;
    }

    $candidate = plugin_dir_path(__FILE__) . 'templates/business-owner.php';

    return is_readable($candidate) ? $candidate : $template;
}

function maybe_use_locations_template(string $template): string
{
    if (!is_page('all-locations') || !is_directory_host() || !is_public_redesign_enabled()) {
        return $template;
    }

    $bypass = isset($_GET['bdd_legacy']) && sanitize_text_field(wp_unslash($_GET['bdd_legacy'])) === '1';
    if ($bypass) {
        return $template;
    }

    $candidate = plugin_dir_path(__FILE__) . 'templates/locations.php';

    return is_readable($candidate) ? $candidate : $template;
}

function maybe_use_category_template(string $template): string
{
    if (requested_category_term() === null || !is_directory_host() || !is_public_redesign_enabled()) {
        return $template;
    }

    $bypass = isset($_GET['bdd_legacy']) && sanitize_text_field(wp_unslash($_GET['bdd_legacy'])) === '1';
    if ($bypass) {
        return $template;
    }

    $candidate = plugin_dir_path(__FILE__) . 'templates/category.php';

    return is_readable($candidate) ? $candidate : $template;
}

function maybe_use_categories_template(string $template): string
{
    if (!is_page('all-categories') || !is_directory_host() || !is_public_redesign_enabled()) {
        return $template;
    }

    $bypass = isset($_GET['bdd_legacy']) && sanitize_text_field(wp_unslash($_GET['bdd_legacy'])) === '1';
    if ($bypass) {
        return $template;
    }

    $candidate = plugin_dir_path(__FILE__) . 'templates/categories.php';

    return is_readable($candidate) ? $candidate : $template;
}

function requested_category_term(): ?\WP_Term
{
    $queried = get_queried_object();
    if ($queried instanceof \WP_Term && $queried->taxonomy === 'at_biz_dir-category') {
        return $queried;
    }

    $request_uri = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '';
    $path = (string) wp_parse_url($request_uri, PHP_URL_PATH);
    if (!preg_match('#^/single-category/([a-z0-9-]{1,120})/?$#', $path, $matches)) {
        return null;
    }

    $term = get_term_by('slug', sanitize_title($matches[1]), 'at_biz_dir-category');

    return $term instanceof \WP_Term ? $term : null;
}

/** @return array<string, array<string, mixed>> */
function section_definitions(): array
{
    return [
        '' => [
            'eyebrow' => 'Businesses',
            'title' => 'Find Businesses That Fit What You Need',
            'description' => 'Search local and online businesses, compare useful details, and connect directly.',
            'query_placeholder' => 'Coffee, accountant, home repair…',
            'browse_label' => 'Browse all businesses',
            'post_label' => 'Add your business',
            'post_type' => '',
            'requirements' => ['Business name', 'Category and services', 'Location or service area', 'Approved contact details'],
            'submission_note' => 'Business listings use the existing Directorist review and claim workflow.',
            'refine_label' => 'Business type',
            'refinements' => ['' => 'Any business type', 'restaurant' => 'Restaurants & food', 'health wellness' => 'Health & wellness', 'home services' => 'Home & local services', 'professional services' => 'Professional services', 'shopping retail' => 'Shopping & retail'],
        ],
        'events' => [
            'eyebrow' => 'Events',
            'title' => 'Discover Events',
            'description' => 'Find concerts, classes, festivals, community gatherings, and experiences near you.',
            'query_placeholder' => 'Workshop, market, live music…',
            'browse_label' => 'Browse all events',
            'post_label' => 'Post an event',
            'post_type' => 'events',
            'requirements' => ['Event title and description', 'Date, time, and expiration', 'Venue or online location', 'Organizer and attendance method', 'Price, capacity, and refund terms when applicable'],
            'submission_note' => 'Use real dates and registration details. Events remain separate from business profiles.',
            'refine_label' => 'Event type',
            'refinements' => ['' => 'Any event type', 'this weekend' => 'This weekend', 'free event' => 'Free events', 'class workshop' => 'Classes & workshops', 'live music' => 'Live music', 'festival community' => 'Festivals & community'],
        ],
        'jobs-careers' => [
            'eyebrow' => 'Jobs & Careers',
            'title' => 'Find Your Next Opportunity',
            'description' => 'Explore published local, remote, and hybrid opportunities without mixing them into business results.',
            'query_placeholder' => 'Role, skill, or company…',
            'browse_label' => 'Browse all jobs',
            'post_label' => 'Post a job',
            'post_type' => 'jobs-careers',
            'requirements' => ['Job title and employer', 'Location and remote status', 'Employment type', 'Application method and closing date'],
            'submission_note' => 'Do not include invented salary or employment terms. Expired roles should be closed promptly.',
            'refine_label' => 'Work arrangement',
            'refinements' => ['' => 'Any work arrangement', 'remote' => 'Remote', 'on-site' => 'On-site', 'hybrid' => 'Hybrid', 'freelance' => 'Freelance', 'part-time' => 'Part-time'],
        ],
        'classifieds' => [
            'eyebrow' => 'Classifieds',
            'title' => 'Buy, Sell & Discover Locally',
            'description' => 'Explore local listings, discover useful items, and connect with sellers.',
            'query_placeholder' => 'Service, item, or offer…',
            'browse_label' => 'Browse all classifieds',
            'post_label' => 'Post a classified',
            'post_type' => 'classifieds',
            'requirements' => ['Clear title and description', 'Category and location', 'Real price and images when applicable', 'Contact method and expiration'],
            'submission_note' => 'Classifieds are moderated advertisements and do not become verified business profiles.',
            'refine_label' => 'Listing type',
            'refinements' => ['' => 'Any listing type', 'for sale' => 'For sale', 'wanted' => 'Wanted', 'service' => 'Services', 'housing' => 'Housing', 'vehicle' => 'Vehicles'],
        ],
    ];
}

function current_section_type(): string
{
    $type = isset($_GET['directory_type']) ? sanitize_key(wp_unslash($_GET['directory_type'])) : '';

    return array_key_exists($type, section_definitions()) ? $type : '';
}

function render_directory_section(): string
{
    wp_enqueue_style('branddad-directory-experience');
    wp_enqueue_script('branddad-directory-finder');
    wp_enqueue_script('branddad-directory-assistant-dialog');
    wp_localize_script('branddad-directory-finder', 'BrandDadFinder', [
        'endpoint' => esc_url_raw(rest_url('branddad-directory/v1/find')),
        'geoEndpoint' => esc_url_raw(rest_url('branddad-directory/v1/geo')),
        'browseUrl' => esc_url_raw(home_url('/all-listings/')),
    ]);

    $type = current_section_type();
    $section = section_definitions()[$type];
    $base_url = home_url('/all-listings/');
    $search_url = home_url('/search-result/');
    $post_args = [];
    if ($type !== '') {
        $post_args['directory_type'] = $type;
    }
    $post_url = add_query_arg($post_args, home_url('/add-listing/'));
    $sections = section_definitions();
    $quick_locations = home_search_locations();
    $search_type = $type === '' ? 'businesses' : $type;

    ob_start();
    ?>
    <div class="bdd bdd-section-page" id="bdd-top">
        <a class="bdd-skip" href="#bdd-main"><?php esc_html_e('Skip to content', 'branddad-directory'); ?></a>
        <?php echo render_directory_header($type); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <main id="bdd-main">
            <nav class="bdd-breadcrumbs bdd-shell" aria-label="Breadcrumb"><a href="<?php echo esc_url(home_url('/')); ?>">Home</a><span aria-hidden="true">/</span><span aria-current="page"><?php echo esc_html($section['eyebrow']); ?></span></nav>
            <section class="bdd-section-hero" aria-labelledby="bdd-section-title">
                <div class="bdd-shell">
                    <p class="bdd-eyebrow"><?php echo esc_html($section['eyebrow']); ?></p>
                    <h1 id="bdd-section-title"><?php echo esc_html($section['title']); ?></h1>
                    <p class="bdd-lede"><?php echo esc_html($section['description']); ?></p>
                    <form class="bdd-search" action="<?php echo esc_url($search_url); ?>" method="get" role="search" data-bdd-quick-search>
                        <div class="bdd-field bdd-field--wide"><label for="bdd-section-query">What are you looking for?</label><input id="bdd-section-query" name="q" type="search" maxlength="120" placeholder="<?php echo esc_attr($section['query_placeholder']); ?>" required data-bdd-quick-query></div>
                        <div class="bdd-field"><label for="bdd-section-location">Location</label><select id="bdd-section-location" name="in_loc" required data-bdd-quick-location><option value="">City, region, or country</option><?php foreach ($quick_locations as $location) : ?><option value="<?php echo esc_attr((string) $location['id']); ?>"><?php echo esc_html($location['label']); ?></option><?php endforeach; ?></select></div>
                        <div class="bdd-field"><label for="bdd-section-refine"><?php echo esc_html($section['refine_label']); ?></label><select id="bdd-section-refine" data-bdd-quick-refine><?php foreach ($section['refinements'] as $value => $label) : ?><option value="<?php echo esc_attr($value); ?>"><?php echo esc_html($label); ?></option><?php endforeach; ?></select></div>
                        <input type="hidden" name="directory_type" value="<?php echo esc_attr($search_type); ?>" data-bdd-quick-type>
                        <button class="bdd-button bdd-search__submit" type="submit" data-bdd-quick-submit disabled>Search <?php echo esc_html(strtolower($section['eyebrow'])); ?></button>
                    </form>
                </div>
            </section>
            <section class="bdd-section" aria-labelledby="bdd-records-title"><div class="bdd-shell"><div class="bdd-section-panel"><div><p class="bdd-eyebrow">Location-first results</p><h2 id="bdd-records-title">Choose a location before viewing <?php echo esc_html(strtolower($section['eyebrow'])); ?></h2><p>Select a city, region, or country above, then describe what you need. Results stay focused on that place instead of mixing unrelated records from everywhere.</p></div><div class="bdd-owner-card__actions"><a class="bdd-button" href="#bdd-section-location">Choose a location</a><a class="bdd-button bdd-button--ghost" href="<?php echo esc_url($post_url); ?>"><?php echo esc_html($section['post_label']); ?></a></div></div></div></section>
            <section class="bdd-section bdd-section--tint" aria-labelledby="bdd-submit-title"><div class="bdd-shell"><div class="bdd-submit-guide"><div><p class="bdd-eyebrow">Submission checklist</p><h2 id="bdd-submit-title">Prepare an accurate <?php echo esc_html(strtolower($section['eyebrow'])); ?> submission</h2><p><?php echo esc_html($section['submission_note']); ?></p><p class="bdd-submit-guide__note">You can review and edit every field before publishing. Existing accounts, moderation, plans, and approvals remain in control.</p></div><ol><?php foreach ($section['requirements'] as $requirement) : ?><li><span aria-hidden="true">✓</span><?php echo esc_html($requirement); ?></li><?php endforeach; ?></ol><a class="bdd-button" href="<?php echo esc_url($post_url); ?>"><?php echo esc_html($section['post_label']); ?></a></div></div></section>
            <?php if ($type === 'events') : ?>
                <section class="bdd-section" aria-labelledby="bdd-event-publishing-title"><div class="bdd-shell"><div class="bdd-section__heading"><div><p class="bdd-eyebrow">For event organizers</p><h2 id="bdd-event-publishing-title">Publish once. Help people discover and attend.</h2><p>An event is its own time-limited listing, connected to the correct city and organizer. A flyer supports the listing; it never replaces readable dates, venue, price, accessibility, and registration details.</p></div><a class="bdd-button" href="<?php echo esc_url($post_url); ?>">Post an event</a></div><div class="bdd-owner-options"><article class="bdd-experience"><h3>Free RSVP</h3><p>Collect only the attendee details needed to reserve space. No charge is made, and capacity still applies.</p></article><article class="bdd-experience"><h3>Paid Ticket</h3><p>Charge the full admission price through native checkout only after the organizer has an approved connected payment account.</p></article><article class="bdd-experience"><h3>Reservation Deposit</h3><p>Charge part now and clearly disclose the remaining balance, due date, cancellation terms, and refund policy before confirmation.</p></article><article class="bdd-experience"><h3>External Tickets</h3><p>Link to the organizer's real HTTPS ticket or registration page. Payment, delivery, refunds, and disputes remain with that provider.</p></article><article class="bdd-experience"><h3>Contact Organizer</h3><p>Use an approved contact method when registration or payment is handled personally instead of through checkout.</p></article></div><div class="bdd-section-panel"><div><h3>Attendee lists stay private</h3><p>Only the organizer and authorized event staff should see attendee identities, contact details, orders, notes, or check-in status. A public page may show an optional aggregate attendance count—never the private list.</p></div><a class="bdd-button bdd-button--secondary" href="<?php echo esc_url(add_query_arg(['directory_type' => 'events', 'bdd_intent' => 'attendance'], home_url('/add-listing/'))); ?>">Choose attendance details</a></div><div class="bdd-section-panel"><div><h3>What makes an event useful here?</h3><p>A real schedule, city or online attendance, organizer identity, accessible flyer, accurate price, attendance method, capacity, and an expiration or cancellation state. Past events should not remain mixed with upcoming discovery.</p></div><a class="bdd-button bdd-button--secondary" href="<?php echo esc_url($post_url); ?>">Add event details</a></div></div></section>
            <?php elseif ($type === 'jobs-careers') : ?>
                <section class="bdd-section" aria-labelledby="bdd-job-publishing-title"><div class="bdd-shell"><div class="bdd-section__heading"><div><p class="bdd-eyebrow">For employers</p><h2 id="bdd-job-publishing-title">Post a real opportunity, not another business listing.</h2><p>Each job should identify the employer, work arrangement, location or remote eligibility, employment type, closing date, and a valid application destination.</p></div><a class="bdd-button" href="<?php echo esc_url($post_url); ?>">Post a job</a></div><div class="bdd-owner-options"><article class="bdd-experience"><h3>Local roles</h3><p>Attach the job to the city where the work happens so nearby candidates see it first.</p></article><article class="bdd-experience"><h3>Remote or hybrid</h3><p>State the actual eligible countries or regions instead of presenting remote work as available everywhere.</p></article><article class="bdd-experience"><h3>Keep it current</h3><p>Use an accurate closing date and close filled or expired roles promptly. Never invent salary, benefits, or requirements.</p></article></div></div></section>
            <?php endif; ?>
            <section class="bdd-section bdd-section--tint"><div class="bdd-shell"><div class="bdd-section__heading"><div><p class="bdd-eyebrow">Explore another path</p><h2>Everything has its proper place</h2></div></div><div class="bdd-experience-grid"><?php foreach ($sections as $slug => $item) : $url = $slug === '' ? $base_url : add_query_arg('directory_type', $slug, $base_url); ?><a class="bdd-experience bdd-experience--link" href="<?php echo esc_url($url); ?>"><h3><?php echo esc_html($item['eyebrow']); ?></h3><p><?php echo esc_html($item['description']); ?></p><span>Explore →</span></a><?php endforeach; ?></div></div></section>
        </main>
        <?php echo render_directory_assistant_dialog(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <?php echo render_directory_footer(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    </div>
    <?php

    return (string) ob_get_clean();
}

function render_locations_page(): string
{
    wp_enqueue_style('branddad-directory-experience');
    wp_enqueue_script('branddad-directory-assistant-dialog');

    $locations = directory_locations_index();

    $sections = section_definitions();
    $base_url = home_url('/all-listings/');
    ob_start();
    ?>
    <div class="bdd bdd-locations-page" id="bdd-top">
        <a class="bdd-skip" href="#bdd-main"><?php esc_html_e('Skip to content', 'branddad-directory'); ?></a>
        <?php echo render_directory_header(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <main id="bdd-main">
            <section class="bdd-section-hero" aria-labelledby="bdd-locations-title"><div class="bdd-shell"><p class="bdd-eyebrow">Browse by place</p><h1 id="bdd-locations-title">Find What’s Available in Your Location</h1><p class="bdd-lede">Choose a city, region, or country to see published listings assigned to that place. Results stay focused on the location you select.</p></div></section>
            <section class="bdd-section" aria-labelledby="bdd-location-grid-title"><div class="bdd-shell"><div class="bdd-section__heading"><div><p class="bdd-eyebrow">Published locations</p><h2 id="bdd-location-grid-title">Choose a location</h2><p>Only locations with published directory records are shown.</p></div></div>
                <?php if ($locations !== []) : ?><div class="bdd-category-grid"><?php foreach ($locations as $location) : ?><a class="bdd-category" href="<?php echo esc_url($location['url']); ?>"><span aria-hidden="true">⌖</span><strong><?php echo esc_html($location['name']); ?></strong><small><?php echo esc_html(sprintf(_n('%s listing', '%s listings', $location['count'], 'branddad-directory'), number_format_i18n($location['count']))); ?></small></a><?php endforeach; ?></div>
                <?php else : ?><div class="bdd-section-panel"><div><h3>No published locations yet</h3><p>Try browsing all businesses while the location index is updated.</p></div><a class="bdd-button" href="<?php echo esc_url($base_url); ?>">Browse all businesses</a></div><?php endif; ?>
            </div></section>
            <section class="bdd-section bdd-section--soft-blue"><div class="bdd-shell"><div class="bdd-owner-card"><div><p class="bdd-eyebrow">Not sure where to start?</p><h2>Search by service and place</h2><p>Use the main Directory search to combine what you need with a city or region.</p></div><a class="bdd-button" href="<?php echo esc_url(home_url('/#bdd-search')); ?>">Search the Directory</a></div></div></section>
        </main>
        <?php echo render_directory_assistant_dialog(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <?php echo render_directory_footer(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    </div>
    <?php

    return (string) ob_get_clean();
}

/** @return array<int, array{name:string,url:string,count:int}> */
function directory_locations_index(): array
{
    $cache_key = 'bdd_directory_locations_index_v4';
    $cached = get_option($cache_key, null);
    if (is_array($cached)) {
        return $cached;
    }

    $taxonomy = 'at_biz_dir-location';
    $terms = taxonomy_exists($taxonomy) ? get_terms([
        'taxonomy' => $taxonomy,
        'hide_empty' => true,
        'orderby' => 'count',
        'order' => 'DESC',
        'number' => 120,
        'pad_counts' => false,
        'update_term_meta_cache' => false,
    ]) : [];
    $locations = [];
    if (!is_wp_error($terms) && is_array($terms)) {
        foreach ($terms as $term) {
            $url = get_term_link($term, $taxonomy);
            if (is_wp_error($url)) {
                continue;
            }
            $locations[] = [
                'name' => (string) $term->name,
                'url' => (string) $url,
                'count' => max(0, (int) $term->count),
            ];
        }
    }
    update_option($cache_key, $locations, false);

    return $locations;
}

function invalidate_directory_locations_index(): void
{
    delete_option('bdd_directory_locations_index_v4');
    delete_transient('bdd_directory_locations_index_v3');
}

function invalidate_home_discovery_cache(): void
{
    delete_option('bdd_home_search_locations_v2');
    delete_option('bdd_home_categories_v2');
    delete_option('bdd_home_published_listing_count_v1');
}

function invalidate_directory_locations_for_terms(int $object_id, array|string $terms, array $term_taxonomy_ids, string $taxonomy): void
{
    if (!in_array($taxonomy, ['at_biz_dir-location', 'at_biz_dir-category'], true) || get_post_type($object_id) !== 'at_biz_dir') {
        return;
    }
    if ($taxonomy === 'at_biz_dir-location') {
        invalidate_directory_locations_index();
    }
    invalidate_home_discovery_cache();
}

function invalidate_directory_locations_for_listing(int $post_id, \WP_Post $post, bool $update): void
{
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
        return;
    }
    invalidate_directory_locations_index();
    invalidate_home_discovery_cache();
}

function invalidate_directory_locations_for_term(int $term_id, int $term_taxonomy_id, string $taxonomy): void
{
    if ($taxonomy === 'at_biz_dir-location') {
        invalidate_directory_locations_index();
    }
    if (in_array($taxonomy, ['at_biz_dir-location', 'at_biz_dir-category'], true)) {
        invalidate_home_discovery_cache();
    }
}

/** @return array{locations: array<int, array{id:int,name:string,parent:int}>, availability: array<int, array<int, array{id:int,name:string,count:int}>>} */
function location_first_category_index(): array
{
    $cached = get_transient('bdd_location_first_category_index_v2');
    if (is_array($cached) && isset($cached['locations'], $cached['availability'])) {
        return $cached;
    }

    $listing_ids = [];
    $locations_by_listing = [];
    $categories_by_listing = [];
    for ($page = 1; $page <= 5; ++$page) {
        $request = new \WP_REST_Request('GET', '/wp/v2/at_biz_dir');
        $request->set_query_params([
            'per_page' => 100,
            'page' => $page,
            'status' => 'publish',
            '_fields' => 'id,at_biz_dir-location,at_biz_dir-category',
        ]);
        $response = rest_do_request($request);
        if (is_wp_error($response) || $response->get_status() >= 400) {
            break;
        }
        $records = $response->get_data();
        if (!is_array($records) || $records === []) {
            break;
        }
        foreach ($records as $record) {
            $listing_id = isset($record['id']) ? absint($record['id']) : 0;
            if ($listing_id < 1) {
                continue;
            }
            $listing_ids[] = $listing_id;
            foreach ((array) ($record['at_biz_dir-location'] ?? []) as $location_id) {
                $location_id = absint($location_id);
                if ($location_id > 0) {
                    $locations_by_listing[$listing_id][$location_id] = true;
                }
            }
            foreach ((array) ($record['at_biz_dir-category'] ?? []) as $category_id) {
                $category_id = absint($category_id);
                if ($category_id > 0) {
                    $categories_by_listing[$listing_id][$category_id] = true;
                }
            }
        }
        if (count($records) < 100) {
            break;
        }
    }
    $listing_ids = array_values(array_unique($listing_ids));
    if ($listing_ids === [] || $locations_by_listing === [] || $categories_by_listing === [] || !taxonomy_exists('at_biz_dir-location') || !taxonomy_exists('at_biz_dir-category')) {
        return ['locations' => [], 'availability' => []];
    }

    $location_ids = [];
    foreach ($locations_by_listing as $ids) {
        $location_ids = array_merge($location_ids, array_keys($ids));
    }
    $category_ids = [];
    foreach ($categories_by_listing as $ids) {
        $category_ids = array_merge($category_ids, array_keys($ids));
    }
    $location_terms = get_terms(['taxonomy' => 'at_biz_dir-location', 'hide_empty' => false, 'include' => array_values(array_unique($location_ids))]);
    $category_terms = get_terms(['taxonomy' => 'at_biz_dir-category', 'hide_empty' => false, 'include' => array_values(array_unique($category_ids))]);
    if (is_wp_error($location_terms) || is_wp_error($category_terms)) {
        return ['locations' => [], 'availability' => []];
    }

    $locations = [];
    foreach ($location_terms as $term) {
        $location_id = absint($term->term_id);
        if ($location_id < 1) {
            continue;
        }
        $current = $term;
        $seen = [];
        while ($current instanceof \WP_Term && !isset($seen[$current->term_id])) {
            $seen[$current->term_id] = true;
            $locations[$current->term_id] = [
                'id' => absint($current->term_id),
                'name' => (string) $current->name,
                'parent' => absint($current->parent),
            ];
            $current = $current->parent ? get_term($current->parent, 'at_biz_dir-location') : null;
        }
    }
    $category_lookup = [];
    foreach ($category_terms as $term) {
        $category_id = absint($term->term_id);
        if ($category_id < 1) {
            continue;
        }
        $category_lookup[$category_id] = [
            'id' => $category_id,
            'name' => (string) $term->name,
        ];
    }

    $availability = [];
    foreach ($listing_ids as $listing_id) {
        foreach (array_keys($locations_by_listing[$listing_id] ?? []) as $location_id) {
            foreach (array_keys($categories_by_listing[$listing_id] ?? []) as $category_id) {
                if (!isset($category_lookup[$category_id])) {
                    continue;
                }
                $category = $category_lookup[$category_id];
                if (!isset($availability[$location_id][$category_id])) {
                    $availability[$location_id][$category_id] = $category + ['count' => 0];
                }
                ++$availability[$location_id][$category_id]['count'];
            }
        }
    }

    ksort($locations);
    foreach ($availability as &$categories) {
        uasort($categories, static function (array $left, array $right): int {
            $count_compare = $right['count'] <=> $left['count'];
            return $count_compare !== 0 ? $count_compare : strcasecmp($left['name'], $right['name']);
        });
    }
    unset($categories);

    $index = ['locations' => $locations, 'availability' => $availability];
    set_transient('bdd_location_first_category_index_v2', $index, 15 * MINUTE_IN_SECONDS);

    return $index;
}

function render_all_categories_page(): string
{
    wp_enqueue_style('branddad-directory-experience');
    wp_enqueue_script('branddad-directory-assistant-dialog');
    wp_enqueue_script('branddad-location-first-categories');
    wp_localize_script('branddad-location-first-categories', 'BrandDadLocationCategoryData', [
        'searchUrl' => esc_url_raw(home_url('/search-result/')),
        'browseUrl' => esc_url_raw(home_url('/all-listings/')),
        'locationRestUrl' => esc_url_raw(rest_url('wp/v2/at_biz_dir-location')),
    ]);

    $sections = section_definitions();
    $base_url = home_url('/all-listings/');
    ob_start();
    ?>
    <div class="bdd bdd-categories-page" id="bdd-top">
        <a class="bdd-skip" href="#bdd-main"><?php esc_html_e('Skip to content', 'branddad-directory'); ?></a>
        <?php echo render_directory_header(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <main id="bdd-main">
            <section class="bdd-section-hero" aria-labelledby="bdd-categories-title"><div class="bdd-shell"><p class="bdd-eyebrow">Location-first directory</p><h1 id="bdd-categories-title">What Do You Need in Your Location?</h1><p class="bdd-lede">Choose where you want to search first. We will then show only the categories that have published matches in that location—never a mixed worldwide list.</p></div></section>
            <section class="bdd-section" aria-labelledby="bdd-location-category-title"><div class="bdd-shell"><div class="bdd-section__heading"><div><p class="bdd-eyebrow">Four quick choices</p><h2 id="bdd-location-category-title">Choose a place, then choose what you need</h2><p>Unavailable locations and categories stay out of the way.</p></div></div>
                <form class="bdd-location-picker" data-bdd-global-picker aria-label="Choose a location and category">
                    <div class="bdd-guided-progress" aria-hidden="true"><span data-bdd-progress></span></div>
                    <div class="bdd-field bdd-guided-step" data-bdd-step="1"><label for="bdd-global-country"><span>1</span> Which country?</label><select id="bdd-global-country" data-bdd-country disabled><option value="">Choose a country</option></select></div>
                    <div class="bdd-field bdd-guided-step" data-bdd-step="2"><label for="bdd-global-region"><span>2</span> Which state or region?</label><select id="bdd-global-region" data-bdd-region disabled><option value="">Choose a state or region</option></select></div>
                    <div class="bdd-field bdd-guided-step" data-bdd-step="3"><label for="bdd-global-city"><span>3</span> Which city?</label><select id="bdd-global-city" data-bdd-city disabled><option value="">Choose a city</option></select></div>
                    <div class="bdd-field bdd-guided-step" data-bdd-step="4"><label for="bdd-global-category"><span>4</span> What are you looking for?</label><select id="bdd-global-category" data-bdd-category disabled><option value="">Choose a category</option></select></div>
                    <button class="bdd-button bdd-guided-submit" type="submit" data-bdd-submit disabled>See matching businesses →</button>
                    <p class="bdd-location-picker__status" data-bdd-status aria-live="polite">Loading available locations…</p>
                </form>
            </div></section>
        </main>
        <?php echo render_directory_assistant_dialog(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <?php echo render_directory_footer(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    </div>
    <?php

    return (string) ob_get_clean();
}

function published_category_listing_ids(int $category_id, int $limit = 250): array
{
    $ids = [];
    $per_page = 100;
    $max_pages = max(1, (int) ceil($limit / $per_page));

    for ($page = 1; $page <= $max_pages; ++$page) {
        $request = new \WP_REST_Request('GET', '/wp/v2/at_biz_dir');
        $request->set_query_params([
            'per_page' => $per_page,
            'page' => $page,
            'status' => 'publish',
            '_fields' => 'id',
            'at_biz_dir-category' => $category_id,
        ]);
        $response = rest_do_request($request);
        if (is_wp_error($response) || $response->get_status() >= 400) {
            break;
        }
        $records = $response->get_data();
        if (!is_array($records) || $records === []) {
            break;
        }
        foreach ($records as $record) {
            $id = isset($record['id']) ? absint($record['id']) : 0;
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        if (count($records) < $per_page) {
            break;
        }
    }

    return array_slice(array_values(array_unique($ids)), 0, $limit);
}

function render_category_page(): string
{
    wp_enqueue_style('branddad-directory-experience');
    wp_enqueue_script('branddad-directory-assistant-dialog');
    wp_enqueue_script('branddad-category-results');

    $term = requested_category_term();
    if ($term === null) {
        return '';
    }

    $category_id = absint($term->term_id);
    $directory_type = isset($_GET['directory_type']) ? substr(sanitize_key(wp_unslash($_GET['directory_type'])), 0, 50) : '';
    $listing_ids = published_category_listing_ids($category_id);

    $location_counts = [];
    if ($listing_ids !== [] && taxonomy_exists('at_biz_dir-location')) {
        $assigned_locations = wp_get_object_terms($listing_ids, 'at_biz_dir-location', ['fields' => 'all_with_object_id']);
        if (!is_wp_error($assigned_locations)) {
            foreach ($assigned_locations as $location_term) {
                $location_id = absint($location_term->term_id);
                if (!isset($location_counts[$location_id])) {
                    $location_counts[$location_id] = ['term' => $location_term, 'count' => 0];
                }
                ++$location_counts[$location_id]['count'];
            }
        }
    }
    uasort($location_counts, static function (array $left, array $right): int {
        $count_compare = $right['count'] <=> $left['count'];
        return $count_compare !== 0 ? $count_compare : strcasecmp((string) $left['term']->name, (string) $right['term']->name);
    });
    wp_localize_script('branddad-category-results', 'BrandDadCategoryData', [
        'restUrl' => esc_url_raw(rest_url('wp/v2/at_biz_dir')),
        'locationRestUrl' => esc_url_raw(rest_url('wp/v2/at_biz_dir-location')),
        'categoryRestUrl' => esc_url_raw(rest_url('wp/v2/at_biz_dir-category')),
        'searchUrl' => esc_url_raw(home_url('/search-result/')),
        'categoryId' => $category_id,
        'categoryName' => (string) $term->name,
        'directoryType' => $directory_type,
        'locationIds' => array_map('absint', array_keys($location_counts)),
    ]);

    $sections = section_definitions();
    $base_url = home_url('/all-listings/');

    ob_start();
    ?>
    <div class="bdd bdd-category-page" id="bdd-top">
        <a class="bdd-skip" href="#bdd-main"><?php esc_html_e('Skip to content', 'branddad-directory'); ?></a>
        <?php echo render_directory_header(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <main id="bdd-main">
            <section class="bdd-section-hero" aria-labelledby="bdd-category-title"><div class="bdd-shell"><p class="bdd-eyebrow">Location-first directory</p><h1 id="bdd-category-title"><?php echo esc_html($term->name); ?></h1><p class="bdd-lede">Choose an area to see <?php echo esc_html(strtolower($term->name)); ?> in that location. Businesses stay hidden until you choose.</p><div class="bdd-owner-hero__actions"><a class="bdd-button" href="#bdd-category-locations">Choose my location</a></div></div></section>
            <section class="bdd-section" id="bdd-category-locations" aria-labelledby="bdd-category-locations-title"><div class="bdd-shell"><div class="bdd-section__heading"><div><p class="bdd-eyebrow">Choose an area</p><h2 id="bdd-category-locations-title">Where should we look?</h2><p>Select a country, state or region, and city. Only <?php echo esc_html(strtolower($term->name)); ?> in the chosen area will appear.</p></div><a class="bdd-text-link" href="<?php echo esc_url(home_url('/all-categories/')); ?>">Start with another category →</a></div>
                <form class="bdd-location-picker" data-bdd-location-picker aria-label="Filter <?php echo esc_attr($term->name); ?> by location">
                    <div class="bdd-guided-progress" aria-hidden="true"><span data-bdd-progress></span></div>
                    <div class="bdd-field bdd-guided-step" data-bdd-step="1"><label for="bdd-country"><span>1</span> Which country?</label><select id="bdd-country" data-bdd-country disabled><option value="">Choose a country</option></select></div>
                    <div class="bdd-field bdd-guided-step" data-bdd-step="2"><label for="bdd-region"><span>2</span> Which state or region?</label><select id="bdd-region" data-bdd-region disabled><option value="">Choose a state or region</option></select></div>
                    <div class="bdd-field bdd-guided-step" data-bdd-step="3"><label for="bdd-city"><span>3</span> Which city?</label><select id="bdd-city" data-bdd-city disabled><option value="">Choose a city</option></select></div>
                    <div class="bdd-field bdd-guided-step" data-bdd-step="4"><label for="bdd-business-type"><span>4</span> What type of business?</label><select id="bdd-business-type" data-bdd-business-type disabled><option value="">Choose a business type</option></select></div>
                    <p class="bdd-location-picker__status" data-bdd-location-status aria-live="polite">Loading available locations…</p>
                </form>
                <div class="bdd-section-panel" data-bdd-category-empty hidden><div><h3>No location-ready matches yet</h3><p>This category will appear when a published listing has a usable location. Try another need or location for now.</p></div><a class="bdd-button" href="<?php echo esc_url(home_url('/all-categories/')); ?>">Choose another category</a></div>
            </div></section>
        </main>
        <?php echo render_directory_assistant_dialog(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <?php echo render_directory_footer(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    </div>
    <?php

    return (string) ob_get_clean();
}

function render_business_owner_page(): string
{
    wp_enqueue_style('branddad-directory-experience');
    wp_enqueue_script('branddad-directory-assistant-dialog');
    wp_enqueue_script('branddad-listing-studio');
    wp_enqueue_script('branddad-visibility-toolkit');
    wp_enqueue_script('branddad-offering-studio');
    wp_enqueue_script('branddad-creator-profile-studio');
    wp_localize_script('branddad-listing-studio', 'BrandDadListingStudio', [
        'finderEndpoint' => esc_url_raw(rest_url('branddad-directory/v1/find')),
        'claimUrl' => esc_url_raw(home_url('/claim-your-business-listing-branddad-directory/')),
    ]);

    foreach (['branddad-listing-studio' => 'listing-studio.js', 'branddad-visibility-toolkit' => 'visibility-toolkit.js', 'branddad-offering-studio' => 'offering-studio.js', 'branddad-creator-profile-studio' => 'creator-profile-studio.js'] as $handle => $asset) {
        $asset_path = plugin_dir_path(__FILE__) . 'assets/' . $asset;
        $source = is_readable($asset_path) ? file_get_contents($asset_path) : false;
        if (is_string($source) && $source !== '') {
            wp_add_inline_script($handle, $source, 'after');
        }
    }

    $base_url = home_url('/all-listings/');
    $add_url = home_url('/add-listing/');
    $claim_url = home_url('/claim-your-business-listing-branddad-directory/');
    $account_url = home_url('/sign-in/');
    $dashboard_url = home_url('/dashboard/');
    $plans_url = home_url('/select-your-plan/#bdd-current-plans');
    $sections = section_definitions();

    ob_start();
    ?>
    <div class="bdd bdd-owner-page" id="bdd-top">
        <a class="bdd-skip" href="#bdd-main"><?php esc_html_e('Skip to content', 'branddad-directory'); ?></a>
        <?php echo render_directory_header('', true); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <main id="bdd-main">
            <section class="bdd-section-hero" aria-labelledby="bdd-owner-page-title"><div class="bdd-shell"><p class="bdd-eyebrow">For businesses</p><h1 id="bdd-owner-page-title">Put Your Business Where Customers Are Looking</h1><p class="bdd-lede">Create a useful directory presence, claim an existing profile, or review the available plans before you publish.</p><div class="bdd-owner-hero__actions"><a class="bdd-button" href="<?php echo esc_url($add_url); ?>">Add your business</a><a class="bdd-button bdd-button--ghost" href="<?php echo esc_url($claim_url); ?>">Claim a listing</a><a class="bdd-button bdd-button--secondary" href="<?php echo esc_url($plans_url); ?>">View plans</a></div></div></section>
            <section class="bdd-section" aria-labelledby="bdd-owner-options"><div class="bdd-shell"><div class="bdd-section__heading"><div><p class="bdd-eyebrow">Choose your next step</p><h2 id="bdd-owner-options">Start with the action that fits</h2></div></div><div class="bdd-owner-options"><article class="bdd-experience"><h3>Create a listing</h3><p>Add accurate business details, location coverage, contact options, and services through the existing moderated submission flow.</p><div class="bdd-experience__actions"><a href="<?php echo esc_url($add_url); ?>">Add your business →</a></div></article><article class="bdd-experience"><h3>Claim a profile</h3><p>Take ownership of an existing listing. The current Directory verification and approval process remains in control.</p><div class="bdd-experience__actions"><a href="<?php echo esc_url($claim_url); ?>">Start a claim →</a></div></article><article class="bdd-experience"><h3>Review plans</h3><p>See the current options and commercial terms on the existing plan page before making any purchase decision.</p><div class="bdd-experience__actions"><a href="<?php echo esc_url($plans_url); ?>">View current plans →</a></div></article></div></div></section>
            <section class="bdd-section bdd-section--soft-blue" id="bdd-current-plans" aria-labelledby="bdd-current-plans-title"><div class="bdd-shell"><div class="bdd-section__heading"><div><p class="bdd-eyebrow">Current Directory plans</p><h2 id="bdd-current-plans-title">Choose the Level That Fits Your Business</h2><p>These are the existing published options. Paid access activates only after the payment processor confirms payment; monthly plans renew automatically until canceled.</p></div></div><div class="bdd-owner-options"><article class="bdd-experience"><p class="bdd-eyebrow">Customer account</p><h3>Free</h3><p><strong>$0</strong> for customers browsing listings and messaging businesses. This does not include a business listing.</p><div class="bdd-experience__actions"><a href="<?php echo esc_url(add_query_arg('intent', 'customer', home_url('/registration/'))); ?>">Create free account →</a></div></article><article class="bdd-experience"><p class="bdd-eyebrow">First listing</p><h3>Activation</h3><p><strong>$6.99 one-time.</strong> Publish one business listing with no monthly plan required.</p><div class="bdd-experience__actions"><a href="<?php echo esc_url(add_query_arg('tier', 'activation', home_url('/membership-checkout/'))); ?>">Continue with Activation →</a></div></article><article class="bdd-experience"><p class="bdd-eyebrow">More visibility</p><h3>Business Pro</h3><p><strong>From $9.99/month.</strong> Includes the existing Pro listing, visibility, and member features.</p><div class="bdd-experience__actions"><a href="<?php echo esc_url(add_query_arg('tier', 'pro', home_url('/membership-checkout/'))); ?>">Continue with Business Pro →</a></div></article><article class="bdd-experience"><p class="bdd-eyebrow">Full growth plan</p><h3>Network Elite</h3><p><strong>$49/month.</strong> Includes the existing Elite listing, analytics, and network features.</p><div class="bdd-experience__actions"><a href="<?php echo esc_url(add_query_arg('tier', 'elite', home_url('/membership-checkout/'))); ?>">Continue with Network Elite →</a></div></article></div><p class="bdd-studio__privacy">Review the checkout page before paying. Existing prices, renewals, verification, processor confirmation, subscriptions, and customer entitlements remain unchanged.</p></div></section>
            <section class="bdd-section bdd-section--tint" aria-labelledby="bdd-ai-listing-studio-title"><div class="bdd-shell"><div class="bdd-section__heading"><div><p class="bdd-eyebrow">BrandDad AI Listing Studio</p><h2 id="bdd-ai-listing-studio-title">Build a Complete Listing Draft From Your Real Facts</h2><p>Create an owner-reviewable description, services, FAQs, category suggestions, SEO copy, translation guidance, and a transparent completeness checklist. The assistant never publishes automatically or invents missing business facts.</p></div><a class="bdd-button" href="#bdd-ai-listing-studio-embed">Start AI Listing Studio</a></div><div id="bdd-ai-listing-studio-embed"><?php echo render_formwise_embed(FORMWISE_LISTING_STUDIO_URL, __('BrandDad Directory Listing Studio', 'branddad-directory')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div></div></section>
            <section class="bdd-section" aria-labelledby="bdd-listing-structure-title"><div class="bdd-shell"><div class="bdd-section__heading"><div><p class="bdd-eyebrow">A cleaner Directory</p><h2 id="bdd-listing-structure-title">One Business, Many Things to Promote</h2><p>A listing represents a real business location. Products, dishes, services, packages, offers, and events belong inside that business profile—not as duplicate businesses.</p></div></div><div class="bdd-owner-options"><article class="bdd-experience"><h3>Business location</h3><p>Create one listing for each legitimate public location. Service-area and online businesses normally use one profile.</p><div class="bdd-experience__actions"><a href="<?php echo esc_url($add_url); ?>">Add your first location →</a></div></article><article class="bdd-experience"><h3>Offerings</h3><p>Show what customers can actually choose: menu items, products, services, packages, and accurate price notes.</p><div class="bdd-experience__actions"><a href="#bdd-offering-title">Prepare an offering →</a></div></article><article class="bdd-experience"><h3>Spotlight campaign</h3><p>Choose one real offering to promote for a defined period in its relevant city and category. A draft does not activate or purchase placement.</p><div class="bdd-experience__actions"><a href="#bdd-offering-title">Prepare a spotlight →</a></div></article></div></div></section>
            <section class="bdd-section bdd-section--tint" aria-labelledby="bdd-plan-value-title"><div class="bdd-shell"><div class="bdd-section__heading"><div><p class="bdd-eyebrow">Value instead of duplicate listings</p><h2 id="bdd-plan-value-title">Plans Should Help a Business Get Chosen</h2><p>This is the recommended value structure. Existing verified checkout prices and entitlements remain unchanged until separately reviewed.</p></div><a class="bdd-text-link" href="<?php echo esc_url($plans_url); ?>">View current plans →</a></div><div class="bdd-owner-options"><article class="bdd-experience"><p class="bdd-eyebrow">Free Listing</p><h3>Be discoverable</h3><p>One profile per legitimate location, core business facts, contact options, and a useful introductory offering showcase.</p></article><article class="bdd-experience"><p class="bdd-eyebrow">Plus Profile</p><h3>Present the business better</h3><p>Richer offerings, more profile content, AI-assisted improvements, FAQs, announcements, and factual performance insights.</p></article><article class="bdd-experience"><p class="bdd-eyebrow">Featured Campaign</p><h3>Promote what matters now</h3><p>A time-bounded, visibly labeled placement for one business or offering in a matching city and category, with measured impressions and action clicks.</p></article></div><div class="bdd-section-panel"><div><h3>Need another listing?</h3><p>Use another listing only for a genuine additional public location or independently operated business. A new product, dish, service, offer, or event belongs under the existing profile.</p></div><a class="bdd-button bdd-button--secondary" href="<?php echo esc_url(add_query_arg('bdd_intent', 'additional-location', $add_url)); ?>">Add a real location</a></div></div></section>
            <section class="bdd-section" aria-labelledby="bdd-creator-title"><div class="bdd-shell"><div class="bdd-section__heading"><div><p class="bdd-eyebrow">Digital &amp; Creative Services</p><h2 id="bdd-creator-title">Build a Professional Profile That Works Locally or Remotely</h2><p>For agencies, independent professionals, creators, media organizations, and event organizers. Show what you do, where you work, and how customers can hire or collaborate with you—without turning the Directory into a social feed.</p></div></div><div class="bdd-ai-capabilities" aria-label="Recommended digital and creative specialties"><span>Digital marketing &amp; SEO</span><span>Social media management</span><span>Photography &amp; video</span><span>Web &amp; graphic design</span><span>Creators &amp; UGC</span><span>Advertising &amp; media</span><span>Podcast, music &amp; audio</span><span>Branding &amp; copywriting</span></div><form class="bdd-studio" id="bdd-creator-profile-studio"><div class="bdd-studio__form"><div class="bdd-field"><label for="bdd-creator-name">Professional or organization name</label><input id="bdd-creator-name" name="name" type="text" maxlength="80" required></div><div class="bdd-field"><label for="bdd-creator-type">Profile type</label><select id="bdd-creator-type" name="profile_type" required><option value="">Choose a profile type</option><option>Business or agency</option><option>Independent professional</option><option>Creator or influencer</option><option>Media organization</option><option>Event organizer</option></select></div><div class="bdd-field"><label for="bdd-creator-scope">Where do you work?</label><select id="bdd-creator-scope" name="scope" required><option value="">Choose service scope</option><option>Local location</option><option>Local service area</option><option>Remote</option><option>Worldwide</option><option>Local and remote</option></select></div><div class="bdd-field"><label for="bdd-creator-base">Home city or service area</label><input id="bdd-creator-base" name="base" type="text" maxlength="100" placeholder="Example: Playa del Carmen"></div><div class="bdd-field bdd-field--wide"><label for="bdd-creator-services">Services and packages</label><textarea id="bdd-creator-services" name="services" maxlength="400" rows="4" required placeholder="List the real services or packages customers can choose"></textarea></div><div class="bdd-field"><label for="bdd-creator-industries">Industries served</label><input id="bdd-creator-industries" name="industries" type="text" maxlength="180" placeholder="Example: Hospitality, restaurants, real estate"></div><div class="bdd-field"><label for="bdd-creator-languages">Languages</label><input id="bdd-creator-languages" name="languages" type="text" maxlength="120" placeholder="Only languages you actually support"></div><div class="bdd-field"><label for="bdd-creator-collaboration">Collaboration types</label><input id="bdd-creator-collaboration" name="collaboration" type="text" maxlength="120" placeholder="Example: UGC, campaigns, shoots, retainers"></div><div class="bdd-field"><label for="bdd-creator-availability">Availability</label><input id="bdd-creator-availability" name="availability" type="text" maxlength="120" placeholder="Example: Booking projects for January"></div><div class="bdd-field"><label for="bdd-creator-pricing">Price or project note</label><input id="bdd-creator-pricing" name="pricing" type="text" maxlength="120" placeholder="Use real, current terms only"></div><div class="bdd-field bdd-field--wide"><label for="bdd-creator-portfolio">Portfolio URL</label><input id="bdd-creator-portfolio" name="portfolio" type="url" maxlength="180" placeholder="https://example.com/portfolio"></div><div class="bdd-studio__actions"><button class="bdd-button" type="submit">Prepare professional profile</button><button class="bdd-button bdd-button--ghost" type="reset">Clear</button></div><p class="bdd-studio__privacy">This browser-only tool stores nothing and uses no AI credits. Do not claim unverified audience size, reach, results, availability, or prices.</p></div><section class="bdd-studio__result" data-bdd-creator-result aria-live="polite" hidden><p class="bdd-eyebrow">Editable profile draft</p><h3>Review every fact before publishing</h3><pre class="bdd-creator-output" data-bdd-creator-output></pre><div class="bdd-studio__actions"><button class="bdd-button bdd-button--secondary" data-bdd-creator-copy type="button">Copy profile draft</button><a class="bdd-button" href="<?php echo esc_url($add_url); ?>">Continue to listing form</a></div><p data-bdd-creator-status role="status"></p></section></form></div></section>
            <section class="bdd-section" aria-labelledby="bdd-studio-title"><div class="bdd-shell"><div class="bdd-section__heading"><div><p class="bdd-eyebrow">Unified Listing Studio</p><h2 id="bdd-studio-title">Make Your Business Listing Stand Out</h2><p>Build an editable description, services, FAQs, SEO suggestions, category ideas, duplicate warning, consistency check, and a defined profile-health score. Nothing is published automatically.</p></div></div><form class="bdd-studio" id="bdd-listing-studio"><div class="bdd-studio__form"><div class="bdd-field"><label for="bdd-studio-name">Business name</label><input id="bdd-studio-name" name="name" type="text" maxlength="80" required autocomplete="organization"></div><div class="bdd-field"><label for="bdd-studio-category">Primary category</label><input id="bdd-studio-category" name="category" type="text" maxlength="60" required placeholder="Example: Home cleaning"></div><div class="bdd-field"><label for="bdd-studio-location">Location or service area</label><input id="bdd-studio-location" name="location" type="text" maxlength="100" required placeholder="City, region, online, or worldwide"></div><div class="bdd-field"><label for="bdd-studio-website">Website (optional)</label><input id="bdd-studio-website" name="website" type="url" maxlength="180" placeholder="https://example.com" autocomplete="url"></div><div class="bdd-field bdd-field--wide"><label for="bdd-studio-services">Main services</label><textarea id="bdd-studio-services" name="services" maxlength="400" required rows="4" placeholder="List real services, separated by commas"></textarea></div><div class="bdd-field bdd-field--wide"><label for="bdd-studio-difference">What makes the business useful or different?</label><textarea id="bdd-studio-difference" name="difference" maxlength="300" rows="3" placeholder="Use factual details only"></textarea></div><div class="bdd-field"><label for="bdd-studio-contact">Preferred contact method</label><input id="bdd-studio-contact" name="contact" type="text" maxlength="80" placeholder="Phone, email, website, booking link"></div><div class="bdd-field"><label for="bdd-studio-hours">Hours summary (optional)</label><input id="bdd-studio-hours" name="hours" type="text" maxlength="120" placeholder="Example: Mon–Fri, 9am–5pm"></div><fieldset class="bdd-studio__checklist"><legend>Profile assets already available</legend><label><input id="bdd-studio-images" type="checkbox"> Real business images</label><label><input id="bdd-studio-faq-ready" type="checkbox"> Approved FAQs</label></fieldset><div class="bdd-studio__actions"><button class="bdd-button" type="submit">Build my listing draft</button><button class="bdd-button bdd-button--ghost" type="reset">Clear</button></div><p class="bdd-studio__privacy">Drafts run in this browser. The duplicate check reads only published Directory listings. No AI credits or automatic publishing.</p></div><section class="bdd-studio__result" aria-live="polite" aria-labelledby="bdd-studio-result-title" hidden><div class="bdd-studio__result-head"><div><p class="bdd-eyebrow">Editable draft</p><h3 id="bdd-studio-result-title">Review every detail before publishing</h3></div><div class="bdd-health"><strong id="bdd-studio-score">0</strong><span>Profile health</span></div></div><div class="bdd-studio__output"><h4>Possible duplicate check</h4><div id="bdd-studio-duplicates"><p>Checking published listings…</p></div><h4>Business description</h4><p id="bdd-studio-description"></p><h4>Service summary</h4><p id="bdd-studio-service-summary"></p><h4>SEO title suggestion</h4><p id="bdd-studio-seo-title"></p><h4>Meta description suggestion</h4><p id="bdd-studio-meta-description"></p><h4>Category ideas</h4><p id="bdd-studio-categories"></p><h4>Keyword suggestions</h4><p id="bdd-studio-keywords"></p><h4>Suggested FAQs</h4><div id="bdd-studio-faqs"></div><h4>Consistency &amp; improvement checklist</h4><ul id="bdd-studio-recommendations"></ul></div><div class="bdd-studio__actions"><button class="bdd-button bdd-button--secondary" id="bdd-studio-copy" type="button">Copy complete draft</button><a class="bdd-button" href="<?php echo esc_url($add_url); ?>">Continue to listing form</a></div><p class="bdd-studio__status" id="bdd-studio-status" role="status"></p></section></form></div></section>
            <section class="bdd-section bdd-section--tint" aria-labelledby="bdd-offering-title"><div class="bdd-shell"><div class="bdd-section__heading"><div><p class="bdd-eyebrow">Offering &amp; Spotlight Studio</p><h2 id="bdd-offering-title">Promote What Customers Can Choose</h2><p>Prepare a product, dish, service, package, offer, or event for an existing business profile. Nothing is stored, published, featured, or purchased automatically.</p></div></div><form class="bdd-studio" id="bdd-offering-studio"><div class="bdd-studio__form"><div class="bdd-field"><label for="bdd-offering-business">Business name</label><input id="bdd-offering-business" name="business" type="text" maxlength="80" required autocomplete="organization"></div><div class="bdd-field"><label for="bdd-offering-type">What are you promoting?</label><select id="bdd-offering-type" name="offering_type" required><option value="">Choose an offering type</option><option value="product">Product</option><option value="dish">Dish or drink</option><option value="service">Service</option><option value="package">Package</option><option value="offer">Limited-time offer</option><option value="event">Event</option></select></div><div class="bdd-field"><label for="bdd-offering-name">Offering name</label><input id="bdd-offering-name" name="offering_name" type="text" maxlength="90" required placeholder="Example: Family taco dinner"></div><div class="bdd-field"><label for="bdd-offering-location">Available location or service area</label><input id="bdd-offering-location" name="location" type="text" maxlength="100" required placeholder="Example: Playa del Carmen"></div><div class="bdd-field bdd-field--wide"><label for="bdd-offering-description">Factual description</label><textarea id="bdd-offering-description" name="description" maxlength="420" rows="4" required placeholder="What it includes and who it is for. Use real facts only."></textarea></div><div class="bdd-field"><label for="bdd-offering-price">Price or price note (optional)</label><input id="bdd-offering-price" name="price" type="text" maxlength="80" placeholder="Example: MXN $450, taxes included"></div><div class="bdd-field"><label for="bdd-offering-duration">Proposed spotlight period</label><select id="bdd-offering-duration" name="duration"><option value="">Choose later</option><option value="7 days">7 days</option><option value="14 days">14 days</option><option value="30 days">30 days</option></select></div><div class="bdd-field bdd-field--wide"><label for="bdd-offering-terms">Availability, eligibility, or complete terms</label><textarea id="bdd-offering-terms" name="terms" maxlength="220" rows="3" placeholder="Dates, quantities, exclusions, reservation requirements, or other important terms"></textarea></div><div class="bdd-field bdd-field--wide"><label for="bdd-offering-cta">Approved next step</label><input id="bdd-offering-cta" name="cta" type="text" maxlength="120" placeholder="Example: WhatsApp us to confirm availability"></div><div class="bdd-studio__actions"><button class="bdd-button" type="submit">Prepare offering draft</button><button class="bdd-button bdd-button--ghost" type="reset">Clear</button></div><p class="bdd-studio__privacy">This browser-only draft uses no AI credits. Review price, dates, availability, eligibility, and terms before publishing.</p></div><section class="bdd-studio__result" data-bdd-offering-result aria-live="polite" hidden><p class="bdd-eyebrow">Editable offering draft</p><h3>Review before adding it to the business</h3><p class="bdd-offering-output" data-bdd-offering-output></p><div class="bdd-studio__actions"><button class="bdd-button bdd-button--secondary" data-bdd-offering-copy type="button">Copy offering draft</button><a class="bdd-button" href="<?php echo esc_url($dashboard_url); ?>">Open business dashboard</a></div><p data-bdd-offering-status role="status"></p></section></form></div></section>
            <section class="bdd-section" aria-labelledby="bdd-toolkit-title"><div class="bdd-shell"><div class="bdd-section__heading"><div><p class="bdd-eyebrow">No-credit Visibility Toolkit</p><h2 id="bdd-toolkit-title">Prepare useful copy from your real facts</h2><p>Create an editable business introduction, offer, review response, event summary, job post, or classified draft. Nothing is saved, sent, or published automatically.</p></div></div><form class="bdd-toolkit" id="bdd-visibility-toolkit"><div class="bdd-toolkit__inputs"><div class="bdd-field"><label for="bdd-toolkit-type">Draft type</label><select id="bdd-toolkit-type" name="type"><option value="introduction">Business introduction</option><option value="offer">Promotional offer</option><option value="review">Review response</option><option value="event">Event summary</option><option value="job">Job post summary</option><option value="classified">Classified description</option></select></div><div class="bdd-field"><label for="bdd-toolkit-name">Business or organization</label><input id="bdd-toolkit-name" name="name" type="text" maxlength="80" required></div><div class="bdd-field bdd-field--wide"><label for="bdd-toolkit-facts">Verified facts to include</label><textarea id="bdd-toolkit-facts" name="facts" maxlength="700" rows="5" required placeholder="Services, real offer terms, event date, job requirements, price, or review context"></textarea></div><div class="bdd-field"><label for="bdd-toolkit-audience">Audience or location</label><input id="bdd-toolkit-audience" name="audience" type="text" maxlength="120" placeholder="Example: homeowners in Cancún"></div><div class="bdd-field"><label for="bdd-toolkit-cta">Approved next step</label><input id="bdd-toolkit-cta" name="cta" type="text" maxlength="140" placeholder="Example: Contact us for availability"></div><div class="bdd-toolkit__actions"><button class="bdd-button" type="submit">Prepare editable draft</button><button class="bdd-button bdd-button--ghost" type="reset">Clear</button></div><p class="bdd-studio__privacy">Use real facts only. Review dates, prices, terms, salaries, and claims before publishing.</p></div><section class="bdd-toolkit__result" aria-live="polite" hidden><p class="bdd-eyebrow">Editable draft</p><h3>Review before using</h3><p id="bdd-toolkit-output"></p><div class="bdd-toolkit__actions"><button class="bdd-button bdd-button--secondary" id="bdd-toolkit-copy" type="button">Copy draft</button></div><p id="bdd-toolkit-status" role="status"></p></section></form></div></section>
            <section class="bdd-section bdd-section--navy" aria-labelledby="bdd-owner-how"><div class="bdd-shell"><p class="bdd-eyebrow">You stay in control</p><h2 id="bdd-owner-how">How publishing works</h2><ol class="bdd-steps"><li><span>1</span><strong>Submit</strong><p>Enter the real details customers need.</p></li><li><span>2</span><strong>Review</strong><p>Confirm your information and follow the Directory’s verification steps.</p></li><li><span>3</span><strong>Connect</strong><p>Customers discover the published profile and use its approved contact options.</p></li></ol></div></section>
        </main>
        <?php echo render_directory_assistant_dialog(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <?php echo render_directory_footer(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    </div>
    <?php

    return (string) ob_get_clean();
}

function is_public_redesign_enabled(): bool
{
    if (defined('BRANDDAD_DIRECTORY_REDESIGN_ENABLED') && BRANDDAD_DIRECTORY_REDESIGN_ENABLED === true) {
        return true;
    }

    return get_option(ENABLE_OPTION, '0') === '1';
}

function is_directory_host(): bool
{
    $host = isset($_SERVER['HTTP_HOST']) ? strtolower(sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST']))) : '';
    $host = preg_replace('/:\d+$/', '', $host);

    return $host === 'directory.branddad.social';
}

function render_formwise_sales(): string
{
    return render_formwise_embed(FORMWISE_SALES_URL, __('BrandDad Directory Concierge', 'branddad-directory'), true);
}

function render_global_directory_assistant(): void
{
    if (!should_render_global_directory_assistant()) {
        return;
    }
    echo render_directory_assistant_dialog(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

function enqueue_global_directory_assistant_assets(): void
{
    if (!should_render_global_directory_assistant()) {
        return;
    }

    wp_enqueue_style('branddad-directory-experience');
    wp_enqueue_script('branddad-directory-assistant-dialog');
}

function should_render_global_directory_assistant(): bool
{
    if (!is_directory_host() || !is_public_redesign_enabled() || is_admin()) {
        return false;
    }

    $type = isset($_GET['directory_type']) ? sanitize_key(wp_unslash($_GET['directory_type'])) : '';

    return !(is_front_page()
        || is_page(['all-locations', 'all-categories', 'select-your-plan'])
        || (is_page('all-listings') && array_key_exists($type, section_definitions()))
        || requested_category_term() !== null);
}

function render_directory_assistant_dialog(): string
{
    ob_start();
    ?>
    <button class="bdd-ai-fab" id="bdd-ai" type="button" data-bdd-ai-open aria-label="Open Directory Concierge" aria-expanded="false" aria-haspopup="dialog" aria-controls="bdd-ai-dialog"><span class="bdd-ai-fab__icon" aria-hidden="true">●</span><span class="bdd-ai-fab__label">Directory Concierge</span></button>
    <div class="bdd-ai-dialog" id="bdd-ai-dialog" role="dialog" aria-modal="true" aria-labelledby="bdd-ai-dialog-title" hidden>
        <button class="bdd-ai-dialog__backdrop" type="button" data-bdd-ai-close tabindex="-1" aria-label="Close Directory Assistant"></button>
        <div class="bdd-ai-dialog__window" role="document">
            <div class="bdd-ai-dialog__header">
                <div><p class="bdd-eyebrow">BrandDad Directory</p><h2 id="bdd-ai-dialog-title">Directory Concierge</h2></div>
                <button class="bdd-ai-dialog__close" type="button" data-bdd-ai-close aria-label="Close Directory Concierge">&times;</button>
            </div>
            <?php echo render_formwise_sales(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <p class="bdd-ai-dialog__privacy">Do not enter passwords, payment details, medical information, or private account data.</p>
        </div>
    </div>
    <?php

    return (string) ob_get_clean();
}

function render_formwise_studio(): string
{
    return render_formwise_embed(FORMWISE_STUDIO_URL, __('BrandDad AI Studio', 'branddad-directory'));
}

function render_formwise_embed(string $url, string $title, bool $defer = false): string
{
    $source = $defer ? 'about:blank' : $url;
    $deferred = $defer ? ' data-src="' . esc_url($url) . '" data-bdd-formwise-deferred="1"' : '';
    return sprintf(
        '<div class="bdd-formwise"><iframe src="%1$s"%2$s title="%3$s" loading="lazy" allow="clipboard-write" referrerpolicy="strict-origin-when-cross-origin" style="width:100%%;height:700px;border:0;border-radius:12px"></iframe></div>',
        esc_url($source),
        $deferred,
        esc_attr($title)
    );
}

function register_admin_preview(): void
{
    add_management_page(
        __('BrandDad Directory Preview', 'branddad-directory'),
        __('Directory Preview', 'branddad-directory'),
        'manage_options',
        'branddad-directory-preview',
        __NAMESPACE__ . '\render_admin_preview'
    );
}

function render_admin_preview(): void
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to view this preview.', 'branddad-directory'));
    }

    $public_enabled = is_public_redesign_enabled();
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('BrandDad Directory Preview', 'branddad-directory'); ?></h1>
        <p><strong><?php esc_html_e('Public homepage:', 'branddad-directory'); ?></strong>
            <?php echo esc_html($public_enabled ? __('redesign enabled', 'branddad-directory') : __('unchanged (safe staging mode)', 'branddad-directory')); ?>
        </p>
        <p><?php esc_html_e('This preview is visible only to WordPress administrators and does not publish the redesign.', 'branddad-directory'); ?></p>
        <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
            <input type="hidden" name="action" value="branddad_directory_toggle">
            <input type="hidden" name="enabled" value="<?php echo esc_attr($public_enabled ? '0' : '1'); ?>">
            <?php wp_nonce_field('branddad_directory_toggle'); ?>
            <?php submit_button(
                $public_enabled ? __('Disable Directory redesign', 'branddad-directory') : __('Publish Directory redesign', 'branddad-directory'),
                $public_enabled ? 'secondary' : 'primary',
                'submit',
                false
            ); ?>
        </form>
        <h2><?php esc_html_e('FormWise status', 'branddad-directory'); ?></h2>
        <ul>
            <li><a href="<?php echo esc_url(FORMWISE_SALES_URL); ?>" target="_blank" rel="noopener noreferrer">BrandDad Directory Assistant</a></li>
            <li><a href="<?php echo esc_url(FORMWISE_STUDIO_URL); ?>" target="_blank" rel="noopener noreferrer">BrandDad AI Studio</a></li>
            <li><a href="<?php echo esc_url(FORMWISE_LEAD_URL); ?>" target="_blank" rel="noopener noreferrer">BrandDad Consented Lead Capture</a></li>
        </ul>
        <p><?php esc_html_e('Opening these links is optional. This screen does not run a FormWise tool or spend credits.', 'branddad-directory'); ?></p>
    </div>
    <?php

    echo render_home(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

function handle_directory_toggle(): void
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to change this setting.', 'branddad-directory'));
    }

    check_admin_referer('branddad_directory_toggle');
    $enabled = isset($_POST['enabled']) && sanitize_text_field(wp_unslash($_POST['enabled'])) === '1';
    update_option(ENABLE_OPTION, $enabled ? '1' : '0', false);

    wp_safe_redirect(admin_url('tools.php?page=branddad-directory-preview&updated=1'));
    exit;
}

/** @return array<int, array{id:int,label:string}> */
function home_search_locations(): array
{
    $cache_key = 'bdd_home_search_locations_v2';
    $cached = get_option($cache_key, null);
    if (is_array($cached)) {
        return $cached;
    }
    if (!taxonomy_exists('at_biz_dir-location')) {
        return [];
    }
    $terms = get_terms(['taxonomy' => 'at_biz_dir-location', 'hide_empty' => true, 'number' => 120, 'orderby' => 'name', 'order' => 'ASC']);
    if (is_wp_error($terms) || !is_array($terms)) {
        return [];
    }
    $options = [];
    $seen_labels = [];
    foreach ($terms as $term) {
        $parts = [(string) $term->name];
        $parent_id = absint($term->parent);
        $seen = [];
        while ($parent_id > 0 && !isset($seen[$parent_id]) && count($parts) < 3) {
            $seen[$parent_id] = true;
            $parent = get_term($parent_id, 'at_biz_dir-location');
            if (!$parent instanceof \WP_Term) {
                break;
            }
            $parts[] = (string) $parent->name;
            $parent_id = absint($parent->parent);
        }
        $label = implode(', ', $parts);
        $label_key = function_exists('mb_strtolower') ? mb_strtolower($label, 'UTF-8') : strtolower($label);
        if (isset($seen_labels[$label_key])) {
            continue;
        }
        $seen_labels[$label_key] = true;
        $options[] = ['id' => absint($term->term_id), 'label' => $label];
    }
    usort($options, static fn (array $left, array $right): int => strcasecmp($left['label'], $right['label']));
    update_option($cache_key, $options, false);
    return $options;
}

function home_published_listing_count(): int
{
    $cache_key = 'bdd_home_published_listing_count_v1';
    $cached = get_option($cache_key, null);
    if (is_numeric($cached)) {
        return max(0, (int) $cached);
    }
    $counts = wp_count_posts('at_biz_dir');
    $count = isset($counts->publish) ? max(0, (int) $counts->publish) : 0;
    update_option($cache_key, $count, false);
    return $count;
}

function render_home(): string
{
    wp_enqueue_style('branddad-directory-experience');
    wp_enqueue_script('branddad-directory-finder');
    wp_enqueue_script('branddad-directory-assistant-dialog');
    wp_localize_script('branddad-directory-finder', 'BrandDadFinder', [
        'endpoint' => esc_url_raw(rest_url('branddad-directory/v1/find')),
        'geoEndpoint' => esc_url_raw(rest_url('branddad-directory/v1/geo')),
        'browseUrl' => esc_url_raw(home_url('/all-listings/')),
    ]);

    $search_url = apply_filters('branddad_directory_search_url', home_url('/search-result/'));
    $business_url = apply_filters('branddad_directory_businesses_url', home_url('/all-listings/'));
    $events_url = apply_filters('branddad_directory_events_url', add_query_arg('directory_type', 'events', home_url('/all-listings/')));
    $jobs_url = apply_filters('branddad_directory_jobs_url', add_query_arg('directory_type', 'jobs-careers', home_url('/all-listings/')));
    $classifieds_url = apply_filters('branddad_directory_classifieds_url', add_query_arg('directory_type', 'classifieds', home_url('/all-listings/')));
    $owner_url = apply_filters('branddad_directory_owner_url', home_url('/select-your-plan/'));
    $account_url = apply_filters('branddad_directory_account_url', home_url('/sign-in/'));
    $claim_url = apply_filters('branddad_directory_claim_url', home_url('/claim-your-business-listing-branddad-directory/'));
    $locations_url = apply_filters('branddad_directory_locations_url', home_url('/all-locations/'));
    $categories_url = apply_filters('branddad_directory_categories_url', home_url('/all-categories/'));
    $how_url = home_url('/#bdd-how-title');
    $plans_url = home_url('/select-your-plan/#bdd-current-plans');
    $dashboard_url = home_url('/dashboard/');
    $help_url = home_url('/contact-us/');
    $ai_url = apply_filters('branddad_directory_ai_url', '#bdd-ai');
    $add_listing_url = apply_filters('branddad_directory_add_listing_url', home_url('/add-listing/'));
    $submission_urls = [
        'business' => $add_listing_url,
        'events' => add_query_arg('directory_type', 'events', $add_listing_url),
        'jobs' => add_query_arg('directory_type', 'jobs-careers', $add_listing_url),
        'classifieds' => add_query_arg('directory_type', 'classifieds', $add_listing_url),
    ];

    $categories = get_business_categories();
    $articles = apply_filters('branddad_directory_home_articles', []);
    $published_listing_count = home_published_listing_count();
    $quick_locations = home_search_locations();

    ob_start();
    ?>
    <div class="bdd" id="bdd-top">
        <a class="bdd-skip" href="#bdd-main"><?php esc_html_e('Skip to content', 'branddad-directory'); ?></a>

        <header class="bdd-header" aria-label="BrandDad Directory">
            <div class="bdd-shell bdd-header__inner">
                <a class="bdd-brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="BrandDad Directory home">
                    <span class="bdd-brand__mark" aria-hidden="true">BD</span>
                    <span class="bdd-brand__name">BrandDad <strong>Directory</strong></span>
                </a>

                <nav class="bdd-nav" aria-label="Primary navigation">
                    <details class="bdd-nav-menu">
                        <summary>Businesses</summary>
                        <div class="bdd-nav-menu__panel">
                            <a href="<?php echo esc_url($business_url); ?>">Find a Business</a>
                            <a href="<?php echo esc_url($categories_url); ?>">Browse Categories</a>
                            <a href="<?php echo esc_url($locations_url); ?>">Explore Locations</a>
                            <span class="bdd-nav-menu__disabled" aria-disabled="true" title="Available after online service areas are verified">Online &amp; Worldwide</span>
                            <span class="bdd-nav-menu__disabled" aria-disabled="true" title="Available after featured status is verified">Featured Businesses</span>
                        </div>
                    </details>
                    <a href="<?php echo esc_url($events_url); ?>">Events</a>
                    <a href="<?php echo esc_url($jobs_url); ?>">Jobs</a>
                    <a href="<?php echo esc_url($classifieds_url); ?>">Classifieds</a>
                    <details class="bdd-nav-menu">
                        <summary>For Businesses</summary>
                        <div class="bdd-nav-menu__panel bdd-nav-menu__panel--right">
                            <a href="<?php echo esc_url($submission_urls['business']); ?>">Add Your Business</a>
                            <a href="<?php echo esc_url($claim_url); ?>">Claim Your Business</a>
                            <a href="<?php echo esc_url($how_url); ?>">How It Works</a>
                            <a href="<?php echo esc_url($plans_url); ?>">Plans &amp; Features</a>
                            <a href="<?php echo esc_url($dashboard_url); ?>">Business Dashboard</a>
                            <a href="<?php echo esc_url($help_url); ?>">Help Center</a>
                        </div>
                    </details>
                </nav>

                <div class="bdd-header__actions">
                    <a class="bdd-icon-link" href="#bdd-search" aria-label="Search">⌕</a>
                    <a class="bdd-icon-link" href="<?php echo esc_url($account_url); ?>" aria-label="Sign in">○</a>
                    <details class="bdd-add-menu">
                        <summary class="bdd-button bdd-button--small">Add Listing</summary>
                        <nav aria-label="Add listing options">
                            <a href="<?php echo esc_url($submission_urls['business']); ?>">Add a Business</a>
                            <a href="<?php echo esc_url($submission_urls['events']); ?>">Post an Event</a>
                            <a href="<?php echo esc_url($submission_urls['jobs']); ?>">Post a Job</a>
                            <a href="<?php echo esc_url($submission_urls['classifieds']); ?>">Post a Classified</a>
                        </nav>
                    </details>
                    <details class="bdd-mobile-menu">
                        <summary aria-label="Open navigation">☰</summary>
                        <nav aria-label="Mobile navigation">
                            <details class="bdd-mobile-menu__group"><summary>Businesses</summary><div>
                                <a href="<?php echo esc_url($business_url); ?>">Find a Business</a>
                                <a href="<?php echo esc_url($categories_url); ?>">Browse Categories</a>
                                <a href="<?php echo esc_url($locations_url); ?>">Explore Locations</a>
                                <span class="bdd-nav-menu__disabled" aria-disabled="true">Online &amp; Worldwide — data verification pending</span>
                                <span class="bdd-nav-menu__disabled" aria-disabled="true">Featured Businesses — data verification pending</span>
                            </div></details>
                            <a href="<?php echo esc_url($events_url); ?>">Events</a>
                            <a href="<?php echo esc_url($jobs_url); ?>">Jobs</a>
                            <a href="<?php echo esc_url($classifieds_url); ?>">Classifieds</a>
                            <details class="bdd-mobile-menu__group"><summary>For Businesses</summary><div>
                                <a href="<?php echo esc_url($submission_urls['business']); ?>">Add Your Business</a>
                                <a href="<?php echo esc_url($claim_url); ?>">Claim Your Business</a>
                                <a href="<?php echo esc_url($how_url); ?>">How It Works</a>
                                <a href="<?php echo esc_url($plans_url); ?>">Plans &amp; Features</a>
                                <a href="<?php echo esc_url($dashboard_url); ?>">Business Dashboard</a>
                                <a href="<?php echo esc_url($help_url); ?>">Help Center</a>
                            </div></details>
                            <a href="<?php echo esc_url($account_url); ?>">Sign In</a>
                            <strong class="bdd-mobile-menu__label">Add a listing</strong>
                            <a href="<?php echo esc_url($submission_urls['business']); ?>">Add a Business</a>
                            <a href="<?php echo esc_url($submission_urls['events']); ?>">Post an Event</a>
                            <a href="<?php echo esc_url($submission_urls['jobs']); ?>">Post a Job</a>
                            <a href="<?php echo esc_url($submission_urls['classifieds']); ?>">Post a Classified</a>
                        </nav>
                    </details>
                </div>
            </div>
        </header>

        <main id="bdd-main">
            <section class="bdd-hero" aria-labelledby="bdd-title">
                <div class="bdd-shell bdd-hero__inner">
                    <p class="bdd-eyebrow">Find it. Contact it. Done.</p>
                    <h1 id="bdd-title">Find What You Need Near You—Fast.</h1>
                    <p class="bdd-lede">Choose your location, tell us what you need, and see real businesses, events, jobs, and local listings. When a business has WhatsApp, you can message it with one tap.</p>

                    <div class="bdd-quick-search bdd-quick-search--primary" id="bdd-search">
                        <p class="bdd-home-guide__step">Start here</p>
                        <form class="bdd-search" action="<?php echo esc_url($search_url); ?>" method="get" role="search" data-bdd-quick-search>
                            <div class="bdd-field bdd-field--wide"><label for="bdd-query">What do you need?</label><input id="bdd-query" name="q" type="search" maxlength="120" autocomplete="off" placeholder="Restaurant, plumber, job, event…" required data-bdd-quick-query></div>
                            <div class="bdd-field"><label for="bdd-location">Where?</label><select id="bdd-location" name="in_loc" required data-bdd-quick-location><option value="">Choose your city or area</option><?php foreach ($quick_locations as $location) : ?><option value="<?php echo esc_attr((string) $location['id']); ?>"><?php echo esc_html($location['label']); ?></option><?php endforeach; ?></select></div>
                            <div class="bdd-field"><label for="bdd-type">What kind of result?</label><select id="bdd-type" name="directory_type" required data-bdd-quick-type><option value="businesses" selected>Businesses</option><option value="events">Events</option><option value="jobs-careers">Jobs</option><option value="classifieds">Items for sale</option></select></div>
                            <button class="bdd-button bdd-search__submit" type="submit" data-bdd-quick-submit disabled>Show Me Results</button>
                        </form>
                    </div>

                    <div class="bdd-hero__secondary">
                        <a class="bdd-button bdd-button--secondary" href="<?php echo esc_url($submission_urls['business']); ?>">List My Business</a>
                        <span>Own a business? Put it where nearby customers are already searching.</span>
                    </div>

                    <div class="bdd-trust-strip" aria-label="Directory trust highlights">
                        <?php if ($published_listing_count > 0) : ?><span id="bds-live-listing-total" data-bds-live-stat="listings" data-bds-live-stat-format="phrase"><strong><?php echo esc_html(number_format_i18n($published_listing_count)); ?></strong> live listings</span><?php endif; ?>
                        <span><strong>Real</strong> businesses and listings</span>
                        <span><strong>Free</strong> to search</span>
                    </div>
                </div>
            </section>

            <section class="bdd-section" aria-labelledby="bdd-area-title">
                <div class="bdd-shell">
                    <div class="bdd-section__heading">
                        <div>
                            <p class="bdd-eyebrow">See what is actually nearby</p>
                            <h2 id="bdd-area-title">Start With Your Location</h2>
                        </div>
                        <a class="bdd-text-link" href="<?php echo esc_url($locations_url); ?>">Browse all locations →</a>
                    </div>
                    <div class="bdd-area-card">
                        <div>
                            <h3>Choose your city or area</h3>
                            <p>We will show you what is available there. We do not mix unrelated cities into your results.</p>
                        </div>
                        <a class="bdd-button bdd-button--secondary" href="<?php echo esc_url($locations_url); ?>">Choose My Location</a>
                    </div>
                </div>
            </section>

            <section class="bdd-section bdd-section--soft-blue" aria-labelledby="bdd-experiences-title">
                <div class="bdd-shell">
                    <div class="bdd-section__heading">
                        <div>
                            <p class="bdd-eyebrow">Pick what you need</p>
                            <h2 id="bdd-experiences-title">What Are You Looking For Today?</h2>
                        </div>
                    </div>
                    <div class="bdd-experience-grid">
                        <?php
                        $experiences = [
                            ['Businesses', 'Find a restaurant, shop, professional, or local service.', $business_url, $submission_urls['business'], 'Find a business', 'List a business'],
                            ['Events', 'See concerts, classes, markets, meetups, and other events near you.', $events_url, $submission_urls['events'], 'Find an event', 'Post an event'],
                            ['Jobs & Careers', 'Look for local, remote, or flexible work.', $jobs_url, $submission_urls['jobs'], 'Find a job', 'Post a job'],
                            ['Classifieds', 'Buy, sell, or discover useful items near you.', $classifieds_url, $submission_urls['classifieds'], 'Browse items', 'Post an item'],
                        ];
                        foreach ($experiences as [$title, $description, $browse_url, $post_url, $browse_label, $post_label]) :
                        ?>
                            <article class="bdd-experience">
                                <h3><?php echo esc_html($title); ?></h3>
                                <p><?php echo esc_html($description); ?></p>
                                <div class="bdd-experience__actions">
                                    <a href="<?php echo esc_url($browse_url); ?>"><?php echo esc_html($browse_label); ?> →</a>
                                    <a href="<?php echo esc_url($post_url); ?>"><?php echo esc_html($post_label); ?></a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <section class="bdd-section" aria-labelledby="bdd-categories-title">
                <div class="bdd-shell">
                    <div class="bdd-section__heading">
                        <div>
                            <p class="bdd-eyebrow">Find a business</p>
                            <h2 id="bdd-categories-title">Choose a Type of Business</h2>
                        </div>
                        <a class="bdd-text-link" href="<?php echo esc_url($categories_url); ?>">View all categories →</a>
                    </div>
                    <div class="bdd-category-grid">
                        <?php foreach ($categories as $category) : ?>
                            <a class="bdd-category" href="<?php echo esc_url($category['url']); ?>">
                                <span class="bdd-category__icon" aria-hidden="true"><?php echo esc_html($category['icon']); ?></span>
                                <span>
                                    <strong><?php echo esc_html($category['name']); ?></strong>
                                    <small>Choose a location first</small>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <section class="bdd-section" aria-labelledby="bdd-featured-title" data-bdd-nearby>
                <div class="bdd-shell">
                    <div class="bdd-section__heading">
                        <div>
                            <p class="bdd-eyebrow">Available in your area</p>
                            <h2 id="bdd-featured-title">Businesses Near You</h2>
                            <p data-bdd-nearby-status aria-live="polite">Finding your approximate city…</p>
                        </div>
                        <a class="bdd-text-link" href="<?php echo esc_url($locations_url); ?>">Choose another location →</a>
                    </div>
                    <div class="bdd-discovery-grid" data-bdd-nearby-results></div>
                    <noscript><div class="bdd-section-panel"><p>Choose a location to see relevant businesses. Listings from unrelated cities are not shown by default.</p><a class="bdd-button bdd-button--secondary" href="<?php echo esc_url($locations_url); ?>">Choose a location</a></div></noscript>
                </div>
            </section>

            <section class="bdd-section bdd-section--tint" aria-labelledby="bdd-nearby-events-title" data-bdd-nearby-events hidden>
                <div class="bdd-shell">
                    <div class="bdd-section__heading">
                        <div>
                            <p class="bdd-eyebrow">Happening nearby</p>
                            <h2 id="bdd-nearby-events-title">Events in Your Current Area</h2>
                            <p data-bdd-nearby-events-status aria-live="polite"></p>
                        </div>
                        <a class="bdd-text-link" href="<?php echo esc_url($events_url); ?>">Explore events →</a>
                    </div>
                    <div class="bdd-discovery-grid" data-bdd-nearby-events-results></div>
                </div>
            </section>

            <section class="bdd-section bdd-section--soft-blue" aria-labelledby="bdd-ai-help-title">
                <div class="bdd-shell">
                    <div class="bdd-ai-panel">
                        <div>
                            <p class="bdd-eyebrow">Free help finding the right option</p>
                            <h2 id="bdd-ai-help-title">Not Sure What to Search For?</h2>
                            <p>Tell the Directory Concierge what you need in your own words. It will ask a few simple questions and show real listings that match.</p>
                            <div class="bdd-ai-capabilities" aria-label="Directory Concierge capabilities"><span>You describe the problem</span><span>We narrow the search</span><span>You choose who to contact</span></div>
                            <p class="bdd-ai-note">It only recommends published Directory listings. If there is no match, it will say so.</p>
                        </div>
                        <div class="bdd-ai-actions"><button class="bdd-button bdd-button--secondary" type="button" data-bdd-ai-open aria-expanded="false" aria-controls="bdd-ai-dialog">Help Me Find It</button></div>
                    </div>
                </div>
            </section>

            <section class="bdd-section" aria-labelledby="bdd-owner-title">
                <div class="bdd-shell">
                    <div class="bdd-owner-card">
                        <div>
                            <p class="bdd-eyebrow">Want more customers to find you?</p>
                            <h2 id="bdd-owner-title">Put Your Business in Front of People Who Are Looking.</h2>
                            <p>People come here to find a place, product, service, event, or job. Your listing shows them what you offer and gives them a clear way to contact you.</p>
                            <ul class="bdd-owner-benefits">
                                <li>Show up in the right city and business category.</li>
                                <li>Add your services, photos, hours, and contact details.</li>
                                <li>Let customers call, visit your website, or message you on WhatsApp.</li>
                            </ul>
                            <p class="bdd-owner-note">No technical skills needed. You control your business information.</p>
                        </div>
                        <div class="bdd-owner-card__actions">
                            <a class="bdd-button" href="<?php echo esc_url($submission_urls['business']); ?>">List My Business</a>
                            <a class="bdd-button bdd-button--ghost" href="<?php echo esc_url($claim_url); ?>">Claim My Existing Listing</a>
                            <a class="bdd-owner-plans" href="<?php echo esc_url($plans_url); ?>">See plans and prices →</a>
                        </div>
                    </div>
                </div>
            </section>

            <section class="bdd-section bdd-section--steps-light" aria-labelledby="bdd-how-title">
                <div class="bdd-shell">
                    <p class="bdd-eyebrow">Three easy steps</p>
                    <h2 id="bdd-how-title">Find What You Need in Minutes</h2>
                    <ol class="bdd-steps">
                        <li><span>1</span><strong>Choose</strong><p>Pick your location and tell us what you are looking for.</p></li>
                        <li><span>2</span><strong>Compare</strong><p>Look at the details and choose the best fit.</p></li>
                        <li><span>3</span><strong>Contact</strong><p>Open the listing and contact the business or listing owner.</p></li>
                    </ol>
                </div>
            </section>

            <section class="bdd-section bdd-section--soft-blue" aria-labelledby="bdd-final-title">
                <div class="bdd-shell">
                    <div class="bdd-owner-card bdd-owner-card--final">
                        <div>
                            <p class="bdd-eyebrow">Ready to start?</p>
                            <h2 id="bdd-final-title">Find What You Need—or Help Customers Find You.</h2>
                            <p>Search the Directory for free. If you own a business, create or claim your listing so the right customers can discover it.</p>
                        </div>
                        <div class="bdd-owner-card__actions">
                            <a class="bdd-button bdd-button--secondary" href="<?php echo esc_url($business_url); ?>">Find a Business</a>
                            <a class="bdd-button" href="<?php echo esc_url($submission_urls['business']); ?>">List My Business</a>
                        </div>
                    </div>
                </div>
            </section>

            <?php if (is_array($articles) && $articles !== []) : ?>
                <section class="bdd-section bdd-section--tint" aria-labelledby="bdd-articles-title">
                    <div class="bdd-shell">
                        <h2 id="bdd-articles-title">From the Blog</h2>
                        <div class="bdd-article-grid">
                            <?php foreach (array_slice($articles, 0, 3) as $article) : ?>
                                <?php echo render_article_card(is_array($article) ? $article : []); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>
            <?php endif; ?>
        </main>

        <?php echo render_directory_assistant_dialog(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

        <?php echo render_directory_footer(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    </div>
    <?php

    return (string) ob_get_clean();
}

/**
 * @return array<int, array{name:string,url:string,count:?int,icon:string}>
 */
function get_business_categories(): array
{
    $cache_key = 'bdd_home_categories_v2';
    $cached = get_option($cache_key, null);
    if (is_array($cached)) {
        return $cached;
    }
    $taxonomy = (string) apply_filters('branddad_directory_category_taxonomy', 'at_biz_dir-category');
    $terms = taxonomy_exists($taxonomy)
        ? get_terms(['taxonomy' => $taxonomy, 'hide_empty' => true, 'number' => 12, 'orderby' => 'count', 'order' => 'DESC'])
        : [];

    if (!is_wp_error($terms) && is_array($terms) && $terms !== []) {
        $categories = array_values(array_map(static function ($term) use ($taxonomy): array {
            $url = get_term_link($term, $taxonomy);

            return [
                'name' => (string) $term->name,
                'url' => is_wp_error($url) ? home_url('/categories/') : (string) $url,
                'count' => isset($term->count) ? (int) $term->count : null,
                'icon' => category_icon((string) $term->name),
            ];
        }, $terms));
        update_option($cache_key, $categories, false);
        return $categories;
    }

    $fallbacks = [
        'Food & Beverage', 'Health & Wellness', 'Beauty & Personal Care',
        'Home & Local Services', 'Professional Services', 'Shopping & Retail',
        'Automotive', 'Travel & Hospitality', 'Real Estate', 'Education & Training',
        'Entertainment & Nightlife', 'Digital & Online Services',
    ];

    $categories = array_map(static function (string $name): array {
        return [
            'name' => $name,
            'url' => add_query_arg('category', $name, home_url('/all-listings/')),
            'count' => null,
            'icon' => category_icon($name),
        ];
    }, $fallbacks);
    update_option($cache_key, $categories, false);
    return $categories;
}

function category_icon(string $name): string
{
    $value = strtolower($name);

    return match (true) {
        str_contains($value, 'food'), str_contains($value, 'restaurant') => '⌁',
        str_contains($value, 'health'), str_contains($value, 'wellness') => '✚',
        str_contains($value, 'beauty') => '✦',
        str_contains($value, 'home'), str_contains($value, 'local') => '⌂',
        str_contains($value, 'professional') => '▣',
        str_contains($value, 'shop'), str_contains($value, 'retail') => '◇',
        str_contains($value, 'auto') => '◉',
        str_contains($value, 'travel'), str_contains($value, 'hotel') => '⌖',
        str_contains($value, 'real estate') => '▥',
        str_contains($value, 'education') => '□',
        str_contains($value, 'entertainment') => '☆',
        str_contains($value, 'digital') => '⌘',
        default => '•',
    };
}

/** @param array<string, mixed> $item */
function render_discovery_card(array $item): string
{
    $title = sanitize_text_field((string) ($item['title'] ?? ''));
    $url = esc_url((string) ($item['url'] ?? '#'));
    $type = sanitize_text_field((string) ($item['type'] ?? 'Discovery'));
    $meta = sanitize_text_field((string) ($item['meta'] ?? ''));
    $image = esc_url((string) ($item['image'] ?? ''));
    $normalized_type = strtolower($type);
    $action_label = match (true) {
        str_contains($normalized_type, 'event') => 'View Event',
        str_contains($normalized_type, 'job'), str_contains($normalized_type, 'career') => 'View Job',
        str_contains($normalized_type, 'classified') => 'View Listing',
        default => 'View Business',
    };
    $placeholder = match ($action_label) {
        'View Event' => 'EV',
        'View Job' => 'JB',
        'View Listing' => 'CL',
        default => 'BD',
    };

    if ($title === '') {
        return '';
    }

    $media = $image !== ''
        ? sprintf('<img class="bdd-discovery__image" src="%1$s" alt="" loading="lazy" decoding="async">', $image)
        : sprintf('<span class="bdd-discovery__placeholder" aria-hidden="true">%s</span>', esc_html($placeholder));

    return sprintf(
        '<article class="bdd-discovery">%1$s<div class="bdd-discovery__body"><small>%2$s</small><h3>%3$s</h3><p>%4$s</p><a class="bdd-discovery__action" href="%5$s">%6$s</a></div></article>',
        $media,
        esc_html($type),
        esc_html($title),
        esc_html($meta),
        $url,
        esc_html($action_label)
    );
}

/** @param array<string, mixed> $article */
function render_article_card(array $article): string
{
    $title = sanitize_text_field((string) ($article['title'] ?? ''));
    $url = esc_url((string) ($article['url'] ?? '#'));
    $excerpt = sanitize_text_field((string) ($article['excerpt'] ?? ''));

    if ($title === '') {
        return '';
    }

    return sprintf(
        '<article class="bdd-article"><h3>%1$s</h3><p>%2$s</p><a href="%3$s">Read article →</a></article>',
        esc_html($title),
        esc_html($excerpt),
        $url
    );
}

