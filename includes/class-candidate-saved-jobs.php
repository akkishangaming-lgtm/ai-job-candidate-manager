<?php
/**
 * Candidate Saved Jobs module – saved jobs, job alerts, and distance-based matching.
 *
 * @package AI_Job_Candidate_Manager
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles saved jobs and distance-based job matching using the Haversine formula.
 *
 * @since 1.0.0
 */
class AJCM_Candidate_Saved_Jobs {

	/**
	 * Earth radius in kilometres for Haversine calculations.
	 *
	 * @since 1.0.0
	 * @var float
	 */
	const EARTH_RADIUS_KM = 6371.0;

	/**
	 * Get the full table name.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	private function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'candidate_saved_jobs';
	}

	/**
	 * Retrieve all saved jobs for a candidate.
	 *
	 * @since 1.0.0
	 * @param int $candidate_id Candidate row ID.
	 * @return array Array of saved job objects.
	 */
	public function get_all( int $candidate_id ): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$this->table()} WHERE candidate_id = %d ORDER BY saved_at DESC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$candidate_id
			)
		);

		return $results ?: array();
	}

	/**
	 * Check whether a job is already saved by a candidate.
	 *
	 * @since 1.0.0
	 * @param int $candidate_id Candidate row ID.
	 * @param int $job_id       Job ID.
	 * @return bool True if saved, false otherwise.
	 */
	public function is_saved( int $candidate_id, int $job_id ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$this->table()} WHERE candidate_id = %d AND job_id = %d LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$candidate_id,
				$job_id
			)
		);

		return ! empty( $row );
	}

	/**
	 * Save a job for a candidate.
	 *
	 * @since 1.0.0
	 * @param int    $candidate_id Candidate row ID.
	 * @param int    $job_id       Job ID.
	 * @param string $job_title    Job title (cached for display).
	 * @param string $company_name Company name (cached for display).
	 * @return int|false New saved job ID or false on failure.
	 */
	public function save_job( int $candidate_id, int $job_id, string $job_title = '', string $company_name = '' ): int|false {
		global $wpdb;

		// Prevent duplicate.
		if ( $this->is_saved( $candidate_id, $job_id ) ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$result = $wpdb->insert(
			$this->table(),
			array(
				'candidate_id' => $candidate_id,
				'job_id'       => $job_id,
				'job_title'    => sanitize_text_field( $job_title ),
				'company_name' => sanitize_text_field( $company_name ),
				'saved_at'     => current_time( 'mysql' ),
			)
		);

		if ( false === $result ) {
			return false;
		}

		$saved_id = (int) $wpdb->insert_id;

		/**
		 * Fires after a candidate saves a job.
		 *
		 * @since 1.0.0
		 * @param int $saved_id     The new saved job record ID.
		 * @param int $candidate_id The candidate ID.
		 * @param int $job_id       The job ID.
		 */
		do_action( 'ajcm_candidate_job_saved', $saved_id, $candidate_id, $job_id );

		return $saved_id;
	}

	/**
	 * Remove a saved job for a candidate.
	 *
	 * @since 1.0.0
	 * @param int $candidate_id Candidate row ID.
	 * @param int $job_id       Job ID to unsave.
	 * @return bool True on success, false on failure.
	 */
	public function unsave_job( int $candidate_id, int $job_id ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->delete(
			$this->table(),
			array(
				'candidate_id' => $candidate_id,
				'job_id'       => $job_id,
			),
			array( '%d', '%d' )
		);

		if ( false !== $result && $result > 0 ) {
			/**
			 * Fires after a candidate unsaves a job.
			 *
			 * @since 1.0.0
			 * @param int $candidate_id The candidate ID.
			 * @param int $job_id       The job ID.
			 */
			do_action( 'ajcm_candidate_job_unsaved', $candidate_id, $job_id );
			return true;
		}

		return false;
	}

	/**
	 * Delete a saved job by its row ID (ownership verified).
	 *
	 * @since 1.0.0
	 * @param int $saved_id     Saved job row ID.
	 * @param int $candidate_id Candidate row ID.
	 * @return bool True on success, false on failure.
	 */
	public function delete( int $saved_id, int $candidate_id ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->delete(
			$this->table(),
			array(
				'id'           => $saved_id,
				'candidate_id' => $candidate_id,
			),
			array( '%d', '%d' )
		);

		return false !== $result && $result > 0;
	}

	/**
	 * Calculate the distance in km between two geographic coordinates using the Haversine formula.
	 *
	 * @since 1.0.0
	 * @param float $lat1 Latitude of point 1 (candidate).
	 * @param float $lng1 Longitude of point 1 (candidate).
	 * @param float $lat2 Latitude of point 2 (job location).
	 * @param float $lng2 Longitude of point 2 (job location).
	 * @return float Distance in kilometres.
	 */
	public function haversine_distance( float $lat1, float $lng1, float $lat2, float $lng2 ): float {
		$d_lat = deg2rad( $lat2 - $lat1 );
		$d_lng = deg2rad( $lng2 - $lng1 );

		$a = sin( $d_lat / 2 ) ** 2
			+ cos( deg2rad( $lat1 ) ) * cos( deg2rad( $lat2 ) ) * sin( $d_lng / 2 ) ** 2;

		$c = 2 * atan2( sqrt( $a ), sqrt( 1 - $a ) );

		return self::EARTH_RADIUS_KM * $c;
	}

	/**
	 * Find jobs within the candidate's preferred distance range.
	 *
	 * Designed to be activated when the Employer plugin creates job listings.
	 * The $jobs parameter should be an array of objects with lat/lng properties.
	 *
	 * @since 1.0.0
	 * @param int   $candidate_id     Candidate row ID.
	 * @param array $jobs             Array of job objects with latitude, longitude, and other fields.
	 * @param int   $distance_limit   Maximum distance in km (overrides candidate preference if > 0).
	 * @return array Filtered and sorted array of nearby job objects with added 'distance_km' property.
	 */
	public function get_nearby_jobs( int $candidate_id, array $jobs, int $distance_limit = 0 ): array {
		$profile = AJCM()->profile->get_profile_by_id( $candidate_id );

		if ( ! $profile || empty( $profile->latitude ) || empty( $profile->longitude ) ) {
			return array();
		}

		$max_distance = $distance_limit > 0 ? $distance_limit : (int) $profile->preferred_work_distance;
		if ( $max_distance <= 0 ) {
			$max_distance = 50; // Default 50 km.
		}

		$nearby = array();

		foreach ( $jobs as $job ) {
			if ( empty( $job->latitude ) || empty( $job->longitude ) ) {
				continue;
			}

			$distance = $this->haversine_distance(
				(float) $profile->latitude,
				(float) $profile->longitude,
				(float) $job->latitude,
				(float) $job->longitude
			);

			if ( $distance <= $max_distance ) {
				$job->distance_km = round( $distance, 1 );
				$nearby[]         = $job;
			}
		}

		// Sort by distance ascending.
		usort( $nearby, static fn( $a, $b ) => $a->distance_km <=> $b->distance_km );

		return $nearby;
	}

	/**
	 * Build job alert preferences based on candidate profile settings.
	 *
	 * Returns an array of alert criteria to be used by the employer plugin
	 * when notifying candidates of matching job listings.
	 *
	 * @since 1.0.0
	 * @param int $candidate_id Candidate row ID.
	 * @return array Alert criteria array.
	 */
	public function get_alert_preferences( int $candidate_id ): array {
		$profile = AJCM()->profile->get_profile_by_id( $candidate_id );

		if ( ! $profile ) {
			return array();
		}

		return array(
			'preferred_industry'      => $profile->preferred_industry,
			'preferred_job_type'      => $profile->preferred_job_type,
			'preferred_work_distance' => (int) $profile->preferred_work_distance,
			'latitude'                => $profile->latitude ? (float) $profile->latitude : null,
			'longitude'               => $profile->longitude ? (float) $profile->longitude : null,
			'country'                 => $profile->country,
			'state'                   => $profile->state,
		);
	}
}
