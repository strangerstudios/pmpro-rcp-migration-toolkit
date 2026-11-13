<?php
class PMProRCPMT_Migration_Step_Other extends PMProRCPMT_Migration_Step {
	/**
	 * Get the step slug.
	 *
	 * @return string The step slug.
	 */
	static public function get_step_slug() {
		return 'other';
	}

	/**
	 * Get the step name. This will be displayed in the header of the step.
	 *
	 * @return string The step name.
	 */
	static public function get_step_name() {
		return esc_html__( 'Migrate Other Settings', 'pmpro-restrict-content-pro-migration-toolkit' );
	}

	/**
	 * Get the status of the step.
	 *
	 * @return string The status of the step. Possible values: 'not_started', 'in_progress', 'completed'.
	 */
	static public function get_step_status() {
		return get_option( 'pmprorcpmt_other_settings_migrated' ) ? 'completed' : 'not_started';
	}

	/**
	 * Whether the step should default to being expanded.
	 *
	 * @return bool True if the step should default to being expanded, false otherwise.
	 */
	static public function should_be_expanded() {
		return 'not_started' === static::get_step_status() && 'not_started' !== PMProRCPMT_Migration_Step_User_Fields::get_step_status();
	}

	/**
	 * Display the body content of the step.
	 */
	static public function display_step_body() {
		global $wpdb;

		$rcp_settings   = pmprorcpmt_get_rcp_settings();
		$discount_count = pmprorcpmt_table_exists( 'discounts' ) ? (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . pmprorcpmt_table( 'discounts' ) ) : 0;
		?>
		<h4><?php esc_html_e( 'What Will Be Migrated', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h4>
		<ul>
			<li>
				<strong><?php esc_html_e( 'Membership Pages:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
				<?php esc_html_e( 'Account, Billing, Cancel, Checkout, Confirmation, Orders, Levels, Login, and Profile pages will be created if PMPro has none yet.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?>
			</li>
			<li>
				<strong><?php esc_html_e( 'Payment Currency:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
				<?php
				if ( ! empty( $rcp_settings['currency'] ) ) {
					/* translators: %s: currency code */
					printf( esc_html__( 'Your RCP currency (%s) will be applied to PMPro.', 'pmpro-restrict-content-pro-migration-toolkit' ), esc_html( $rcp_settings['currency'] ) );
				} else {
					esc_html_e( 'Your RCP currency setting will be applied to PMPro.', 'pmpro-restrict-content-pro-migration-toolkit' );
				}
				?>
			</li>
			<li>
				<strong><?php esc_html_e( 'Business Name and Address:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
				<?php esc_html_e( 'From your RCP invoice settings. RCP stores city, state, and postal code in one line, which is copied into the PMPro City field for you to split.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?>
			</li>
		</ul>

		<h4><?php esc_html_e( 'Not Migrated', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h4>
		<ul>
			<li>
				<strong><?php esc_html_e( 'Discount Codes:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
				<?php
				printf(
					/* translators: 1: number of RCP discount codes, 2: Link to PMPro discount codes admin page */
					esc_html__( '%1$d RCP discount codes found. Recreate the ones you still need at %2$s.', 'pmpro-restrict-content-pro-migration-toolkit' ),
					(int) $discount_count,
					'<a href="' . esc_url( admin_url( 'admin.php?page=pmpro-discountcodes' ) ) . '">' . esc_html__( 'Memberships > Discount Codes', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</a>'
				);
				?>
			</li>
			<li>
				<strong><?php esc_html_e( 'Email Templates and Renewal/Expiration Reminders:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
				<?php
				printf(
					/* translators: %s: Link to PMPro email templates admin page */
					esc_html__( 'Configure email templates and reminders at %s.', 'pmpro-restrict-content-pro-migration-toolkit' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=pmpro-emailtemplates' ) ) . '">' . esc_html__( 'Memberships > Settings > Email Templates', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</a>'
				);
				?>
			</li>
			<li>
				<strong><?php esc_html_e( 'Invoice Header, Footer, Logo, and Notes', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
			</li>
			<li>
				<strong><?php esc_html_e( 'Login Redirects, Login Sharing Prevention, and Email Verification Settings', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
			</li>
			<li>
				<strong><?php esc_html_e( 'Group Accounts (RCP Group Accounts Add-on):', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
				<?php
				printf(
					/* translators: %s: Link to Group Accounts Add On */
					esc_html__( 'Use the %s to enable group/corporate membership functionality.', 'pmpro-restrict-content-pro-migration-toolkit' ),
					'<a href="https://www.paidmembershipspro.com/add-ons/group-accounts/" target="_blank">' . esc_html__( 'Group Accounts Add On', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</a>'
				);
				?>
			</li>
			<li>
				<strong><?php esc_html_e( 'Your RCP Registration and Account Pages:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
				<?php esc_html_e( 'They are left in place. Unpublish or redirect them once the new PMPro pages are live.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?>
			</li>
		</ul>

		<button class="button button-primary" type="submit"><?php esc_html_e( 'Migrate Other Settings', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></button>
		<?php
	}

	/**
	 * Process the step.
	 */
	static public function process_step() {
		// Create membership pages if no pages are assigned.
		global $pmpro_pages;
		if ( empty( $pmpro_pages['account'] ) &&
				empty( $pmpro_pages['billing'] ) &&
				empty( $pmpro_pages['cancel'] ) &&
				empty( $pmpro_pages['checkout'] ) &&
				empty( $pmpro_pages['confirmation'] ) &&
				empty( $pmpro_pages['invoice'] ) &&
				empty( $pmpro_pages['levels'] ) &&
				empty( $pmpro_pages['member_profile_edit'] ) ) {
			$pages = array();
			$pages['account']             = __( 'Membership Account', 'pmpro-restrict-content-pro-migration-toolkit' );
			$pages['billing']             = __( 'Membership Billing', 'pmpro-restrict-content-pro-migration-toolkit' );
			$pages['cancel']              = __( 'Membership Cancel', 'pmpro-restrict-content-pro-migration-toolkit' );
			$pages['checkout']            = __( 'Membership Checkout', 'pmpro-restrict-content-pro-migration-toolkit' );
			$pages['confirmation']        = __( 'Membership Confirmation', 'pmpro-restrict-content-pro-migration-toolkit' );
			$pages['invoice']             = __( 'Membership Orders', 'pmpro-restrict-content-pro-migration-toolkit' );
			$pages['levels']              = __( 'Membership Levels', 'pmpro-restrict-content-pro-migration-toolkit' );
			$pages['login']               = __( 'Log In', 'pmpro-restrict-content-pro-migration-toolkit' );
			$pages['member_profile_edit'] = __( 'Your Profile', 'pmpro-restrict-content-pro-migration-toolkit' );
			pmpro_generatePages( $pages );
		}

		$rcp_settings = pmprorcpmt_get_rcp_settings();

		// Migrate currency.
		if ( ! empty( $rcp_settings['currency'] ) ) {
			update_option( 'pmpro_currency', $rcp_settings['currency'] );
		}

		// Migrate business address from the RCP invoice settings, keeping any PMPro values RCP doesn't have.
		$business_address = get_option( 'pmpro_business_address', array() );
		if ( ! is_array( $business_address ) ) {
			$business_address = array();
		}
		$rcp_address = array(
			'name'    => ! empty( $rcp_settings['invoice_company'] ) ? $rcp_settings['invoice_company'] : ( ! empty( $rcp_settings['invoice_name'] ) ? $rcp_settings['invoice_name'] : '' ),
			'street'  => ! empty( $rcp_settings['invoice_address'] ) ? $rcp_settings['invoice_address'] : '',
			'street2' => ! empty( $rcp_settings['invoice_address_2'] ) ? $rcp_settings['invoice_address_2'] : '',
			'city'    => ! empty( $rcp_settings['invoice_city_state_zip'] ) ? $rcp_settings['invoice_city_state_zip'] : '',
		);
		foreach ( $rcp_address as $key => $value ) {
			if ( '' !== $value ) {
				$business_address[ $key ] = sanitize_text_field( $value );
			}
		}
		$business_address = wp_parse_args( $business_address, array( 'name' => '', 'street' => '', 'street2' => '', 'city' => '', 'state' => '', 'zip' => '', 'country' => '', 'phone' => '' ) );
		update_option( 'pmpro_business_address', $business_address );

		update_option( 'pmprorcpmt_other_settings_migrated', time(), false );

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Other settings migrated.', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</p></div>';
	}
}
