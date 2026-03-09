<?php
/**
 * Admin Settings module – settings page under WordPress admin.
 *
 * @package AI_Job_Candidate_Manager
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles the plugin admin settings page using the WordPress Settings API.
 *
 * @since 1.0.0
 */
class AJCM_Admin_Settings {

	/**
	 * Settings page hook suffix.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	private string $page_hook = '';

	/**
	 * Constructor – registers admin hooks.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Add the admin menu page.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function add_admin_menu(): void {
		$this->page_hook = add_menu_page(
			esc_html__( 'Job Portal', 'ai-job-candidate-manager' ),
			esc_html__( 'Job Portal', 'ai-job-candidate-manager' ),
			'manage_options',
			'ajcm-settings',
			array( $this, 'render_settings_page' ),
			'dashicons-groups',
			30
		);

		add_submenu_page(
			'ajcm-settings',
			esc_html__( 'Candidate Manager Settings', 'ai-job-candidate-manager' ),
			esc_html__( 'Candidate Manager', 'ai-job-candidate-manager' ),
			'manage_options',
			'ajcm-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register settings, sections, and fields via the WordPress Settings API.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_settings(): void {
		register_setting(
			'ajcm_settings_group',
			'ajcm_max_resume_size',
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
				'default'           => 5242880,
			)
		);

		register_setting(
			'ajcm_settings_group',
			'ajcm_default_visibility',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_visibility' ),
				'default'           => 'employers_only',
			)
		);

		register_setting(
			'ajcm_settings_group',
			'ajcm_geolocation_api_key',
			array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'default'           => '',
			)
		);

		// Settings section.
		add_settings_section(
			'ajcm_general_section',
			esc_html__( 'General Settings', 'ai-job-candidate-manager' ),
			array( $this, 'render_section_description' ),
			'ajcm-settings'
		);

		// Max resume file size.
		add_settings_field(
			'ajcm_max_resume_size',
			esc_html__( 'Max Resume File Size (MB)', 'ai-job-candidate-manager' ),
			array( $this, 'render_field_max_resume_size' ),
			'ajcm-settings',
			'ajcm_general_section'
		);

		// Default resume visibility.
		add_settings_field(
			'ajcm_default_visibility',
			esc_html__( 'Default Resume Visibility', 'ai-job-candidate-manager' ),
			array( $this, 'render_field_default_visibility' ),
			'ajcm-settings',
			'ajcm_general_section'
		);

		// Geolocation API key.
		add_settings_field(
			'ajcm_geolocation_api_key',
			esc_html__( 'Geolocation API Key (optional)', 'ai-job-candidate-manager' ),
			array( $this, 'render_field_geo_api_key' ),
			'ajcm-settings',
			'ajcm_general_section'
		);
	}

	/**
	 * Sanitize visibility option value.
	 *
	 * @since 1.0.0
	 * @param string $value Raw input.
	 * @return string Sanitized value.
	 */
	public function sanitize_visibility( string $value ): string {
		$allowed = array( 'public', 'employers_only', 'private' );
		return in_array( $value, $allowed, true ) ? $value : 'employers_only';
	}

	/**
	 * Render the settings section description.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_section_description(): void {
		echo '<p>' . esc_html__( 'Configure the AI Job Candidate Manager plugin settings below.', 'ai-job-candidate-manager' ) . '</p>';
	}

	/**
	 * Render the max resume size field.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_field_max_resume_size(): void {
		$bytes = (int) get_option( 'ajcm_max_resume_size', 5242880 );
		$mb    = round( $bytes / 1048576, 1 );
		?>
		<input
			type="number"
			name="ajcm_max_resume_size"
			id="ajcm_max_resume_size"
			value="<?php echo esc_attr( (string) $mb ); ?>"
			min="1"
			max="50"
			step="0.5"
			class="small-text"
		>
		<p class="description"><?php esc_html_e( 'Maximum file size for resume uploads in megabytes (MB). Default: 5 MB.', 'ai-job-candidate-manager' ); ?></p>
		<?php
	}

	/**
	 * Render the default visibility field.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_field_default_visibility(): void {
		$current = get_option( 'ajcm_default_visibility', 'employers_only' );
		$options = array(
			'public'         => esc_html__( 'Public', 'ai-job-candidate-manager' ),
			'employers_only' => esc_html__( 'Employers Only', 'ai-job-candidate-manager' ),
			'private'        => esc_html__( 'Private', 'ai-job-candidate-manager' ),
		);
		?>
		<select name="ajcm_default_visibility" id="ajcm_default_visibility">
			<?php foreach ( $options as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>>
					<?php echo esc_html( $label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<p class="description"><?php esc_html_e( 'Default visibility for newly uploaded resumes.', 'ai-job-candidate-manager' ); ?></p>
		<?php
	}

	/**
	 * Render the geolocation API key field.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_field_geo_api_key(): void {
		$key = get_option( 'ajcm_geolocation_api_key', '' );
		?>
		<input
			type="text"
			name="ajcm_geolocation_api_key"
			id="ajcm_geolocation_api_key"
			value="<?php echo esc_attr( $key ); ?>"
			class="regular-text"
			placeholder="<?php esc_attr_e( 'Leave blank to use OpenStreetMap Nominatim (free)', 'ai-job-candidate-manager' ); ?>"
		>
		<p class="description">
			<?php esc_html_e( 'Optional: Enter a Google Maps API key for reverse geocoding. Leave blank to use the free OpenStreetMap Nominatim service.', 'ai-job-candidate-manager' ); ?>
		</p>
		<?php
	}

	/**
	 * Render the full settings page.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'ai-job-candidate-manager' ) );
		}

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$candidate_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}job_candidates" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'AI Job Candidate Manager', 'ai-job-candidate-manager' ); ?></h1>

			<div class="notice notice-info">
				<p>
					<?php
					printf(
						/* translators: %d: number of registered candidates */
						esc_html__( 'Registered candidates: %d', 'ai-job-candidate-manager' ),
						(int) $candidate_count
					);
					?>
				</p>
			</div>

			<form method="post" action="options.php">
				<?php
				settings_fields( 'ajcm_settings_group' );
				do_settings_sections( 'ajcm-settings' );
				submit_button();
				?>
			</form>

			<hr>
			<h2><?php esc_html_e( 'Shortcode', 'ai-job-candidate-manager' ); ?></h2>
			<p><?php esc_html_e( 'Use the following shortcode to display the candidate dashboard on any page:', 'ai-job-candidate-manager' ); ?></p>
			<code>[candidate_dashboard]</code>

			<hr>
			<h2><?php esc_html_e( 'Integration Notes', 'ai-job-candidate-manager' ); ?></h2>
			<ul style="list-style: disc; padding-left: 20px;">
				<li><?php esc_html_e( 'This plugin integrates with AI Job Employer Manager (job listings, applications).', 'ai-job-candidate-manager' ); ?></li>
				<li><?php esc_html_e( 'Authentication is handled by the default WordPress user system. No custom login is included.', 'ai-job-candidate-manager' ); ?></li>
				<li><?php esc_html_e( 'REST API namespace: ajcm/v1', 'ai-job-candidate-manager' ); ?></li>
			</ul>
		</div>
		<?php
	}
}
