<?php
/**
 * Candidate Resume module – upload, builder, and visibility management.
 *
 * @package AI_Job_Candidate_Manager
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles resume upload, builder, and management operations.
 *
 * @since 1.0.0
 */
class AJCM_Candidate_Resume {

	/**
	 * Allowed resume file MIME types.
	 *
	 * @since 1.0.0
	 * @var array<string, string>
	 */
	const DEFAULT_ALLOWED_TYPES = array(
		'pdf'  => 'application/pdf',
		'doc'  => 'application/msword',
		'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
	);

	/**
	 * Default maximum file size in bytes (5 MB).
	 *
	 * @since 1.0.0
	 * @var int
	 */
	const DEFAULT_MAX_SIZE = 5242880;

	/**
	 * Get the full table name.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	private function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'candidate_resumes';
	}

	/**
	 * Retrieve all resumes for a candidate.
	 *
	 * @since 1.0.0
	 * @param int $candidate_id Candidate row ID.
	 * @return array Array of resume objects.
	 */
	public function get_all( int $candidate_id ): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$this->table()} WHERE candidate_id = %d ORDER BY is_default DESC, created_at DESC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$candidate_id
			)
		);

		return $results ?: array();
	}

	/**
	 * Retrieve a single resume by ID.
	 *
	 * @since 1.0.0
	 * @param int $resume_id    Resume entry ID.
	 * @param int $candidate_id Candidate row ID (for ownership check).
	 * @return object|null Resume object or null.
	 */
	public function get_by_id( int $resume_id, int $candidate_id ): ?object {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$this->table()} WHERE id = %d AND candidate_id = %d LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$resume_id,
				$candidate_id
			)
		);

		return $row ?: null;
	}

	/**
	 * Get the default resume for a candidate.
	 *
	 * @since 1.0.0
	 * @param int $candidate_id Candidate row ID.
	 * @return object|null Default resume object or null.
	 */
	public function get_default( int $candidate_id ): ?object {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$this->table()} WHERE candidate_id = %d AND is_default = 1 LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$candidate_id
			)
		);

		return $row ?: null;
	}

	/**
	 * Handle resume file upload via WordPress media uploader.
	 *
	 * @since 1.0.0
	 * @param int   $candidate_id Candidate row ID.
	 * @param array $file         $_FILES array element.
	 * @param array $meta         Optional metadata (title, visibility).
	 * @return int|WP_Error New resume ID on success, WP_Error on failure.
	 */
	public function upload( int $candidate_id, array $file, array $meta = array() ): int|WP_Error {
		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		// Validate file type.
		$allowed_types = $this->get_allowed_types();
		$file_ext      = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );

		if ( ! array_key_exists( $file_ext, $allowed_types ) ) {
			return new WP_Error(
				'invalid_file_type',
				sprintf(
					/* translators: %s: file extension */
					esc_html__( 'File type ".%s" is not allowed. Allowed types: PDF, DOC, DOCX.', 'ai-job-candidate-manager' ),
					esc_html( $file_ext )
				)
			);
		}

		// Validate file size.
		$max_size = $this->get_max_size();
		if ( $file['size'] > $max_size ) {
			return new WP_Error(
				'file_too_large',
				sprintf(
					/* translators: %s: max file size in MB */
					esc_html__( 'File size exceeds the maximum allowed size of %s MB.', 'ai-job-candidate-manager' ),
					esc_html( (string) round( $max_size / 1048576, 1 ) )
				)
			);
		}

		$upload_overrides = array( 'test_form' => false );
		$movefile         = wp_handle_upload( $file, $upload_overrides );

		if ( isset( $movefile['error'] ) ) {
			return new WP_Error( 'upload_error', $movefile['error'] );
		}

		$title      = ! empty( $meta['title'] ) ? sanitize_text_field( $meta['title'] ) : basename( $movefile['file'] );
		$visibility = ! empty( $meta['visibility'] ) && in_array( $meta['visibility'], array( 'public', 'employers_only', 'private' ), true )
			? $meta['visibility']
			: get_option( 'ajcm_default_visibility', 'employers_only' );

		return $this->save(
			$candidate_id,
			array(
				'title'      => $title,
				'file_url'   => $movefile['url'],
				'file_type'  => $file_ext,
				'visibility' => $visibility,
			)
		);
	}

	/**
	 * Save a resume record to the database.
	 *
	 * @since 1.0.0
	 * @param int   $candidate_id Candidate row ID.
	 * @param array $data         Resume data.
	 * @return int|false New resume ID or false on failure.
	 */
	public function save( int $candidate_id, array $data ): int|false {
		global $wpdb;

		$existing_count = count( $this->get_all( $candidate_id ) );

		$insert = array(
			'candidate_id' => $candidate_id,
			'title'        => sanitize_text_field( $data['title'] ?? '' ),
			'file_url'     => esc_url_raw( $data['file_url'] ?? '' ),
			'file_type'    => sanitize_text_field( $data['file_type'] ?? '' ),
			'is_default'   => 0 === $existing_count ? 1 : 0, // First resume is default.
			'visibility'   => in_array( $data['visibility'] ?? '', array( 'public', 'employers_only', 'private' ), true )
				? $data['visibility']
				: 'employers_only',
			'created_at'   => current_time( 'mysql' ),
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$result = $wpdb->insert( $this->table(), $insert );

		if ( false === $result ) {
			return false;
		}

		$resume_id = (int) $wpdb->insert_id;

		/**
		 * Fires after a candidate resume is uploaded/saved.
		 *
		 * @since 1.0.0
		 * @param int   $resume_id    The new resume ID.
		 * @param int   $candidate_id The candidate ID.
		 * @param array $insert       The data inserted.
		 */
		do_action( 'ajcm_candidate_resume_uploaded', $resume_id, $candidate_id, $insert );

		return $resume_id;
	}

	/**
	 * Set a resume as the default (unsets all others first).
	 *
	 * @since 1.0.0
	 * @param int $resume_id    Resume entry ID.
	 * @param int $candidate_id Candidate row ID.
	 * @return bool True on success, false on failure.
	 */
	public function set_default( int $resume_id, int $candidate_id ): bool {
		global $wpdb;

		// Verify ownership.
		if ( ! $this->get_by_id( $resume_id, $candidate_id ) ) {
			return false;
		}

		// Unset all defaults.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			$this->table(),
			array( 'is_default' => 0 ),
			array( 'candidate_id' => $candidate_id ),
			array( '%d' ),
			array( '%d' )
		);

		// Set new default.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->update(
			$this->table(),
			array( 'is_default' => 1 ),
			array( 'id' => $resume_id, 'candidate_id' => $candidate_id ),
			array( '%d' ),
			array( '%d', '%d' )
		);

		return false !== $result;
	}

	/**
	 * Update resume visibility setting.
	 *
	 * @since 1.0.0
	 * @param int    $resume_id    Resume entry ID.
	 * @param int    $candidate_id Candidate row ID.
	 * @param string $visibility   Visibility: public, employers_only, or private.
	 * @return bool True on success, false on failure.
	 */
	public function update_visibility( int $resume_id, int $candidate_id, string $visibility ): bool {
		global $wpdb;

		if ( ! in_array( $visibility, array( 'public', 'employers_only', 'private' ), true ) ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->update(
			$this->table(),
			array( 'visibility' => $visibility ),
			array( 'id' => $resume_id, 'candidate_id' => $candidate_id ),
			array( '%s' ),
			array( '%d', '%d' )
		);

		return false !== $result;
	}

	/**
	 * Delete a resume entry and its file (ownership verified).
	 *
	 * @since 1.0.0
	 * @param int $resume_id    Resume entry ID.
	 * @param int $candidate_id Candidate row ID.
	 * @return bool True on success, false on failure.
	 */
	public function delete( int $resume_id, int $candidate_id ): bool {
		global $wpdb;

		$resume = $this->get_by_id( $resume_id, $candidate_id );
		if ( ! $resume ) {
			return false;
		}

		// Delete the physical file if it was uploaded (not generated).
		if ( 'generated' !== $resume->file_type && ! empty( $resume->file_url ) ) {
			$upload_dir = wp_upload_dir();
			$file_path  = str_replace( $upload_dir['baseurl'], $upload_dir['basedir'], $resume->file_url );
			if ( file_exists( $file_path ) ) {
				wp_delete_file( $file_path );
			}
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->delete(
			$this->table(),
			array( 'id' => $resume_id, 'candidate_id' => $candidate_id ),
			array( '%d', '%d' )
		);

		return false !== $result && $result > 0;
	}

	/**
	 * Build a professional HTML resume from candidate profile data.
	 *
	 * @since 1.0.0
	 * @param int $candidate_id Candidate row ID.
	 * @return string HTML resume content.
	 */
	public function build_html_resume( int $candidate_id ): string {
		$ajcm    = AJCM();
		$profile = $ajcm->profile->get_profile_by_id( $candidate_id );

		if ( ! $profile ) {
			return '';
		}

		$education   = $ajcm->education->get_all( $candidate_id );
		$experience  = $ajcm->experience->get_all( $candidate_id );
		$skills      = $ajcm->skills->get_all( $candidate_id );

		ob_start();
		?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo esc_html( $profile->full_name ); ?> – Resume</title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: 'Segoe UI', Arial, sans-serif; color: #333; font-size: 14px; line-height: 1.6; }
.resume-wrapper { max-width: 800px; margin: 0 auto; padding: 40px; background: #fff; }
.resume-header { border-bottom: 3px solid #2563eb; padding-bottom: 20px; margin-bottom: 24px; }
.resume-name { font-size: 28px; font-weight: 700; color: #1e293b; }
.resume-contact { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 8px; color: #64748b; font-size: 13px; }
.resume-contact span::before { margin-right: 4px; }
.section { margin-bottom: 24px; }
.section-title { font-size: 16px; font-weight: 700; color: #2563eb; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px; margin-bottom: 12px; }
.entry { margin-bottom: 16px; }
.entry-header { display: flex; justify-content: space-between; align-items: flex-start; }
.entry-title { font-weight: 600; color: #1e293b; }
.entry-subtitle { color: #64748b; font-size: 13px; }
.entry-date { color: #94a3b8; font-size: 12px; white-space: nowrap; }
.entry-desc { color: #475569; margin-top: 6px; font-size: 13px; }
.skills-grid { display: flex; flex-wrap: wrap; gap: 8px; }
.skill-badge { background: #eff6ff; color: #2563eb; padding: 3px 10px; border-radius: 12px; font-size: 12px; border: 1px solid #bfdbfe; }
.skill-badge.intermediate { background: #f0fdf4; color: #16a34a; border-color: #bbf7d0; }
.skill-badge.expert { background: #fef3c7; color: #d97706; border-color: #fde68a; }
@media print { body { font-size: 12px; } .resume-wrapper { padding: 20px; } }
</style>
</head>
<body>
<div class="resume-wrapper">
	<div class="resume-header">
		<div class="resume-name"><?php echo esc_html( $profile->full_name ); ?></div>
		<div class="resume-contact">
			<?php if ( ! empty( $profile->email ) ) : ?>
				<span>✉ <?php echo esc_html( $profile->email ); ?></span>
			<?php endif; ?>
			<?php if ( ! empty( $profile->phone ) ) : ?>
				<span>📞 <?php echo esc_html( $profile->phone ); ?></span>
			<?php endif; ?>
			<?php if ( ! empty( $profile->city ) ) : ?>
				<span>📍 <?php echo esc_html( implode( ', ', array_filter( array( $profile->city, $profile->state, $profile->country ) ) ) ); ?></span>
			<?php endif; ?>
			<?php if ( ! empty( $profile->linkedin_url ) ) : ?>
				<span>🔗 <?php echo esc_html( $profile->linkedin_url ); ?></span>
			<?php endif; ?>
			<?php if ( ! empty( $profile->portfolio_url ) ) : ?>
				<span>🌐 <?php echo esc_html( $profile->portfolio_url ); ?></span>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( ! empty( $profile->about ) ) : ?>
	<div class="section">
		<div class="section-title"><?php esc_html_e( 'Professional Summary', 'ai-job-candidate-manager' ); ?></div>
		<p class="entry-desc"><?php echo esc_html( $profile->about ); ?></p>
	</div>
	<?php endif; ?>

	<?php if ( ! empty( $experience ) ) : ?>
	<div class="section">
		<div class="section-title"><?php esc_html_e( 'Work Experience', 'ai-job-candidate-manager' ); ?></div>
		<?php foreach ( $experience as $exp ) : ?>
		<div class="entry">
			<div class="entry-header">
				<div>
					<div class="entry-title"><?php echo esc_html( $exp->job_title ); ?></div>
					<div class="entry-subtitle"><?php echo esc_html( $exp->company_name ); ?><?php echo ! empty( $exp->industry ) ? ' · ' . esc_html( $exp->industry ) : ''; ?></div>
				</div>
				<div class="entry-date">
					<?php
					echo esc_html( $exp->start_date ? date_i18n( 'M Y', strtotime( $exp->start_date ) ) : '' );
					echo ' – ';
					echo $exp->is_current ? esc_html__( 'Present', 'ai-job-candidate-manager' ) : esc_html( $exp->end_date ? date_i18n( 'M Y', strtotime( $exp->end_date ) ) : '' );
					?>
				</div>
			</div>
			<?php if ( ! empty( $exp->description ) ) : ?>
			<div class="entry-desc"><?php echo esc_html( $exp->description ); ?></div>
			<?php endif; ?>
		</div>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>

	<?php if ( ! empty( $education ) ) : ?>
	<div class="section">
		<div class="section-title"><?php esc_html_e( 'Education', 'ai-job-candidate-manager' ); ?></div>
		<?php foreach ( $education as $edu ) : ?>
		<div class="entry">
			<div class="entry-header">
				<div>
					<div class="entry-title"><?php echo esc_html( $edu->degree ); ?><?php echo ! empty( $edu->field_of_study ) ? ' in ' . esc_html( $edu->field_of_study ) : ''; ?></div>
					<div class="entry-subtitle"><?php echo esc_html( $edu->institute ); ?><?php echo ! empty( $edu->grade ) ? ' · Grade: ' . esc_html( $edu->grade ) : ''; ?></div>
				</div>
				<div class="entry-date">
					<?php
					echo esc_html( $edu->start_year ? (string) $edu->start_year : '' );
					if ( $edu->end_year ) {
						echo ' – ' . esc_html( (string) $edu->end_year );
					}
					?>
				</div>
			</div>
			<?php if ( ! empty( $edu->description ) ) : ?>
			<div class="entry-desc"><?php echo esc_html( $edu->description ); ?></div>
			<?php endif; ?>
		</div>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>

	<?php if ( ! empty( $skills ) ) : ?>
	<div class="section">
		<div class="section-title"><?php esc_html_e( 'Skills', 'ai-job-candidate-manager' ); ?></div>
		<div class="skills-grid">
			<?php foreach ( $skills as $skill ) : ?>
			<span class="skill-badge <?php echo esc_attr( $skill->skill_level ); ?>">
				<?php echo esc_html( $skill->skill_name ); ?>
				<em>(<?php echo esc_html( ucfirst( $skill->skill_level ) ); ?>)</em>
			</span>
			<?php endforeach; ?>
		</div>
	</div>
	<?php endif; ?>
</div>
</body>
</html>
		<?php
		return ob_get_clean() ?: '';
	}

	/**
	 * Get allowed file types from settings or default.
	 *
	 * @since 1.0.0
	 * @return array<string, string> Associative array of extension => mime type.
	 */
	public function get_allowed_types(): array {
		/**
		 * Filter the allowed resume file types.
		 *
		 * @since 1.0.0
		 * @param array<string, string> $types Allowed types (ext => mime).
		 */
		return apply_filters( 'ajcm_resume_allowed_types', self::DEFAULT_ALLOWED_TYPES );
	}

	/**
	 * Get the maximum allowed resume file size in bytes.
	 *
	 * @since 1.0.0
	 * @return int Max size in bytes.
	 */
	public function get_max_size(): int {
		$saved = (int) get_option( 'ajcm_max_resume_size', self::DEFAULT_MAX_SIZE );
		/**
		 * Filter the maximum resume file upload size.
		 *
		 * @since 1.0.0
		 * @param int $size Max file size in bytes.
		 */
		return (int) apply_filters( 'ajcm_max_resume_size', $saved > 0 ? $saved : self::DEFAULT_MAX_SIZE );
	}
}
