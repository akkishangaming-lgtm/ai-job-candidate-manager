<?php
/**
 * Public Dashboard module – renders the frontend dashboard and handles AJAX.
 *
 * @package AI_Job_Candidate_Manager
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the [candidate_dashboard] shortcode and handles AJAX requests
 * for all dashboard sections.
 *
 * @since 1.0.0
 */
class AJCM_Public_Dashboard {

	/**
	 * Constructor – registers shortcode and AJAX handlers.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_shortcode( 'candidate_dashboard', array( $this, 'render_dashboard' ) );

		// AJAX: file upload (resume).
		add_action( 'wp_ajax_ajcm_upload_resume', array( $this, 'handle_resume_upload' ) );

		// AJAX: profile photo upload.
		add_action( 'wp_ajax_ajcm_upload_photo', array( $this, 'handle_photo_upload' ) );
	}

	/**
	 * Render the candidate dashboard shortcode.
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes (unused).
	 * @return string Dashboard HTML output.
	 */
	public function render_dashboard( array $atts = array() ): string {
		if ( ! is_user_logged_in() ) {
			return sprintf(
				'<div class="ajcm-not-logged-in"><p>%s <a href="%s">%s</a></p></div>',
				esc_html__( 'You must be logged in to view your candidate dashboard.', 'ai-job-candidate-manager' ),
				esc_url( wp_login_url( get_permalink() ) ),
				esc_html__( 'Log in', 'ai-job-candidate-manager' )
			);
		}

		// Get or create profile.
		$profile = AJCM()->profile->get_or_create_for_current_user();
		if ( ! $profile ) {
			return '<div class="ajcm-error"><p>' . esc_html__( 'Unable to load your candidate profile. Please try again.', 'ai-job-candidate-manager' ) . '</p></div>';
		}

		ob_start();
		$this->load_template( 'dashboard', array( 'profile' => $profile ) );
		return ob_get_clean() ?: '';
	}

	/**
	 * Load a plugin template file, passing variables to it.
	 *
	 * @since 1.0.0
	 * @param string $template_name Template file name without .php extension.
	 * @param array  $args          Variables to extract into template scope.
	 * @return void
	 */
	private function load_template( string $template_name, array $args = array() ): void {
		$template_path = AJCM_PLUGIN_DIR . 'templates/' . $template_name . '.php';

		if ( ! file_exists( $template_path ) ) {
			return;
		}

		if ( ! empty( $args ) ) {
			extract( $args, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
		}

		include $template_path;
	}

	/**
	 * Handle AJAX resume file upload.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function handle_resume_upload(): void {
		check_ajax_referer( 'ajcm_ajax_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Authentication required.', 'ai-job-candidate-manager' ) ), 401 );
		}

		if ( empty( $_FILES['resume_file'] ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'No file uploaded.', 'ai-job-candidate-manager' ) ), 400 );
		}

		$profile = AJCM()->profile->get_or_create_for_current_user();
		if ( ! $profile ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Profile not found.', 'ai-job-candidate-manager' ) ), 404 );
		}

		$file = $_FILES['resume_file']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$meta = array(
			'title'      => isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '',
			'visibility' => isset( $_POST['visibility'] ) ? sanitize_text_field( wp_unslash( $_POST['visibility'] ) ) : 'employers_only',
		);

		$result = AJCM()->resume->upload( (int) $profile->id, $file, $meta );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		AJCM()->profile->update_profile_completion( (int) $profile->id );

		$entry = AJCM()->resume->get_by_id( (int) $result, (int) $profile->id );
		wp_send_json_success( $entry );
	}

	/**
	 * Handle AJAX profile photo upload.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function handle_photo_upload(): void {
		check_ajax_referer( 'ajcm_ajax_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Authentication required.', 'ai-job-candidate-manager' ) ), 401 );
		}

		if ( empty( $_FILES['photo'] ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'No photo uploaded.', 'ai-job-candidate-manager' ) ), 400 );
		}

		$profile = AJCM()->profile->get_or_create_for_current_user();
		if ( ! $profile ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Profile not found.', 'ai-job-candidate-manager' ) ), 404 );
		}

		if ( ! function_exists( 'media_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
		}

		$attachment_id = media_handle_upload( 'photo', 0 );

		if ( is_wp_error( $attachment_id ) ) {
			wp_send_json_error( array( 'message' => $attachment_id->get_error_message() ), 400 );
		}

		$photo_url = wp_get_attachment_url( $attachment_id );

		AJCM()->profile->update_profile( (int) $profile->id, array( 'profile_photo' => $photo_url ) );

		wp_send_json_success( array( 'photo_url' => $photo_url ) );
	}
}
