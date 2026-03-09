<?php
/**
 * Uninstall handler for AI Job Candidate Manager.
 *
 * Drops all plugin-created database tables and removes all options
 * when the plugin is uninstalled via WordPress admin.
 *
 * @package AI_Job_Candidate_Manager
 * @since   1.0.0
 */

// Exit if not called by WordPress uninstall.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Drop all plugin tables in correct dependency order.
$tables = array(
	$wpdb->prefix . 'candidate_saved_jobs',
	$wpdb->prefix . 'candidate_resumes',
	$wpdb->prefix . 'candidate_skills',
	$wpdb->prefix . 'candidate_experience',
	$wpdb->prefix . 'candidate_education',
	$wpdb->prefix . 'job_candidates',
);

foreach ( $tables as $table ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.SchemaChange,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );
}

// Remove plugin options.
delete_option( 'ajcm_db_version' );
delete_option( 'ajcm_settings' );
delete_option( 'ajcm_max_resume_size' );
delete_option( 'ajcm_allowed_file_types' );
delete_option( 'ajcm_default_visibility' );
delete_option( 'ajcm_geolocation_api_key' );

// Remove the candidate WordPress role.
remove_role( 'candidate' );

// Clear any scheduled cron events.
$timestamp = wp_next_scheduled( 'ajcm_daily_cleanup' );
if ( $timestamp ) {
	wp_unschedule_event( $timestamp, 'ajcm_daily_cleanup' );
}
