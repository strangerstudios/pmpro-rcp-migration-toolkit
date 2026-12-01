<?php
/**
 * Helper functions for reading Restrict Content Pro data and mapping it to PMPro.
 *
 * RCP data is read straight from its database tables and options so that the
 * migration works whether or not the RCP plugin is still active.
 */

/**
 * Get the full name of an RCP database table.
 *
 * @since 0.1
 *
 * @param string $table One of 'levels', 'customers', 'memberships', 'payments', 'discounts'.
 * @return string The prefixed table name.
 */
function pmprorcpmt_table( $table ) {
	global $wpdb;

	$tables = array(
		'levels'      => 'restrict_content_pro',
		'customers'   => 'rcp_customers',
		'memberships' => 'rcp_memberships',
		'payments'    => 'rcp_payments',
		'discounts'   => 'rcp_discounts',
	);

	return $wpdb->prefix . ( isset( $tables[ $table ] ) ? $tables[ $table ] : $table );
}

/**
 * Check whether an RCP table exists.
 *
 * @since 0.1
 *
 * @param string $table Table key passed to pmprorcpmt_table().
 * @return bool
 */
function pmprorcpmt_table_exists( $table ) {
	global $wpdb;
	static $cache = array();

	if ( ! isset( $cache[ $table ] ) ) {
		$table_name      = pmprorcpmt_table( $table );
		$cache[ $table ] = ( $table_name === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_name ) ) ) );
	}

	return $cache[ $table ];
}

/**
 * Check whether the RCP 3.0+ tables needed for a migration exist.
 *
 * @since 0.1
 *
 * @return bool
 */
function pmprorcpmt_rcp_data_exists() {
	return pmprorcpmt_table_exists( 'levels' ) && pmprorcpmt_table_exists( 'customers' ) && pmprorcpmt_table_exists( 'memberships' );
}

/**
 * Get the RCP settings array.
 *
 * @since 0.1
 *
 * @return array
 */
function pmprorcpmt_get_rcp_settings() {
	$settings = get_option( 'rcp_settings', array() );
	return is_array( $settings ) ? $settings : array();
}

/**
 * Get all RCP membership levels keyed by RCP level ID.
 *
 * @since 0.1
 *
 * @return array
 */
function pmprorcpmt_get_rcp_levels() {
	global $wpdb;
	static $levels = null;

	if ( null === $levels ) {
		$levels = array();
		if ( pmprorcpmt_table_exists( 'levels' ) ) {
			$table = pmprorcpmt_table( 'levels' );
			$rows  = $wpdb->get_results( "SELECT * FROM $table ORDER BY list_order ASC, id ASC" );
			foreach ( $rows as $row ) {
				$levels[ (int) $row->id ] = $row;
			}
		}
	}

	return $levels;
}

/**
 * Map an RCP duration unit to a PMPro cycle/expiration period.
 *
 * @since 0.1
 *
 * @param string $rcp_unit RCP duration unit (day, month, year).
 * @return string PMPro period, or empty string if unknown.
 */
function pmprorcpmt_convert_period( $rcp_unit ) {
	switch ( strtolower( (string) $rcp_unit ) ) {
		case 'day':
			return 'Day';
		case 'week':
			return 'Week';
		case 'month':
			return 'Month';
		case 'year':
			return 'Year';
		default:
			return '';
	}
}

/**
 * Convert an RCP trial length into an approximate number of days.
 *
 * @since 0.1
 *
 * @param int    $duration Trial duration.
 * @param string $unit     Trial duration unit.
 * @return int Number of days.
 */
function pmprorcpmt_trial_to_days( $duration, $unit ) {
	$duration = (int) $duration;
	switch ( strtolower( (string) $unit ) ) {
		case 'week':
			return $duration * 7;
		case 'month':
			return $duration * 30;
		case 'year':
			return $duration * 365;
		default:
			return $duration;
	}
}

/**
 * Whether new RCP signups for this level would auto-renew.
 *
 * RCP's auto_renew setting: 1 = always, 2 = never, 3 = let the customer choose (default).
 *
 * @since 0.1
 *
 * @param object $rcp_level RCP level row.
 * @return bool
 */
function pmprorcpmt_level_is_recurring( $rcp_level ) {
	$settings = pmprorcpmt_get_rcp_settings();
	$behavior = isset( $settings['auto_renew'] ) ? (string) $settings['auto_renew'] : '3';

	return (int) $rcp_level->duration > 0 && (float) $rcp_level->price > 0 && '2' !== $behavior;
}

/**
 * Get the PMPro gateway that an RCP gateway's subscriptions can be linked to.
 *
 * @since 0.1
 *
 * @param string $rcp_gateway RCP gateway slug.
 * @return string PMPro gateway slug, or empty string if subscriptions at this gateway can't be linked.
 */
function pmprorcpmt_get_pmpro_gateway( $rcp_gateway ) {
	$map = array(
		'stripe'          => 'stripe',
		'stripe_checkout' => 'stripe',
		'paypal'          => 'paypalstandard',
		'paypal_express'  => 'paypalexpress',
		'paypal_pro'      => 'paypalwpp',
	);
	$rcp_gateway = strtolower( (string) $rcp_gateway );

	return isset( $map[ $rcp_gateway ] ) ? $map[ $rcp_gateway ] : '';
}

/**
 * Get the gateway family ('stripe' or 'paypal') for an RCP gateway slug.
 *
 * @since 0.1
 *
 * @param string $rcp_gateway RCP gateway slug.
 * @return string 'stripe', 'paypal', or empty string.
 */
function pmprorcpmt_get_gateway_family( $rcp_gateway ) {
	$pmpro_gateway = pmprorcpmt_get_pmpro_gateway( $rcp_gateway );
	if ( 'stripe' === $pmpro_gateway ) {
		return 'stripe';
	}
	if ( 0 === strpos( $pmpro_gateway, 'paypal' ) ) {
		return 'paypal';
	}
	return '';
}

/**
 * Get a human-readable label for an RCP gateway slug.
 *
 * @since 0.1
 *
 * @param string $rcp_gateway RCP gateway slug.
 * @return string
 */
function pmprorcpmt_get_gateway_label( $rcp_gateway ) {
	$labels = array(
		'stripe'          => 'Stripe',
		'stripe_checkout' => 'Stripe Checkout',
		'paypal'          => 'PayPal Standard',
		'paypal_express'  => 'PayPal Express',
		'paypal_pro'      => 'PayPal Pro',
		'braintree'       => 'Braintree',
		'twocheckout'     => '2Checkout',
		'authorizenet'    => 'Authorize.net',
		'manual'          => __( 'Manual Payment', 'pmpro-restrict-content-pro-migration-toolkit' ),
		'free'            => __( 'Free', 'pmpro-restrict-content-pro-migration-toolkit' ),
	);
	$rcp_gateway = strtolower( (string) $rcp_gateway );

	if ( '' === $rcp_gateway ) {
		return __( 'None', 'pmpro-restrict-content-pro-migration-toolkit' );
	}

	return isset( $labels[ $rcp_gateway ] ) ? $labels[ $rcp_gateway ] : $rcp_gateway;
}

/**
 * Check whether an RCP date value means "no expiration".
 *
 * @since 0.1
 *
 * @param string|null $date RCP date value.
 * @return bool
 */
function pmprorcpmt_is_empty_date( $date ) {
	return empty( $date ) || '0000-00-00 00:00:00' === $date || 'none' === strtolower( (string) $date );
}

/**
 * Get the PMPro level IDs that should be granted access by an RCP restriction.
 *
 * @since 0.1
 *
 * @param mixed $membership_levels RCP membership level restriction: 'any', 'any-paid', or an array of RCP level IDs.
 * @param int   $access_level      RCP access level (0-10). Members of levels with an equal or higher access level get access.
 * @param bool  $paid_only         Whether only paid levels should get access.
 * @return array PMPro level IDs. Empty if this restriction can't be expressed with PMPro levels.
 */
function pmprorcpmt_get_pmpro_levels_for_restriction( $membership_levels, $access_level = 0, $paid_only = false ) {
	$level_map  = get_option( 'pmprorcpmt_level_map', array() );
	$rcp_levels = pmprorcpmt_get_rcp_levels();
	$rcp_ids    = array();

	if ( 'any' === $membership_levels ) {
		$rcp_ids = array_keys( $rcp_levels );
	} elseif ( 'any-paid' === $membership_levels ) {
		$paid_only = true;
		$rcp_ids   = array_keys( $rcp_levels );
	} elseif ( is_array( $membership_levels ) && ! empty( $membership_levels ) ) {
		$rcp_ids = array_map( 'intval', $membership_levels );
	} elseif ( ! empty( $access_level ) || $paid_only ) {
		$rcp_ids = array_keys( $rcp_levels );
	}

	$pmpro_ids = array();
	foreach ( $rcp_ids as $rcp_id ) {
		if ( $paid_only && ( empty( $rcp_levels[ $rcp_id ] ) || (float) $rcp_levels[ $rcp_id ]->price <= 0 ) ) {
			continue;
		}
		// RCP requires the access level in addition to any level rule: the member's level must be at or above it.
		if ( ! empty( $access_level ) && ( empty( $rcp_levels[ $rcp_id ] ) || (int) $rcp_levels[ $rcp_id ]->level < (int) $access_level ) ) {
			continue;
		}
		if ( ! empty( $level_map[ $rcp_id ] ) ) {
			$pmpro_ids[] = (int) $level_map[ $rcp_id ];
		}
	}

	return array_values( array_unique( $pmpro_ids ) );
}

/**
 * Get the taxonomies whose terms PMPro can restrict.
 *
 * @since 0.1
 *
 * @return array Taxonomy names.
 */
function pmprorcpmt_get_restrictable_taxonomies() {
	// PMPro 3.8.1+ restricts tags and filterable taxonomies; older versions restrict categories only.
	return function_exists( 'pmpro_get_restrictable_taxonomies' ) ? (array) pmpro_get_restrictable_taxonomies() : array( 'category' );
}

/**
 * Get the PMPro level IDs that a post's restricted terms (categories, tags) grant access to.
 *
 * @since 0.1
 *
 * @param int $post_id The post ID.
 * @return array PMPro level IDs.
 */
function pmprorcpmt_get_post_term_level_ids( $post_id ) {
	global $wpdb;

	$taxonomies = array_intersect( pmprorcpmt_get_restrictable_taxonomies(), get_object_taxonomies( get_post_type( $post_id ) ) );
	if ( empty( $taxonomies ) ) {
		return array();
	}

	$term_ids = wp_get_object_terms( $post_id, array_values( $taxonomies ), array( 'fields' => 'ids' ) );
	if ( empty( $term_ids ) || is_wp_error( $term_ids ) ) {
		return array();
	}

	$term_ids = implode( ',', array_map( 'intval', $term_ids ) );
	return array_map( 'intval', $wpdb->get_col( "SELECT DISTINCT mc.membership_id FROM {$wpdb->pmpro_memberships_categories} mc INNER JOIN {$wpdb->pmpro_membership_levels} ml ON ml.id = mc.membership_id WHERE mc.category_id IN ( $term_ids )" ) );
}

/**
 * Get the PMPro level IDs that a post is restricted to directly, including post type restrictions.
 *
 * @since 0.1
 *
 * @param int $post_id The post ID.
 * @return array
 */
function pmprorcpmt_get_post_level_ids( $post_id ) {
	global $wpdb;

	return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT mp.membership_id FROM {$wpdb->pmpro_memberships_pages} mp INNER JOIN {$wpdb->pmpro_membership_levels} ml ON ml.id = mp.membership_id WHERE mp.page_id = %d", intval( $post_id ) ) ) );
}

/**
 * Check whether RCP has a post type restriction for a post type. RCP ignores a post's own restriction when one exists.
 *
 * @since 0.1
 *
 * @param string $post_type The post type.
 * @return bool
 */
function pmprorcpmt_has_rcp_post_type_restriction( $post_type ) {
	$restricted_post_types = get_option( 'rcp_restricted_post_types', array() );
	return is_array( $restricted_post_types ) && ! empty( $restricted_post_types[ $post_type ] );
}

/**
 * Get the IDs of all core PMPro pages (checkout, account, etc.) so they are never restricted.
 *
 * @since 0.1
 *
 * @return array
 */
function pmprorcpmt_get_pmpro_page_ids() {
	global $pmpro_pages;
	return array_values( array_filter( array_map( 'intval', (array) $pmpro_pages ) ) );
}

/**
 * Check whether a step's background tasks are still queued or running.
 *
 * @since 0.1
 *
 * @param array $hooks Action Scheduler hook names.
 * @return bool
 */
function pmprorcpmt_has_pending_tasks( $hooks ) {
	if ( ! function_exists( 'as_get_scheduled_actions' ) ) {
		return false;
	}

	foreach ( $hooks as $hook ) {
		$pending = as_get_scheduled_actions(
			array(
				'hook'     => $hook,
				'status'   => array( ActionScheduler_Store::STATUS_PENDING, ActionScheduler_Store::STATUS_RUNNING ),
				'per_page' => 1,
			),
			'ids'
		);
		if ( ! empty( $pending ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Forward PayPal IPN requests sent to RCP's old listener URL to the PMPro IPN handler.
 *
 * PayPal keeps sending notifications for existing subscriptions to the URL that was
 * set when each subscription was created. This only runs once RCP is deactivated and
 * at least one PayPal subscription has been linked by this toolkit.
 *
 * @since 0.1
 */
function pmprorcpmt_maybe_forward_paypal_ipn() {
	if ( empty( $_GET['listener'] ) || ! defined( 'PMPRO_DIR' ) ) {
		return;
	}

	// Let RCP handle its own notifications while it is still active.
	if ( function_exists( 'rcp_get_membership' ) ) {
		return;
	}

	if ( ! get_option( 'pmprorcpmt_paypal_ipn_forwarding' ) ) {
		return;
	}

	$listener = strtoupper( sanitize_text_field( wp_unslash( $_GET['listener'] ) ) );
	if ( ! in_array( $listener, array( 'IPN', 'EIPN' ), true ) || 'POST' !== strtoupper( $_SERVER['REQUEST_METHOD'] ) ) {
		return;
	}

	require_once PMPRO_DIR . '/services/ipnhandler.php';
	exit;
}
add_action( 'init', 'pmprorcpmt_maybe_forward_paypal_ipn', 1 );
