<?php
/**
 * REST API module – registers all REST endpoints for the plugin.
 *
 * @package AI_Job_Candidate_Manager
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and handles all REST API endpoints under the ajcm/v1 namespace.
 *
 * @since 1.0.0
 */
class AJCM_Rest_API {

	/**
	 * REST API namespace.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const NAMESPACE = 'ajcm/v1';

	/**
	 * Constructor – hooks into rest_api_init.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register all REST routes.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_routes(): void {
		$ns = self::NAMESPACE;

		// Profile endpoints.
		register_rest_route( $ns, '/candidate/profile', array(
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_profile' ),
				'permission_callback' => array( $this, 'is_logged_in' ),
			),
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'update_profile' ),
				'permission_callback' => array( $this, 'is_logged_in' ),
			),
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'update_profile' ),
				'permission_callback' => array( $this, 'is_logged_in' ),
			),
		) );

		// Geolocation endpoint.
		register_rest_route( $ns, '/candidate/geolocation', array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => array( $this, 'save_geolocation' ),
			'permission_callback' => array( $this, 'is_logged_in' ),
		) );

		// Dashboard stats.
		register_rest_route( $ns, '/candidate/dashboard-stats', array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => array( $this, 'get_dashboard_stats' ),
			'permission_callback' => array( $this, 'is_logged_in' ),
		) );

		// Education endpoints.
		register_rest_route( $ns, '/candidate/education', array(
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_education' ),
				'permission_callback' => array( $this, 'is_logged_in' ),
			),
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'add_education' ),
				'permission_callback' => array( $this, 'is_logged_in' ),
			),
		) );
		register_rest_route( $ns, '/candidate/education/(?P<id>\d+)', array(
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'update_education' ),
				'permission_callback' => array( $this, 'is_logged_in' ),
			),
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'delete_education' ),
				'permission_callback' => array( $this, 'is_logged_in' ),
			),
		) );

		// Experience endpoints.
		register_rest_route( $ns, '/candidate/experience', array(
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_experience' ),
				'permission_callback' => array( $this, 'is_logged_in' ),
			),
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'add_experience' ),
				'permission_callback' => array( $this, 'is_logged_in' ),
			),
		) );
		register_rest_route( $ns, '/candidate/experience/(?P<id>\d+)', array(
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'update_experience' ),
				'permission_callback' => array( $this, 'is_logged_in' ),
			),
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'delete_experience' ),
				'permission_callback' => array( $this, 'is_logged_in' ),
			),
		) );

		// Skills endpoints.
		register_rest_route( $ns, '/candidate/skills', array(
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_skills' ),
				'permission_callback' => array( $this, 'is_logged_in' ),
			),
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'add_skill' ),
				'permission_callback' => array( $this, 'is_logged_in' ),
			),
		) );
		register_rest_route( $ns, '/candidate/skills/(?P<id>\d+)', array(
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'delete_skill' ),
				'permission_callback' => array( $this, 'is_logged_in' ),
			),
		) );

		// Resume endpoints.
		register_rest_route( $ns, '/candidate/resumes', array(
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_resumes' ),
				'permission_callback' => array( $this, 'is_logged_in' ),
			),
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'upload_resume' ),
				'permission_callback' => array( $this, 'is_logged_in' ),
			),
		) );
		register_rest_route( $ns, '/candidate/resumes/(?P<id>\d+)', array(
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'delete_resume' ),
				'permission_callback' => array( $this, 'is_logged_in' ),
			),
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'update_resume' ),
				'permission_callback' => array( $this, 'is_logged_in' ),
			),
		) );

		// Resume builder.
		register_rest_route( $ns, '/candidate/resume-builder', array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => array( $this, 'get_resume_html' ),
			'permission_callback' => array( $this, 'is_logged_in' ),
		) );

		// Saved jobs endpoints.
		register_rest_route( $ns, '/candidate/saved-jobs', array(
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_saved_jobs' ),
				'permission_callback' => array( $this, 'is_logged_in' ),
			),
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'save_job' ),
				'permission_callback' => array( $this, 'is_logged_in' ),
			),
		) );
		register_rest_route( $ns, '/candidate/saved-jobs/(?P<id>\d+)', array(
			'methods'             => WP_REST_Server::DELETABLE,
			'callback'            => array( $this, 'delete_saved_job' ),
			'permission_callback' => array( $this, 'is_logged_in' ),
		) );

		// Applications endpoint (read-only).
		register_rest_route( $ns, '/candidate/applications', array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => array( $this, 'get_applications' ),
			'permission_callback' => array( $this, 'is_logged_in' ),
		) );
	}

	// -------------------------------------------------------------------------
	// Permission callbacks
	// -------------------------------------------------------------------------

	/**
	 * Permission callback: user must be logged in.
	 *
	 * @since 1.0.0
	 * @return bool|WP_Error True if allowed, WP_Error if not.
	 */
	public function is_logged_in(): bool|WP_Error {
		if ( ! is_user_logged_in() ) {
			return new WP_Error(
				'rest_forbidden',
				esc_html__( 'You must be logged in to access this resource.', 'ai-job-candidate-manager' ),
				array( 'status' => 401 )
			);
		}
		return true;
	}

	// -------------------------------------------------------------------------
	// Helper to get or create candidate profile for the current user.
	// -------------------------------------------------------------------------

	/**
	 * Get or create candidate for the current user. Returns WP_Error if unable.
	 *
	 * @since 1.0.0
	 * @return object|WP_Error Candidate profile object or WP_Error.
	 */
	private function get_current_candidate(): mixed {
		$profile = AJCM()->profile->get_or_create_for_current_user();
		if ( ! $profile ) {
			return new WP_Error(
				'candidate_not_found',
				esc_html__( 'Unable to load candidate profile.', 'ai-job-candidate-manager' ),
				array( 'status' => 404 )
			);
		}
		return $profile;
	}

	// -------------------------------------------------------------------------
	// Profile handlers
	// -------------------------------------------------------------------------

	/**
	 * GET /candidate/profile
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function get_profile( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}
		return new WP_REST_Response( $profile, 200 );
	}

	/**
	 * POST/PUT /candidate/profile
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function update_profile( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}

		$data   = $request->get_json_params() ?: $request->get_params();
		$result = AJCM()->profile->update_profile( (int) $profile->id, $data );

		if ( ! $result ) {
			return new WP_REST_Response(
				array( 'message' => esc_html__( 'Failed to update profile.', 'ai-job-candidate-manager' ) ),
				500
			);
		}

		$updated = AJCM()->profile->get_profile_by_id( (int) $profile->id );
		return new WP_REST_Response( $updated, 200 );
	}

	/**
	 * POST /candidate/geolocation
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function save_geolocation( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}

		$params  = $request->get_json_params() ?: $request->get_params();
		$lat     = isset( $params['latitude'] ) && is_numeric( $params['latitude'] ) ? (float) $params['latitude'] : null;
		$lng     = isset( $params['longitude'] ) && is_numeric( $params['longitude'] ) ? (float) $params['longitude'] : null;

		if ( null === $lat || null === $lng ) {
			return new WP_REST_Response(
				array( 'message' => esc_html__( 'Invalid coordinates provided.', 'ai-job-candidate-manager' ) ),
				400
			);
		}

		$address = array(
			'country'  => sanitize_text_field( $params['country'] ?? '' ),
			'state'    => sanitize_text_field( $params['state'] ?? '' ),
			'district' => sanitize_text_field( $params['district'] ?? '' ),
			'city'     => sanitize_text_field( $params['city'] ?? '' ),
		);

		$result = AJCM()->profile->update_geolocation( (int) $profile->id, $lat, $lng, $address );

		if ( ! $result ) {
			return new WP_REST_Response(
				array( 'message' => esc_html__( 'Failed to save location.', 'ai-job-candidate-manager' ) ),
				500
			);
		}

		return new WP_REST_Response( array( 'message' => esc_html__( 'Location saved.', 'ai-job-candidate-manager' ) ), 200 );
	}

	/**
	 * GET /candidate/dashboard-stats
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function get_dashboard_stats( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}

		$candidate_id = (int) $profile->id;

		return new WP_REST_Response(
			array(
				'profile_completion' => (int) $profile->profile_completion,
				'applications_count' => AJCM()->applications->count( $candidate_id ),
				'saved_jobs_count'   => count( AJCM()->saved_jobs->get_all( $candidate_id ) ),
				'resumes_count'      => count( AJCM()->resume->get_all( $candidate_id ) ),
				'skills_count'       => count( AJCM()->skills->get_all( $candidate_id ) ),
			),
			200
		);
	}

	// -------------------------------------------------------------------------
	// Education handlers
	// -------------------------------------------------------------------------

	/**
	 * GET /candidate/education
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function get_education( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}

		$data = AJCM()->education->get_all( (int) $profile->id );
		return new WP_REST_Response( $data, 200 );
	}

	/**
	 * POST /candidate/education
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function add_education( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}

		$data   = $request->get_json_params() ?: $request->get_params();
		$new_id = AJCM()->education->add( (int) $profile->id, $data );

		if ( ! $new_id ) {
			return new WP_REST_Response(
				array( 'message' => esc_html__( 'Failed to add education entry.', 'ai-job-candidate-manager' ) ),
				500
			);
		}

		AJCM()->profile->update_profile_completion( (int) $profile->id );
		$entry = AJCM()->education->get_by_id( $new_id, (int) $profile->id );
		return new WP_REST_Response( $entry, 201 );
	}

	/**
	 * PUT /candidate/education/{id}
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function update_education( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}

		$edu_id = (int) $request->get_param( 'id' );
		$data   = $request->get_json_params() ?: $request->get_params();
		$result = AJCM()->education->update( $edu_id, (int) $profile->id, $data );

		if ( ! $result ) {
			return new WP_REST_Response(
				array( 'message' => esc_html__( 'Failed to update education entry.', 'ai-job-candidate-manager' ) ),
				500
			);
		}

		$entry = AJCM()->education->get_by_id( $edu_id, (int) $profile->id );
		return new WP_REST_Response( $entry, 200 );
	}

	/**
	 * DELETE /candidate/education/{id}
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function delete_education( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}

		$edu_id = (int) $request->get_param( 'id' );
		$result = AJCM()->education->delete( $edu_id, (int) $profile->id );

		if ( ! $result ) {
			return new WP_REST_Response(
				array( 'message' => esc_html__( 'Entry not found or could not be deleted.', 'ai-job-candidate-manager' ) ),
				404
			);
		}

		AJCM()->profile->update_profile_completion( (int) $profile->id );
		return new WP_REST_Response( null, 204 );
	}

	// -------------------------------------------------------------------------
	// Experience handlers
	// -------------------------------------------------------------------------

	/**
	 * GET /candidate/experience
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function get_experience( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}

		$data = AJCM()->experience->get_all( (int) $profile->id );
		return new WP_REST_Response( $data, 200 );
	}

	/**
	 * POST /candidate/experience
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function add_experience( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}

		$data   = $request->get_json_params() ?: $request->get_params();
		$new_id = AJCM()->experience->add( (int) $profile->id, $data );

		if ( ! $new_id ) {
			return new WP_REST_Response(
				array( 'message' => esc_html__( 'Failed to add experience entry.', 'ai-job-candidate-manager' ) ),
				500
			);
		}

		AJCM()->profile->update_profile_completion( (int) $profile->id );
		$entry = AJCM()->experience->get_by_id( $new_id, (int) $profile->id );
		return new WP_REST_Response( $entry, 201 );
	}

	/**
	 * PUT /candidate/experience/{id}
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function update_experience( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}

		$exp_id = (int) $request->get_param( 'id' );
		$data   = $request->get_json_params() ?: $request->get_params();
		$result = AJCM()->experience->update( $exp_id, (int) $profile->id, $data );

		if ( ! $result ) {
			return new WP_REST_Response(
				array( 'message' => esc_html__( 'Failed to update experience entry.', 'ai-job-candidate-manager' ) ),
				500
			);
		}

		$entry = AJCM()->experience->get_by_id( $exp_id, (int) $profile->id );
		return new WP_REST_Response( $entry, 200 );
	}

	/**
	 * DELETE /candidate/experience/{id}
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function delete_experience( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}

		$exp_id = (int) $request->get_param( 'id' );
		$result = AJCM()->experience->delete( $exp_id, (int) $profile->id );

		if ( ! $result ) {
			return new WP_REST_Response(
				array( 'message' => esc_html__( 'Entry not found or could not be deleted.', 'ai-job-candidate-manager' ) ),
				404
			);
		}

		AJCM()->profile->update_profile_completion( (int) $profile->id );
		return new WP_REST_Response( null, 204 );
	}

	// -------------------------------------------------------------------------
	// Skills handlers
	// -------------------------------------------------------------------------

	/**
	 * GET /candidate/skills
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function get_skills( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}

		$data = AJCM()->skills->get_all( (int) $profile->id );
		return new WP_REST_Response( $data, 200 );
	}

	/**
	 * POST /candidate/skills
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function add_skill( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}

		$params     = $request->get_json_params() ?: $request->get_params();
		$skill_name = sanitize_text_field( $params['skill_name'] ?? '' );
		$skill_level = sanitize_text_field( $params['skill_level'] ?? 'beginner' );

		if ( empty( $skill_name ) ) {
			return new WP_REST_Response(
				array( 'message' => esc_html__( 'Skill name is required.', 'ai-job-candidate-manager' ) ),
				400
			);
		}

		$new_id = AJCM()->skills->add( (int) $profile->id, $skill_name, $skill_level );

		if ( ! $new_id ) {
			return new WP_REST_Response(
				array( 'message' => esc_html__( 'Failed to add skill or duplicate entry.', 'ai-job-candidate-manager' ) ),
				409
			);
		}

		AJCM()->profile->update_profile_completion( (int) $profile->id );
		$entry = AJCM()->skills->get_by_id( $new_id, (int) $profile->id );
		return new WP_REST_Response( $entry, 201 );
	}

	/**
	 * DELETE /candidate/skills/{id}
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function delete_skill( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}

		$skill_id = (int) $request->get_param( 'id' );
		$result   = AJCM()->skills->delete( $skill_id, (int) $profile->id );

		if ( ! $result ) {
			return new WP_REST_Response(
				array( 'message' => esc_html__( 'Skill not found or could not be deleted.', 'ai-job-candidate-manager' ) ),
				404
			);
		}

		AJCM()->profile->update_profile_completion( (int) $profile->id );
		return new WP_REST_Response( null, 204 );
	}

	// -------------------------------------------------------------------------
	// Resume handlers
	// -------------------------------------------------------------------------

	/**
	 * GET /candidate/resumes
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function get_resumes( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}

		$data = AJCM()->resume->get_all( (int) $profile->id );
		return new WP_REST_Response( $data, 200 );
	}

	/**
	 * POST /candidate/resumes (file upload is handled via AJAX, not REST).
	 * This endpoint allows saving a generated (HTML) resume.
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function upload_resume( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}

		$params     = $request->get_json_params() ?: $request->get_params();
		$title      = sanitize_text_field( $params['title'] ?? '' );
		$visibility = sanitize_text_field( $params['visibility'] ?? 'employers_only' );

		// Only generated type here (file uploads use AJAX).
		$new_id = AJCM()->resume->save(
			(int) $profile->id,
			array(
				'title'      => $title ?: esc_html__( 'Generated Resume', 'ai-job-candidate-manager' ),
				'file_url'   => '',
				'file_type'  => 'generated',
				'visibility' => $visibility,
			)
		);

		if ( ! $new_id ) {
			return new WP_REST_Response(
				array( 'message' => esc_html__( 'Failed to save resume.', 'ai-job-candidate-manager' ) ),
				500
			);
		}

		AJCM()->profile->update_profile_completion( (int) $profile->id );
		$entry = AJCM()->resume->get_by_id( $new_id, (int) $profile->id );
		return new WP_REST_Response( $entry, 201 );
	}

	/**
	 * PUT /candidate/resumes/{id}
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function update_resume( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}

		$resume_id = (int) $request->get_param( 'id' );
		$params    = $request->get_json_params() ?: $request->get_params();

		if ( isset( $params['is_default'] ) && (bool) $params['is_default'] ) {
			AJCM()->resume->set_default( $resume_id, (int) $profile->id );
		}

		if ( isset( $params['visibility'] ) ) {
			AJCM()->resume->update_visibility( $resume_id, (int) $profile->id, sanitize_text_field( $params['visibility'] ) );
		}

		$entry = AJCM()->resume->get_by_id( $resume_id, (int) $profile->id );
		return new WP_REST_Response( $entry, 200 );
	}

	/**
	 * DELETE /candidate/resumes/{id}
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function delete_resume( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}

		$resume_id = (int) $request->get_param( 'id' );
		$result    = AJCM()->resume->delete( $resume_id, (int) $profile->id );

		if ( ! $result ) {
			return new WP_REST_Response(
				array( 'message' => esc_html__( 'Resume not found or could not be deleted.', 'ai-job-candidate-manager' ) ),
				404
			);
		}

		AJCM()->profile->update_profile_completion( (int) $profile->id );
		return new WP_REST_Response( null, 204 );
	}

	/**
	 * GET /candidate/resume-builder
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function get_resume_html( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}

		$html = AJCM()->resume->build_html_resume( (int) $profile->id );
		return new WP_REST_Response( array( 'html' => $html ), 200 );
	}

	// -------------------------------------------------------------------------
	// Saved Jobs handlers
	// -------------------------------------------------------------------------

	/**
	 * GET /candidate/saved-jobs
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function get_saved_jobs( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}

		$data = AJCM()->saved_jobs->get_all( (int) $profile->id );
		return new WP_REST_Response( $data, 200 );
	}

	/**
	 * POST /candidate/saved-jobs
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function save_job( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}

		$params       = $request->get_json_params() ?: $request->get_params();
		$job_id       = absint( $params['job_id'] ?? 0 );
		$job_title    = sanitize_text_field( $params['job_title'] ?? '' );
		$company_name = sanitize_text_field( $params['company_name'] ?? '' );

		if ( ! $job_id ) {
			return new WP_REST_Response(
				array( 'message' => esc_html__( 'Job ID is required.', 'ai-job-candidate-manager' ) ),
				400
			);
		}

		$new_id = AJCM()->saved_jobs->save_job( (int) $profile->id, $job_id, $job_title, $company_name );

		if ( ! $new_id ) {
			return new WP_REST_Response(
				array( 'message' => esc_html__( 'Job already saved or could not be saved.', 'ai-job-candidate-manager' ) ),
				409
			);
		}

		return new WP_REST_Response( array( 'id' => $new_id ), 201 );
	}

	/**
	 * DELETE /candidate/saved-jobs/{id}
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function delete_saved_job( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}

		$saved_id = (int) $request->get_param( 'id' );
		$result   = AJCM()->saved_jobs->delete( $saved_id, (int) $profile->id );

		if ( ! $result ) {
			return new WP_REST_Response(
				array( 'message' => esc_html__( 'Saved job not found or could not be deleted.', 'ai-job-candidate-manager' ) ),
				404
			);
		}

		return new WP_REST_Response( null, 204 );
	}

	// -------------------------------------------------------------------------
	// Applications handlers
	// -------------------------------------------------------------------------

	/**
	 * GET /candidate/applications
	 *
	 * @since 1.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public function get_applications( WP_REST_Request $request ): WP_REST_Response {
		$profile = $this->get_current_candidate();
		if ( is_wp_error( $profile ) ) {
			return rest_ensure_response( $profile );
		}

		$table_exists = AJCM()->applications->table_exists();
		$data         = $table_exists ? AJCM()->applications->get_all( (int) $profile->id ) : array();

		return new WP_REST_Response(
			array(
				'table_exists' => $table_exists,
				'data'         => $data,
			),
			200
		);
	}
}
