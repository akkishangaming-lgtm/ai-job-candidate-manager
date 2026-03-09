<?php
/**
 * Plugin Name: AI Job Candidate Manager
 * Plugin URI:  https://github.com/akkishangaming-lgtm/ai-job-candidate-manager
 * Description: Manages all candidate-related features for a job portal. Integrates with AI Job Employer Manager and AI Job Auth Manager.
 * Version:     1.0.0
 * Author:      Akkishangaming LGTM
 * Author URI:  https://github.com/akkishangaming-lgtm
 * License:     GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ai-job-candidate-manager
 * Domain Path: /languages
 *
 * @package AI_Job_Candidate_Manager
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants.
define( 'AJCM_VERSION', '1.0.0' );
define( 'AJCM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AJCM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AJCM_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main plugin class using singleton pattern.
 *
 * @since 1.0.0
 */
final class AI_Job_Candidate_Manager {

	/**
	 * Single instance of the plugin.
	 *
	 * @since 1.0.0
	 * @var AI_Job_Candidate_Manager|null
	 */
	private static ?AI_Job_Candidate_Manager $instance = null;

	/**
	 * Candidate profile module instance.
	 *
	 * @since 1.0.0
	 * @var AJCM_Candidate_Profile
	 */
	public AJCM_Candidate_Profile $profile;

	/**
	 * Education module instance.
	 *
	 * @since 1.0.0
	 * @var AJCM_Candidate_Education
	 */
	public AJCM_Candidate_Education $education;

	/**
	 * Experience module instance.
	 *
	 * @since 1.0.0
	 * @var AJCM_Candidate_Experience
	 */
	public AJCM_Candidate_Experience $experience;

	/**
	 * Skills module instance.
	 *
	 * @since 1.0.0
	 * @var AJCM_Candidate_Skills
	 */
	public AJCM_Candidate_Skills $skills;

	/**
	 * Resume module instance.
	 *
	 * @since 1.0.0
	 * @var AJCM_Candidate_Resume
	 */
	public AJCM_Candidate_Resume $resume;

	/**
	 * Saved jobs module instance.
	 *
	 * @since 1.0.0
	 * @var AJCM_Candidate_Saved_Jobs
	 */
	public AJCM_Candidate_Saved_Jobs $saved_jobs;

	/**
	 * Applications module instance.
	 *
	 * @since 1.0.0
	 * @var AJCM_Candidate_Applications
	 */
	public AJCM_Candidate_Applications $applications;

	/**
	 * REST API module instance.
	 *
	 * @since 1.0.0
	 * @var AJCM_Rest_API
	 */
	public AJCM_Rest_API $rest_api;

	/**
	 * Admin settings module instance.
	 *
	 * @since 1.0.0
	 * @var AJCM_Admin_Settings
	 */
	public AJCM_Admin_Settings $admin_settings;

	/**
	 * Public dashboard module instance.
	 *
	 * @since 1.0.0
	 * @var AJCM_Public_Dashboard
	 */
	public AJCM_Public_Dashboard $public_dashboard;

	/**
	 * Get singleton instance.
	 *
	 * @since 1.0.0
	 * @return AI_Job_Candidate_Manager
	 */
	public static function get_instance(): AI_Job_Candidate_Manager {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor to prevent direct instantiation.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {
		$this->load_dependencies();
		$this->init_modules();
		$this->register_hooks();
	}

	/**
	 * Load all required class files.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function load_dependencies(): void {
		require_once AJCM_PLUGIN_DIR . 'includes/class-activator.php';
		require_once AJCM_PLUGIN_DIR . 'includes/class-candidate-profile.php';
		require_once AJCM_PLUGIN_DIR . 'includes/class-candidate-education.php';
		require_once AJCM_PLUGIN_DIR . 'includes/class-candidate-experience.php';
		require_once AJCM_PLUGIN_DIR . 'includes/class-candidate-skills.php';
		require_once AJCM_PLUGIN_DIR . 'includes/class-candidate-resume.php';
		require_once AJCM_PLUGIN_DIR . 'includes/class-candidate-saved-jobs.php';
		require_once AJCM_PLUGIN_DIR . 'includes/class-candidate-applications.php';
		require_once AJCM_PLUGIN_DIR . 'includes/class-rest-api.php';
		require_once AJCM_PLUGIN_DIR . 'admin/class-admin-settings.php';
		require_once AJCM_PLUGIN_DIR . 'public/class-public-dashboard.php';
	}

	/**
	 * Initialize all module instances.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function init_modules(): void {
		$this->profile          = new AJCM_Candidate_Profile();
		$this->education        = new AJCM_Candidate_Education();
		$this->experience       = new AJCM_Candidate_Experience();
		$this->skills           = new AJCM_Candidate_Skills();
		$this->resume           = new AJCM_Candidate_Resume();
		$this->saved_jobs       = new AJCM_Candidate_Saved_Jobs();
		$this->applications     = new AJCM_Candidate_Applications();
		$this->rest_api         = new AJCM_Rest_API();
		$this->admin_settings   = new AJCM_Admin_Settings();
		$this->public_dashboard = new AJCM_Public_Dashboard();
	}

	/**
	 * Register WordPress hooks.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function register_hooks(): void {
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Load plugin text domain for translations.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain(
			'ai-job-candidate-manager',
			false,
			dirname( AJCM_PLUGIN_BASENAME ) . '/languages/'
		);
	}

	/**
	 * Enqueue frontend assets.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function enqueue_frontend_assets(): void {
		global $post;

		// Only enqueue on pages with the candidate dashboard shortcode.
		if ( ! is_a( $post, 'WP_Post' ) || ! has_shortcode( $post->post_content, 'candidate_dashboard' ) ) {
			return;
		}

		wp_enqueue_style(
			'ajcm-candidate-dashboard',
			AJCM_PLUGIN_URL . 'assets/css/candidate-dashboard.css',
			array(),
			AJCM_VERSION
		);

		wp_enqueue_script(
			'ajcm-candidate-dashboard',
			AJCM_PLUGIN_URL . 'assets/js/candidate-dashboard.js',
			array( 'jquery' ),
			AJCM_VERSION,
			true
		);

		$current_user_id = get_current_user_id();
		$candidate_id    = 0;

		if ( $current_user_id ) {
			$profile      = $this->profile->get_profile_by_user_id( $current_user_id );
			$candidate_id = $profile ? (int) $profile->id : 0;
		}

		wp_localize_script(
			'ajcm-candidate-dashboard',
			'ajcmData',
			array(
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'restUrl'     => esc_url_raw( rest_url( 'ajcm/v1' ) ),
				'nonce'       => wp_create_nonce( 'wp_rest' ),
				'ajaxNonce'   => wp_create_nonce( 'ajcm_ajax_nonce' ),
				'userId'      => $current_user_id,
				'candidateId' => $candidate_id,
				'pluginUrl'   => AJCM_PLUGIN_URL,
				'i18n'        => array(
					'saving'          => esc_html__( 'Saving...', 'ai-job-candidate-manager' ),
					'saved'           => esc_html__( 'Saved successfully!', 'ai-job-candidate-manager' ),
					'error'           => esc_html__( 'An error occurred. Please try again.', 'ai-job-candidate-manager' ),
					'confirm_delete'  => esc_html__( 'Are you sure you want to delete this?', 'ai-job-candidate-manager' ),
					'uploading'       => esc_html__( 'Uploading...', 'ai-job-candidate-manager' ),
					'detecting'       => esc_html__( 'Detecting location...', 'ai-job-candidate-manager' ),
					'location_denied' => esc_html__( 'Location access denied.', 'ai-job-candidate-manager' ),
				),
			)
		);
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @since 1.0.0
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_admin_assets( string $hook_suffix ): void {
		if ( false === strpos( $hook_suffix, 'ajcm' ) ) {
			return;
		}

		wp_enqueue_style(
			'ajcm-admin',
			AJCM_PLUGIN_URL . 'assets/css/candidate-dashboard.css',
			array(),
			AJCM_VERSION
		);
	}
}

/**
 * Plugin activation hook callback.
 *
 * @since 1.0.0
 * @return void
 */
function ajcm_activate(): void {
	require_once AJCM_PLUGIN_DIR . 'includes/class-activator.php';
	AJCM_Activator::activate();
}

/**
 * Plugin deactivation hook callback.
 *
 * @since 1.0.0
 * @return void
 */
function ajcm_deactivate(): void {
	// Future: flush rewrite rules, clear caches, etc.
	flush_rewrite_rules();
}

register_activation_hook( __FILE__, 'ajcm_activate' );
register_deactivation_hook( __FILE__, 'ajcm_deactivate' );

/**
 * Returns the main plugin instance.
 *
 * @since 1.0.0
 * @return AI_Job_Candidate_Manager
 */
function AJCM(): AI_Job_Candidate_Manager { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid
	return AI_Job_Candidate_Manager::get_instance();
}

// Initialize the plugin.
AJCM();
