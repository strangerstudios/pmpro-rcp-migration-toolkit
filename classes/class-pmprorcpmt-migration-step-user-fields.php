<?php
class PMProRCPMT_Migration_Step_User_Fields extends PMProRCPMT_Migration_Step {
	/**
	 * Get the step slug.
	 *
	 * @return string The step slug.
	 */
	static public function get_step_slug() {
		return 'user_fields';
	}

	/**
	 * Get the step name. This will be displayed in the header of the step.
	 *
	 * @return string The step name.
	 */
	static public function get_step_name() {
		return esc_html__( 'Migrate Custom User Fields', 'pmpro-restrict-content-pro-migration-toolkit' );
	}

	/**
	 * Get the status of the step.
	 *
	 * @return string The status of the step. Possible values: 'not_started', 'in_progress', 'completed'.
	 */
	static public function get_step_status() {
		return get_option( 'pmprorcpmt_user_fields_migrated' ) ? 'completed' : 'not_started';
	}

	/**
	 * Whether the step should default to being expanded.
	 *
	 * @return bool True if the step should default to being expanded, false otherwise.
	 */
	static public function should_be_expanded() {
		return 'not_started' === static::get_step_status() && 'not_started' !== PMProRCPMT_Migration_Step_Content_Restrictions::get_step_status();
	}

	/**
	 * Find user meta keys stored for RCP customers that look like custom profile fields.
	 *
	 * RCP has no field builder. Custom registration fields are added with code and saved
	 * to user meta, so we look for meta keys that aren't from WordPress core, RCP, or PMPro.
	 *
	 * @return array Meta key => number of customers with a value.
	 */
	static public function get_candidate_meta_keys() {
		global $wpdb;

		$customers_table = pmprorcpmt_table( 'customers' );
		$excluded        = array(
			'nickname', 'first_name', 'last_name', 'description', 'rich_editing', 'syntax_highlighting', 'comment_shortcuts',
			'admin_color', 'use_ssl', 'show_admin_bar_front', 'locale', 'dismissed_wp_pointers', 'show_welcome_panel',
			'session_tokens', 'community-events-location', 'default_password_nag', 'wporg_favorites', 'user_avatar',
			'billing_first_name', 'billing_last_name',
		);
		$rows = $wpdb->get_results(
			"SELECT um.meta_key, COUNT(DISTINCT um.user_id) AS total
			FROM $wpdb->usermeta um
			INNER JOIN $customers_table c ON c.user_id = um.user_id
			WHERE um.meta_value != ''
			AND um.meta_key NOT LIKE '\_%'
			AND um.meta_key NOT LIKE 'rcp\_%'
			AND um.meta_key NOT LIKE 'pmpro%'
			AND um.meta_key NOT LIKE '" . esc_sql( $wpdb->esc_like( $wpdb->base_prefix ) ) . "%'
			AND um.meta_key NOT LIKE 'closedpostboxes%'
			AND um.meta_key NOT LIKE 'metaboxhidden%'
			AND um.meta_key NOT LIKE 'import\_membership%'
			AND um.meta_key NOT LIKE 'manage%'
			AND um.meta_key NOT LIKE 'edit\_%'
			AND um.meta_key NOT LIKE 'screen\_layout%'
			GROUP BY um.meta_key
			ORDER BY total DESC, um.meta_key ASC
			LIMIT 50"
		);

		$keys = array();
		foreach ( $rows as $row ) {
			if ( ! in_array( $row->meta_key, $excluded, true ) ) {
				$keys[ $row->meta_key ] = (int) $row->total;
			}
		}
		return $keys;
	}

	/**
	 * Display the body content of the step.
	 */
	static public function display_step_body() {
		$migrated = get_option( 'pmprorcpmt_user_fields_migrated' );
		if ( ! empty( $migrated ) && is_array( $migrated ) ) {
			?>
			<p>
				<?php
				printf(
					/* translators: %s: Link to PMPro user fields admin page */
					esc_html__( 'Created these user fields in the "More Information" group. Review them at %s.', 'pmpro-restrict-content-pro-migration-toolkit' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=pmpro-userfields' ) ) . '">' . esc_html__( 'Memberships > Settings > User Fields', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</a>'
				);
				?>
			</p>
			<ul>
				<?php foreach ( $migrated as $meta_key ) { ?>
					<li><code><?php echo esc_html( $meta_key ); ?></code></li>
				<?php } ?>
			</ul>
			<?php
		}

		$candidates = static::get_candidate_meta_keys();
		?>
		<p><?php esc_html_e( 'Restrict Content Pro has no field builder. Custom registration fields are added with code and saved to user meta. PMPro User Fields read and write user meta with the same key, so existing values carry over without copying any data.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></p>

		<h4><?php esc_html_e( 'What Will Be Migrated', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h4>
		<ul>
			<li><?php esc_html_e( 'A PMPro text field for each user meta key you select, shown on the member profile and at checkout', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
			<li><?php esc_html_e( 'Existing values for those keys (they stay where they are in user meta)', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
			<li><?php esc_html_e( 'Existing PMPro user field groups are preserved', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
		</ul>

		<h4><?php esc_html_e( 'Not Migrated', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h4>
		<ul>
			<li>
				<strong><?php esc_html_e( 'Field Types, Labels, Options, and Validation:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
				<?php esc_html_e( 'These lived in your RCP custom code. Every field is created as a text field labeled from its meta key; change the type, label, and options in the PMPro User Fields settings.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?>
			</li>
			<li>
				<strong><?php esc_html_e( 'The Custom Code Itself:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
				<?php esc_html_e( 'Remove the RCP field code (hooks such as rcp_after_password_registration_field) once the PMPro fields are working.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?>
			</li>
		</ul>
		<?php
		if ( empty( $candidates ) ) {
			?>
			<p><em><?php esc_html_e( 'No custom user meta was found for your RCP customers.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></em></p>
			<button class="button" type="submit" name="pmprorcpmt_user_fields_none" value="1"><?php esc_html_e( 'Mark This Step Complete', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></button>
			<?php
			return;
		}
		?>
		<h4><?php esc_html_e( 'Custom User Meta Found on RCP Customers', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h4>
		<p class="description"><?php esc_html_e( 'Select only the keys that hold member profile data. Other plugins also store user meta, so not every key below is an RCP field.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></p>
		<table class="widefat striped" style="max-width: 600px;">
			<thead>
				<tr>
					<th class="check-column"></th>
					<th><?php esc_html_e( 'Meta Key', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></th>
					<th><?php esc_html_e( 'Customers With a Value', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $candidates as $meta_key => $count ) { ?>
					<tr>
						<th class="check-column"><input type="checkbox" name="pmprorcpmt_user_fields[]" id="pmprorcpmt_field_<?php echo esc_attr( $meta_key ); ?>" value="<?php echo esc_attr( $meta_key ); ?>" <?php checked( is_array( $migrated ) && in_array( $meta_key, $migrated, true ) ); ?> /></th>
						<td><label for="pmprorcpmt_field_<?php echo esc_attr( $meta_key ); ?>"><code><?php echo esc_html( $meta_key ); ?></code></label></td>
						<td><?php echo esc_html( number_format_i18n( $count ) ); ?></td>
					</tr>
				<?php } ?>
			</tbody>
		</table>
		<p><button class="button button-primary" type="submit"><?php esc_html_e( 'Create User Fields', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></button></p>
		<?php
	}

	/**
	 * Process the step.
	 */
	static public function process_step() {
		if ( ! empty( $_POST['pmprorcpmt_user_fields_none'] ) ) {
			update_option( 'pmprorcpmt_user_fields_migrated', 'none', false );
			return;
		}

		$meta_keys = array();
		if ( ! empty( $_POST['pmprorcpmt_user_fields'] ) && is_array( $_POST['pmprorcpmt_user_fields'] ) ) {
			foreach ( wp_unslash( $_POST['pmprorcpmt_user_fields'] ) as $meta_key ) {
				// Keep the meta key's case so it matches the existing user meta.
				$meta_key = preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $meta_key );
				if ( '' !== $meta_key ) {
					$meta_keys[] = $meta_key;
				}
			}
		}
		if ( empty( $meta_keys ) ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Select at least one meta key to create user fields.', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</p></div>';
			return;
		}

		$group_name = __( 'More Information', 'pmpro-restrict-content-pro-migration-toolkit' );
		$user_fields_settings = get_option( 'pmpro_user_fields_settings', array() );
		if ( ! is_array( $user_fields_settings ) ) {
			$user_fields_settings = array();
		}

		// Add to an existing group with the same name instead of overwriting existing PMPro user field groups.
		$group_key = false;
		foreach ( $user_fields_settings as $key => $group ) {
			if ( ! empty( $group->name ) && $group->name === $group_name ) {
				$group_key = $key;
				break;
			}
		}
		if ( false === $group_key ) {
			$group              = new stdClass();
			$group->name        = $group_name;
			$group->checkout    = 'yes';
			$group->profile     = 'yes';
			$group->description = '';
			$group->levels      = array();
			$group->fields      = array();
			$user_fields_settings[] = $group;
			$group_key = count( $user_fields_settings ) - 1;
		}

		$existing_names = array();
		foreach ( $user_fields_settings as $group ) {
			if ( ! empty( $group->fields ) ) {
				foreach ( $group->fields as $field ) {
					$existing_names[] = $field->name;
				}
			}
		}

		foreach ( $meta_keys as $meta_key ) {
			// Don't create a duplicate field if this key is already a PMPro user field.
			if ( in_array( $meta_key, $existing_names, true ) ) {
				continue;
			}

			$field                = new stdClass();
			$field->name          = $meta_key;
			$field->label         = ucwords( str_replace( array( '_', '-' ), ' ', $meta_key ) );
			$field->type          = 'text';
			$field->required      = 'no';
			$field->readonly      = 'no';
			$field->profile       = 'yes';
			$field->wrapper_class = '';
			$field->element_class = '';
			$field->hint          = '';
			$field->options       = '';
			$user_fields_settings[ $group_key ]->fields[] = $field;
		}

		update_option( 'pmpro_user_fields_settings', $user_fields_settings, false );
		update_option( 'pmprorcpmt_user_fields_migrated', array_values( $meta_keys ), false );

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'User fields created.', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</p></div>';
	}
}
