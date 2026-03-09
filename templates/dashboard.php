<?php
/**
 * Candidate Dashboard Template
 *
 * @package AI_Job_Candidate_Manager
 * @since   1.0.0
 * @var object $profile Candidate profile object.
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$candidate_id    = (int) $profile->id;
$completion      = (int) $profile->profile_completion;
$photo_url       = ! empty( $profile->profile_photo ) ? esc_url( $profile->profile_photo ) : AJCM_PLUGIN_URL . 'assets/css/placeholder-avatar.svg';
$applications_ok = AJCM()->applications->table_exists();
?>
<div id="ajcm-dashboard" class="ajcm-dashboard">

	<!-- Mobile header -->
	<div class="ajcm-mobile-header">
		<button class="ajcm-hamburger" id="ajcmMenuToggle" aria-label="<?php esc_attr_e( 'Toggle menu', 'ai-job-candidate-manager' ); ?>">
			<span></span><span></span><span></span>
		</button>
		<span class="ajcm-mobile-title"><?php esc_html_e( 'Candidate Dashboard', 'ai-job-candidate-manager' ); ?></span>
	</div>

	<div class="ajcm-layout">
		<!-- ===== Sidebar ===== -->
		<aside class="ajcm-sidebar" id="ajcmSidebar">
			<div class="ajcm-sidebar-profile">
				<div class="ajcm-avatar-wrap">
					<img
						id="ajcmProfilePhoto"
						src="<?php echo esc_url( $photo_url ); ?>"
						alt="<?php echo esc_attr( $profile->full_name ); ?>"
						class="ajcm-avatar"
					>
					<label class="ajcm-avatar-upload-btn" for="ajcmPhotoInput" title="<?php esc_attr_e( 'Change photo', 'ai-job-candidate-manager' ); ?>">📷</label>
					<input type="file" id="ajcmPhotoInput" name="photo" accept="image/*" style="display:none;">
				</div>
				<div class="ajcm-sidebar-name"><?php echo esc_html( $profile->full_name ); ?></div>
				<div class="ajcm-sidebar-email"><?php echo esc_html( $profile->email ); ?></div>

				<!-- Profile completion bar -->
				<div class="ajcm-completion-wrap">
					<div class="ajcm-completion-label">
						<?php
						printf(
							/* translators: %d: profile completion percentage */
							esc_html__( 'Profile %d%% complete', 'ai-job-candidate-manager' ),
							$completion
						);
						?>
					</div>
					<div class="ajcm-progress-bar">
						<div class="ajcm-progress-fill" style="width:<?php echo $completion; ?>%" id="ajcmProgressFill"></div>
					</div>
				</div>
			</div>

			<nav class="ajcm-nav" aria-label="<?php esc_attr_e( 'Dashboard navigation', 'ai-job-candidate-manager' ); ?>">
				<?php
				/**
				 * Filter the dashboard navigation sections.
				 *
				 * @since 1.0.0
				 * @param array $sections Array of ['key', 'icon', 'label'].
				 */
				$sections = apply_filters( 'ajcm_dashboard_sections', array(
					array( 'key' => 'overview',     'icon' => '📊', 'label' => esc_html__( 'Dashboard', 'ai-job-candidate-manager' ) ),
					array( 'key' => 'profile',      'icon' => '👤', 'label' => esc_html__( 'My Profile', 'ai-job-candidate-manager' ) ),
					array( 'key' => 'education',    'icon' => '🎓', 'label' => esc_html__( 'Education', 'ai-job-candidate-manager' ) ),
					array( 'key' => 'experience',   'icon' => '💼', 'label' => esc_html__( 'Work Experience', 'ai-job-candidate-manager' ) ),
					array( 'key' => 'skills',       'icon' => '⚡', 'label' => esc_html__( 'Skills', 'ai-job-candidate-manager' ) ),
					array( 'key' => 'resume-builder','icon' => '📝', 'label' => esc_html__( 'Resume Builder', 'ai-job-candidate-manager' ) ),
					array( 'key' => 'resumes',      'icon' => '📄', 'label' => esc_html__( 'Uploaded Resumes', 'ai-job-candidate-manager' ) ),
					array( 'key' => 'applications', 'icon' => '📨', 'label' => esc_html__( 'Applied Jobs', 'ai-job-candidate-manager' ) ),
					array( 'key' => 'saved-jobs',   'icon' => '🔖', 'label' => esc_html__( 'Saved Jobs', 'ai-job-candidate-manager' ) ),
					array( 'key' => 'job-alerts',   'icon' => '🔔', 'label' => esc_html__( 'Job Alerts', 'ai-job-candidate-manager' ) ),
					array( 'key' => 'settings',     'icon' => '⚙️', 'label' => esc_html__( 'Account Settings', 'ai-job-candidate-manager' ) ),
				) );

				foreach ( $sections as $section ) :
				?>
				<button
					class="ajcm-nav-item<?php echo 'overview' === $section['key'] ? ' active' : ''; ?>"
					data-section="<?php echo esc_attr( $section['key'] ); ?>"
					type="button"
				>
					<span class="ajcm-nav-icon"><?php echo $section['icon']; ?></span>
					<span class="ajcm-nav-label"><?php echo esc_html( $section['label'] ); ?></span>
				</button>
				<?php endforeach; ?>
			</nav>
		</aside>

		<!-- ===== Main Content ===== -->
		<main class="ajcm-main" id="ajcmMain">

			<!-- Toast notifications -->
			<div id="ajcmToast" class="ajcm-toast" role="alert" aria-live="polite"></div>

			<!-- OVERVIEW -->
			<section class="ajcm-section active" id="section-overview">
				<h2 class="ajcm-section-title"><?php esc_html_e( 'Dashboard Overview', 'ai-job-candidate-manager' ); ?></h2>
				<div class="ajcm-stats-grid" id="ajcmStatsGrid">
					<div class="ajcm-stat-card">
						<div class="ajcm-stat-icon">📊</div>
						<div class="ajcm-stat-value" id="statCompletion"><?php echo esc_html( (string) $completion ); ?>%</div>
						<div class="ajcm-stat-label"><?php esc_html_e( 'Profile Complete', 'ai-job-candidate-manager' ); ?></div>
					</div>
					<div class="ajcm-stat-card">
						<div class="ajcm-stat-icon">📨</div>
						<div class="ajcm-stat-value" id="statApplications">–</div>
						<div class="ajcm-stat-label"><?php esc_html_e( 'Applications', 'ai-job-candidate-manager' ); ?></div>
					</div>
					<div class="ajcm-stat-card">
						<div class="ajcm-stat-icon">🔖</div>
						<div class="ajcm-stat-value" id="statSavedJobs">–</div>
						<div class="ajcm-stat-label"><?php esc_html_e( 'Saved Jobs', 'ai-job-candidate-manager' ); ?></div>
					</div>
					<div class="ajcm-stat-card">
						<div class="ajcm-stat-icon">📄</div>
						<div class="ajcm-stat-value" id="statResumes">–</div>
						<div class="ajcm-stat-label"><?php esc_html_e( 'Resumes', 'ai-job-candidate-manager' ); ?></div>
					</div>
				</div>

				<div class="ajcm-card ajcm-completion-tips" id="ajcmCompletionTips">
					<h3><?php esc_html_e( 'Complete Your Profile', 'ai-job-candidate-manager' ); ?></h3>
					<p><?php esc_html_e( 'A complete profile increases your chances of being discovered by employers.', 'ai-job-candidate-manager' ); ?></p>
				</div>
			</section>

			<!-- PROFILE -->
			<section class="ajcm-section" id="section-profile">
				<h2 class="ajcm-section-title"><?php esc_html_e( 'My Profile', 'ai-job-candidate-manager' ); ?></h2>
				<div class="ajcm-card">
					<form id="ajcmProfileForm" novalidate>
						<div class="ajcm-form-grid">
							<div class="ajcm-form-group">
								<label for="pf_full_name"><?php esc_html_e( 'Full Name', 'ai-job-candidate-manager' ); ?></label>
								<input type="text" id="pf_full_name" name="full_name" value="<?php echo esc_attr( $profile->full_name ); ?>" required>
							</div>
							<div class="ajcm-form-group">
								<label for="pf_email"><?php esc_html_e( 'Email', 'ai-job-candidate-manager' ); ?></label>
								<input type="email" id="pf_email" name="email" value="<?php echo esc_attr( $profile->email ); ?>" required>
							</div>
							<div class="ajcm-form-group">
								<label for="pf_phone"><?php esc_html_e( 'Phone', 'ai-job-candidate-manager' ); ?></label>
								<input type="tel" id="pf_phone" name="phone" value="<?php echo esc_attr( $profile->phone ); ?>">
							</div>
							<div class="ajcm-form-group">
								<label for="pf_gender"><?php esc_html_e( 'Gender', 'ai-job-candidate-manager' ); ?></label>
								<select id="pf_gender" name="gender">
									<option value=""><?php esc_html_e( 'Select…', 'ai-job-candidate-manager' ); ?></option>
									<option value="male" <?php selected( $profile->gender, 'male' ); ?>><?php esc_html_e( 'Male', 'ai-job-candidate-manager' ); ?></option>
									<option value="female" <?php selected( $profile->gender, 'female' ); ?>><?php esc_html_e( 'Female', 'ai-job-candidate-manager' ); ?></option>
									<option value="other" <?php selected( $profile->gender, 'other' ); ?>><?php esc_html_e( 'Other', 'ai-job-candidate-manager' ); ?></option>
								</select>
							</div>
							<div class="ajcm-form-group">
								<label for="pf_dob"><?php esc_html_e( 'Date of Birth', 'ai-job-candidate-manager' ); ?></label>
								<input type="date" id="pf_dob" name="date_of_birth" value="<?php echo esc_attr( $profile->date_of_birth ?? '' ); ?>">
							</div>
							<div class="ajcm-form-group">
								<label for="pf_salary"><?php esc_html_e( 'Expected Salary', 'ai-job-candidate-manager' ); ?></label>
								<input type="number" id="pf_salary" name="expected_salary" value="<?php echo esc_attr( $profile->expected_salary ?? '' ); ?>" min="0" step="100">
							</div>
							<div class="ajcm-form-group">
								<label for="pf_job_type"><?php esc_html_e( 'Preferred Job Type', 'ai-job-candidate-manager' ); ?></label>
								<select id="pf_job_type" name="preferred_job_type">
									<option value=""><?php esc_html_e( 'Select…', 'ai-job-candidate-manager' ); ?></option>
									<?php foreach ( array( 'full-time', 'part-time', 'contract', 'freelance', 'remote' ) as $jt ) : ?>
									<option value="<?php echo esc_attr( $jt ); ?>" <?php selected( $profile->preferred_job_type, $jt ); ?>><?php echo esc_html( ucwords( $jt ) ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="ajcm-form-group">
								<label for="pf_industry"><?php esc_html_e( 'Preferred Industry', 'ai-job-candidate-manager' ); ?></label>
								<input type="text" id="pf_industry" name="preferred_industry" value="<?php echo esc_attr( $profile->preferred_industry ); ?>">
							</div>
							<div class="ajcm-form-group ajcm-form-full">
								<label for="pf_portfolio"><?php esc_html_e( 'Portfolio URL', 'ai-job-candidate-manager' ); ?></label>
								<input type="url" id="pf_portfolio" name="portfolio_url" value="<?php echo esc_attr( $profile->portfolio_url ); ?>">
							</div>
							<div class="ajcm-form-group ajcm-form-full">
								<label for="pf_linkedin"><?php esc_html_e( 'LinkedIn URL', 'ai-job-candidate-manager' ); ?></label>
								<input type="url" id="pf_linkedin" name="linkedin_url" value="<?php echo esc_attr( $profile->linkedin_url ); ?>">
							</div>
							<div class="ajcm-form-group ajcm-form-full">
								<label for="pf_about"><?php esc_html_e( 'About / Summary', 'ai-job-candidate-manager' ); ?></label>
								<textarea id="pf_about" name="about" rows="4"><?php echo esc_textarea( $profile->about ?? '' ); ?></textarea>
							</div>
						</div>

						<!-- Location section -->
						<div class="ajcm-location-section">
							<h3><?php esc_html_e( 'Location', 'ai-job-candidate-manager' ); ?></h3>
							<button type="button" id="ajcmDetectLocation" class="ajcm-btn ajcm-btn-secondary">
								📍 <?php esc_html_e( 'Detect My Location', 'ai-job-candidate-manager' ); ?>
							</button>
							<div class="ajcm-form-grid" style="margin-top:12px;">
								<div class="ajcm-form-group">
									<label for="pf_country"><?php esc_html_e( 'Country', 'ai-job-candidate-manager' ); ?></label>
									<input type="text" id="pf_country" name="country" value="<?php echo esc_attr( $profile->country ); ?>">
								</div>
								<div class="ajcm-form-group">
									<label for="pf_state"><?php esc_html_e( 'State / Province', 'ai-job-candidate-manager' ); ?></label>
									<input type="text" id="pf_state" name="state" value="<?php echo esc_attr( $profile->state ); ?>">
								</div>
								<div class="ajcm-form-group">
									<label for="pf_district"><?php esc_html_e( 'District', 'ai-job-candidate-manager' ); ?></label>
									<input type="text" id="pf_district" name="district" value="<?php echo esc_attr( $profile->district ); ?>">
								</div>
								<div class="ajcm-form-group">
									<label for="pf_city"><?php esc_html_e( 'City', 'ai-job-candidate-manager' ); ?></label>
									<input type="text" id="pf_city" name="city" value="<?php echo esc_attr( $profile->city ); ?>">
								</div>
								<div class="ajcm-form-group">
									<label for="pf_distance"><?php esc_html_e( 'Work Distance (km)', 'ai-job-candidate-manager' ); ?></label>
									<select id="pf_distance" name="preferred_work_distance">
										<?php foreach ( array( 20, 50, 100 ) as $km ) : ?>
										<option value="<?php echo (int) $km; ?>" <?php selected( (int) $profile->preferred_work_distance, $km ); ?>><?php echo (int) $km; ?> km</option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>
						</div>

						<div class="ajcm-form-actions">
							<button type="submit" class="ajcm-btn ajcm-btn-primary"><?php esc_html_e( 'Save Profile', 'ai-job-candidate-manager' ); ?></button>
						</div>
					</form>
				</div>
			</section>

			<!-- EDUCATION -->
			<section class="ajcm-section" id="section-education">
				<div class="ajcm-section-header">
					<h2 class="ajcm-section-title"><?php esc_html_e( 'Education', 'ai-job-candidate-manager' ); ?></h2>
					<button type="button" class="ajcm-btn ajcm-btn-primary" id="ajcmAddEducationBtn">
						+ <?php esc_html_e( 'Add Education', 'ai-job-candidate-manager' ); ?>
					</button>
				</div>
				<div id="ajcmEducationList" class="ajcm-entries-list"></div>

				<!-- Add/Edit Education Form (hidden by default) -->
				<div class="ajcm-card ajcm-entry-form" id="ajcmEducationForm" style="display:none;">
					<h3 id="ajcmEducationFormTitle"><?php esc_html_e( 'Add Education', 'ai-job-candidate-manager' ); ?></h3>
					<input type="hidden" id="edu_id" name="id" value="">
					<div class="ajcm-form-grid">
						<div class="ajcm-form-group">
							<label for="edu_degree"><?php esc_html_e( 'Degree / Qualification', 'ai-job-candidate-manager' ); ?></label>
							<input type="text" id="edu_degree" name="degree" required>
						</div>
						<div class="ajcm-form-group">
							<label for="edu_field"><?php esc_html_e( 'Field of Study', 'ai-job-candidate-manager' ); ?></label>
							<input type="text" id="edu_field" name="field_of_study">
						</div>
						<div class="ajcm-form-group ajcm-form-full">
							<label for="edu_institute"><?php esc_html_e( 'Institution', 'ai-job-candidate-manager' ); ?></label>
							<input type="text" id="edu_institute" name="institute" required>
						</div>
						<div class="ajcm-form-group">
							<label for="edu_start_year"><?php esc_html_e( 'Start Year', 'ai-job-candidate-manager' ); ?></label>
							<input type="number" id="edu_start_year" name="start_year" min="1950" max="2099">
						</div>
						<div class="ajcm-form-group">
							<label for="edu_end_year"><?php esc_html_e( 'End Year (leave blank if ongoing)', 'ai-job-candidate-manager' ); ?></label>
							<input type="number" id="edu_end_year" name="end_year" min="1950" max="2099">
						</div>
						<div class="ajcm-form-group">
							<label for="edu_grade"><?php esc_html_e( 'Grade / GPA', 'ai-job-candidate-manager' ); ?></label>
							<input type="text" id="edu_grade" name="grade">
						</div>
						<div class="ajcm-form-group ajcm-form-full">
							<label for="edu_description"><?php esc_html_e( 'Description', 'ai-job-candidate-manager' ); ?></label>
							<textarea id="edu_description" name="description" rows="3"></textarea>
						</div>
					</div>
					<div class="ajcm-form-actions">
						<button type="button" class="ajcm-btn ajcm-btn-primary" id="ajcmSaveEducation"><?php esc_html_e( 'Save', 'ai-job-candidate-manager' ); ?></button>
						<button type="button" class="ajcm-btn ajcm-btn-ghost" id="ajcmCancelEducation"><?php esc_html_e( 'Cancel', 'ai-job-candidate-manager' ); ?></button>
					</div>
				</div>
			</section>

			<!-- EXPERIENCE -->
			<section class="ajcm-section" id="section-experience">
				<div class="ajcm-section-header">
					<h2 class="ajcm-section-title"><?php esc_html_e( 'Work Experience', 'ai-job-candidate-manager' ); ?></h2>
					<button type="button" class="ajcm-btn ajcm-btn-primary" id="ajcmAddExperienceBtn">
						+ <?php esc_html_e( 'Add Experience', 'ai-job-candidate-manager' ); ?>
					</button>
				</div>
				<div id="ajcmExperienceList" class="ajcm-entries-list"></div>

				<!-- Add/Edit Experience Form -->
				<div class="ajcm-card ajcm-entry-form" id="ajcmExperienceForm" style="display:none;">
					<h3 id="ajcmExperienceFormTitle"><?php esc_html_e( 'Add Experience', 'ai-job-candidate-manager' ); ?></h3>
					<input type="hidden" id="exp_id" name="id" value="">
					<div class="ajcm-form-grid">
						<div class="ajcm-form-group">
							<label for="exp_job_title"><?php esc_html_e( 'Job Title', 'ai-job-candidate-manager' ); ?></label>
							<input type="text" id="exp_job_title" name="job_title" required>
						</div>
						<div class="ajcm-form-group">
							<label for="exp_company"><?php esc_html_e( 'Company', 'ai-job-candidate-manager' ); ?></label>
							<input type="text" id="exp_company" name="company_name" required>
						</div>
						<div class="ajcm-form-group">
							<label for="exp_industry"><?php esc_html_e( 'Industry', 'ai-job-candidate-manager' ); ?></label>
							<input type="text" id="exp_industry" name="industry">
						</div>
						<div class="ajcm-form-group">
							<label for="exp_start_date"><?php esc_html_e( 'Start Date', 'ai-job-candidate-manager' ); ?></label>
							<input type="date" id="exp_start_date" name="start_date">
						</div>
						<div class="ajcm-form-group">
							<label for="exp_end_date"><?php esc_html_e( 'End Date', 'ai-job-candidate-manager' ); ?></label>
							<input type="date" id="exp_end_date" name="end_date">
						</div>
						<div class="ajcm-form-group">
							<label class="ajcm-checkbox-label">
								<input type="checkbox" id="exp_is_current" name="is_current" value="1">
								<?php esc_html_e( 'Currently working here', 'ai-job-candidate-manager' ); ?>
							</label>
						</div>
						<div class="ajcm-form-group ajcm-form-full">
							<label for="exp_description"><?php esc_html_e( 'Description', 'ai-job-candidate-manager' ); ?></label>
							<textarea id="exp_description" name="description" rows="3"></textarea>
						</div>
					</div>
					<div class="ajcm-form-actions">
						<button type="button" class="ajcm-btn ajcm-btn-primary" id="ajcmSaveExperience"><?php esc_html_e( 'Save', 'ai-job-candidate-manager' ); ?></button>
						<button type="button" class="ajcm-btn ajcm-btn-ghost" id="ajcmCancelExperience"><?php esc_html_e( 'Cancel', 'ai-job-candidate-manager' ); ?></button>
					</div>
				</div>
			</section>

			<!-- SKILLS -->
			<section class="ajcm-section" id="section-skills">
				<div class="ajcm-section-header">
					<h2 class="ajcm-section-title"><?php esc_html_e( 'Skills', 'ai-job-candidate-manager' ); ?></h2>
				</div>
				<div class="ajcm-card">
					<div class="ajcm-add-skill-row">
						<input type="text" id="ajcmNewSkillName" placeholder="<?php esc_attr_e( 'Skill name…', 'ai-job-candidate-manager' ); ?>" class="ajcm-skill-input">
						<select id="ajcmNewSkillLevel">
							<option value="beginner"><?php esc_html_e( 'Beginner', 'ai-job-candidate-manager' ); ?></option>
							<option value="intermediate"><?php esc_html_e( 'Intermediate', 'ai-job-candidate-manager' ); ?></option>
							<option value="expert"><?php esc_html_e( 'Expert', 'ai-job-candidate-manager' ); ?></option>
						</select>
						<button type="button" class="ajcm-btn ajcm-btn-primary" id="ajcmAddSkillBtn">
							+ <?php esc_html_e( 'Add Skill', 'ai-job-candidate-manager' ); ?>
						</button>
					</div>
					<div id="ajcmSkillsList" class="ajcm-skills-list"></div>
				</div>
			</section>

			<!-- RESUME BUILDER -->
			<section class="ajcm-section" id="section-resume-builder">
				<h2 class="ajcm-section-title"><?php esc_html_e( 'Resume Builder', 'ai-job-candidate-manager' ); ?></h2>
				<div class="ajcm-card">
					<p><?php esc_html_e( 'Generate a professional resume from your profile data instantly.', 'ai-job-candidate-manager' ); ?></p>
					<div class="ajcm-form-actions" style="margin-bottom:20px;">
						<button type="button" class="ajcm-btn ajcm-btn-primary" id="ajcmGenerateResume">
							📝 <?php esc_html_e( 'Generate Resume', 'ai-job-candidate-manager' ); ?>
						</button>
						<button type="button" class="ajcm-btn ajcm-btn-secondary" id="ajcmPrintResume" style="display:none;">
							🖨️ <?php esc_html_e( 'Print / Save as PDF', 'ai-job-candidate-manager' ); ?>
						</button>
						<button type="button" class="ajcm-btn ajcm-btn-secondary" id="ajcmSaveGeneratedResume" style="display:none;">
							💾 <?php esc_html_e( 'Save Resume', 'ai-job-candidate-manager' ); ?>
						</button>
					</div>
					<div id="ajcmResumePreview" class="ajcm-resume-preview" style="display:none;"></div>
				</div>
			</section>

			<!-- UPLOADED RESUMES -->
			<section class="ajcm-section" id="section-resumes">
				<div class="ajcm-section-header">
					<h2 class="ajcm-section-title"><?php esc_html_e( 'Uploaded Resumes', 'ai-job-candidate-manager' ); ?></h2>
					<button type="button" class="ajcm-btn ajcm-btn-primary" id="ajcmUploadResumeBtn">
						📤 <?php esc_html_e( 'Upload Resume', 'ai-job-candidate-manager' ); ?>
					</button>
				</div>
				<div id="ajcmResumeList" class="ajcm-entries-list"></div>

				<!-- Upload form (hidden by default) -->
				<div class="ajcm-card ajcm-entry-form" id="ajcmResumeUploadForm" style="display:none;">
					<h3><?php esc_html_e( 'Upload Resume', 'ai-job-candidate-manager' ); ?></h3>
					<div class="ajcm-form-grid">
						<div class="ajcm-form-group">
							<label for="resume_title"><?php esc_html_e( 'Title', 'ai-job-candidate-manager' ); ?></label>
							<input type="text" id="resume_title" name="title" placeholder="<?php esc_attr_e( 'e.g. Software Engineer Resume', 'ai-job-candidate-manager' ); ?>">
						</div>
						<div class="ajcm-form-group">
							<label for="resume_visibility"><?php esc_html_e( 'Visibility', 'ai-job-candidate-manager' ); ?></label>
							<select id="resume_visibility" name="visibility">
								<option value="employers_only"><?php esc_html_e( 'Employers Only', 'ai-job-candidate-manager' ); ?></option>
								<option value="public"><?php esc_html_e( 'Public', 'ai-job-candidate-manager' ); ?></option>
								<option value="private"><?php esc_html_e( 'Private', 'ai-job-candidate-manager' ); ?></option>
							</select>
						</div>
						<div class="ajcm-form-group ajcm-form-full">
							<label for="resume_file"><?php esc_html_e( 'File (PDF, DOC, DOCX)', 'ai-job-candidate-manager' ); ?></label>
							<input type="file" id="resume_file" name="resume_file" accept=".pdf,.doc,.docx">
							<div class="ajcm-upload-progress" id="ajcmUploadProgress" style="display:none;">
								<div class="ajcm-upload-bar"></div>
							</div>
						</div>
					</div>
					<div class="ajcm-form-actions">
						<button type="button" class="ajcm-btn ajcm-btn-primary" id="ajcmDoUploadResume"><?php esc_html_e( 'Upload', 'ai-job-candidate-manager' ); ?></button>
						<button type="button" class="ajcm-btn ajcm-btn-ghost" id="ajcmCancelUploadResume"><?php esc_html_e( 'Cancel', 'ai-job-candidate-manager' ); ?></button>
					</div>
				</div>
			</section>

			<!-- APPLIED JOBS -->
			<section class="ajcm-section" id="section-applications">
				<h2 class="ajcm-section-title"><?php esc_html_e( 'Applied Jobs', 'ai-job-candidate-manager' ); ?></h2>
				<?php if ( ! $applications_ok ) : ?>
				<div class="ajcm-notice">
					<p>
						<?php esc_html_e( 'Install the AI Job Employer Manager plugin to track your applications.', 'ai-job-candidate-manager' ); ?>
					</p>
				</div>
				<?php endif; ?>
				<div id="ajcmApplicationsList" class="ajcm-table-wrapper"></div>
			</section>

			<!-- SAVED JOBS -->
			<section class="ajcm-section" id="section-saved-jobs">
				<h2 class="ajcm-section-title"><?php esc_html_e( 'Saved Jobs', 'ai-job-candidate-manager' ); ?></h2>
				<div id="ajcmSavedJobsList" class="ajcm-entries-list"></div>
			</section>

			<!-- JOB ALERTS -->
			<section class="ajcm-section" id="section-job-alerts">
				<h2 class="ajcm-section-title"><?php esc_html_e( 'Job Alerts', 'ai-job-candidate-manager' ); ?></h2>
				<div class="ajcm-card">
					<p><?php esc_html_e( 'Your job alert preferences are based on your profile settings. When the AI Job Employer Manager plugin is installed, you will receive notifications for matching jobs.', 'ai-job-candidate-manager' ); ?></p>
					<div class="ajcm-form-grid">
						<div class="ajcm-form-group">
							<label><?php esc_html_e( 'Preferred Industry', 'ai-job-candidate-manager' ); ?></label>
							<input type="text" readonly value="<?php echo esc_attr( $profile->preferred_industry ); ?>">
						</div>
						<div class="ajcm-form-group">
							<label><?php esc_html_e( 'Job Type', 'ai-job-candidate-manager' ); ?></label>
							<input type="text" readonly value="<?php echo esc_attr( $profile->preferred_job_type ); ?>">
						</div>
						<div class="ajcm-form-group">
							<label><?php esc_html_e( 'Distance Range', 'ai-job-candidate-manager' ); ?></label>
							<input type="text" readonly value="<?php echo esc_attr( $profile->preferred_work_distance ); ?> km">
						</div>
					</div>
					<p class="description">
						<a href="#" class="ajcm-nav-link" data-section="profile"><?php esc_html_e( 'Update preferences in My Profile →', 'ai-job-candidate-manager' ); ?></a>
					</p>
				</div>
			</section>

			<!-- ACCOUNT SETTINGS -->
			<section class="ajcm-section" id="section-settings">
				<h2 class="ajcm-section-title"><?php esc_html_e( 'Account Settings', 'ai-job-candidate-manager' ); ?></h2>
				<div class="ajcm-card">
					<p>
						<?php
						printf(
							/* translators: %s: link to WordPress profile page */
							wp_kses(
								__( 'To update your password or account email, please visit your <a href="%s">WordPress profile page</a>.', 'ai-job-candidate-manager' ),
								array( 'a' => array( 'href' => array() ) )
							),
							esc_url( admin_url( 'profile.php' ) )
						);
						?>
					</p>
					<hr>
					<div class="ajcm-form-group">
						<label><?php esc_html_e( 'Registered Email', 'ai-job-candidate-manager' ); ?></label>
						<input type="text" readonly value="<?php echo esc_attr( $profile->email ); ?>">
					</div>
				</div>
			</section>

		</main><!-- /.ajcm-main -->
	</div><!-- /.ajcm-layout -->
</div><!-- /#ajcm-dashboard -->
