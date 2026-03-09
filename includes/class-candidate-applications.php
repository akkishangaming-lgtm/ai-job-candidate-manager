<?php
/**
 * Candidate Applications module – reads the shared wp_job_applications table.
 *
 * @package AI_Job_Candidate_Manager
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads applied job applications from the shared table created by the Employer plugin.
 * Gracefully handles the case where the table does not yet exist.
 *
 * @since 1.0.0
 */
class AJCM_Candidate_Applications {

	/**
	 * Shared table name (without prefix) created by the Employer plugin.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const SHARED_TABLE = 'job_applications';

	/**
	 * Valid application status values.
	 *
	 * @since 1.0.0
	 * @var string[]
	 */
	const STATUSES = array(
		'applied',
		'viewed',
		'shortlisted',
		'rejected',
		'interview_scheduled',
		'hired',
	);

	/**
	 * Get the full shared table name.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	private function table(): string {
		global $wpdb;
		return $wpdb->prefix . self::SHARED_TABLE;
	}

	/**
	 * Check whether the shared job_applications table exists.
	 *
	 * @since 1.0.0
	 * @return bool True if the table exists, false otherwise.
	 */
	public function table_exists(): bool {
		global $wpdb;

		$table = $this->table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = %s AND table_name = %s LIMIT 1',
				DB_NAME,
				$table
			)
		);

		return (int) $result > 0;
	}

	/**
	 * Retrieve all applications for a candidate (requires shared table).
	 *
	 * @since 1.0.0
	 * @param int $candidate_id Candidate row ID.
	 * @return array Array of application objects, or empty array if table doesn't exist.
	 */
	public function get_all( int $candidate_id ): array {
		if ( ! $this->table_exists() ) {
			return array();
		}

		global $wpdb;
		$table = $this->table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE candidate_id = %d ORDER BY applied_at DESC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$candidate_id
			)
		);

		return $results ?: array();
	}

	/**
	 * Get a single application by ID (ownership verified).
	 *
	 * @since 1.0.0
	 * @param int $application_id Application row ID.
	 * @param int $candidate_id   Candidate row ID (for ownership check).
	 * @return object|null Application object or null.
	 */
	public function get_by_id( int $application_id, int $candidate_id ): ?object {
		if ( ! $this->table_exists() ) {
			return null;
		}

		global $wpdb;
		$table = $this->table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE id = %d AND candidate_id = %d LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$application_id,
				$candidate_id
			)
		);

		return $row ?: null;
	}

	/**
	 * Count all applications for a candidate.
	 *
	 * @since 1.0.0
	 * @param int $candidate_id Candidate row ID.
	 * @return int Count of applications.
	 */
	public function count( int $candidate_id ): int {
		if ( ! $this->table_exists() ) {
			return 0;
		}

		global $wpdb;
		$table = $this->table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE candidate_id = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$candidate_id
			)
		);

		return (int) $count;
	}

	/**
	 * Get a human-readable status label.
	 *
	 * @since 1.0.0
	 * @param string $status Status key.
	 * @return string Translated label.
	 */
	public function get_status_label( string $status ): string {
		$labels = array(
			'applied'              => esc_html__( 'Applied', 'ai-job-candidate-manager' ),
			'viewed'               => esc_html__( 'Viewed', 'ai-job-candidate-manager' ),
			'shortlisted'          => esc_html__( 'Shortlisted', 'ai-job-candidate-manager' ),
			'rejected'             => esc_html__( 'Rejected', 'ai-job-candidate-manager' ),
			'interview_scheduled'  => esc_html__( 'Interview Scheduled', 'ai-job-candidate-manager' ),
			'hired'                => esc_html__( 'Hired', 'ai-job-candidate-manager' ),
		);

		return $labels[ $status ] ?? esc_html( ucfirst( str_replace( '_', ' ', $status ) ) );
	}
}
