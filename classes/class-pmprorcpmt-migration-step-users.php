<?php
class PMProRCPMT_Migration_Step_Users extends PMProRCPMT_Migration_Step {
	/**
	 * Get the step slug.
	 *
	 * @return string The step slug.
	 */
	static public function get_step_slug() {
		return 'users';
	}

	/**
	 * Get the step name. This will be displayed in the header of the step.
	 *
	 * @return string The step name.
	 */
	static public function get_step_name() {
		return esc_html__( 'Migrate Members and Subscriptions', 'pmpro-restrict-content-pro-migration-toolkit' );
	}

	/**
	 * Get the status of the step.
	 *
	 * @return string The status of the step. Possible values: 'not_started', 'in_progress', 'completed'.
	 */
	static public function get_step_status() {
		if ( pmprorcpmt_has_pending_tasks( array( 'pmprorcpmt_queue_user_migrations', 'pmprorcpmt_migrate_user' ) ) ) {
			return 'in_progress';
		}

		return get_option( 'pmprorcpmt_users_queued' ) ? 'completed' : 'not_started';
	}

	/**
	 * Whether the step should default to being expanded.
	 *
	 * @return bool True if the step should default to being expanded, false otherwise.
	 */
	static public function should_be_expanded() {
		return 'completed' !== static::get_step_status() && ! empty( get_option( 'pmprorcpmt_level_map' ) );
	}

	/**
	 * Count the active, auto-renewing RCP memberships with a gateway subscription ID, by gateway.
	 *
	 * @return array RCP gateway slug => count.
	 */
	static public function get_subscription_counts() {
		global $wpdb;
		$table = pmprorcpmt_table( 'memberships' );
		$rows  = $wpdb->get_results(
			"SELECT gateway, COUNT(*) AS total FROM $table
			WHERE status = 'active' AND auto_renew = 1 AND gateway_subscription_id IS NOT NULL AND gateway_subscription_id != ''
			AND ( disabled IS NULL OR disabled = 0 )
			AND ( expiration_date IS NULL OR expiration_date = '0000-00-00 00:00:00' OR expiration_date > '" . esc_sql( current_time( 'mysql' ) ) . "' )
			GROUP BY gateway ORDER BY total DESC"
		);

		$counts = array();
		foreach ( $rows as $row ) {
			$counts[ $row->gateway ] = (int) $row->total;
		}
		return $counts;
	}

	/**
	 * Display the body content of the step.
	 */
	static public function display_step_body() {
		global $wpdb;

		if ( 'completed' === static::get_step_status() ) {
			static::display_results();
			return;
		}

		if ( 'in_progress' === static::get_step_status() ) {
			?>
			<p><?php esc_html_e( 'Members are being migrated in the background. Refresh this page to check progress.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></p>
			<?php
			return;
		}

		if ( empty( get_option( 'pmprorcpmt_level_map' ) ) ) {
			?>
			<p><?php esc_html_e( 'Please migrate or map your membership levels first.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></p>
			<?php
			return;
		}

		// Summarize the RCP data that will be migrated.
		$memberships_table = pmprorcpmt_table( 'memberships' );
		$status_counts     = $wpdb->get_results( "SELECT status, COUNT(*) AS total FROM $memberships_table GROUP BY status ORDER BY total DESC" );
		$customer_count    = (int) $wpdb->get_var( 'SELECT COUNT(DISTINCT user_id) FROM ' . pmprorcpmt_table( 'customers' ) . ' WHERE user_id > 0' );
		$payment_count     = pmprorcpmt_table_exists( 'payments' ) ? (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . pmprorcpmt_table( 'payments' ) . " WHERE status != 'abandoned'" ) : 0;
		$subscription_counts = static::get_subscription_counts();

		$pmpro_has_membership_data = ! empty( $wpdb->get_var( "SELECT COUNT(id) FROM $wpdb->pmpro_memberships_users LIMIT 1" ) );
		if ( $pmpro_has_membership_data ) {
			?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'Warning: Existing membership data was found in Paid Memberships Pro. Migrating members from Restrict Content Pro may change existing memberships for the same users. Please make sure you have a backup of your database before proceeding.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></p></div>
			<?php
		}
		?>
		<p>
			<?php
			printf(
				/* translators: 1: number of customers, 2: number of payments */
				esc_html__( 'Found %1$d RCP customers and %2$d payments.', 'pmpro-restrict-content-pro-migration-toolkit' ),
				$customer_count,
				$payment_count
			);
			?>
		</p>
		<table class="widefat striped" style="max-width: 600px;">
			<thead>
				<tr>
					<th><?php esc_html_e( 'RCP Membership Status', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></th>
					<th><?php esc_html_e( 'Memberships', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $status_counts as $row ) { ?>
					<tr>
						<td><?php echo esc_html( ucfirst( $row->status ) ); ?></td>
						<td><?php echo esc_html( number_format_i18n( $row->total ) ); ?></td>
					</tr>
				<?php } ?>
			</tbody>
		</table>

		<h4><?php esc_html_e( 'What Will Be Migrated', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h4>
		<ul>
			<li><?php esc_html_e( 'Active and cancelled-but-not-yet-expired RCP memberships become active PMPro memberships', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
			<li><?php esc_html_e( 'Lifetime memberships are migrated as non-expiring memberships', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
			<li><?php esc_html_e( 'Expired memberships are added to each member\'s history with an "expired" status (no expiration emails are sent)', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
			<li><?php esc_html_e( 'Membership start dates, end dates, and billing amounts', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
			<li><?php esc_html_e( 'RCP payments become PMPro orders (abandoned payments are skipped)', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
			<li><?php esc_html_e( 'Active Stripe and PayPal subscriptions are linked to PMPro using their existing gateway subscription IDs, so members keep paying without re-entering a card (choose below)', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
		</ul>

		<h4><?php esc_html_e( 'Not Migrated', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h4>
		<ul>
			<li>
				<strong><?php esc_html_e( 'Braintree, 2Checkout, Authorize.net, and Other Gateway Subscriptions:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
				<?php esc_html_e( 'These members keep access until their current RCP expiration date and will need to check out again to renew. Cancel these subscriptions in your payment gateway so members are not billed twice.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?>
			</li>
			<li>
				<strong><?php esc_html_e( 'Pending Memberships:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
				<?php esc_html_e( 'Memberships that never completed checkout are skipped.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?>
			</li>
			<li>
				<strong><?php esc_html_e( 'Disabled Memberships:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
				<?php esc_html_e( 'Memberships an admin disabled in RCP are skipped.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?>
			</li>
			<li>
				<strong><?php esc_html_e( 'Customer and Membership Notes, Login IPs, and Email Verification Status', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
			</li>
			<li>
				<strong><?php esc_html_e( 'Payment Tax and Discount Details:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
				<?php esc_html_e( 'Orders keep the payment total and subtotal. Discount code usage and RCP account credits are not carried over.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?>
			</li>
		</ul>

		<h4><?php esc_html_e( 'Active Gateway Subscriptions', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h4>
		<?php
		if ( empty( $subscription_counts ) ) {
			?>
			<p><?php esc_html_e( 'No active, auto-renewing gateway subscriptions were found.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></p>
			<?php
		} else {
			$family_counts = array(
				'stripe' => 0,
				'paypal' => 0,
			);
			?>
			<ul>
				<?php
				foreach ( $subscription_counts as $gateway => $count ) {
					$family = pmprorcpmt_get_gateway_family( $gateway );
					if ( ! empty( $family ) ) {
						$family_counts[ $family ] += $count;
					}
					?>
					<li>
						<?php
						echo esc_html( pmprorcpmt_get_gateway_label( $gateway ) . ': ' . number_format_i18n( $count ) );
						if ( empty( $family ) ) {
							echo ' &mdash; <em>' . esc_html__( 'cannot be linked, see "Not Migrated" above', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</em>';
						}
						?>
					</li>
					<?php
				}
				?>
			</ul>
			<?php
			if ( ! empty( $family_counts['stripe'] ) ) {
				?>
				<p>
					<label for="pmprorcpmt_migrate_stripe">
						<input type="checkbox" name="pmprorcpmt_migrate_gateways[]" id="pmprorcpmt_migrate_stripe" value="stripe" checked="checked" />
						<?php printf( esc_html( _n( 'Link %d active Stripe subscription to PMPro', 'Link %d active Stripe subscriptions to PMPro', (int) $family_counts['stripe'], 'pmpro-restrict-content-pro-migration-toolkit' ) ), (int) $family_counts['stripe'] ); ?>
					</label>
				</p>
				<?php
			}
			if ( ! empty( $family_counts['paypal'] ) ) {
				?>
				<p>
					<label for="pmprorcpmt_migrate_paypal">
						<input type="checkbox" name="pmprorcpmt_migrate_gateways[]" id="pmprorcpmt_migrate_paypal" value="paypal" checked="checked" />
						<?php printf( esc_html( _n( 'Link %d active PayPal subscription to PMPro', 'Link %d active PayPal subscriptions to PMPro', (int) $family_counts['paypal'], 'pmpro-restrict-content-pro-migration-toolkit' ) ), (int) $family_counts['paypal'] ); ?>
					</label>
					<br />
					<span class="description"><?php esc_html_e( 'After you deactivate RCP, PayPal notifications sent to RCP\'s old listener URL are forwarded to PMPro. Enter your PayPal API credentials in Memberships > Settings > Payment Gateway so PMPro can cancel these subscriptions.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></span>
				</p>
				<?php
			}

			if ( ! empty( $family_counts['stripe'] ) ) {
				$rcp_settings = pmprorcpmt_get_rcp_settings();
				$is_sandbox   = isset( $rcp_settings['sandbox'] );
				$publishable  = get_option( 'pmpro_stripe_publishablekey', '' );
				$secret       = get_option( 'pmpro_stripe_secretkey', '' );
				if ( empty( $publishable ) && empty( $secret ) ) {
					// Default to the keys RCP was using for the same Stripe account.
					$publishable = $is_sandbox ? ( isset( $rcp_settings['stripe_test_publishable'] ) ? $rcp_settings['stripe_test_publishable'] : '' ) : ( isset( $rcp_settings['stripe_live_publishable'] ) ? $rcp_settings['stripe_live_publishable'] : '' );
					$secret      = $is_sandbox ? ( isset( $rcp_settings['stripe_test_secret'] ) ? $rcp_settings['stripe_test_secret'] : '' ) : ( isset( $rcp_settings['stripe_live_secret'] ) ? $rcp_settings['stripe_live_secret'] : '' );
				}
				?>
				<div id="pmprorcpmt_stripe_keys">
					<p><?php esc_html_e( 'Stripe subscriptions can only be managed from the same Stripe account RCP used. Confirm the API keys for that account below. Leave both keys blank if you have already connected that Stripe account in PMPro\'s payment settings.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></p>
					<table class="form-table">
						<tr>
							<th scope="row"><label for="pmpro_stripe_publishablekey"><?php esc_html_e( 'Stripe Publishable Key', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></label></th>
							<td><input type="text" class="regular-text" name="pmpro_stripe_publishablekey" id="pmpro_stripe_publishablekey" value="<?php echo esc_attr( $publishable ); ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="pmpro_stripe_secretkey"><?php esc_html_e( 'Stripe Secret Key', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></label></th>
							<td><input type="password" class="regular-text" name="pmpro_stripe_secretkey" id="pmpro_stripe_secretkey" value="<?php echo esc_attr( $secret ); ?>" autocomplete="off" /></td>
						</tr>
					</table>
				</div>
				<script type="text/javascript">
					jQuery(document).ready(function($) {
						function pmprorcpmtToggleStripeKeys() {
							$('#pmprorcpmt_stripe_keys').toggle($('#pmprorcpmt_migrate_stripe').is(':checked'));
						}
						$('#pmprorcpmt_migrate_stripe').change(pmprorcpmtToggleStripeKeys);
						pmprorcpmtToggleStripeKeys();
					});
				</script>
				<?php
			}

			$rcp_settings        = pmprorcpmt_get_rcp_settings();
			$current_environment = isset( $rcp_settings['sandbox'] ) ? 'sandbox' : 'live';
			?>
			<p>
				<label for="pmpro_gateway_environment"><?php esc_html_e( 'Gateway Environment:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></label>
				<select name="pmpro_gateway_environment" id="pmpro_gateway_environment">
					<option value="live" <?php selected( $current_environment, 'live' ); ?>><?php esc_html_e( 'Live/Production', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></option>
					<option value="sandbox" <?php selected( $current_environment, 'sandbox' ); ?>><?php esc_html_e( 'Sandbox/Testing', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></option>
				</select>
				<span class="description"><?php esc_html_e( 'Defaults to RCP\'s sandbox mode setting.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></span>
			</p>
			<?php
		}
		?>

		<h4><?php esc_html_e( 'Important Notes', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h4>
		<ul>
			<li><?php esc_html_e( 'The migration runs in the background using Action Scheduler. Large sites may take some time to complete.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
			<li><?php esc_html_e( 'Disconnect your RCP payment gateway or put the site in maintenance mode first so no new RCP signups or renewals happen during the migration.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
		</ul>

		<button class="button button-primary" type="submit"><?php esc_html_e( 'Queue Member Migrations', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></button>
		<?php
	}

	/**
	 * Show the results of the member migration, including what could not be migrated.
	 */
	static public function display_results() {
		global $wpdb;

		$rows    = $wpdb->get_results( "SELECT user_id, meta_value FROM $wpdb->usermeta WHERE meta_key = 'pmprorcpmt_migration_results'" );
		$counts  = array();
		$skipped = array();
		foreach ( $rows as $row ) {
			$results = maybe_unserialize( $row->meta_value );
			if ( ! is_array( $results ) ) {
				continue;
			}
			foreach ( $results as $result ) {
				$outcome = isset( $result['outcome'] ) ? $result['outcome'] : 'unknown';
				$counts[ $outcome ] = isset( $counts[ $outcome ] ) ? $counts[ $outcome ] + 1 : 1;
				$is_skipped = 0 === strpos( $outcome, 'skipped_' ) && 'skipped_duplicate' !== $outcome;
				if ( $is_skipped || in_array( $outcome, array( 'unlinked_subscription', 'subscription_link_failed' ), true ) ) {
					$skipped[] = array_merge( $result, array( 'user_id' => (int) $row->user_id ) );
				}
			}
		}

		$labels = static::get_outcome_labels();
		?>
		<p>
			<?php
			printf(
				/* translators: %d: number of members */
				esc_html__( 'Migrated %d RCP customers.', 'pmpro-restrict-content-pro-migration-toolkit' ),
				count( $rows )
			);
			?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=pmpro-memberslist' ) ); ?>"><?php esc_html_e( 'View Members', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></a>
			| <a href="<?php echo esc_url( admin_url( 'admin.php?page=pmpro-subscriptions' ) ); ?>"><?php esc_html_e( 'View Subscriptions', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></a>
			| <a href="<?php echo esc_url( admin_url( 'admin.php?page=pmpro-orders' ) ); ?>"><?php esc_html_e( 'View Orders', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></a>
		</p>
		<table class="widefat striped" style="max-width: 600px;">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Result', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></th>
					<th><?php esc_html_e( 'RCP Memberships', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $counts as $outcome => $count ) { ?>
					<tr>
						<td><?php echo esc_html( isset( $labels[ $outcome ] ) ? $labels[ $outcome ] : $outcome ); ?></td>
						<td><?php echo esc_html( number_format_i18n( $count ) ); ?></td>
					</tr>
				<?php } ?>
			</tbody>
		</table>

		<h4><?php esc_html_e( 'Not Migrated', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h4>
		<?php
		if ( empty( $skipped ) ) {
			?>
			<p><?php esc_html_e( 'Everything was migrated.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></p>
			<?php
			return;
		}

		$rcp_levels = pmprorcpmt_get_rcp_levels();
		?>
		<table class="widefat striped" style="max-width: 900px;">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Member', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></th>
					<th><?php esc_html_e( 'RCP Level', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></th>
					<th><?php esc_html_e( 'Gateway', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></th>
					<th><?php esc_html_e( 'Why', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php
				foreach ( array_slice( $skipped, 0, 100 ) as $item ) {
					$user = get_userdata( $item['user_id'] );
					?>
					<tr>
						<td><a href="<?php echo esc_url( get_edit_user_link( $item['user_id'] ) ); ?>"><?php echo esc_html( $user ? $user->user_login : '#' . $item['user_id'] ); ?></a></td>
						<td><?php echo esc_html( isset( $rcp_levels[ $item['rcp_level_id'] ] ) ? $rcp_levels[ $item['rcp_level_id'] ]->name : '#' . $item['rcp_level_id'] ); ?></td>
						<td><?php echo esc_html( pmprorcpmt_get_gateway_label( $item['gateway'] ) ); ?></td>
						<td><?php echo esc_html( isset( $labels[ $item['outcome'] ] ) ? $labels[ $item['outcome'] ] : $item['outcome'] ); ?></td>
					</tr>
					<?php
				}
				?>
			</tbody>
		</table>
		<?php
		if ( count( $skipped ) > 100 ) {
			echo '<p>' . esc_html( sprintf( __( 'Showing 100 of %d items.', 'pmpro-restrict-content-pro-migration-toolkit' ), count( $skipped ) ) ) . '</p>';
		}
	}

	/**
	 * Labels for each member migration outcome.
	 *
	 * @return array
	 */
	static public function get_outcome_labels() {
		return array(
			'linked_subscription'      => __( 'Active, gateway subscription linked (keeps billing)', 'pmpro-restrict-content-pro-migration-toolkit' ),
			'lifetime'                 => __( 'Active, lifetime (never expires)', 'pmpro-restrict-content-pro-migration-toolkit' ),
			'active_until_expiration'  => __( 'Active until the RCP expiration date', 'pmpro-restrict-content-pro-migration-toolkit' ),
			'expired'                  => __( 'Expired (added to membership history)', 'pmpro-restrict-content-pro-migration-toolkit' ),
			'unlinked_subscription'    => __( 'Recurring subscription not linked: access ends at the RCP expiration date. Cancel it at the gateway.', 'pmpro-restrict-content-pro-migration-toolkit' ),
			'subscription_link_failed' => __( 'Subscription could not be linked (it may already exist in PMPro)', 'pmpro-restrict-content-pro-migration-toolkit' ),
			'skipped_pending'          => __( 'Skipped: pending, never completed checkout', 'pmpro-restrict-content-pro-migration-toolkit' ),
			'skipped_disabled'         => __( 'Skipped: disabled in RCP', 'pmpro-restrict-content-pro-migration-toolkit' ),
			'skipped_unmapped_level'   => __( 'Skipped: RCP level is not mapped to a PMPro level', 'pmpro-restrict-content-pro-migration-toolkit' ),
			'skipped_duplicate'        => __( 'Merged: older membership for the same level', 'pmpro-restrict-content-pro-migration-toolkit' ),
		);
	}

	/**
	 * Process the step.
	 */
	static public function process_step() {
		$migrate_gateways = array();
		if ( ! empty( $_REQUEST['pmprorcpmt_migrate_gateways'] ) && is_array( $_REQUEST['pmprorcpmt_migrate_gateways'] ) ) {
			$migrate_gateways = array_intersect( array_map( 'sanitize_key', wp_unslash( $_REQUEST['pmprorcpmt_migrate_gateways'] ) ), array( 'stripe', 'paypal' ) );
		}

		if ( ! empty( $migrate_gateways ) && isset( $_REQUEST['pmpro_gateway_environment'] ) ) {
			// Linked subscriptions are created in this environment, so PMPro's settings must match.
			$environment = 'sandbox' === sanitize_text_field( wp_unslash( $_REQUEST['pmpro_gateway_environment'] ) ) ? 'sandbox' : 'live';
			update_option( 'pmpro_gateway_environment', $environment );
		}

		if ( in_array( 'stripe', $migrate_gateways, true ) ) {
			$publishable = isset( $_REQUEST['pmpro_stripe_publishablekey'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['pmpro_stripe_publishablekey'] ) ) : '';
			$secret      = isset( $_REQUEST['pmpro_stripe_secretkey'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['pmpro_stripe_secretkey'] ) ) : '';
			update_option( 'pmpro_gateway', 'stripe' );

			if ( ! empty( $publishable ) && ! empty( $secret ) ) {
				update_option( 'pmpro_stripe_publishablekey', $publishable );
				update_option( 'pmpro_stripe_secretkey', $secret );

				/**
				 * Filter whether to create the PMPro Stripe webhook when Stripe keys are saved.
				 *
				 * @since 0.1
				 *
				 * @param bool $create_webhook Whether to create the webhook. Default true.
				 */
				if ( apply_filters( 'pmprorcpmt_create_stripe_webhook', true ) && class_exists( 'PMProGateway_stripe' ) ) {
					try {
						$stripe = new PMProGateway_stripe();
						$stripe->update_webhook_events();
					} catch ( \Throwable $e ) {
						echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__( 'The Stripe webhook could not be set up automatically. Please check Memberships > Settings > Payment Gateway.', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</p></div>';
					}
				}
			}
		}

		// Queue up all RCP customers for migration.
		PMPro_Action_Scheduler::instance()->maybe_add_task(
			'pmprorcpmt_queue_user_migrations',
			array(
				'migrate_gateways' => implode( ',', $migrate_gateways ),
				'offset'           => 0,
			),
			'pmpro_async_tasks'
		);
		update_option( 'pmprorcpmt_users_queued', time(), false );

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Member migrations have been queued and will run in the background.', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</p></div>';
	}
}
