<?php
/**
 * Action Scheduler tasks that migrate RCP members and content restrictions in the background.
 */

/**
 * Action Scheduler function to queue up all RCP customers for migration to PMPro.
 *
 * Customers are queued in batches so that a single run of this task stays short. If there
 * may be more customers to queue, this task re-queues itself with an updated offset.
 *
 * @since 0.1
 *
 * @param string $migrate_gateways Comma-separated gateway families to link subscriptions for ('stripe', 'paypal').
 * @param int    $offset           Offset to start queuing from.
 */
function pmprorcpmt_queue_user_migrations( $migrate_gateways = '', $offset = 0 ) {
	global $wpdb;

	// Bail if Paid Memberships Pro is not active, such as if it was deactivated mid-migration.
	if ( ! defined( 'PMPRO_VERSION' ) || ! pmprorcpmt_rcp_data_exists() ) {
		return;
	}

	$batch_size = 250;
	$offset     = intval( $offset );

	// Get the next batch of user IDs that have an RCP customer record.
	$customers_table = pmprorcpmt_table( 'customers' );
	$user_ids        = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT user_id FROM $customers_table WHERE user_id > 0 ORDER BY user_id ASC LIMIT %d OFFSET %d", $batch_size, $offset ) );
	if ( empty( $user_ids ) ) {
		return;
	}

	// Pause the Action Scheduler while we queue tasks.
	PMPro_Action_Scheduler::instance()->halt();

	try {
		foreach ( $user_ids as $user_id ) {
			PMPro_Action_Scheduler::instance()->maybe_add_task(
				'pmprorcpmt_migrate_user',
				array(
					'user_id'          => (int) $user_id,
					'migrate_gateways' => $migrate_gateways,
				),
				'pmpro_async_tasks'
			);
		}

		// If this batch was full, there may be more customers to queue.
		if ( count( $user_ids ) === $batch_size ) {
			PMPro_Action_Scheduler::instance()->maybe_add_task(
				'pmprorcpmt_queue_user_migrations',
				array(
					'migrate_gateways' => $migrate_gateways,
					'offset'           => $offset + $batch_size,
				),
				'pmpro_async_tasks'
			);
		}
	} finally {
		// Always unpause the Action Scheduler, even if queuing throws, so a failure
		// here doesn't leave all PMPro Action Scheduler tasks halted site-wide.
		PMPro_Action_Scheduler::instance()->resume();
	}
}
add_action( 'pmprorcpmt_queue_user_migrations', 'pmprorcpmt_queue_user_migrations', 10, 2 );

/**
 * Action Scheduler function to migrate a single RCP customer's memberships, subscriptions, and payments to PMPro.
 *
 * @since 0.1
 *
 * @param int    $user_id          The WordPress user ID.
 * @param string $migrate_gateways Comma-separated gateway families to link subscriptions for ('stripe', 'paypal').
 */
function pmprorcpmt_migrate_user( $user_id, $migrate_gateways = '' ) {
	global $wpdb;

	// Bail if Paid Memberships Pro is not active, such as if it was deactivated mid-migration.
	if ( ! defined( 'PMPRO_VERSION' ) || ! pmprorcpmt_rcp_data_exists() ) {
		return;
	}

	$user_id = intval( $user_id );
	if ( $user_id <= 0 || ! get_userdata( $user_id ) ) {
		return;
	}

	// Don't migrate the same user twice.
	if ( get_user_meta( $user_id, 'pmprorcpmt_migration_results', true ) ) {
		return;
	}

	$migrate_gateways    = array_filter( array_map( 'trim', explode( ',', (string) $migrate_gateways ) ) );
	$level_map           = get_option( 'pmprorcpmt_level_map', array() );
	$rcp_levels          = pmprorcpmt_get_rcp_levels();
	$gateway_environment = get_option( 'pmpro_gateway_environment', 'live' );
	$results             = array();

	$customers_table   = pmprorcpmt_table( 'customers' );
	$memberships_table = pmprorcpmt_table( 'memberships' );
	$memberships       = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT m.* FROM $memberships_table m
			INNER JOIN $customers_table c ON c.id = m.customer_id
			WHERE c.user_id = %d
			ORDER BY m.created_date ASC, m.id ASC",
			$user_id
		)
	);

	// Pick the best RCP membership for each PMPro level. Active access beats expired; later end dates beat earlier ones.
	$levels_to_add = array(); // PMPro level ID => array of data.
	foreach ( $memberships as $membership ) {
		$result = array(
			'rcp_membership_id' => (int) $membership->id,
			'rcp_level_id'      => (int) $membership->object_id,
			'rcp_status'        => $membership->status,
			'gateway'           => $membership->gateway,
		);

		if ( ! empty( $membership->disabled ) ) {
			$result['outcome'] = 'skipped_disabled';
			$results[]         = $result;
			continue;
		}

		if ( empty( $level_map[ $membership->object_id ] ) ) {
			$result['outcome'] = 'skipped_unmapped_level';
			$results[]         = $result;
			continue;
		}

		if ( ! in_array( $membership->status, array( 'active', 'cancelled', 'expired' ), true ) ) {
			// 'pending' memberships never completed checkout.
			$result['outcome'] = 'skipped_' . sanitize_key( $membership->status );
			$results[]         = $result;
			continue;
		}

		$pmpro_level_id = (int) $level_map[ $membership->object_id ];
		$is_lifetime    = pmprorcpmt_is_empty_date( $membership->expiration_date );
		$end_timestamp  = $is_lifetime ? 0 : strtotime( $membership->expiration_date, current_time( 'timestamp' ) );
		$has_access     = in_array( $membership->status, array( 'active', 'cancelled' ), true ) && ( $is_lifetime || $end_timestamp > current_time( 'timestamp' ) );

		// Can this membership's gateway subscription be linked in PMPro so the member keeps paying?
		$gateway_family    = pmprorcpmt_get_gateway_family( $membership->gateway );
		$link_subscription = (
			$has_access &&
			'active' === $membership->status &&
			! empty( $membership->auto_renew ) &&
			! empty( $membership->gateway_subscription_id ) &&
			! empty( $gateway_family ) &&
			in_array( $gateway_family, $migrate_gateways, true )
		);

		$candidate = array(
			'membership'        => $membership,
			'has_access'        => $has_access,
			'is_lifetime'       => $is_lifetime,
			'end_timestamp'     => $end_timestamp,
			'link_subscription' => $link_subscription,
		);

		if ( empty( $levels_to_add[ $pmpro_level_id ] ) ) {
			$levels_to_add[ $pmpro_level_id ] = $candidate;
		} else {
			$current = $levels_to_add[ $pmpro_level_id ];
			$better  = false;
			if ( $candidate['has_access'] !== $current['has_access'] ) {
				$better = $candidate['has_access'];
			} elseif ( $candidate['link_subscription'] !== $current['link_subscription'] ) {
				$better = $candidate['link_subscription'];
			} elseif ( $candidate['is_lifetime'] || ( ! $current['is_lifetime'] && $candidate['end_timestamp'] > $current['end_timestamp'] ) ) {
				$better = true;
			}

			$superseded = $better ? $current['membership'] : $membership;
			$results[]  = array(
				'rcp_membership_id' => (int) $superseded->id,
				'rcp_level_id'      => (int) $superseded->object_id,
				'rcp_status'        => $superseded->status,
				'gateway'           => $superseded->gateway,
				'outcome'           => 'skipped_duplicate',
			);
			if ( $better ) {
				$levels_to_add[ $pmpro_level_id ] = $candidate;
			}
		}
	}

	// Subscriptions that were linked, keyed by RCP membership ID, so payments can be attached to them.
	$linked_subscriptions = array();

	foreach ( $levels_to_add as $pmpro_level_id => $data ) {
		$membership = $data['membership'];
		$rcp_level  = isset( $rcp_levels[ $membership->object_id ] ) ? $rcp_levels[ $membership->object_id ] : null;
		$startdate  = ! empty( $membership->activated_date ) ? $membership->activated_date : $membership->created_date;
		$result     = array(
			'rcp_membership_id' => (int) $membership->id,
			'rcp_level_id'      => (int) $membership->object_id,
			'pmpro_level_id'    => (int) $pmpro_level_id,
			'rcp_status'        => $membership->status,
			'gateway'           => $membership->gateway,
		);

		if ( ! $data['has_access'] ) {
			// Insert the membership history record with status 'expired' directly. If we
			// inserted it as 'active', PMPro's expiration cron would expire it on the next
			// run and send a "Membership Expired" email to every old member at once.
			$wpdb->insert(
				$wpdb->pmpro_memberships_users,
				array(
					'user_id'         => $user_id,
					'membership_id'   => $pmpro_level_id,
					'code_id'         => 0,
					'initial_payment' => (float) $membership->initial_amount,
					'billing_amount'  => 0,
					'cycle_number'    => 0,
					'cycle_period'    => 'Month',
					'billing_limit'   => 0,
					'trial_amount'    => 0,
					'trial_limit'     => 0,
					'status'          => 'expired',
					'startdate'       => $startdate,
					'enddate'         => $data['is_lifetime'] ? current_time( 'mysql' ) : $membership->expiration_date,
				),
				array( '%d', '%d', '%d', '%f', '%f', '%d', '%s', '%d', '%f', '%d', '%s', '%s', '%s' )
			);
			$result['outcome'] = 'expired';
			$results[]         = $result;
			continue;
		}

		$is_recurring = ! empty( $membership->auto_renew ) && ! empty( $rcp_level ) && (int) $rcp_level->duration > 0 && (float) $membership->recurring_amount > 0;
		$custom_level = array(
			'user_id'         => $user_id,
			'membership_id'   => $pmpro_level_id,
			'code_id'         => 0,
			'initial_payment' => (float) $membership->initial_amount,
			'billing_amount'  => $is_recurring ? (float) $membership->recurring_amount : 0,
			'cycle_number'    => $is_recurring ? (int) $rcp_level->duration : 0,
			'cycle_period'    => $is_recurring ? pmprorcpmt_convert_period( $rcp_level->duration_unit ) : 'Month',
			'billing_limit'   => $is_recurring ? (int) $membership->maximum_renewals : 0,
			'trial_amount'    => 0,
			'trial_limit'     => 0,
			'startdate'       => $startdate,
			// A linked subscription keeps the membership active, so it should not expire on its own.
			'enddate'         => ( $data['is_lifetime'] || $data['link_subscription'] ) ? '0000-00-00 00:00:00' : $membership->expiration_date,
		);
		pmpro_changeMembershipLevel( $custom_level, $user_id );

		if ( $data['link_subscription'] ) {
			$pmpro_gateway = pmprorcpmt_get_pmpro_gateway( $membership->gateway );
			$subscription  = PMPro_Subscription::create(
				array(
					'user_id'                     => $user_id,
					'membership_level_id'         => $pmpro_level_id,
					'gateway'                     => $pmpro_gateway,
					'gateway_environment'         => $gateway_environment,
					'subscription_transaction_id' => $membership->gateway_subscription_id,
					'status'                      => 'active',
					'startdate'                   => get_gmt_from_date( $startdate ),
					'next_payment_date'           => $data['is_lifetime'] ? '' : get_gmt_from_date( $membership->expiration_date ),
					'billing_amount'              => (float) $membership->recurring_amount,
					'cycle_number'                => (int) $rcp_level->duration,
					'cycle_period'                => pmprorcpmt_convert_period( $rcp_level->duration_unit ),
					'billing_limit'               => (int) $membership->maximum_renewals,
				)
			);

			if ( ! empty( $subscription ) ) {
				$linked_subscriptions[ (int) $membership->id ] = array(
					'gateway'                     => $pmpro_gateway,
					'subscription_transaction_id' => $membership->gateway_subscription_id,
				);
				if ( 'stripe' === $pmpro_gateway && ! empty( $membership->gateway_customer_id ) ) {
					update_user_meta( $user_id, 'pmpro_stripe_customerid', $membership->gateway_customer_id );
				}
				if ( 'paypal' === pmprorcpmt_get_gateway_family( $membership->gateway ) ) {
					update_option( 'pmprorcpmt_paypal_ipn_forwarding', 1, false );
				}
				$result['outcome'] = 'linked_subscription';
			} else {
				$result['outcome'] = 'subscription_link_failed';
			}
		} elseif ( $data['is_lifetime'] ) {
			$result['outcome'] = 'lifetime';
		} elseif ( 'active' === $membership->status && ! empty( $membership->auto_renew ) && ! empty( $membership->gateway_subscription_id ) ) {
			// Recurring at a gateway we could not (or were told not to) link. Access ends at the RCP expiration date.
			$result['outcome'] = 'unlinked_subscription';
		} else {
			$result['outcome'] = 'active_until_expiration';
		}
		$results[] = $result;
	}

	// Migrate RCP payments to PMPro orders.
	if ( pmprorcpmt_table_exists( 'payments' ) ) {
		$payments_table = pmprorcpmt_table( 'payments' );
		$payments       = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $payments_table WHERE user_id = %d ORDER BY date ASC, id ASC", $user_id ) );
		foreach ( $payments as $payment ) {
			// Abandoned payments never completed checkout, so they are not real orders.
			if ( 'abandoned' === $payment->status ) {
				continue;
			}

			$order = new MemberOrder();

			// Don't let migrated orders inherit the site's current gateway. These payments were not
			// processed by a PMPro gateway, and PMPro handles orders with no gateway gracefully.
			$order->gateway = '';

			$order->user_id                = $user_id;
			$order->membership_id          = ! empty( $level_map[ $payment->object_id ] ) ? (int) $level_map[ $payment->object_id ] : 0;
			$order->payment_transaction_id = (string) $payment->transaction_id;
			$order->timestamp              = strtotime( get_gmt_from_date( $payment->date ) );
			$order->total                  = (float) $payment->amount;
			$order->subtotal               = '' !== (string) $payment->subtotal ? (float) $payment->subtotal : (float) $payment->amount;
			$order->tax                    = 0;
			$order->notes                  = sprintf( 'Migrated from Restrict Content Pro Payment ID %d (%s).', $payment->id, pmprorcpmt_get_gateway_label( $payment->gateway ) );
			switch ( $payment->status ) {
				case 'complete':
					$order->status = 'success';
					break;
				case 'refunded':
					$order->status = 'refunded';
					break;
				case 'failed':
					$order->status = 'error';
					break;
				default:
					$order->status = 'pending';
					break;
			}

			// Attach payments for a linked subscription to it so PMPro can match future renewals.
			if ( ! empty( $payment->membership_id ) && ! empty( $linked_subscriptions[ (int) $payment->membership_id ] ) ) {
				$order->gateway                     = $linked_subscriptions[ (int) $payment->membership_id ]['gateway'];
				$order->subscription_transaction_id = $linked_subscriptions[ (int) $payment->membership_id ]['subscription_transaction_id'];
			}

			$order->saveOrder();
		}
	}

	update_user_meta( $user_id, 'pmprorcpmt_migration_results', $results );
}
add_action( 'pmprorcpmt_migrate_user', 'pmprorcpmt_migrate_user', 10, 2 );

/**
 * Action Scheduler function to queue up content restriction migrations.
 *
 * The first run migrates category and post type restrictions, then posts are queued in batches.
 *
 * @since 0.1
 *
 * @param int $offset Offset to start queuing posts from.
 */
function pmprorcpmt_queue_content_restriction_migrations( $offset = 0 ) {
	global $wpdb;

	// Bail if Paid Memberships Pro is not active, such as if it was deactivated mid-migration.
	if ( ! defined( 'PMPRO_VERSION' ) ) {
		return;
	}

	$offset = intval( $offset );
	if ( 0 === $offset ) {
		pmprorcpmt_migrate_term_restrictions();
		pmprorcpmt_migrate_post_type_restrictions();
	}

	$batch_size = 250;
	$post_ids   = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT DISTINCT post_id FROM $wpdb->postmeta
			WHERE meta_key IN ( 'rcp_subscription_level', 'rcp_access_level', 'rcp_user_level', '_is_paid' )
			ORDER BY post_id ASC LIMIT %d OFFSET %d",
			$batch_size,
			$offset
		)
	);
	if ( empty( $post_ids ) ) {
		return;
	}

	PMPro_Action_Scheduler::instance()->halt();

	try {
		foreach ( array_chunk( $post_ids, 25 ) as $chunk ) {
			PMPro_Action_Scheduler::instance()->maybe_add_task(
				'pmprorcpmt_migrate_post_restrictions',
				array(
					'post_ids' => implode( ',', array_map( 'intval', $chunk ) ),
				),
				'pmpro_async_tasks'
			);
		}

		if ( count( $post_ids ) === $batch_size ) {
			PMPro_Action_Scheduler::instance()->maybe_add_task(
				'pmprorcpmt_queue_content_restriction_migrations',
				array(
					'offset' => $offset + $batch_size,
				),
				'pmpro_async_tasks'
			);
		}
	} finally {
		PMPro_Action_Scheduler::instance()->resume();
	}
}
add_action( 'pmprorcpmt_queue_content_restriction_migrations', 'pmprorcpmt_queue_content_restriction_migrations', 10, 1 );

/**
 * Add PMPro page/post restrictions for a set of levels.
 *
 * @since 0.1
 *
 * @param int   $post_id        The post ID.
 * @param array $pmpro_level_ids PMPro level IDs.
 */
function pmprorcpmt_restrict_post( $post_id, $pmpro_level_ids ) {
	global $wpdb;

	// Never restrict core PMPro pages like checkout and account.
	if ( in_array( (int) $post_id, pmprorcpmt_get_pmpro_page_ids(), true ) ) {
		return;
	}

	// Use INSERT IGNORE since the restriction may already exist, such as if this step is run again.
	foreach ( $pmpro_level_ids as $pmpro_level_id ) {
		$wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO {$wpdb->pmpro_memberships_pages} (page_id, membership_id) VALUES (%d, %d)",
				intval( $post_id ),
				intval( $pmpro_level_id )
			)
		);
	}
}

/**
 * Action Scheduler function to migrate the RCP restrictions set on individual posts.
 *
 * @since 0.1
 *
 * @param string $post_ids Comma-separated post IDs.
 */
function pmprorcpmt_migrate_post_restrictions( $post_ids ) {
	// Bail if Paid Memberships Pro is not active, such as if it was deactivated mid-migration.
	if ( ! defined( 'PMPRO_VERSION' ) ) {
		return;
	}

	$post_ids = array_filter( array_map( 'intval', explode( ',', (string) $post_ids ) ) );
	foreach ( $post_ids as $post_id ) {
		$post = get_post( $post_id );
		if ( empty( $post ) ) {
			continue;
		}

		$membership_levels = get_post_meta( $post_id, 'rcp_subscription_level', true );
		$access_level      = (int) get_post_meta( $post_id, 'rcp_access_level', true );
		$is_paid           = (bool) get_post_meta( $post_id, '_is_paid', true );
		$user_level        = get_post_meta( $post_id, 'rcp_user_level', true );
		if ( ! empty( $user_level ) && ! is_array( $user_level ) ) {
			$user_level = array( $user_level );
		}
		$has_role_rule = ! empty( $user_level ) && ! in_array( strtolower( (string) reset( $user_level ) ), array( 'all', 'none' ), true );

		// RCP stored 'all' for unrestricted content in older versions. A single level ID may be stored as a scalar.
		if ( 'all' === $membership_levels || '' === $membership_levels ) {
			$membership_levels = false;
		} elseif ( ! in_array( $membership_levels, array( 'any', 'any-paid' ), true ) && ! is_array( $membership_levels ) ) {
			$membership_levels = array( $membership_levels );
		}

		$notes = array();
		if ( empty( $membership_levels ) && empty( $access_level ) && ! $is_paid && ! $has_role_rule ) {
			// RCP treats this content as unrestricted, such as a leftover "All" role value.
			$outcome = 'unrestricted';
		} elseif ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
			$outcome = 'skipped_post_type';
		} elseif ( pmprorcpmt_has_rcp_post_type_restriction( $post->post_type ) ) {
			// RCP applies the post type restriction instead of the post's own restriction.
			$outcome = 'skipped_post_type_rule';
		} else {
			$pmpro_level_ids = array();
			if ( ! empty( $membership_levels ) || ! empty( $access_level ) || $is_paid ) {
				$pmpro_level_ids = pmprorcpmt_get_pmpro_levels_for_restriction( $membership_levels, $access_level, $is_paid && empty( $membership_levels ) && empty( $access_level ) );
			}

			if ( ! empty( $pmpro_level_ids ) ) {
				pmprorcpmt_restrict_post( $post_id, $pmpro_level_ids );
				$outcome = 'migrated';
				if ( $has_role_rule ) {
					$notes[] = 'role';
				}
				// RCP ignores term restrictions on posts with their own restriction; PMPro grants access through either.
				if ( array_diff( pmprorcpmt_get_post_term_level_ids( $post_id ), pmprorcpmt_get_post_level_ids( $post_id ) ) ) {
					$notes[] = 'term_widens';
				}
			} elseif ( empty( $membership_levels ) && empty( $access_level ) && ! $is_paid ) {
				// Role-only restrictions have no PMPro level equivalent.
				$outcome = 'skipped_role_only';
			} else {
				$outcome = 'skipped_no_matching_levels';
			}
		}

		update_post_meta(
			$post_id,
			'_pmprorcpmt_restriction_result',
			array(
				'outcome' => $outcome,
				'notes'   => $notes,
			)
		);
	}
}
add_action( 'pmprorcpmt_migrate_post_restrictions', 'pmprorcpmt_migrate_post_restrictions', 10, 1 );

/**
 * Migrate RCP term restrictions to PMPro term restrictions.
 *
 * Restrictions on taxonomies PMPro can't restrict are recorded as not migrated.
 *
 * @since 0.1
 */
function pmprorcpmt_migrate_term_restrictions() {
	global $wpdb;

	$results = array();

	// RCP stores term restrictions in term meta, or in an rcp_category_meta_{term_id} option on very old installs.
	$term_ids = $wpdb->get_col( "SELECT DISTINCT term_id FROM $wpdb->termmeta WHERE meta_key = 'rcp_restricted_meta'" );
	$legacy   = $wpdb->get_col( "SELECT option_name FROM $wpdb->options WHERE option_name LIKE 'rcp\_category\_meta\_%'" );
	foreach ( $legacy as $option_name ) {
		$term_ids[] = (int) str_replace( 'rcp_category_meta_', '', $option_name );
	}
	$term_ids = array_unique( array_map( 'intval', $term_ids ) );

	foreach ( $term_ids as $term_id ) {
		$term = get_term( $term_id );
		if ( empty( $term ) || is_wp_error( $term ) ) {
			continue;
		}

		$restrictions = get_term_meta( $term_id, 'rcp_restricted_meta', true );
		if ( empty( $restrictions ) ) {
			$restrictions = get_option( 'rcp_category_meta_' . $term_id );
		}
		if ( empty( $restrictions ) || ! is_array( $restrictions ) ) {
			continue;
		}

		$membership_levels = ! empty( $restrictions['subscriptions'] ) ? array_map( 'intval', (array) $restrictions['subscriptions'] ) : false;
		$access_level      = ( ! empty( $restrictions['access_level'] ) && 'none' !== strtolower( (string) $restrictions['access_level'] ) ) ? (int) $restrictions['access_level'] : 0;
		$paid_only         = ! empty( $restrictions['paid_only'] );

		if ( ! in_array( $term->taxonomy, pmprorcpmt_get_restrictable_taxonomies(), true ) ) {
			$outcome = 'skipped_taxonomy';
		} else {
			$pmpro_level_ids = pmprorcpmt_get_pmpro_levels_for_restriction( $membership_levels, $access_level, $paid_only );
			if ( empty( $pmpro_level_ids ) ) {
				$outcome = 'skipped_no_matching_levels';
			} else {
				foreach ( $pmpro_level_ids as $pmpro_level_id ) {
					$wpdb->query(
						$wpdb->prepare(
							"INSERT IGNORE INTO {$wpdb->pmpro_memberships_categories} (membership_id, category_id) VALUES (%d, %d)",
							intval( $pmpro_level_id ),
							intval( $term_id )
						)
					);
				}
				$outcome = 'migrated';
			}
		}

		$results[ $term_id ] = array(
			'name'     => $term->name,
			'taxonomy' => $term->taxonomy,
			'outcome'  => $outcome,
		);
	}

	update_option( 'pmprorcpmt_term_restriction_results', $results, false );
}

/**
 * Migrate RCP post type restrictions (Restrict > Post Types) to PMPro restrictions on every published post or page.
 *
 * @since 0.1
 */
function pmprorcpmt_migrate_post_type_restrictions() {
	global $wpdb;

	$results               = array();
	$restricted_post_types = get_option( 'rcp_restricted_post_types', array() );
	if ( ! is_array( $restricted_post_types ) ) {
		$restricted_post_types = array();
	}

	foreach ( $restricted_post_types as $post_type => $restrictions ) {
		$restrictions      = (array) $restrictions;
		$membership_levels = ! empty( $restrictions['subscription_level'] ) ? $restrictions['subscription_level'] : false;
		$access_level      = ! empty( $restrictions['access_level'] ) ? (int) $restrictions['access_level'] : 0;
		$paid_only         = ! empty( $restrictions['is_paid'] );

		if ( ! in_array( $post_type, array( 'post', 'page' ), true ) ) {
			$results[ $post_type ] = 'skipped_post_type';
			continue;
		}

		$pmpro_level_ids = pmprorcpmt_get_pmpro_levels_for_restriction( $membership_levels, $access_level, $paid_only && empty( $membership_levels ) && empty( $access_level ) );
		if ( empty( $pmpro_level_ids ) ) {
			$results[ $post_type ] = 'skipped_no_matching_levels';
			continue;
		}

		foreach ( $pmpro_level_ids as $pmpro_level_id ) {
			$wpdb->query(
				$wpdb->prepare(
					"INSERT IGNORE INTO {$wpdb->pmpro_memberships_pages} (page_id, membership_id)
					SELECT ID, %d FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish'",
					intval( $pmpro_level_id ),
					$post_type
				)
			);
		}
		$results[ $post_type ] = 'migrated';
	}

	// Make sure that no PMPro pages are restricted.
	$pmpro_page_ids = pmprorcpmt_get_pmpro_page_ids();
	if ( ! empty( $pmpro_page_ids ) && in_array( 'migrated', $results, true ) ) {
		$wpdb->query(
			"DELETE FROM {$wpdb->pmpro_memberships_pages}
			WHERE page_id IN (" . implode( ',', $pmpro_page_ids ) . ')'
		);
	}

	update_option( 'pmprorcpmt_post_type_restriction_results', $results, false );
}
