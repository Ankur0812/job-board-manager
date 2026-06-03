<?php
namespace JobBoardManager\PostTypes;

defined( 'ABSPATH' ) || exit;

class Job {
	const POST_TYPE = 'job';
	const META_NONCE_ACTION = 'jbm_save_job_meta';
	const META_NONCE_NAME = 'jbm_job_meta_nonce';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post', array( __CLASS__, 'save_meta_boxes' ), 10, 2 );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'register_dashboard_widget' ) );
		add_action( 'restrict_manage_posts', array( __CLASS__, 'add_category_filter' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'modify_post_list_query' ) );
		add_filter( 'manage_job_posts_columns', array( __CLASS__, 'set_custom_columns' ) );
		add_action( 'manage_job_posts_custom_column', array( __CLASS__, 'render_custom_column' ), 10, 2 );
		add_filter( 'manage_edit-job_sortable_columns', array( __CLASS__, 'set_sortable_columns' ) );
		add_filter( 'posts_join', array( __CLASS__, 'extend_search_join' ), 10, 2 );
		add_filter( 'posts_search', array( __CLASS__, 'extend_search_where' ), 10, 2 );
		add_filter( 'posts_distinct', array( __CLASS__, 'extend_search_distinct' ), 10, 2 );
	}

	public static function register_post_type() {
		$labels = array(
			'name' => __( 'Jobs', 'job-board-manager' ),
			'singular_name' => __( 'Job', 'job-board-manager' ),
			'menu_name' => __( 'Jobs', 'job-board-manager' ),
			'name_admin_bar' => __( 'Job', 'job-board-manager' ),
			'add_new' => __( 'Add New', 'job-board-manager' ),
			'add_new_item' => __( 'Add New Job', 'job-board-manager' ),
			'new_item' => __( 'New Job', 'job-board-manager' ),
			'edit_item' => __( 'Edit Job', 'job-board-manager' ),
			'view_item' => __( 'View Job', 'job-board-manager' ),
			'all_items' => __( 'All Jobs', 'job-board-manager' ),
			'search_items' => __( 'Search Jobs', 'job-board-manager' ),
			'not_found' => __( 'No jobs found.', 'job-board-manager' ),
			'not_found_in_trash' => __( 'No jobs found in Trash.', 'job-board-manager' ),
		);

		$args = array(
			'labels' => $labels,
			'public' => true,
			'has_archive' => true,
			'show_in_rest' => true,
			'rest_base' => 'jobs',
            'rest_controller_class' => 'WP_REST_Posts_Controller',
			'supports' => array( 'title', 'editor', 'revisions' ),
			'taxonomies' => array( 'job_category' ),
			'menu_position' => 20,
			'menu_icon' => 'dashicons-businessman',
			'capability_type' => 'post',
			'publicly_queryable' => true,
			'query_var' => true,
			'rewrite' => array( 'slug' => 'job' ),
		);

		register_post_type( self::POST_TYPE, $args );
	}

	public static function add_meta_boxes() {
		add_meta_box(
			'jbm_job_details',
			__( 'Job Details', 'job-board-manager' ),
			array( __CLASS__, 'render_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	public static function render_meta_box( $post ) {
		$job_title = get_post_meta( $post->ID, 'job_title', true );
		$company_name = get_post_meta( $post->ID, 'company_name', true );
		$salary = get_post_meta( $post->ID, 'salary', true );
		$location = get_post_meta( $post->ID, 'location', true );
		$job_type = get_post_meta( $post->ID, 'job_type', true );
		$application_deadline = get_post_meta( $post->ID, 'application_deadline', true );

		wp_nonce_field( self::META_NONCE_ACTION, self::META_NONCE_NAME );
		?>
		<table class="form-table" role="presentation">
			<tbody>
				<tr>
					<th><label for="jbm_job_title"><?php esc_html_e( 'Job Title', 'job-board-manager' ); ?></label></th>
					<td><input type="text" id="jbm_job_title" name="jbm_job_title" value="<?php echo esc_attr( $job_title ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th><label for="jbm_company_name"><?php esc_html_e( 'Company Name', 'job-board-manager' ); ?></label></th>
					<td><input type="text" id="jbm_company_name" name="jbm_company_name" value="<?php echo esc_attr( $company_name ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th><label for="jbm_salary"><?php esc_html_e( 'Salary', 'job-board-manager' ); ?></label></th>
					<td><input type="number" step="0.01" min="0" id="jbm_salary" name="jbm_salary" value="<?php echo esc_attr( $salary ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th><label for="jbm_location"><?php esc_html_e( 'Location', 'job-board-manager' ); ?></label></th>
					<td><input type="text" id="jbm_location" name="jbm_location" value="<?php echo esc_attr( $location ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th><label for="jbm_job_type"><?php esc_html_e( 'Job Type', 'job-board-manager' ); ?></label></th>
					<td>
						<select id="jbm_job_type" name="jbm_job_type">
							<option value="" <?php selected( $job_type, '' ); ?>><?php esc_html_e( 'Select a job type', 'job-board-manager' ); ?></option>
							<option value="full-time" <?php selected( $job_type, 'full-time' ); ?>><?php esc_html_e( 'Full-time', 'job-board-manager' ); ?></option>
							<option value="part-time" <?php selected( $job_type, 'part-time' ); ?>><?php esc_html_e( 'Part-time', 'job-board-manager' ); ?></option>
							<option value="remote" <?php selected( $job_type, 'remote' ); ?>><?php esc_html_e( 'Remote', 'job-board-manager' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th><label for="jbm_application_deadline"><?php esc_html_e( 'Application Deadline', 'job-board-manager' ); ?></label></th>
					<td><input type="date" id="jbm_application_deadline" name="jbm_application_deadline" value="<?php echo esc_attr( $application_deadline ); ?>" class="regular-text"></td>
				</tr>
			</tbody>
		</table>
		<?php
	}

	public static function save_meta_boxes( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( self::POST_TYPE !== $post->post_type ) {
			return;
		}

		if ( ! isset( $_POST[ self::META_NONCE_NAME ] ) || ! wp_verify_nonce( wp_unslash( $_POST[ self::META_NONCE_NAME ] ), self::META_NONCE_ACTION ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		$job_title = isset( $_POST['jbm_job_title'] ) ? sanitize_text_field( wp_unslash( $_POST['jbm_job_title'] ) ) : '';
		$company_name = isset( $_POST['jbm_company_name'] ) ? sanitize_text_field( wp_unslash( $_POST['jbm_company_name'] ) ) : '';
		$salary = isset( $_POST['jbm_salary'] ) ? sanitize_text_field( wp_unslash( $_POST['jbm_salary'] ) ) : '';
		if ( '' !== $salary && ! is_numeric( $salary ) ) {
			$salary = '';
		}
		$location = isset( $_POST['jbm_location'] ) ? sanitize_text_field( wp_unslash( $_POST['jbm_location'] ) ) : '';
		$job_type = isset( $_POST['jbm_job_type'] ) ? sanitize_text_field( wp_unslash( $_POST['jbm_job_type'] ) ) : '';
		$application_deadline = isset( $_POST['jbm_application_deadline'] ) ? sanitize_text_field( wp_unslash( $_POST['jbm_application_deadline'] ) ) : '';

		$allowed_job_types = array( 'full-time', 'part-time', 'remote' );
		if ( ! in_array( $job_type, $allowed_job_types, true ) ) {
			$job_type = '';
		}

		update_post_meta( $post_id, 'job_title', $job_title );
		update_post_meta( $post_id, 'company_name', $company_name );
		update_post_meta( $post_id, 'salary', $salary );
		update_post_meta( $post_id, 'location', $location );
		update_post_meta( $post_id, 'job_type', $job_type );

		if ( '' === $application_deadline ) {
			delete_post_meta( $post_id, 'application_deadline' );
		} else {
			update_post_meta( $post_id, 'application_deadline', $application_deadline );
		}
	}

	public static function set_custom_columns( $columns ) {
		$custom = array(
			'job_title' => __( 'Job Title', 'job-board-manager' ),
			'company_name' => __( 'Company', 'job-board-manager' ),
			'salary' => __( 'Salary', 'job-board-manager' ),
			'location' => __( 'Location', 'job-board-manager' ),
			'job_type' => __( 'Job Type', 'job-board-manager' ),
			'application_deadline' => __( 'Deadline', 'job-board-manager' ),
		);

		$start = array();
		$other = array();
		$date_column = array();

		foreach ( $columns as $key => $label ) {
			if ( 'date' === $key ) {
				$date_column['date'] = $label;
				continue;
			}

			if ( 'cb' === $key || 'title' === $key || 'taxonomy-job_category' === $key ) {
				$start[ $key ] = $label;
				continue;
			}

			$other[ $key ] = $label;
		}

		return $start + $custom + $other + $date_column;
	}

	public static function render_custom_column( $column, $post_id ) {
		switch ( $column ) {
			case 'job_title':
				echo esc_html( get_post_meta( $post_id, 'job_title', true ) );
				break;
			case 'company_name':
				echo esc_html( get_post_meta( $post_id, 'company_name', true ) );
				break;
			case 'salary':
				echo esc_html( get_post_meta( $post_id, 'salary', true ) );
				break;
			case 'location':
				echo esc_html( get_post_meta( $post_id, 'location', true ) );
				break;
			case 'job_type':
				echo esc_html( get_post_meta( $post_id, 'job_type', true ) );
				break;
			case 'application_deadline':
				echo esc_html( get_post_meta( $post_id, 'application_deadline', true ) );
				break;
		}
	}

	public static function set_sortable_columns( $columns ) {
		$columns['job_title'] = 'job_title';
		$columns['company_name'] = 'company_name';
		$columns['salary'] = 'salary';
		$columns['location'] = 'location';
		$columns['job_type'] = 'job_type';
		$columns['application_deadline'] = 'application_deadline';

		return $columns;
	}

	public static function register_dashboard_widget() {
		wp_add_dashboard_widget(
			'jbm_total_jobs_widget',
			__( 'Total Jobs Posted', 'job-board-manager' ),
			array( __CLASS__, 'render_dashboard_widget' )
		);
	}

	public static function render_dashboard_widget() {
		$count = wp_count_posts( self::POST_TYPE );
		$published = isset( $count->publish ) ? absint( $count->publish ) : 0;
		printf( '<p>%s</p>', esc_html( sprintf( _n( '%d job posted', '%d jobs posted', $published, 'job-board-manager' ), $published ) ) );
	}

	public static function add_category_filter() {
		$screen = get_current_screen();
		if ( ! $screen || 'edit-job' !== $screen->id ) {
			return;
		}

		$taxonomy = 'job_category';
		$args = array(
			'show_option_all' => __( 'All Job Categories', 'job-board-manager' ),
			'taxonomy' => $taxonomy,
			'name' => $taxonomy,
			'orderby' => 'name',
			'show_count' => true,
			'hierarchical' => false,
			'value_field' => 'slug',
			'selected' => isset( $_GET[ $taxonomy ] ) ? sanitize_text_field( wp_unslash( $_GET[ $taxonomy ] ) ) : '',
		);

		wp_dropdown_categories( $args );
	}

	public static function modify_post_list_query( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || 'job' !== $query->get( 'post_type' ) ) {
			return;
		}

		// If searching, force published posts only, regardless of URL parameter
		if ( $query->is_search() ) {
			$query->set( 'post_status', 'publish' );
		}

		if ( isset( $_GET['job_category'] ) ) {
			$term = sanitize_text_field( wp_unslash( $_GET['job_category'] ) );
			if ( '' !== $term && '0' !== $term ) {
				$query->set( 'tax_query', array(
					array(
						'taxonomy' => 'job_category',
						'field' => 'slug',
						'terms' => $term,
					),
				) );
			}
		}

		if ( 'salary' === $query->get( 'orderby' ) ) {
			$query->set( 'meta_key', 'salary' );
			$query->set( 'orderby', 'meta_value_num' );
			$query->set( 'meta_type', 'NUMERIC' );
		}
	}

	public static function extend_search_join( $join, $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || $query->get( 'post_type' ) !== self::POST_TYPE || ! $query->is_search() ) {
			return $join;
		}

		global $wpdb;
		$join .= " LEFT JOIN {$wpdb->postmeta} AS jbm_meta ON ({$wpdb->posts}.ID = jbm_meta.post_id) ";

		return $join;
	}

	public static function extend_search_where( $search, $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || $query->get( 'post_type' ) !== self::POST_TYPE || ! $query->is_search() ) {
			return $search;
		}

		global $wpdb;
		$search_term = $query->get( 's' );
		if ( empty( $search_term ) ) {
			return $search;
		}

		$like = '%' . $wpdb->esc_like( $search_term ) . '%';
		$search = $wpdb->prepare(
			" AND (
				(
					{$wpdb->posts}.post_title LIKE %s
					OR {$wpdb->posts}.post_excerpt LIKE %s
					OR {$wpdb->posts}.post_content LIKE %s
				)
				OR (
					jbm_meta.meta_key IN (%s, %s, %s, %s, %s)
					AND jbm_meta.meta_value LIKE %s
				)
			)
			AND {$wpdb->posts}.post_type = %s
			AND {$wpdb->posts}.post_status = %s",
			$like,
			$like,
			$like,
			'job_title',
			'company_name',
			'salary',
			'location',
			'job_type',
			$like,
			self::POST_TYPE,
			'publish'
		);

		return $search;
	}

	public static function extend_search_distinct( $distinct, $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || $query->get( 'post_type' ) !== self::POST_TYPE || ! $query->is_search() ) {
			return $distinct;
		}

		return 'DISTINCT';
	}
}
