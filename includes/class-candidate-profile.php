<?php
/**
 * Candidate Profile module – CRUD operations and geolocation storage.
 *
 * @package AI_Job_Candidate_Manager
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles all candidate profile operations.
 *
 * @since 1.0.0
 */
class AJCM_Candidate_Profile {

	/**
	 * Database table name (without prefix).
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const TABLE = 'job_candidates';

	/**
	 * Fields counted for profile completion percentage.
	 *
	 * @since 1.0.0
	 * @var string[]
	 */
	private array $completion_fields = array(
		'full_name',
		'profile_photo',
		'email',
		'phone',
		'about',
	);

	/**
	 * Get the full table name.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	private function table(): string {
		global $wpdb;
		return $wpdb->prefix . self::TABLE;
	}

	/**
	 * Retrieve a candidate profile by WordPress user ID.
	 * Creates a new profile row if one does not exist.
	 *
	 * @since 1.0.0
	 * @param int $user_id WordPress user ID.
	 * @return object|null Profile object or null on failure.
	 */
	public function get_profile_by_user_id( int $user_id ): ?object {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$profile = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$this->table()} WHERE user_id = %d LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$user_id
			)
		);

		return $profile ?: null;
	}

	/**
	 * Retrieve a candidate profile by candidate ID (primary key).
	 *
	 * @since 1.0.0
	 * @param int $candidate_id Candidate row ID.
	 * @return object|null Profile object or null.
	 */
	public function get_profile_by_id( int $candidate_id ): ?object {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$profile = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$this->table()} WHERE id = %d LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$candidate_id
			)
		);

		return $profile ?: null;
	}

	/**
	 * Create a new candidate profile for the given user ID.
	 *
	 * @since 1.0.0
	 * @param int   $user_id WordPress user ID.
	 * @param array $data    Optional initial data.
	 * @return int|false New candidate ID on success, false on failure.
	 */
	public function create_profile( int $user_id, array $data = array() ): int|false {
		global $wpdb;

		$wp_user = get_userdata( $user_id );
		if ( ! $wp_user ) {
			return false;
		}

		$defaults = array(
			'user_id'    => $user_id,
			'full_name'  => $wp_user->display_name,
			'email'      => $wp_user->user_email,
			'created_at' => current_time( 'mysql' ),
			'updated_at' => current_time( 'mysql' ),
		);

		$insert_data = array_merge( $defaults, $this->sanitize_profile_data( $data ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$result = $wpdb->insert( $this->table(), $insert_data );

		if ( false === $result ) {
			return false;
		}

		$candidate_id = (int) $wpdb->insert_id;

		/**
		 * Fires after a candidate profile is created.
		 *
		 * @since 1.0.0
		 * @param int   $candidate_id The new candidate ID.
		 * @param int   $user_id      The WordPress user ID.
		 * @param array $insert_data  The data inserted into the database.
		 */
		do_action( 'ajcm_candidate_profile_created', $candidate_id, $user_id, $insert_data );

		return $candidate_id;
	}

	/**
	 * Update an existing candidate profile.
	 *
	 * @since 1.0.0
	 * @param int   $candidate_id Candidate row ID.
	 * @param array $data         Fields to update.
	 * @return bool True on success, false on failure.
	 */
	public function update_profile( int $candidate_id, array $data ): bool {
		global $wpdb;

		$sanitized = $this->sanitize_profile_data( $data );
		$sanitized['updated_at'] = current_time( 'mysql' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->update(
			$this->table(),
			$sanitized,
			array( 'id' => $candidate_id ),
			null,
			array( '%d' )
		);

		if ( false === $result ) {
			return false;
		}

		// Recalculate profile completion.
		$this->update_profile_completion( $candidate_id );

		/**
		 * Fires after a candidate profile is updated.
		 *
		 * @since 1.0.0
		 * @param int   $candidate_id The candidate ID.
		 * @param array $sanitized    The sanitized data that was updated.
		 */
		do_action( 'ajcm_candidate_profile_updated', $candidate_id, $sanitized );

		return true;
	}

	/**
	 * Update geolocation fields for a candidate.
	 *
	 * @since 1.0.0
	 * @param int   $candidate_id Candidate row ID.
	 * @param float $latitude     Latitude.
	 * @param float $longitude    Longitude.
	 * @param array $address      Optional address components (country, state, district, city).
	 * @return bool True on success, false on failure.
	 */
	public function update_geolocation( int $candidate_id, float $latitude, float $longitude, array $address = array() ): bool {
		global $wpdb;

		$data = array(
			'latitude'   => $latitude,
			'longitude'  => $longitude,
			'updated_at' => current_time( 'mysql' ),
		);

		if ( ! empty( $address['country'] ) ) {
			$data['country'] = sanitize_text_field( $address['country'] );
		}
		if ( ! empty( $address['state'] ) ) {
			$data['state'] = sanitize_text_field( $address['state'] );
		}
		if ( ! empty( $address['district'] ) ) {
			$data['district'] = sanitize_text_field( $address['district'] );
		}
		if ( ! empty( $address['city'] ) ) {
			$data['city'] = sanitize_text_field( $address['city'] );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->update(
			$this->table(),
			$data,
			array( 'id' => $candidate_id ),
			null,
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Get or create a candidate profile for the current logged-in user.
	 *
	 * @since 1.0.0
	 * @return object|null Profile object or null.
	 */
	public function get_or_create_for_current_user(): ?object {
		$user_id = get_current_user_id();
		if ( ! $user_id ) {
			return null;
		}

		$profile = $this->get_profile_by_user_id( $user_id );
		if ( ! $profile ) {
			$candidate_id = $this->create_profile( $user_id );
			if ( $candidate_id ) {
				$profile = $this->get_profile_by_id( $candidate_id );
			}
		}

		return $profile;
	}

	/**
	 * Update the profile completion percentage based on filled fields.
	 *
	 * @since 1.0.0
	 * @param int $candidate_id Candidate row ID.
	 * @return int Completion percentage 0–100.
	 */
	public function update_profile_completion( int $candidate_id ): int {
		global $wpdb;

		$profile = $this->get_profile_by_id( $candidate_id );
		if ( ! $profile ) {
			return 0;
		}

		/**
		 * Filter the fields counted towards profile completion.
		 *
		 * @since 1.0.0
		 * @param string[] $fields Array of profile field names.
		 */
		$fields = apply_filters( 'ajcm_profile_completion_fields', $this->completion_fields );

		$total  = count( $fields );
		$filled = 0;

		foreach ( $fields as $field ) {
			if ( ! empty( $profile->$field ) ) {
				$filled++;
			}
		}

		// Check related tables for at least one entry.
		$has_education = $this->has_related_record( $candidate_id, 'candidate_education' );
		$has_experience = $this->has_related_record( $candidate_id, 'candidate_experience' );
		$has_skills = $this->has_related_record( $candidate_id, 'candidate_skills' );
		$has_resume = $this->has_related_record( $candidate_id, 'candidate_resumes' );

		$extra_total  = 4;
		$extra_filled = (int) $has_education + (int) $has_experience + (int) $has_skills + (int) $has_resume;

		$percentage = (int) round( ( ( $filled + $extra_filled ) / ( $total + $extra_total ) ) * 100 );
		$percentage = min( 100, max( 0, $percentage ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			$this->table(),
			array( 'profile_completion' => $percentage ),
			array( 'id' => $candidate_id ),
			array( '%d' ),
			array( '%d' )
		);

		return $percentage;
	}

	/**
	 * Check whether the candidate has at least one record in a related table.
	 *
	 * @since 1.0.0
	 * @param int    $candidate_id Candidate row ID.
	 * @param string $table_suffix Table name without prefix.
	 * @return bool
	 */
	private function has_related_record( int $candidate_id, string $table_suffix ): bool {
		global $wpdb;

		$table = $wpdb->prefix . $table_suffix;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE candidate_id = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$candidate_id
			)
		);

		return (int) $count > 0;
	}

	/**
	 * Sanitize profile data array before database operations.
	 *
	 * @since 1.0.0
	 * @param array $data Raw input data.
	 * @return array Sanitized data.
	 */
	private function sanitize_profile_data( array $data ): array {
		$sanitized = array();

		$text_fields = array(
			'full_name', 'phone', 'gender', 'portfolio_url', 'linkedin_url',
			'preferred_job_type', 'preferred_industry', 'country', 'state',
			'district', 'city',
		);

		foreach ( $text_fields as $field ) {
			if ( array_key_exists( $field, $data ) ) {
				$sanitized[ $field ] = sanitize_text_field( $data[ $field ] );
			}
		}

		if ( array_key_exists( 'email', $data ) ) {
			$sanitized['email'] = sanitize_email( $data['email'] );
		}

		if ( array_key_exists( 'about', $data ) ) {
			$sanitized['about'] = sanitize_textarea_field( $data['about'] );
		}

		if ( array_key_exists( 'date_of_birth', $data ) ) {
			$sanitized['date_of_birth'] = sanitize_text_field( $data['date_of_birth'] );
		}

		if ( array_key_exists( 'expected_salary', $data ) ) {
			$sanitized['expected_salary'] = is_numeric( $data['expected_salary'] ) ? (float) $data['expected_salary'] : null;
		}

		if ( array_key_exists( 'preferred_work_distance', $data ) ) {
			$sanitized['preferred_work_distance'] = absint( $data['preferred_work_distance'] );
		}

		if ( array_key_exists( 'profile_photo', $data ) ) {
			$sanitized['profile_photo'] = esc_url_raw( $data['profile_photo'] );
		}

		if ( array_key_exists( 'latitude', $data ) ) {
			$sanitized['latitude'] = is_numeric( $data['latitude'] ) ? (float) $data['latitude'] : null;
		}

		if ( array_key_exists( 'longitude', $data ) ) {
			$sanitized['longitude'] = is_numeric( $data['longitude'] ) ? (float) $data['longitude'] : null;
		}

		return $sanitized;
	}
}
