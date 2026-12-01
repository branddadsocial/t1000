<?php

declare(strict_types=1);

namespace BrandDad\DirectoryExperience;

if (!defined('ABSPATH')) {
    exit;
}

const STRIPE_API_BASE = 'https://api.stripe.com/v1/';
const STRIPE_ACCOUNT_META = '_bdd_stripe_account_id';
const STRIPE_CONNECTED_META = '_bdd_stripe_charges_enabled';
const TICKETING_SCHEMA_VERSION = '2';

add_action('rest_api_init', __NAMESPACE__ . '\\register_ticketing_routes');
add_action('init', __NAMESPACE__ . '\\maybe_install_ticketing_schema', 5);

/** @return array{inventory:string,holds:string,orders:string,events:string} */
function ticketing_tables(): array
{
    global $wpdb;

    return [
        'inventory' => $wpdb->prefix . 'bdd_ticket_inventory',
        'holds' => $wpdb->prefix . 'bdd_ticket_holds',
        'orders' => $wpdb->prefix . 'bdd_ticket_orders',
        'events' => $wpdb->prefix . 'bdd_stripe_events',
    ];
}

function maybe_install_ticketing_schema(): void
{
    if ((string) get_option('bdd_ticketing_schema_version', '') === TICKETING_SCHEMA_VERSION) {
        return;
    }

    global $wpdb;
    $tables = ticketing_tables();
    $charset = $wpdb->get_charset_collate();
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    dbDelta("CREATE TABLE {$tables['inventory']} (
        event_id bigint(20) unsigned NOT NULL,
        capacity int(10) unsigned NOT NULL DEFAULT 0,
        sold int(10) unsigned NOT NULL DEFAULT 0,
        reserved int(10) unsigned NOT NULL DEFAULT 0,
        updated_at datetime NOT NULL,
        PRIMARY KEY  (event_id)
    ) ENGINE=InnoDB {$charset};");
    dbDelta("CREATE TABLE {$tables['holds']} (
        hold_token char(64) NOT NULL,
        event_id bigint(20) unsigned NOT NULL,
        quantity smallint(5) unsigned NOT NULL,
        unit_amount int(10) unsigned NOT NULL,
        currency char(3) NOT NULL,
        stripe_session_id varchar(255) NULL,
        status varchar(20) NOT NULL DEFAULT 'reserved',
        expires_at datetime NOT NULL,
        created_at datetime NOT NULL,
        updated_at datetime NOT NULL,
        PRIMARY KEY  (hold_token),
        UNIQUE KEY stripe_session_id (stripe_session_id),
        KEY event_status_expiry (event_id,status,expires_at)
    ) ENGINE=InnoDB {$charset};");
    dbDelta("CREATE TABLE {$tables['orders']} (
        stripe_session_id varchar(255) NOT NULL,
        stripe_payment_intent_id varchar(255) NULL,
        event_id bigint(20) unsigned NOT NULL,
        quantity smallint(5) unsigned NOT NULL,
        status varchar(20) NOT NULL,
        created_at datetime NOT NULL,
        updated_at datetime NOT NULL,
        PRIMARY KEY  (stripe_session_id),
        KEY payment_intent (stripe_payment_intent_id),
        KEY event_status (event_id,status)
    ) ENGINE=InnoDB {$charset};");
    dbDelta("CREATE TABLE {$tables['events']} (
        provider_event_id varchar(255) NOT NULL,
        event_type varchar(100) NOT NULL,
        processed_at datetime NOT NULL,
        PRIMARY KEY  (provider_event_id)
    ) ENGINE=InnoDB {$charset};");

    $required = array_values($tables);
    foreach ($required as $table) {
        $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)));
        if ($found !== $table) {
            return;
        }
    }
    update_option('bdd_ticketing_schema_version', TICKETING_SCHEMA_VERSION, false);
}

function register_ticketing_routes(): void
{
    register_rest_route('branddad-directory/v1', '/connect/status', [
        'methods' => 'GET',
        'callback' => __NAMESPACE__ . '\\connect_status',
        'permission_callback' => __NAMESPACE__ . '\\ticketing_logged_in',
    ]);
    register_rest_route('branddad-directory/v1', '/connect/onboard', [
        'methods' => 'POST',
        'callback' => __NAMESPACE__ . '\\connect_onboard',
        'permission_callback' => __NAMESPACE__ . '\\ticketing_logged_in',
    ]);
    register_rest_route('branddad-directory/v1', '/tickets/checkout', [
        'methods' => 'POST',
        'callback' => __NAMESPACE__ . '\\create_ticket_checkout',
        'permission_callback' => '__return_true',
        'args' => [
            'event_id' => ['required' => true, 'type' => 'integer', 'minimum' => 1, 'sanitize_callback' => 'absint'],
            'quantity' => ['required' => false, 'type' => 'integer', 'minimum' => 1, 'maximum' => 10, 'default' => 1, 'sanitize_callback' => 'absint'],
        ],
    ]);
    register_rest_route('branddad-directory/v1', '/stripe/webhook', [
        'methods' => 'POST',
        'callback' => __NAMESPACE__ . '\\stripe_webhook',
        'permission_callback' => '__return_true',
    ]);
}

function ticketing_logged_in(): bool
{
    return is_user_logged_in() && current_user_can('read');
}

function stripe_secret(string $constant): string
{
    return defined($constant) ? trim((string) constant($constant)) : '';
}

function stripe_mode(): string
{
    $mode = defined('BDD_STRIPE_MODE') ? sanitize_key((string) BDD_STRIPE_MODE) : 'live';
    return in_array($mode, ['test', 'live'], true) ? $mode : 'disabled';
}

function stripe_api_secret(): string
{
    $mode = stripe_mode();
    if ($mode === 'test') {
        $secret = stripe_secret('BDD_STRIPE_CONNECT_TEST_SECRET_KEY');
        return str_starts_with($secret, 'rk_test_') ? $secret : '';
    }
    if ($mode === 'live') {
        $secret = stripe_secret('BDD_STRIPE_CONNECT_SECRET_KEY');
        return str_starts_with($secret, 'rk_live_') ? $secret : '';
    }
    return '';
}

function stripe_webhook_secret(): string
{
    return stripe_mode() === 'test'
        ? stripe_secret('BDD_STRIPE_CONNECT_TEST_WEBHOOK_SECRET')
        : stripe_secret('BDD_STRIPE_CONNECT_WEBHOOK_SECRET');
}

function ticketing_rate_limit(string $bucket, int $limit): bool
{
    $principal = is_user_logged_in()
        ? 'user:' . (string) get_current_user_id()
        : 'ip:' . sanitize_text_field((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $key = 'bdd_ticket_' . hash('sha256', wp_salt('nonce') . '|' . $bucket . '|' . $principal);
    $count = (int) get_transient($key);
    if ($count >= $limit) {
        return false;
    }
    set_transient($key, $count + 1, MINUTE_IN_SECONDS);
    return true;
}

function stripe_request(string $path, array $body = [], string $idempotency_key = ''): array|\WP_Error
{
    $secret = stripe_api_secret();
    if ($secret === '') {
        return new \WP_Error('bdd_stripe_unavailable', 'Ticket payments are not configured.', ['status' => 503]);
    }
    $headers = ['Authorization' => 'Bearer ' . $secret];
    if ($idempotency_key !== '') {
        $headers['Idempotency-Key'] = $idempotency_key;
    }
    $response = wp_remote_post(STRIPE_API_BASE . ltrim($path, '/'), [
        'timeout' => 20,
        'redirection' => 0,
        'headers' => $headers,
        'body' => $body,
    ]);
    if (is_wp_error($response)) {
        return new \WP_Error('bdd_stripe_network', 'The payment service is temporarily unavailable.', ['status' => 502]);
    }
    $status = (int) wp_remote_retrieve_response_code($response);
    $decoded = json_decode((string) wp_remote_retrieve_body($response), true);
    if ($status < 200 || $status >= 300 || !is_array($decoded)) {
        return new \WP_Error('bdd_stripe_error', 'The payment service could not complete the request.', ['status' => 502]);
    }
    return $decoded;
}

function connect_status(): \WP_REST_Response
{
    $user_id = get_current_user_id();
    return new \WP_REST_Response([
        'configured' => stripe_api_secret() !== '',
        'mode' => stripe_mode(),
        'connected' => (bool) get_user_meta($user_id, STRIPE_CONNECTED_META, true),
        'account' => get_user_meta($user_id, STRIPE_ACCOUNT_META, true) !== '' ? 'linked' : 'not_linked',
    ]);
}

function connect_onboard(): \WP_REST_Response|\WP_Error
{
    if (!ticketing_rate_limit('onboard', 5)) {
        return new \WP_Error('bdd_rate_limited', 'Please wait before requesting another onboarding link.', ['status' => 429]);
    }
    $user_id = get_current_user_id();
    $account_id = sanitize_text_field((string) get_user_meta($user_id, STRIPE_ACCOUNT_META, true));
    if ($account_id === '') {
        $user = wp_get_current_user();
        $account = stripe_request('accounts', [
            'type' => 'express',
            'country' => 'MX',
            'email' => sanitize_email($user->user_email),
            'capabilities[card_payments][requested]' => 'true',
            'capabilities[transfers][requested]' => 'true',
            'metadata[wordpress_user_id]' => (string) $user_id,
        ]);
        if (is_wp_error($account)) {
            return $account;
        }
        $account_id = sanitize_text_field((string) ($account['id'] ?? ''));
        if (!preg_match('/^acct_[A-Za-z0-9]+$/', $account_id)) {
            return new \WP_Error('bdd_stripe_account', 'A connected account could not be created.', ['status' => 502]);
        }
        update_user_meta($user_id, STRIPE_ACCOUNT_META, $account_id);
    }
    $return_url = home_url('/dashboard/?bdd_connect=return');
    $link = stripe_request('account_links', [
        'account' => $account_id,
        'refresh_url' => home_url('/dashboard/?bdd_connect=refresh'),
        'return_url' => $return_url,
        'type' => 'account_onboarding',
    ]);
    if (is_wp_error($link)) {
        return $link;
    }
    $url = esc_url_raw((string) ($link['url'] ?? ''));
    if (!str_starts_with($url, 'https://connect.stripe.com/')) {
        return new \WP_Error('bdd_stripe_link', 'A secure onboarding link could not be created.', ['status' => 502]);
    }
    return new \WP_REST_Response(['url' => $url]);
}

function is_event_listing(\WP_Post $post): bool
{
    $values = [
        get_post_meta($post->ID, '_directory_type', true),
        get_post_meta($post->ID, 'directory_type', true),
        get_post_meta($post->ID, '_atbdp_listing_type', true),
    ];
    $matched = in_array('events', array_map('sanitize_key', $values), true);
    return (bool) apply_filters('branddad_directory_is_event_listing', $matched, $post);
}

function ticketing_schema_ready(): bool
{
    return (string) get_option('bdd_ticketing_schema_version', '') === TICKETING_SCHEMA_VERSION;
}

function ticketing_transaction(callable $operation): mixed
{
    global $wpdb;
    if ($wpdb->query('START TRANSACTION') === false) {
        return new \WP_Error('bdd_inventory_unavailable', 'Ticket inventory is temporarily unavailable.', ['status' => 503]);
    }
    try {
        $result = $operation();
        if (is_wp_error($result)) {
            $wpdb->query('ROLLBACK');
            return $result;
        }
        if ($wpdb->query('COMMIT') === false) {
            $wpdb->query('ROLLBACK');
            return new \WP_Error('bdd_inventory_unavailable', 'Ticket inventory is temporarily unavailable.', ['status' => 503]);
        }
        return $result;
    } catch (\Throwable $error) {
        $wpdb->query('ROLLBACK');
        return new \WP_Error('bdd_inventory_unavailable', 'Ticket inventory is temporarily unavailable.', ['status' => 503]);
    }
}

function release_expired_event_holds(int $event_id): bool
{
    global $wpdb;
    $tables = ticketing_tables();
    $now = current_time('mysql', true);
    $expired_rows = $wpdb->get_col($wpdb->prepare(
        "SELECT quantity FROM {$tables['holds']} WHERE event_id=%d AND status='reserved' AND expires_at<=%s FOR UPDATE",
        $event_id,
        $now
    ));
    $expired = array_sum(array_map('absint', is_array($expired_rows) ? $expired_rows : []));
    if ($expired < 1) {
        return true;
    }
    $updated = $wpdb->query($wpdb->prepare(
        "UPDATE {$tables['holds']} SET status='released',updated_at=%s WHERE event_id=%d AND status='reserved' AND expires_at<=%s",
        $now,
        $event_id,
        $now
    ));
    if ($updated === false) {
        return false;
    }
    return $wpdb->query($wpdb->prepare(
        "UPDATE {$tables['inventory']} SET reserved=GREATEST(0,reserved-%d),updated_at=%s WHERE event_id=%d",
        $expired,
        $now,
        $event_id
    )) !== false;
}

function reserve_ticket_inventory(int $event_id, int $capacity, int $quantity, int $unit_amount, string $currency, string $hold_token, int $expires_timestamp): bool|\WP_Error
{
    global $wpdb;
    $tables = ticketing_tables();
    $now = current_time('mysql', true);
    $expires = gmdate('Y-m-d H:i:s', $expires_timestamp);

    return ticketing_transaction(static function () use ($wpdb, $tables, $event_id, $capacity, $quantity, $unit_amount, $currency, $hold_token, $now, $expires) {
        $inserted = $wpdb->query($wpdb->prepare(
            "INSERT IGNORE INTO {$tables['inventory']} (event_id,capacity,sold,reserved,updated_at) VALUES (%d,%d,0,0,%s)",
            $event_id,
            $capacity,
            $now
        ));
        if ($inserted === false || !release_expired_event_holds($event_id)) {
            return new \WP_Error('bdd_inventory_unavailable', 'Ticket inventory is temporarily unavailable.', ['status' => 503]);
        }
        $locked = $wpdb->get_row($wpdb->prepare(
            "SELECT capacity,sold,reserved FROM {$tables['inventory']} WHERE event_id=%d FOR UPDATE",
            $event_id
        ), ARRAY_A);
        if (!is_array($locked)) {
            return new \WP_Error('bdd_inventory_unavailable', 'Ticket inventory is temporarily unavailable.', ['status' => 503]);
        }
        $committed = (int) $locked['sold'] + (int) $locked['reserved'];
        if ($capacity < $committed || ($committed + $quantity) > $capacity) {
            return new \WP_Error('bdd_ticket_unavailable', 'The requested tickets are not available.', ['status' => 409]);
        }
        $reserved = $wpdb->query($wpdb->prepare(
            "UPDATE {$tables['inventory']} SET capacity=%d,reserved=reserved+%d,updated_at=%s WHERE event_id=%d AND sold+reserved+%d<=%d",
            $capacity,
            $quantity,
            $now,
            $event_id,
            $quantity,
            $capacity
        ));
        if ($reserved !== 1) {
            return new \WP_Error('bdd_ticket_unavailable', 'The requested tickets are not available.', ['status' => 409]);
        }
        $hold = $wpdb->query($wpdb->prepare(
            "INSERT INTO {$tables['holds']} (hold_token,event_id,quantity,unit_amount,currency,status,expires_at,created_at,updated_at) VALUES (%s,%d,%d,%d,%s,'reserved',%s,%s,%s)",
            $hold_token,
            $event_id,
            $quantity,
            $unit_amount,
            $currency,
            $expires,
            $now,
            $now
        ));
        if ($hold !== 1) {
            return new \WP_Error('bdd_inventory_unavailable', 'Ticket inventory is temporarily unavailable.', ['status' => 503]);
        }
        return true;
    });
}

function release_ticket_hold(string $hold_token): bool
{
    global $wpdb;
    $tables = ticketing_tables();
    $now = current_time('mysql', true);
    $result = ticketing_transaction(static function () use ($wpdb, $tables, $hold_token, $now) {
        $hold = $wpdb->get_row($wpdb->prepare(
            "SELECT event_id,quantity,status FROM {$tables['holds']} WHERE hold_token=%s FOR UPDATE",
            $hold_token
        ), ARRAY_A);
        if (!is_array($hold) || $hold['status'] !== 'reserved') {
            return true;
        }
        if ($wpdb->query($wpdb->prepare(
            "UPDATE {$tables['holds']} SET status='released',updated_at=%s WHERE hold_token=%s AND status='reserved'",
            $now,
            $hold_token
        )) !== 1) {
            return new \WP_Error('bdd_inventory_unavailable', 'Ticket inventory is temporarily unavailable.');
        }
        if ($wpdb->query($wpdb->prepare(
            "UPDATE {$tables['inventory']} SET reserved=GREATEST(0,reserved-%d),updated_at=%s WHERE event_id=%d",
            (int) $hold['quantity'],
            $now,
            (int) $hold['event_id']
        )) === false) {
            return new \WP_Error('bdd_inventory_unavailable', 'Ticket inventory is temporarily unavailable.');
        }
        return true;
    });
    return $result === true;
}

function create_ticket_checkout(\WP_REST_Request $request): \WP_REST_Response|\WP_Error
{
    if (!defined('BDD_STRIPE_TICKETING_ENABLED') || BDD_STRIPE_TICKETING_ENABLED !== true || stripe_api_secret() === '' || stripe_webhook_secret() === '' || !ticketing_schema_ready()) {
        return new \WP_Error('bdd_ticketing_unavailable', 'Native ticket checkout is not available yet.', ['status' => 503]);
    }
    if (!ticketing_rate_limit('checkout', 10)) {
        return new \WP_Error('bdd_rate_limited', 'Please wait before starting another checkout.', ['status' => 429]);
    }
    foreach ([$request->get_json_params(), $request->get_body_params()] as $supplied) {
        if (is_array($supplied) && array_diff(array_keys($supplied), ['event_id', 'quantity']) !== []) {
            return new \WP_Error('bdd_invalid_request', 'The checkout request is invalid.', ['status' => 400]);
        }
    }
    $event = get_post((int) $request['event_id']);
    if (!$event instanceof \WP_Post || $event->post_type !== 'at_biz_dir' || $event->post_status !== 'publish' || !is_event_listing($event)) {
        return new \WP_Error('bdd_event_not_found', 'This event is not available for ticket checkout.', ['status' => 404]);
    }
    $owner_id = (int) $event->post_author;
    $account_id = sanitize_text_field((string) get_user_meta($owner_id, STRIPE_ACCOUNT_META, true));
    if (!preg_match('/^acct_[A-Za-z0-9]+$/', $account_id) || !get_user_meta($owner_id, STRIPE_CONNECTED_META, true)) {
        return new \WP_Error('bdd_organizer_unavailable', 'The organizer is not ready to accept native ticket payments.', ['status' => 409]);
    }
    $amount = absint(get_post_meta($event->ID, '_bdd_ticket_price_minor', true));
    $currency = strtolower(sanitize_key((string) get_post_meta($event->ID, '_bdd_ticket_currency', true)));
    $capacity = absint(get_post_meta($event->ID, '_bdd_ticket_capacity', true));
    $quantity = max(1, min(10, absint($request['quantity'])));
    if ($amount < 100 || !in_array($currency, ['mxn', 'usd'], true) || $capacity < 1) {
        return new \WP_Error('bdd_ticket_unavailable', 'The requested tickets are not available.', ['status' => 409]);
    }
    try {
        $hold_token = bin2hex(random_bytes(32));
    } catch (\Throwable $error) {
        return new \WP_Error('bdd_inventory_unavailable', 'Ticket inventory is temporarily unavailable.', ['status' => 503]);
    }
    $expires_timestamp = time() + (30 * MINUTE_IN_SECONDS);
    $reservation = reserve_ticket_inventory($event->ID, $capacity, $quantity, $amount, $currency, $hold_token, $expires_timestamp);
    if (is_wp_error($reservation)) {
        return $reservation;
    }
    $fee_bps = min(2000, max(0, absint(get_option('bdd_ticket_platform_fee_bps', 500))));
    $session = stripe_request('checkout/sessions', [
        'mode' => 'payment',
        'success_url' => add_query_arg('bdd_ticket', 'success', get_permalink($event)),
        'cancel_url' => add_query_arg('bdd_ticket', 'cancelled', get_permalink($event)),
        'line_items[0][quantity]' => (string) $quantity,
        'line_items[0][price_data][currency]' => $currency,
        'line_items[0][price_data][unit_amount]' => (string) $amount,
        'line_items[0][price_data][product_data][name]' => wp_strip_all_tags(get_the_title($event)),
        'payment_intent_data[application_fee_amount]' => (string) intdiv($amount * $quantity * $fee_bps, 10000),
        'payment_intent_data[transfer_data][destination]' => $account_id,
        'expires_at' => (string) $expires_timestamp,
        'metadata[event_id]' => (string) $event->ID,
        'metadata[quantity]' => (string) $quantity,
        'metadata[owner_id]' => (string) $owner_id,
        'metadata[hold_token]' => $hold_token,
    ], 'bdd_checkout_' . $hold_token);
    if (is_wp_error($session)) {
        release_ticket_hold($hold_token);
        return $session;
    }
    $session_id = sanitize_text_field((string) ($session['id'] ?? ''));
    $url = esc_url_raw((string) ($session['url'] ?? ''));
    if (!preg_match('/^cs_(?:test|live)_[A-Za-z0-9]+$/', $session_id) || !str_starts_with($url, 'https://checkout.stripe.com/')) {
        release_ticket_hold($hold_token);
        return new \WP_Error('bdd_checkout_link', 'A secure checkout link could not be created.', ['status' => 502]);
    }
    global $wpdb;
    $tables = ticketing_tables();
    $bound = $wpdb->query($wpdb->prepare(
        "UPDATE {$tables['holds']} SET stripe_session_id=%s,updated_at=%s WHERE hold_token=%s AND status='reserved'",
        $session_id,
        current_time('mysql', true),
        $hold_token
    ));
    if ($bound !== 1) {
        stripe_request('checkout/sessions/' . rawurlencode($session_id) . '/expire', [], 'bdd_expire_' . $hold_token);
        release_ticket_hold($hold_token);
        return new \WP_Error('bdd_inventory_unavailable', 'Ticket inventory is temporarily unavailable.', ['status' => 503]);
    }
    return new \WP_REST_Response(['url' => $url]);
}

function verify_stripe_signature(string $payload, string $header, string $secret): bool
{
    $timestamp = 0;
    $signatures = [];
    foreach (explode(',', $header) as $part) {
        [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
        if ($key === 't') {
            $timestamp = absint($value);
        } elseif ($key === 'v1' && preg_match('/^[a-f0-9]{64}$/', $value)) {
            $signatures[] = $value;
        }
    }
    if ($timestamp < 1 || abs(time() - $timestamp) > 300 || $signatures === []) {
        return false;
    }
    $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
    foreach ($signatures as $signature) {
        if (hash_equals($expected, $signature)) {
            return true;
        }
    }
    return false;
}

function stripe_webhook(\WP_REST_Request $request): \WP_REST_Response|\WP_Error
{
    $secret = stripe_webhook_secret();
    $payload = $request->get_body();
    $signature = (string) $request->get_header('stripe-signature');
    if ($secret === '' || !verify_stripe_signature($payload, $signature, $secret)) {
        return new \WP_Error('bdd_invalid_signature', 'Invalid webhook signature.', ['status' => 400]);
    }
    $event = json_decode($payload, true);
    $event_id = sanitize_text_field((string) ($event['id'] ?? ''));
    if (!preg_match('/^evt_[A-Za-z0-9]+$/', $event_id)) {
        return new \WP_Error('bdd_invalid_event', 'Invalid webhook event.', ['status' => 400]);
    }
    $type = sanitize_text_field((string) ($event['type'] ?? ''));
    $object = is_array($event['data']['object'] ?? null) ? $event['data']['object'] : [];
    if ($type === '' || strlen($type) > 100 || !ticketing_schema_ready()) {
        return new \WP_Error('bdd_invalid_event', 'Invalid webhook event.', ['status' => 400]);
    }

    global $wpdb;
    $tables = ticketing_tables();
    $now = current_time('mysql', true);
    $result = ticketing_transaction(static function () use ($wpdb, $tables, $event_id, $type, $object, $now) {
        $claimed = $wpdb->query($wpdb->prepare(
            "INSERT IGNORE INTO {$tables['events']} (provider_event_id,event_type,processed_at) VALUES (%s,%s,%s)",
            $event_id,
            $type,
            $now
        ));
        if ($claimed === false) {
            return new \WP_Error('bdd_webhook_unavailable', 'The webhook could not be processed.', ['status' => 503]);
        }
        if ($claimed === 0) {
            return ['received' => true, 'duplicate' => true];
        }

        if ($type === 'account.updated') {
            $account_id = sanitize_text_field((string) ($object['id'] ?? ''));
            if (!preg_match('/^acct_[A-Za-z0-9]+$/', $account_id)) {
                return new \WP_Error('bdd_invalid_event', 'Invalid webhook event.', ['status' => 400]);
            }
            $users = get_users(['meta_key' => STRIPE_ACCOUNT_META, 'meta_value' => $account_id, 'number' => 2, 'fields' => 'ids']);
            if (count($users) === 1) {
                update_user_meta((int) $users[0], STRIPE_CONNECTED_META, !empty($object['charges_enabled']) && !empty($object['payouts_enabled']) ? '1' : '0');
            }
            return ['received' => true];
        }

        if ($type === 'checkout.session.completed') {
            if (($object['payment_status'] ?? '') !== 'paid') {
                return ['received' => true];
            }
            $session_id = sanitize_text_field((string) ($object['id'] ?? ''));
            $payment_intent = sanitize_text_field((string) ($object['payment_intent'] ?? ''));
            $hold_token = sanitize_text_field((string) ($object['metadata']['hold_token'] ?? ''));
            $event_post_id = absint($object['metadata']['event_id'] ?? 0);
            $quantity = absint($object['metadata']['quantity'] ?? 0);
            $amount_total = absint($object['amount_total'] ?? 0);
            $currency = strtolower(sanitize_key((string) ($object['currency'] ?? '')));
            if (!preg_match('/^cs_(?:test|live)_[A-Za-z0-9]+$/', $session_id)
                || ($payment_intent !== '' && !preg_match('/^pi_[A-Za-z0-9]+$/', $payment_intent))
                || !preg_match('/^[a-f0-9]{64}$/', $hold_token)
                || $event_post_id < 1 || $quantity < 1 || $quantity > 10) {
                return new \WP_Error('bdd_invalid_event', 'Invalid webhook event.', ['status' => 400]);
            }
            $hold = $wpdb->get_row($wpdb->prepare(
                "SELECT event_id,quantity,unit_amount,currency,status,stripe_session_id FROM {$tables['holds']} WHERE hold_token=%s FOR UPDATE",
                $hold_token
            ), ARRAY_A);
            if (!is_array($hold)
                || $hold['status'] !== 'reserved'
                || !hash_equals((string) $hold['stripe_session_id'], $session_id)
                || (int) $hold['event_id'] !== $event_post_id
                || (int) $hold['quantity'] !== $quantity
                || ((int) $hold['unit_amount'] * $quantity) !== $amount_total
                || !hash_equals((string) $hold['currency'], $currency)) {
                return new \WP_Error('bdd_payment_state_conflict', 'The payment requires manual review.', ['status' => 409]);
            }
            $inventory = $wpdb->query($wpdb->prepare(
                "UPDATE {$tables['inventory']} SET reserved=reserved-%d,sold=sold+%d,updated_at=%s WHERE event_id=%d AND reserved>=%d AND sold+reserved<=capacity",
                $quantity,
                $quantity,
                $now,
                $event_post_id,
                $quantity
            ));
            if ($inventory !== 1) {
                return new \WP_Error('bdd_payment_state_conflict', 'The payment requires manual review.', ['status' => 409]);
            }
            if ($wpdb->query($wpdb->prepare(
                "UPDATE {$tables['holds']} SET status='paid',updated_at=%s WHERE hold_token=%s AND status='reserved'",
                $now,
                $hold_token
            )) !== 1) {
                return new \WP_Error('bdd_payment_state_conflict', 'The payment requires manual review.', ['status' => 409]);
            }
            $order = $wpdb->query($wpdb->prepare(
                "INSERT INTO {$tables['orders']} (stripe_session_id,stripe_payment_intent_id,event_id,quantity,status,created_at,updated_at) VALUES (%s,%s,%d,%d,'paid',%s,%s)",
                $session_id,
                $payment_intent,
                $event_post_id,
                $quantity,
                $now,
                $now
            ));
            if ($order !== 1) {
                return new \WP_Error('bdd_payment_state_conflict', 'The payment requires manual review.', ['status' => 409]);
            }
            return ['received' => true];
        }

        if ($type === 'checkout.session.expired') {
            $session_id = sanitize_text_field((string) ($object['id'] ?? ''));
            if (!preg_match('/^cs_(?:test|live)_[A-Za-z0-9]+$/', $session_id)) {
                return new \WP_Error('bdd_invalid_event', 'Invalid webhook event.', ['status' => 400]);
            }
            $hold = $wpdb->get_row($wpdb->prepare(
                "SELECT hold_token,event_id,quantity,status FROM {$tables['holds']} WHERE stripe_session_id=%s FOR UPDATE",
                $session_id
            ), ARRAY_A);
            if (is_array($hold) && $hold['status'] === 'reserved') {
                if ($wpdb->query($wpdb->prepare(
                    "UPDATE {$tables['holds']} SET status='released',updated_at=%s WHERE hold_token=%s AND status='reserved'",
                    $now,
                    (string) $hold['hold_token']
                )) !== 1 || $wpdb->query($wpdb->prepare(
                    "UPDATE {$tables['inventory']} SET reserved=GREATEST(0,reserved-%d),updated_at=%s WHERE event_id=%d",
                    (int) $hold['quantity'],
                    $now,
                    (int) $hold['event_id']
                )) === false) {
                    return new \WP_Error('bdd_inventory_unavailable', 'Ticket inventory is temporarily unavailable.', ['status' => 503]);
                }
            }
            return ['received' => true];
        }

        if (in_array($type, ['charge.refunded', 'charge.dispute.created', 'charge.dispute.closed'], true)) {
            $payment_intent = sanitize_text_field((string) ($object['payment_intent'] ?? ''));
            if ($payment_intent !== '' && preg_match('/^pi_[A-Za-z0-9]+$/', $payment_intent)) {
                $status = $type === 'charge.refunded' ? 'refunded' : ($type === 'charge.dispute.created' ? 'disputed' : 'dispute_closed');
                $wpdb->query($wpdb->prepare(
                    "UPDATE {$tables['orders']} SET status=%s,updated_at=%s WHERE stripe_payment_intent_id=%s",
                    $status,
                    $now,
                    $payment_intent
                ));
            }
            return ['received' => true];
        }

        return ['received' => true];
    });

    if (is_wp_error($result)) {
        return $result;
    }
    return new \WP_REST_Response(is_array($result) ? $result : ['received' => true]);
}
