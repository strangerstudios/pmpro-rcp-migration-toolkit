<?php
class PMProRCPMT_Migration_Step_Content_Restrictions extends PMProRCPMT_Migration_Step {
	/**
	 * Get the step slug.
	 *
	 * @return string The step slug.
	 */
	static public function get_step_slug() {
		return 'content_restrictions';
	}

	/**
	 * Get the step name. This will be displayed in the header of the step.
	 *
	 * @return string The step name.
	 */
	static public function get_step_name() {
		return esc_html__( 'Migrate Content Restrictions', 'pmpro-restrict-content-pro-migration-toolkit' );
	}

	/**
	 * Get the status of the step.
	 *
	 * @return string The status of the step. Possible values: 'not_started', 'in_progress', 'completed'.
	 */
	static public function get_step_status() {
		if ( pmprorcpmt_has_pending_tasks( array( 'pmprorcpmt_queue_content_restriction_migrations', 'pmprorcpmt_migrate_post_restrictions' ) ) ) {
			return 'in_progress';
		}

		return get_option( 'pmprorcpmt_content_queued' ) ? 'completed' : 'not_started';
	}

	/**
	 * Whether the step should default to being expanded.
	 *
	 * @return bool True if the step should default to being expanded, false otherwise.
	 */
	static public function should_be_expanded() {
		return 'completed' !== static::get_step_status() && ! empty( get_option( 'pmprorcpmt_level_map' ) ) && 'not_started' !== PMProRCPMT_Migration_Step_Users::get_step_status();
	}

	/**
	 * Display the body content of the step.
	 */
	static public function display_step_body() {
		global $wpdb;

		$status = static::get_step_status();
		if ( 'completed' === $status ) {
			static::display_results();
			return;
		}

		if ( 'in_progress' === $status ) {
			?>
			<p><?php esc_html_e( 'Content restrictions are being migrated in the background. Refresh this page to check progress.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></p>
			<?php
			return;
		}

		if ( empty( get_option( 'pmprorcpmt_level_map' ) ) ) {
			?>
			<p><?php esc_html_e( 'Please migrate or map your membership levels first.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></p>
			<?php
			return;
		}

		$post_count = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT post_id) FROM $wpdb->postmeta WHERE meta_key IN ( 'rcp_subscription_level', 'rcp_access_level', 'rcp_user_level', '_is_paid' )" );
		$term_count = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT term_id) FROM $wpdb->termmeta WHERE meta_key = 'rcp_restricted_meta'" );
		$post_types = get_option( 'rcp_restricted_post_types', array() );
		?>
		<p>
			<?php
			printf(
				/* translators: 1: number of posts, 2: number of terms, 3: number of post types */
				esc_html__( 'Found RCP restriction settings on %1$d posts or pages, %2$d categories or tags, and %3$d post types.', 'pmpro-restrict-content-pro-migration-toolkit' ),
				$post_count,
				$term_count,
				is_array( $post_types ) ? count( $post_types ) : 0
			);
			?>
		</p>

		<h4><?php esc_html_e( 'What Will Be Migrated', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h4>
		<ul>
			<li><?php esc_html_e( 'Post and page restrictions set to specific membership levels', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
			<li><?php esc_html_e( '"Any membership level" and "any paid membership level" restrictions (applied to all migrated levels, or all paid levels)', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
			<li><?php esc_html_e( 'Access level restrictions (applied to every level with an equal or higher RCP access level)', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
			<li><?php esc_html_e( 'Category and tag restrictions (tags require PMPro 3.8.1 or later)', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
			<li><?php esc_html_e( 'Post type restrictions for Posts and Pages (applied to every published post or page)', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
			<li><?php esc_html_e( 'Core PMPro pages such as Checkout and Account are never restricted', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></li>
		</ul>

		<h4><?php esc_html_e( 'Not Migrated', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h4>
		<ul>
			<li>
				<strong><?php esc_html_e( 'User Role Restrictions:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
				<?php esc_html_e( 'PMPro restricts by membership level, not WordPress role. Content restricted only by role is listed after the migration so you can review it.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?>
			</li>
			<li>
				<strong><?php esc_html_e( 'Custom Post Type Restrictions:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
				<?php
				printf(
					/* translators: %s: Link to Custom Post Type Membership Access Add On */
					esc_html__( 'Use the %s or specific PMPro integrations to restrict custom post types.', 'pmpro-restrict-content-pro-migration-toolkit' ),
					'<a href="https://www.paidmembershipspro.com/add-ons/custom-post-type-membership-access/" target="_blank">' . esc_html__( 'Custom Post Type Membership Access Add On', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</a>'
				);
				?>
			</li>
			<li>
				<strong><?php esc_html_e( 'Custom Taxonomy Restrictions:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
				<?php esc_html_e( 'PMPro restricts categories and tags. Restrictions on other taxonomies are listed after the migration.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?>
			</li>
			<li>
				<strong><?php esc_html_e( 'Posts With Their Own Restriction in a Restricted Category or Tag:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
				<?php esc_html_e( 'RCP ignores category and tag restrictions on a post that has its own restriction. PMPro gives access to members of the post\'s levels or any of its categories\' and tags\' levels. Posts where this gives more levels access are listed after the migration.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?>
			</li>
			<li>
				<strong><?php esc_html_e( '[restrict] Shortcodes:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
				<?php esc_html_e( 'Replace these with the PMPro [membership] shortcode or the Content Visibility block for partial content protection. Posts that use the shortcode are listed after the migration.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?>
			</li>
			<li>
				<strong><?php esc_html_e( 'Excerpt and Feed Settings:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
				<?php
				printf(
					/* translators: %s: Link to PMPro advanced settings admin page */
					esc_html__( 'Per-post "show excerpt" and "hide from feed" choices are not copied. Configure excerpt display at %s.', 'pmpro-restrict-content-pro-migration-toolkit' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=pmpro-advancedsettings' ) ) . '">' . esc_html__( 'Memberships > Settings > Advanced', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</a>'
				);
				?>
			</li>
			<li>
				<strong><?php esc_html_e( 'Drip Content:', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></strong>
				<?php
				printf(
					/* translators: %s: Link to Series Add On */
					esc_html__( 'Use the %s to recreate drip content schedules.', 'pmpro-restrict-content-pro-migration-toolkit' ),
					'<a href="https://www.paidmembershipspro.com/add-ons/pmpro-series-for-drip-feed-content/" target="_blank">' . esc_html__( 'Series: Drip-Feed Content Add On', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</a>'
				);
				?>
			</li>
		</ul>

		<h4><?php esc_html_e( 'After Migration', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h4>
		<p><?php esc_html_e( 'Review your content restrictions by visiting protected pages logged out and as a member.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></p>

		<button class="button button-primary" type="submit"><?php esc_html_e( 'Queue Content Restriction Migrations', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></button>
		<?php
	}

	/**
	 * Show the results of the content restriction migration, including what could not be migrated.
	 */
	static public function display_results() {
		global $wpdb;

		$rows     = $wpdb->get_results( "SELECT post_id, meta_value FROM $wpdb->postmeta WHERE meta_key = '_pmprorcpmt_restriction_result'" );
		$migrated = 0;
		$skipped  = array();
		$partial  = array();
		foreach ( $rows as $row ) {
			$result = maybe_unserialize( $row->meta_value );
			if ( empty( $result['outcome'] ) || 'unrestricted' === $result['outcome'] ) {
				continue;
			}
			if ( 'migrated' === $result['outcome'] ) {
				$migrated++;
				foreach ( (array) $result['notes'] as $note ) {
					$partial[] = array( (int) $row->post_id, $note );
				}
			} else {
				$skipped[ (int) $row->post_id ] = $result['outcome'];
			}
		}

		$term_results      = get_option( 'pmprorcpmt_term_restriction_results', array() );
		$post_type_results = get_option( 'pmprorcpmt_post_type_restriction_results', array() );
		$terms_migrated    = count( array_filter( wp_list_pluck( $term_results, 'outcome' ), function( $outcome ) { return 'migrated' === $outcome; } ) );
		$labels            = static::get_outcome_labels();

		// The [restrict] shortcode works inside post content and has to be replaced by hand.
		$shortcode_posts = $wpdb->get_col( "SELECT ID FROM $wpdb->posts WHERE post_status IN ( 'publish', 'draft', 'private', 'future' ) AND post_content LIKE '%[restrict%' LIMIT 100" );
		foreach ( $shortcode_posts as $post_id ) {
			if ( ! isset( $skipped[ (int) $post_id ] ) ) {
				$skipped[ (int) $post_id ] = 'shortcode';
			}
		}
		?>
		<ul>
			<li><?php echo esc_html( sprintf( _n( '%d post or page restriction migrated', '%d post and page restrictions migrated', $migrated, 'pmpro-restrict-content-pro-migration-toolkit' ), $migrated ) ); ?></li>
			<li><?php echo esc_html( sprintf( _n( '%d category or tag restriction migrated', '%d category and tag restrictions migrated', $terms_migrated, 'pmpro-restrict-content-pro-migration-toolkit' ), $terms_migrated ) ); ?></li>
			<?php foreach ( $post_type_results as $post_type => $outcome ) { ?>
				<li><?php echo esc_html( sprintf( __( 'Post type "%1$s": %2$s', 'pmpro-restrict-content-pro-migration-toolkit' ), $post_type, isset( $labels[ $outcome ] ) ? $labels[ $outcome ] : $outcome ) ); ?></li>
			<?php } ?>
		</ul>

		<h4><?php esc_html_e( 'Not Migrated', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></h4>
		<?php
		$skipped_terms = array_filter( $term_results, function( $result ) { return 'migrated' !== $result['outcome']; } );
		if ( empty( $skipped ) && empty( $skipped_terms ) && empty( $partial ) ) {
			?>
			<p><?php esc_html_e( 'Everything was migrated.', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></p>
			<?php
			return;
		}
		?>
		<table class="widefat striped" style="max-width: 900px;">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Content', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></th>
					<th><?php esc_html_e( 'Type', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></th>
					<th><?php esc_html_e( 'Why', 'pmpro-restrict-content-pro-migration-toolkit' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php
				foreach ( array_slice( $skipped, 0, 100, true ) as $post_id => $outcome ) {
					?>
					<tr>
						<td><a href="<?php echo esc_url( get_edit_post_link( $post_id ) ); ?>"><?php echo esc_html( get_the_title( $post_id ) ); ?></a></td>
						<td><?php echo esc_html( get_post_type( $post_id ) ); ?></td>
						<td><?php echo esc_html( isset( $labels[ $outcome ] ) ? $labels[ $outcome ] : $outcome ); ?></td>
					</tr>
					<?php
				}
				foreach ( array_slice( $partial, 0, 100 ) as $item ) {
					list( $post_id, $note ) = $item;
					$note_key = 'role' === $note ? 'partial_role' : $note;
					?>
					<tr>
						<td><a href="<?php echo esc_url( get_edit_post_link( $post_id ) ); ?>"><?php echo esc_html( get_the_title( $post_id ) ); ?></a></td>
						<td><?php echo esc_html( get_post_type( $post_id ) ); ?></td>
						<td><?php echo esc_html( isset( $labels[ $note_key ] ) ? $labels[ $note_key ] : $note ); ?></td>
					</tr>
					<?php
				}
				foreach ( $skipped_terms as $term_id => $result ) {
					?>
					<tr>
						<td><a href="<?php echo esc_url( get_edit_term_link( $term_id, $result['taxonomy'] ) ); ?>"><?php echo esc_html( $result['name'] ); ?></a></td>
						<td><?php echo esc_html( $result['taxonomy'] ); ?></td>
						<td><?php echo esc_html( isset( $labels[ $result['outcome'] ] ) ? $labels[ $result['outcome'] ] : $result['outcome'] ); ?></td>
					</tr>
					<?php
				}
				?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Labels for each content restriction outcome.
	 *
	 * @return array
	 */
	static public function get_outcome_labels() {
		return array(
			'migrated'                   => __( 'migrated', 'pmpro-restrict-content-pro-migration-toolkit' ),
			'skipped_post_type_rule'     => __( 'RCP applies the post type restriction to this content instead of its own restriction, so only the post type restriction was migrated.', 'pmpro-restrict-content-pro-migration-toolkit' ),
			'skipped_role_only'          => __( 'Restricted by user role only. PMPro has no role restriction; restrict it to levels manually.', 'pmpro-restrict-content-pro-migration-toolkit' ),
			'skipped_post_type'          => __( 'Custom post type. Use the Custom Post Type Membership Access Add On.', 'pmpro-restrict-content-pro-migration-toolkit' ),
			'skipped_taxonomy'           => __( 'Taxonomy PMPro cannot restrict (PMPro restricts categories, and tags on PMPro 3.8.1 or later).', 'pmpro-restrict-content-pro-migration-toolkit' ),
			'skipped_no_matching_levels' => __( 'None of the required RCP levels are mapped to a PMPro level.', 'pmpro-restrict-content-pro-migration-toolkit' ),
			'shortcode'                  => __( 'Uses the RCP [restrict] shortcode. Replace it with the PMPro [membership] shortcode.', 'pmpro-restrict-content-pro-migration-toolkit' ),
			'partial_role'               => __( 'Level restriction migrated, but the extra user role requirement was not.', 'pmpro-restrict-content-pro-migration-toolkit' ),
			'term_widens'                => __( 'Level restriction migrated, but this post\'s restricted categories or tags give more levels access in PMPro than RCP allowed. Review its categories and tags.', 'pmpro-restrict-content-pro-migration-toolkit' ),
		);
	}

	/**
	 * Process the step.
	 */
	static public function process_step() {
		// Queue up all content restriction migrations.
		PMPro_Action_Scheduler::instance()->maybe_add_task(
			'pmprorcpmt_queue_content_restriction_migrations',
			array(
				'offset' => 0,
			),
			'pmpro_async_tasks'
		);
		update_option( 'pmprorcpmt_content_queued', time(), false );

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Content restriction migrations have been queued and will run in the background.', 'pmpro-restrict-content-pro-migration-toolkit' ) . '</p></div>';
	}
}
