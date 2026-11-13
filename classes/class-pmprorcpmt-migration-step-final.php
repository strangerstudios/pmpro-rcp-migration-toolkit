<?php
class PMProRCPMT_Migration_Step_Final extends PMProRCPMT_Migration_Step {
	/**
	 * Get the step slug.
	 *
	 * @return string The step slug.
	 */
	static public function get_step_slug() {
		return 'final';
	}

	/**
	 * Get the step name. This will be displayed in the header of the step.
	 *
	 * @return string The step name.
	 */
	static public function get_step_name() {
		return esc_html__( 'Final Steps', 'pmpro-restrict-content-pro-migration-toolkit' );
	}

	/**
	 * Get the status of the step.
	 *
	 * @return string The status of the step. Possible values: 'not_started', 'in_progress', 'completed'.
	 */
	static public function get_step_status() {
		return 'not_started';
	}

	/**
	 * Whether the step should default to being expanded.
	 *
	 * @return bool True if the step should default to being expanded, false otherwise.
	 */
	static public function should_be_expanded() {
		return true;
	}

	/**
	 * Display the body content of the step.
	 */
	static public function display_step_body() {
		$rcp_active = function_exists( 'rcp_get_membership' );
		?>
		<p><?php esc_html_e( 'Once every step above shows a checkmark, review this checklist before you go live with Paid Memberships Pro.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></p>

		<h4><?php esc_html_e( 'Post-Migration Checklist', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h4>

		<h5><?php esc_html_e( '1. Verify Membership Levels', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h5>
		<ul>
			<li>
				<?php
				printf(
					/* translators: %s: Link to PMPro membership levels admin page */
					esc_html__( 'Review levels at %s', 'pmpro-restrict-content-pro-migration-toolkit' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=pmpro-membershiplevels' ) ) . '">' . esc_html__( 'Memberships > Settings > Levels', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</a>'
				);
				?>
			</li>
			<li><?php esc_html_e( 'Check pricing, trials, billing limits, and expiration settings against your RCP levels', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
		</ul>

		<h5><?php esc_html_e( '2. Verify Members, Subscriptions, and Orders', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h5>
		<ul>
			<li>
				<?php
				printf(
					/* translators: 1: Link to PMPro members admin page, 2: Link to PMPro subscriptions admin page */
					esc_html__( 'Check the %1$s and %2$s lists', 'pmpro-restrict-content-pro-migration-toolkit' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=pmpro-memberslist' ) ) . '">' . esc_html__( 'Members', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</a>',
					'<a href="' . esc_url( admin_url( 'admin.php?page=pmpro-subscriptions' ) ) . '">' . esc_html__( 'Subscriptions', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</a>'
				);
				?>
			</li>
			<li><?php esc_html_e( 'Spot-check a few members against their RCP record: level, status, expiration date, and gateway subscription ID', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
			<li><?php esc_html_e( 'Cancel any subscriptions listed as "not linked" in your payment gateway so those members are not billed after their access ends', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
		</ul>

		<h5><?php esc_html_e( '3. Connect Your Payment Gateway', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h5>
		<ul>
			<li>
				<?php
				printf(
					/* translators: %s: Link to PMPro payment settings admin page */
					esc_html__( 'Confirm your gateway at %s. Use the same Stripe or PayPal account RCP used, or linked subscriptions cannot be managed.', 'pmpro-restrict-content-pro-migration-toolkit' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=pmpro-paymentsettings' ) ) . '">' . esc_html__( 'Memberships > Settings > Payment Gateway', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</a>'
				);
				?>
			</li>
			<li>
				<?php
				printf(
					/* translators: %s: Link to the Stripe webhook help article */
					esc_html__( 'Stripe: make sure the PMPro webhook is set up so renewals and cancellations sync. See %s.', 'pmpro-restrict-content-pro-migration-toolkit' ),
					'<a href="https://www.paidmembershipspro.com/stripe-webhook-errors-missing-events/" target="_blank">' . esc_html__( 'Stripe webhook troubleshooting', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</a>'
				);
				?>
			</li>
			<li><?php esc_html_e( 'Stripe: you can delete the old RCP webhook endpoint (the one ending in ?listener=stripe) in your Stripe dashboard after RCP is deactivated', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
			<li>
				<?php
				printf(
					/* translators: %s: Link to the Add PayPal Express Add On */
					esc_html__( 'PayPal: enter your PayPal API credentials. To offer PayPal next to Stripe at checkout, use the %s.', 'pmpro-restrict-content-pro-migration-toolkit' ),
					'<a href="https://www.paidmembershipspro.com/add-ons/pmpro-add-paypal-express-option-checkout/" target="_blank">' . esc_html__( 'Add PayPal Express Add On', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</a>'
				);
				?>
			</li>
			<li><?php esc_html_e( 'Run a test checkout in sandbox mode, then switch to live', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
		</ul>

		<h5><?php esc_html_e( '4. Update Site Content and Navigation', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h5>
		<ul>
			<li><?php esc_html_e( 'Point menu links at the new PMPro pages (account, levels, checkout)', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
			<li><?php esc_html_e( 'Replace RCP shortcodes such as [register_form], [subscription_details], and [restrict] with PMPro shortcodes or blocks', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
			<li><?php esc_html_e( 'Redirect the old RCP registration and account page URLs if needed', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
			<li>
				<?php
				printf(
					/* translators: %s: Link to PMPro email templates admin page */
					esc_html__( 'Customize your member emails at %s', 'pmpro-restrict-content-pro-migration-toolkit' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=pmpro-emailtemplates' ) ) . '">' . esc_html__( 'Memberships > Settings > Email Templates', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</a>'
				);
				?>
			</li>
		</ul>

		<h5><?php esc_html_e( '5. Deactivate Restrict Content Pro', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h5>
		<ul>
			<li>
				<?php
				if ( $rcp_active ) {
					echo '<strong>' . esc_html__( 'Restrict Content Pro is still active.', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</strong> ';
				}
				esc_html_e( 'Both plugins restrict content and both can process renewals, so deactivate RCP once you have verified the migration. Deactivating keeps the RCP data in your database; do not delete the plugin until you no longer need it for reference.', 'pmpro-restrict-content-pro-migration-toolkit' );
				?>
			</li>
			<li><?php esc_html_e( 'Keep this toolkit active while PayPal subscriptions are still billing: it forwards PayPal notifications sent to RCP\'s old listener URL to PMPro.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
		</ul>

		<h4><?php esc_html_e( 'Need Help?', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h4>
		<ul>
			<li>
				<a href="https://www.paidmembershipspro.com/migrate-restrict-content-pro-to-pmpro/" target="_blank"><?php esc_html_e( 'Restrict Content Pro Migration Guide', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></a>
			</li>
			<li>
				<a href="https://www.paidmembershipspro.com/documentation/" target="_blank"><?php esc_html_e( 'PMPro Documentation', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></a>
			</li>
			<li>
				<a href="https://www.paidmembershipspro.com/support/" target="_blank"><?php esc_html_e( 'PMPro Support', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></a>
			</li>
		</ul>
		<?php
	}

	/**
	 * Process the step.
	 */
	static public function process_step() {
		// No processing needed for the final step.
	}
}
