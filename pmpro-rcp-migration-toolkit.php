<?php
/*
Plugin Name: Paid Memberships Pro - Restrict Content Pro Migration Toolkit Add On
Plugin URI: https://www.paidmembershipspro.com/add-ons/pmpro-rcp-migration-toolkit-add-on/
Description: Tools to help you migrate your membership site data from Restrict Content Pro (Kadence Memberships) to Paid Memberships Pro.
Version: 0.1
Author: Paid Memberships Pro
Author URI: https://www.paidmembershipspro.com
Text Domain: pmpro-rcp-migration-toolkit
Domain Path: /languages
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
*/

define( 'PMPRORCPMT_DIR', dirname( __FILE__ ) );

require_once PMPRORCPMT_DIR . '/includes/functions.php';
require_once PMPRORCPMT_DIR . '/includes/background-tasks.php';

/**
 * Load the plugin text domain for translations.
 *
 * @since 0.1
 */
function pmprorcpmt_load_textdomain() {
	load_plugin_textdomain( 'pmpro-rcp-migration-toolkit', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'pmprorcpmt_load_textdomain' );

/**
 * Add a new admin page under the "Memberships" menu for the migration toolkit.
 *
 * @since 0.1
 */
function pmprorcpmt_menu() {
	// Bail if Paid Memberships Pro is not active.
	if ( ! defined( 'PMPRO_VERSION' ) ) {
		return;
	}

	add_submenu_page(
		'pmpro-dashboard',
		__( 'Restrict Content Pro Migration Toolkit', 'pmpro-rcp-migration-toolkit' ),
		__( 'RCP Migration Toolkit', 'pmpro-rcp-migration-toolkit' ),
		'manage_options',
		'pmpro-rcp-migration-toolkit',
		'pmprorcpmt_page'
	);
}
add_action( 'admin_menu', 'pmprorcpmt_menu' );

/**
 * Show an admin notice if Paid Memberships Pro is not active.
 *
 * @since 0.1
 */
function pmprorcpmt_missing_pmpro_notice() {
	if ( defined( 'PMPRO_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	?>
	<div class="notice notice-warning">
		<p><?php esc_html_e( 'The Restrict Content Pro Migration Toolkit requires Paid Memberships Pro. Please install and activate Paid Memberships Pro to use the migration tools.', 'pmpro-rcp-migration-toolkit' ); ?></p>
	</div>
	<?php
}
add_action( 'admin_notices', 'pmprorcpmt_missing_pmpro_notice' );

/**
 * Display the content of the Restrict Content Pro Migration Toolkit admin page.
 *
 * @since 0.1
 */
function pmprorcpmt_page() {
	include_once PMPRORCPMT_DIR . '/classes/class-pmprorcpmt-migration-step.php';
	include_once PMPRORCPMT_DIR . '/classes/class-pmprorcpmt-migration-step-license.php';
	include_once PMPRORCPMT_DIR . '/classes/class-pmprorcpmt-migration-step-levels.php';
	include_once PMPRORCPMT_DIR . '/classes/class-pmprorcpmt-migration-step-users.php';
	include_once PMPRORCPMT_DIR . '/classes/class-pmprorcpmt-migration-step-content-restrictions.php';
	include_once PMPRORCPMT_DIR . '/classes/class-pmprorcpmt-migration-step-user-fields.php';
	include_once PMPRORCPMT_DIR . '/classes/class-pmprorcpmt-migration-step-other.php';
	include_once PMPRORCPMT_DIR . '/classes/class-pmprorcpmt-migration-step-final.php';

	?>
	<div class="wrap pmpro_admin">
		<h1><?php esc_html_e( 'Restrict Content Pro Migration Toolkit', 'pmpro-rcp-migration-toolkit' ); ?></h1>
		<?php

		// The background migrations need the Action Scheduler bundled with PMPro 3.5+.
		if ( ! class_exists( 'PMPro_Action_Scheduler' ) || ! function_exists( 'as_get_scheduled_actions' ) ) {
			?>
			<div class="notice notice-error"><p><?php esc_html_e( 'This toolkit requires a newer version of Paid Memberships Pro that includes Action Scheduler. Please update Paid Memberships Pro and try again.', 'pmpro-rcp-migration-toolkit' ); ?></p></div>
			</div>
			<?php
			return;
		}

		// The toolkit reads the RCP database tables directly, so RCP itself may be active or deactivated.
		if ( ! pmprorcpmt_rcp_data_exists() ) {
			?>
			<div class="notice notice-error"><p><?php esc_html_e( 'No Restrict Content Pro (Kadence Memberships) data was found in this database. The toolkit looks for the RCP membership levels, customers, and memberships tables created by Restrict Content Pro 3.0 or later.', 'pmpro-rcp-migration-toolkit' ); ?></p></div>
			</div>
			<?php
			return;
		}

		PMProRCPMT_Migration_Step_License::maybe_process_step();
		PMProRCPMT_Migration_Step_Levels::maybe_process_step();
		PMProRCPMT_Migration_Step_Users::maybe_process_step();
		PMProRCPMT_Migration_Step_Content_Restrictions::maybe_process_step();
		PMProRCPMT_Migration_Step_User_Fields::maybe_process_step();
		PMProRCPMT_Migration_Step_Other::maybe_process_step();
		PMProRCPMT_Migration_Step_Final::maybe_process_step();
		?>
		<p><?php esc_html_e( 'This toolkit moves your Restrict Content Pro (now Kadence Memberships) membership levels, members, active subscriptions, content restrictions, and custom user fields into Paid Memberships Pro.', 'pmpro-rcp-migration-toolkit' ); ?></p>
		<p><?php /* translators: %s: Link to the migration guide */ printf( esc_html__( 'Back up your database first, then work through the steps below in order. For the full process, see our %s.', 'pmpro-rcp-migration-toolkit' ), '<a href="https://www.paidmembershipspro.com/migrate-restrict-content-pro-to-pmpro/" target="_blank">' . esc_html__( 'Restrict Content Pro migration guide', 'pmpro-rcp-migration-toolkit' ) . '</a>' ); ?></p>
		<?php
		PMProRCPMT_Migration_Step_License::display_step();
		PMProRCPMT_Migration_Step_Levels::display_step();
		PMProRCPMT_Migration_Step_Users::display_step();
		PMProRCPMT_Migration_Step_Content_Restrictions::display_step();
		PMProRCPMT_Migration_Step_User_Fields::display_step();
		PMProRCPMT_Migration_Step_Other::display_step();
		PMProRCPMT_Migration_Step_Final::display_step();
		?>
	</div>
	<?php
}
