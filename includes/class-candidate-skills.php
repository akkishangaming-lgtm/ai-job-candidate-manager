<?php
/**
 * Candidate Skills module – manage skills and proficiency levels.
 *
 * @package AI_Job_Candidate_Manager
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles CRUD operations for candidate skills.
 *
 * @since 1.0.0
 */
class AJCM_Candidate_Skills {

	/**
	 * Allowed skill levels.
	 *
	 * @since 1.0.0
	 * @var string[]
	 */
	const SKILL_LEVELS = array( 'beginner', 'intermediate', 'expert' );

	/**
	 * Get the full table name.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	private function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'candidate_skills';
	}

	/**
	 * Retrieve all skills for a candidate.
	 *
	 * @since 1.0.0
	 * @param int $candidate_id Candidate row ID.
	 * @return array Array of skill objects.
	 */
	public function get_all( int $candidate_id ): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$this->table()} WHERE candidate_id = %d ORDER BY skill_level DESC, skill_name ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$candidate_id
			)
		);

		return $results ?: array();
	}

	/**
	 * Retrieve a single skill entry by ID.
	 *
	 * @since 1.0.0
	 * @param int $skill_id     Skill entry ID.
	 * @param int $candidate_id Candidate row ID (for ownership check).
	 * @return object|null Skill object or null.
	 */
	public function get_by_id( int $skill_id, int $candidate_id ): ?object {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$this->table()} WHERE id = %d AND candidate_id = %d LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$skill_id,
				$candidate_id
			)
		);

		return $row ?: null;
	}

	/**
	 * Add a new skill entry (prevents duplicates per candidate).
	 *
	 * @since 1.0.0
	 * @param int    $candidate_id Candidate row ID.
	 * @param string $skill_name   Skill name.
	 * @param string $skill_level  Proficiency level: beginner, intermediate, or expert.
	 * @return int|false New entry ID on success, false on failure or duplicate.
	 */
	public function add( int $candidate_id, string $skill_name, string $skill_level = 'beginner' ): int|false {
		global $wpdb;

		$skill_name  = sanitize_text_field( $skill_name );
		$skill_level = in_array( $skill_level, self::SKILL_LEVELS, true ) ? $skill_level : 'beginner';

		if ( empty( $skill_name ) ) {
			return false;
		}

		// Check for duplicate skill name for this candidate (case-insensitive).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$existing = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$this->table()} WHERE candidate_id = %d AND LOWER(skill_name) = LOWER(%s) LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$candidate_id,
				$skill_name
			)
		);

		if ( $existing ) {
			return false; // Duplicate.
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$result = $wpdb->insert(
			$this->table(),
			array(
				'candidate_id' => $candidate_id,
				'skill_name'   => $skill_name,
				'skill_level'  => $skill_level,
				'created_at'   => current_time( 'mysql' ),
			)
		);

		return false !== $result ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Update skill level for an existing skill entry (ownership verified).
	 *
	 * @since 1.0.0
	 * @param int    $skill_id     Skill entry ID.
	 * @param int    $candidate_id Candidate row ID.
	 * @param string $skill_level  New proficiency level.
	 * @return bool True on success, false on failure.
	 */
	public function update_level( int $skill_id, int $candidate_id, string $skill_level ): bool {
		global $wpdb;

		$skill_level = in_array( $skill_level, self::SKILL_LEVELS, true ) ? $skill_level : 'beginner';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->update(
			$this->table(),
			array( 'skill_level' => $skill_level ),
			array(
				'id'           => $skill_id,
				'candidate_id' => $candidate_id,
			),
			array( '%s' ),
			array( '%d', '%d' )
		);

		return false !== $result;
	}

	/**
	 * Delete a skill entry (ownership verified).
	 *
	 * @since 1.0.0
	 * @param int $skill_id     Skill entry ID.
	 * @param int $candidate_id Candidate row ID.
	 * @return bool True on success, false on failure.
	 */
	public function delete( int $skill_id, int $candidate_id ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->delete(
			$this->table(),
			array(
				'id'           => $skill_id,
				'candidate_id' => $candidate_id,
			),
			array( '%d', '%d' )
		);

		return false !== $result && $result > 0;
	}
}
