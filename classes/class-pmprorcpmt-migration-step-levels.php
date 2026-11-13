<?php
class PMProRCPMT_Migration_Step_Levels extends PMProRCPMT_Migration_Step {
	/**
	 * Get the step slug.
	 *
	 * @return string The step slug.
	 */
	static public function get_step_slug() {
		return 'levels';
	}

	/**
	 * Get the step name. This will be displayed in the header of the step.
	 *
	 * @return string The step name.
	 */
	static public function get_step_name() {
		return esc_html__( 'Migrate Membership Levels', 'pmpro-restrict-content-pro-migration-toolkit' );
	}

	/**
	 * Get the status of the step.
	 *
	 * @return string The status of the step. Possible values: 'not_started', 'in_progress', 'completed'.
	 */
	static public function get_step_status() {
		return empty( get_option( 'pmprorcpmt_level_map', array() ) ) ? 'not_started' : 'completed';
	}

	/**
	 * Whether the step should default to being expanded.
	 *
	 * @return bool True if the step should default to being expanded, false otherwise.
	 */
	static public function should_be_expanded() {
		return 'not_started' === static::get_step_status();
	}

	/**
	 * Display the body content of the step.
	 */
	static public function display_step_body() {
		$rcp_levels = pmprorcpmt_get_rcp_levels();

		// If there are no RCP levels, there is nothing to migrate.
		if ( empty( $rcp_levels ) ) {
			?>
			<p><?php esc_html_e( 'No Restrict Content Pro membership levels found.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></p>
			<?php
			return;
		}

		// Get the current level mapping from options. RCP level ID => PMPro level ID.
		$level_map = get_option( 'pmprorcpmt_level_map', array() );

		// If there is no mapping yet, show a button to run the full migration.
		if ( empty( $level_map ) ) {
			?>
			<p>
				<?php
				printf(
					/* translators: %d: number of RCP membership levels */
					esc_html( _n( 'Found %d Restrict Content Pro membership level.', 'Found %d Restrict Content Pro membership levels.', count( $rcp_levels ), 'pmpro-restrict-content-pro-migration-toolkit' ) ),
					count( $rcp_levels )
				);
				?>
			</p>
			<h4><?php esc_html_e( 'What Will Be Migrated', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h4>
			<ul>
				<li><?php esc_html_e( 'Membership level names and descriptions', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
				<li><?php esc_html_e( 'Price and signup fee (the fee is added to the initial payment)', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
				<li><?php esc_html_e( 'Recurring billing (billing amount, cycle number, and cycle period from the level duration)', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
				<li><?php esc_html_e( 'Membership expiration for free or non-renewing levels with a duration', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
				<li><?php esc_html_e( 'Lifetime (unlimited duration) levels as non-expiring levels', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
				<li><?php esc_html_e( 'Free trials, as a delayed first recurring payment (requires PMPro 3.9 or later)', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
				<li><?php esc_html_e( 'Payment plans (maximum renewals) as a billing cycle limit', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
				<li><?php esc_html_e( 'Level status (inactive levels will not allow new signups) and display order', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
				<li><?php esc_html_e( 'All levels are placed in one level group that follows your RCP "multiple memberships" setting', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
			</ul>

			<h4><?php esc_html_e( 'Not Migrated', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h4>
			<ul>
				<li>
					<strong><?php esc_html_e( 'User Role Granted by the Level:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
					<?php
					printf(
						/* translators: %s: Link to the Roles Add On */
						esc_html__( 'Use the %s if members need a specific WordPress role.', 'pmpro-restrict-content-pro-migration-toolkit' ),
						'<a href="https://www.paidmembershipspro.com/add-ons/pmpro-roles/" target="_blank">' . esc_html__( 'Roles Add On', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</a>'
					);
					?>
				</li>
				<li>
					<strong><?php esc_html_e( 'Access Levels (0-10):', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
					<?php esc_html_e( 'PMPro does not use numeric access levels. They are used during the Content Restrictions step to decide which PMPro levels get access, then discarded.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?>
				</li>
				<li>
					<strong><?php esc_html_e( 'What Happens After the Final Payment-Plan Payment:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
					<?php esc_html_e( 'RCP\'s "grant lifetime access" / "end membership" choice is not copied. Review levels with a billing cycle limit and set an expiration if needed.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?>
				</li>
				<li>
					<strong><?php esc_html_e( 'Exact Trial Lengths in Months or Years:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
					<?php esc_html_e( 'PMPro delays the first payment by a number of days, so month and year trials are converted at 30 and 365 days.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?>
				</li>
				<li>
					<strong><?php esc_html_e( 'Signup Fees on Trial Levels:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
					<?php esc_html_e( 'Levels with a free trial start with a $0 initial payment.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?>
				</li>
				<li>
					<strong><?php esc_html_e( 'Proration on Upgrades and Downgrades', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
				</li>
			</ul>

			<h4><?php esc_html_e( 'After Migration', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h4>
			<p>
				<?php
				printf(
					/* translators: %s: Link to PMPro membership levels admin page */
					esc_html__( 'Review your levels at %s to confirm pricing, trials, and expiration settings.', 'pmpro-restrict-content-pro-migration-toolkit' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=pmpro-membershiplevels' ) ) . '">' . esc_html__( 'Memberships > Settings > Levels', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</a>'
				);
				?>
			</p>

			<button class="button button-primary" type="submit" name="level-step-action" value="migrate_levels"><?php esc_html_e( 'Migrate All Levels Now', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></button>
			<hr />
			<a href="#" id="pmprorcpmt_show_manual_level_mapping"><?php esc_html_e( 'Or, map levels manually', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></a>
			<script type="text/javascript">
				jQuery(document).ready(function($) {
					$('#pmprorcpmt_show_manual_level_mapping').click(function(e) {
						e.preventDefault();
						$('#pmprorcpmt_level_mapping_div').show();
						$(this).hide();
					});
				});
			</script>
			<?php
		}

		// Show a manual level mapping form. This is hidden until the "map levels manually"
		// link is clicked unless a level map has already been saved.
		?>
		<div id="pmprorcpmt_level_mapping_div" style="<?php echo empty( $level_map ) ? 'display:none;' : ''; ?>">
			<table class="widefat striped" style="max-width: 900px;">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'RCP Level', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></th>
						<th scope="col"><?php esc_html_e( 'RCP Pricing', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Access Level', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Map to PMPro Level', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php
				// Get all PMPro levels.
				$pmpro_levels = pmpro_getAllLevels( true );

				foreach ( $rcp_levels as $rcp_level_id => $rcp_level ) {
					?>
					<tr>
						<td><?php echo esc_html( $rcp_level->name ); ?></td>
						<td><?php echo esc_html( self::describe_rcp_pricing( $rcp_level ) ); ?></td>
						<td><?php echo esc_html( (int) $rcp_level->level ); ?></td>
						<td>
							<select name="pmprorcpmt_level_map[<?php echo esc_attr( $rcp_level_id ); ?>]">
								<option value=""><?php esc_html_e( 'Select PMPro Level', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></option>
								<?php
								foreach ( $pmpro_levels as $level ) {
									?>
									<option value="<?php echo esc_attr( $level->id ); ?>" <?php selected( isset( $level_map[ $rcp_level_id ] ) && $level_map[ $rcp_level_id ] == $level->id ); ?>>
										<?php echo esc_html( $level->name ); ?>
									</option>
									<?php
								}
								?>
							</select>
						</td>
					</tr>
					<?php
				}
				?>
				</tbody>
			</table>
			<p><button class="button button-primary" type="submit" name="level-step-action" value="save_level_map"><?php esc_html_e( 'Save Level Map', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></button></p>
		</div>
		<?php
	}

	/**
	 * Describe an RCP level's pricing for display.
	 *
	 * @param object $rcp_level RCP level row.
	 * @return string
	 */
	static public function describe_rcp_pricing( $rcp_level ) {
		$price = (float) $rcp_level->price;
		if ( $price <= 0 && (int) $rcp_level->duration <= 0 ) {
			return __( 'Free, lifetime', 'pmpro-restrict-content-pro-migration-toolkit' );
		}

		$text = $price > 0 ? pmpro_formatPrice( $price ) : __( 'Free', 'pmpro-restrict-content-pro-migration-toolkit' );
		if ( (int) $rcp_level->duration > 0 ) {
			$text .= ' / ' . (int) $rcp_level->duration . ' ' . $rcp_level->duration_unit . ( (int) $rcp_level->duration > 1 ? 's' : '' );
		} else {
			$text .= ' ' . __( 'lifetime', 'pmpro-restrict-content-pro-migration-toolkit' );
		}
		if ( (float) $rcp_level->fee != 0 ) {
			$text .= ', ' . sprintf( __( 'fee %s', 'pmpro-restrict-content-pro-migration-toolkit' ), pmpro_formatPrice( (float) $rcp_level->fee ) );
		}
		if ( (int) $rcp_level->trial_duration > 0 ) {
			$text .= ', ' . sprintf( __( '%1$d %2$s trial', 'pmpro-restrict-content-pro-migration-toolkit' ), (int) $rcp_level->trial_duration, $rcp_level->trial_duration_unit );
		}
		return $text;
	}

	/**
	 * Process the step.
	 */
	static public function process_step() {
		// Check the level step action.
		if ( ! isset( $_POST['level-step-action'] ) ) {
			return;
		}

		$action = sanitize_text_field( wp_unslash( $_POST['level-step-action'] ) );

		if ( 'migrate_levels' === $action ) {
			// If the level map is not empty, do not run the migration again.
			$level_map = get_option( 'pmprorcpmt_level_map', array() );
			if ( ! empty( $level_map ) ) {
				wp_die( esc_html__( 'Level migration has already been completed. To re-run the migration, please clear the existing level map first.', 'pmpro-restrict-content-pro-migration-toolkit' ) );
			}

			$rcp_levels   = pmprorcpmt_get_rcp_levels();
			$rcp_settings = pmprorcpmt_get_rcp_settings();
			$level_map    = array();

			// RCP either allows one membership per customer or multiple. Mirror that with a single PMPro level group.
			$allow_multiple = ! empty( $rcp_settings['multiple_memberships'] );
			$group_id       = pmpro_create_level_group( __( 'Restrict Content Pro Levels', 'pmpro-restrict-content-pro-migration-toolkit' ), $allow_multiple );

			foreach ( $rcp_levels as $rcp_level_id => $rcp_level ) {
				$price    = (float) $rcp_level->price;
				$fee      = (float) $rcp_level->fee;
				$duration = (int) $rcp_level->duration;
				$period   = pmprorcpmt_convert_period( $rcp_level->duration_unit );

				$new_pmpro_level = new PMPro_Membership_Level();
				$new_pmpro_level->get_empty_membership_level();
				$new_pmpro_level->name          = $rcp_level->name;
				$new_pmpro_level->description   = $rcp_level->description;
				$new_pmpro_level->allow_signups = 'active' === $rcp_level->status ? 1 : 0;
				$new_pmpro_level->initial_payment = max( 0, $price + $fee );

				$trial_days = 0;
				if ( $duration > 0 && ! empty( $period ) && pmprorcpmt_level_is_recurring( $rcp_level ) ) {
					// Recurring level.
					$new_pmpro_level->billing_amount = $price;
					$new_pmpro_level->cycle_number   = $duration;
					$new_pmpro_level->cycle_period   = $period;
					$new_pmpro_level->billing_limit  = (int) $rcp_level->maximum_renewals;

					// RCP free trials become a $0 initial payment with a delayed first recurring payment.
					if ( (int) $rcp_level->trial_duration > 0 && function_exists( 'pmpro_get_subscription_delay' ) ) {
						$new_pmpro_level->initial_payment = 0;
						$trial_days = pmprorcpmt_trial_to_days( $rcp_level->trial_duration, $rcp_level->trial_duration_unit );
					}
				} elseif ( $duration > 0 && ! empty( $period ) ) {
					// Free or non-renewing level with a set duration.
					$new_pmpro_level->expiration_number = $duration;
					$new_pmpro_level->expiration_period = $period;
				}

				$new_pmpro_level->save();

				if ( $trial_days > 0 ) {
					update_option( 'pmpro_subscription_delay_' . intval( $new_pmpro_level->id ), $trial_days );
				}

				if ( ! empty( $group_id ) ) {
					pmpro_add_level_to_group( $new_pmpro_level->id, $group_id );
				}

				// Store the mapping.
				$level_map[ $rcp_level_id ] = $new_pmpro_level->id;
			}

			update_option( 'pmprorcpmt_level_map', $level_map );

			// Keep the RCP display order, after any existing PMPro levels.
			$level_order = array_filter( explode( ',', (string) get_option( 'pmpro_level_order', '' ) ) );
			$level_order = array_merge( $level_order, array_values( $level_map ) );
			update_option( 'pmpro_level_order', implode( ',', array_unique( $level_order ) ) );

			// Break the PMPro levels cache to reflect new levels.
			pmpro_getAllLevels( true, true, true );

			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( _n( 'Migrated %d membership level.', 'Migrated %d membership levels.', count( $level_map ), 'pmpro-restrict-content-pro-migration-toolkit' ), count( $level_map ) ) ) . '</p></div>';
		} elseif ( 'save_level_map' === $action ) {
			// Save the manually submitted level mapping.
			$new_level_map = array();
			if ( ! empty( $_REQUEST['pmprorcpmt_level_map'] ) && is_array( $_REQUEST['pmprorcpmt_level_map'] ) ) {
				foreach ( $_REQUEST['pmprorcpmt_level_map'] as $rcp_level_id => $pmpro_level_id ) {
					$rcp_level_id   = intval( $rcp_level_id );
					$pmpro_level_id = intval( $pmpro_level_id );
					if ( $rcp_level_id > 0 && $pmpro_level_id > 0 ) {
						$new_level_map[ $rcp_level_id ] = $pmpro_level_id;
					}
				}
			}
			update_option( 'pmprorcpmt_level_map', $new_level_map );
		}
	}
}
