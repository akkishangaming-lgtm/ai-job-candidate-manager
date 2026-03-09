<?php
/**
 * Plugin Activator – creates all required database tables.
 *
 * @package AI_Job_Candidate_Manager
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles plugin activation: creates DB tables, roles, and stores version.
 *
 * @since 1.0.0
 */
class AJCM_Activator {

	/**
	 * Current database schema version.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const DB_VERSION = '1.0.0';

	/**
	 * Run activation tasks.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function activate(): void {
		self::create_tables();
		self::create_candidate_role();
		update_option( 'ajcm_db_version', self::DB_VERSION );
	}

	/**
	 * Create all required database tables using dbDelta().
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function create_tables(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();

		// 1. Main candidates profile table.
		$sql_candidates = "CREATE TABLE {$wpdb->prefix}job_candidates (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL,
			full_name VARCHAR(255) DEFAULT '' NOT NULL,
			profile_photo VARCHAR(500) DEFAULT '' NOT NULL,
			email VARCHAR(255) DEFAULT '' NOT NULL,
			phone VARCHAR(20) DEFAULT '' NOT NULL,
			gender ENUM('male','female','other') DEFAULT 'other',
			date_of_birth DATE DEFAULT NULL,
			portfolio_url VARCHAR(500) DEFAULT '' NOT NULL,
			linkedin_url VARCHAR(500) DEFAULT '' NOT NULL,
			about TEXT,
			expected_salary DECIMAL(10,2) DEFAULT NULL,
			preferred_job_type VARCHAR(50) DEFAULT '' NOT NULL,
			preferred_industry VARCHAR(255) DEFAULT '' NOT NULL,
			preferred_work_distance INT DEFAULT 50,
			latitude DECIMAL(10,8) DEFAULT NULL,
			longitude DECIMAL(11,8) DEFAULT NULL,
			country VARCHAR(100) DEFAULT '' NOT NULL,
			state VARCHAR(100) DEFAULT '' NOT NULL,
			district VARCHAR(100) DEFAULT '' NOT NULL,
			city VARCHAR(100) DEFAULT '' NOT NULL,
			profile_completion INT DEFAULT 0,
			created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY user_id (user_id),
			KEY idx_location (country, state, city),
			KEY idx_job_type (preferred_job_type),
			KEY idx_industry (preferred_industry)
		) {$charset_collate};";

		// 2. Education entries table.
		$sql_education = "CREATE TABLE {$wpdb->prefix}candidate_education (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			candidate_id BIGINT UNSIGNED NOT NULL,
			degree VARCHAR(255) DEFAULT '' NOT NULL,
			field_of_study VARCHAR(255) DEFAULT '' NOT NULL,
			institute VARCHAR(255) DEFAULT '' NOT NULL,
			start_year YEAR DEFAULT NULL,
			end_year YEAR DEFAULT NULL,
			grade VARCHAR(50) DEFAULT '' NOT NULL,
			description TEXT,
			created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY candidate_id (candidate_id),
			KEY idx_end_year (end_year)
		) {$charset_collate};";

		// 3. Work experience entries table.
		$sql_experience = "CREATE TABLE {$wpdb->prefix}candidate_experience (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			candidate_id BIGINT UNSIGNED NOT NULL,
			job_title VARCHAR(255) DEFAULT '' NOT NULL,
			company_name VARCHAR(255) DEFAULT '' NOT NULL,
			industry VARCHAR(255) DEFAULT '' NOT NULL,
			start_date DATE DEFAULT NULL,
			end_date DATE DEFAULT NULL,
			is_current TINYINT(1) DEFAULT 0,
			description TEXT,
			created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY candidate_id (candidate_id),
			KEY idx_start_date (start_date)
		) {$charset_collate};";

		// 4. Skills table.
		$sql_skills = "CREATE TABLE {$wpdb->prefix}candidate_skills (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			candidate_id BIGINT UNSIGNED NOT NULL,
			skill_name VARCHAR(255) DEFAULT '' NOT NULL,
			skill_level ENUM('beginner','intermediate','expert') DEFAULT 'beginner',
			created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY candidate_id (candidate_id),
			UNIQUE KEY unique_skill (candidate_id, skill_name)
		) {$charset_collate};";

		// 5. Resumes table.
		$sql_resumes = "CREATE TABLE {$wpdb->prefix}candidate_resumes (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			candidate_id BIGINT UNSIGNED NOT NULL,
			title VARCHAR(255) DEFAULT '' NOT NULL,
			file_url VARCHAR(500) DEFAULT '' NOT NULL,
			file_type VARCHAR(10) DEFAULT '' NOT NULL,
			is_default TINYINT(1) DEFAULT 0,
			visibility ENUM('public','employers_only','private') DEFAULT 'employers_only',
			created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY candidate_id (candidate_id),
			KEY idx_visibility (visibility)
		) {$charset_collate};";

		// 6. Saved jobs table.
		$sql_saved_jobs = "CREATE TABLE {$wpdb->prefix}candidate_saved_jobs (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			candidate_id BIGINT UNSIGNED NOT NULL,
			job_id BIGINT UNSIGNED NOT NULL,
			job_title VARCHAR(255) DEFAULT '' NOT NULL,
			company_name VARCHAR(255) DEFAULT '' NOT NULL,
			saved_at DATETIME DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY candidate_id (candidate_id),
			UNIQUE KEY unique_saved_job (candidate_id, job_id)
		) {$charset_collate};";

		dbDelta( $sql_candidates );
		dbDelta( $sql_education );
		dbDelta( $sql_experience );
		dbDelta( $sql_skills );
		dbDelta( $sql_resumes );
		dbDelta( $sql_saved_jobs );
	}

	/**
	 * Create the 'candidate' WordPress role with appropriate capabilities.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function create_candidate_role(): void {
		add_role(
			'candidate',
			__( 'Candidate', 'ai-job-candidate-manager' ),
			array(
				'read'                        => true,
				'ajcm_manage_own_profile'     => true,
				'ajcm_upload_resume'          => true,
				'ajcm_save_jobs'              => true,
				'ajcm_view_applications'      => true,
			)
		);
	}
}
