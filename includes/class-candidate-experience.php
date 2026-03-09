<?php
/**
 * Candidate Experience module – manage multiple work experience entries.
 *
 * @package AI_Job_Candidate_Manager
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles CRUD operations for candidate work experience entries.
 *
 * @since 1.0.0
 */
class AJCM_Candidate_Experience {

	/**
	 * Get the full table name.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	private function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'candidate_experience';
	}

	/**
	 * Retrieve all experience entries for a candidate, ordered by start_date DESC.
	 *
	 * @since 1.0.0
	 * @param int $candidate_id Candidate row ID.
	 * @return array Array of experience objects.
	 */
	public function get_all( int $candidate_id ): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$this->table()} WHERE candidate_id = %d ORDER BY is_current DESC, start_date DESC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$candidate_id
			)
		);

		return $results ?: array();
	}

	/**
	 * Retrieve a single experience entry by ID.
	 *
	 * @since 1.0.0
	 * @param int $experience_id Experience entry ID.
	 * @param int $candidate_id  Candidate row ID (for ownership check).
	 * @return object|null Experience object or null.
	 */
	public function get_by_id( int $experience_id, int $candidate_id ): ?object {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$this->table()} WHERE id = %d AND candidate_id = %d LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$experience_id,
				$candidate_id
			)
		);

		return $row ?: null;
	}

	/**
	 * Add a new work experience entry.
	 *
	 * @since 1.0.0
	 * @param int   $candidate_id Candidate row ID.
	 * @param array $data         Experience data.
	 * @return int|false New entry ID on success, false on failure.
	 */
	public function add( int $candidate_id, array $data ): int|false {
		global $wpdb;

		$sanitized               = $this->sanitize( $data );
		$sanitized['candidate_id'] = $candidate_id;
		$sanitized['created_at'] = current_time( 'mysql' );

		// If is_current is set, clear end_date.
		if ( ! empty( $sanitized['is_current'] ) ) {
			$sanitized['end_date'] = null;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$result = $wpdb->insert( $this->table(), $sanitized );

		return false !== $result ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Update an existing experience entry (ownership verified).
	 *
	 * @since 1.0.0
	 * @param int   $experience_id Experience entry ID.
	 * @param int   $candidate_id  Candidate row ID.
	 * @param array $data          Updated data.
	 * @return bool True on success, false on failure or unauthorized.
	 */
	public function update( int $experience_id, int $candidate_id, array $data ): bool {
		global $wpdb;

		// Verify ownership.
		if ( ! $this->get_by_id( $experience_id, $candidate_id ) ) {
			return false;
		}

		$sanitized = $this->sanitize( $data );

		// If currently working, clear end_date.
		if ( ! empty( $sanitized['is_current'] ) ) {
			$sanitized['end_date'] = null;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->update(
			$this->table(),
			$sanitized,
			array(
				'id'           => $experience_id,
				'candidate_id' => $candidate_id,
			),
			null,
			array( '%d', '%d' )
		);

		return false !== $result;
	}

	/**
	 * Delete an experience entry (ownership verified).
	 *
	 * @since 1.0.0
	 * @param int $experience_id Experience entry ID.
	 * @param int $candidate_id  Candidate row ID.
	 * @return bool True on success, false on failure.
	 */
	public function delete( int $experience_id, int $candidate_id ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->delete(
			$this->table(),
			array(
				'id'           => $experience_id,
				'candidate_id' => $candidate_id,
			),
			array( '%d', '%d' )
		);

		return false !== $result && $result > 0;
	}

	/**
	 * Sanitize experience entry data.
	 *
	 * @since 1.0.0
	 * @param array $data Raw input data.
	 * @return array Sanitized data.
	 */
	private function sanitize( array $data ): array {
		$sanitized = array();

		$text_fields = array( 'job_title', 'company_name', 'industry' );

		foreach ( $text_fields as $field ) {
			if ( array_key_exists( $field, $data ) ) {
				$sanitized[ $field ] = sanitize_text_field( $data[ $field ] );
			}
		}

		if ( array_key_exists( 'description', $data ) ) {
			$sanitized['description'] = sanitize_textarea_field( $data['description'] );
		}

		if ( array_key_exists( 'is_current', $data ) ) {
			$sanitized['is_current'] = (int) (bool) $data['is_current'];
		}

		foreach ( array( 'start_date', 'end_date' ) as $date_field ) {
			if ( array_key_exists( $date_field, $data ) ) {
				if ( empty( $data[ $date_field ] ) ) {
					$sanitized[ $date_field ] = null;
				} else {
					// Validate date format YYYY-MM-DD.
					$date = sanitize_text_field( $data[ $date_field ] );
					$sanitized[ $date_field ] = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : null;
				}
			}
		}

		return $sanitized;
	}
}
