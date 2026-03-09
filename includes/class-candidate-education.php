<?php
/**
 * Candidate Education module – manage multiple education entries.
 *
 * @package AI_Job_Candidate_Manager
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles CRUD operations for candidate education entries.
 *
 * @since 1.0.0
 */
class AJCM_Candidate_Education {

	/**
	 * Get the full table name.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	private function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'candidate_education';
	}

	/**
	 * Retrieve all education entries for a candidate, ordered by end_year DESC.
	 *
	 * @since 1.0.0
	 * @param int $candidate_id Candidate row ID.
	 * @return array Array of education objects.
	 */
	public function get_all( int $candidate_id ): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$this->table()} WHERE candidate_id = %d ORDER BY end_year DESC, id DESC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$candidate_id
			)
		);

		return $results ?: array();
	}

	/**
	 * Retrieve a single education entry by ID.
	 *
	 * @since 1.0.0
	 * @param int $education_id Education entry ID.
	 * @param int $candidate_id Candidate row ID (for ownership check).
	 * @return object|null Education object or null.
	 */
	public function get_by_id( int $education_id, int $candidate_id ): ?object {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$this->table()} WHERE id = %d AND candidate_id = %d LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$education_id,
				$candidate_id
			)
		);

		return $row ?: null;
	}

	/**
	 * Add a new education entry.
	 *
	 * @since 1.0.0
	 * @param int   $candidate_id Candidate row ID.
	 * @param array $data         Education data.
	 * @return int|false New entry ID on success, false on failure.
	 */
	public function add( int $candidate_id, array $data ): int|false {
		global $wpdb;

		$sanitized               = $this->sanitize( $data );
		$sanitized['candidate_id'] = $candidate_id;
		$sanitized['created_at'] = current_time( 'mysql' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$result = $wpdb->insert( $this->table(), $sanitized );

		return false !== $result ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Update an existing education entry (ownership verified).
	 *
	 * @since 1.0.0
	 * @param int   $education_id Education entry ID.
	 * @param int   $candidate_id Candidate row ID.
	 * @param array $data         Updated data.
	 * @return bool True on success, false on failure or unauthorized.
	 */
	public function update( int $education_id, int $candidate_id, array $data ): bool {
		global $wpdb;

		// Verify ownership.
		if ( ! $this->get_by_id( $education_id, $candidate_id ) ) {
			return false;
		}

		$sanitized = $this->sanitize( $data );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->update(
			$this->table(),
			$sanitized,
			array(
				'id'           => $education_id,
				'candidate_id' => $candidate_id,
			),
			null,
			array( '%d', '%d' )
		);

		return false !== $result;
	}

	/**
	 * Delete an education entry (ownership verified).
	 *
	 * @since 1.0.0
	 * @param int $education_id Education entry ID.
	 * @param int $candidate_id Candidate row ID.
	 * @return bool True on success, false on failure or unauthorized.
	 */
	public function delete( int $education_id, int $candidate_id ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->delete(
			$this->table(),
			array(
				'id'           => $education_id,
				'candidate_id' => $candidate_id,
			),
			array( '%d', '%d' )
		);

		return false !== $result && $result > 0;
	}

	/**
	 * Sanitize education entry data.
	 *
	 * @since 1.0.0
	 * @param array $data Raw input data.
	 * @return array Sanitized data.
	 */
	private function sanitize( array $data ): array {
		$sanitized = array();

		$text_fields = array( 'degree', 'field_of_study', 'institute', 'grade' );

		foreach ( $text_fields as $field ) {
			if ( array_key_exists( $field, $data ) ) {
				$sanitized[ $field ] = sanitize_text_field( $data[ $field ] );
			}
		}

		if ( array_key_exists( 'description', $data ) ) {
			$sanitized['description'] = sanitize_textarea_field( $data['description'] );
		}

		if ( array_key_exists( 'start_year', $data ) ) {
			$year = absint( $data['start_year'] );
			$sanitized['start_year'] = ( $year >= 1900 && $year <= 2100 ) ? $year : null;
		}

		if ( array_key_exists( 'end_year', $data ) ) {
			if ( empty( $data['end_year'] ) ) {
				$sanitized['end_year'] = null;
			} else {
				$year = absint( $data['end_year'] );
				$sanitized['end_year'] = ( $year >= 1900 && $year <= 2100 ) ? $year : null;
			}
		}

		return $sanitized;
	}
}
