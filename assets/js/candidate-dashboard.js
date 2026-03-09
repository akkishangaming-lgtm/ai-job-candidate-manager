/**
 * AI Job Candidate Manager – candidate-dashboard.js
 *
 * AJAX interactions, geolocation, resume builder, and dashboard navigation.
 *
 * @package AI_Job_Candidate_Manager
 * @since   1.0.0
 */

/* global ajcmData, jQuery */
( function( $ ) {
	'use strict';

	// Abort if configuration object not present.
	if ( typeof ajcmData === 'undefined' ) {
		return;
	}

	const api     = ajcmData.restUrl;
	const nonce   = ajcmData.nonce;
	const ajax    = ajcmData.ajaxUrl;
	const i18n    = ajcmData.i18n;
	const headers = { 'X-WP-Nonce': nonce, 'Content-Type': 'application/json' };

	// -------------------------------------------------------------------------
	// Toast notifications
	// -------------------------------------------------------------------------
	function toast( message, type = 'success' ) {
		const el = document.getElementById( 'ajcmToast' );
		if ( ! el ) return;
		el.textContent = message;
		el.className   = 'ajcm-toast ajcm-toast-show ajcm-toast-' + type;
		clearTimeout( el._timer );
		el._timer = setTimeout( () => { el.className = 'ajcm-toast'; }, 3500 );
	}

	// -------------------------------------------------------------------------
	// REST helper
	// -------------------------------------------------------------------------
	async function apiRequest( path, method = 'GET', data = null ) {
		const opts = { method, headers: { 'X-WP-Nonce': nonce } };
		if ( data ) {
			opts.headers[ 'Content-Type' ] = 'application/json';
			opts.body = JSON.stringify( data );
		}
		const res  = await fetch( api + path, opts );
		const json = await res.json().catch( () => ({}) );
		if ( ! res.ok ) {
			throw new Error( json.message || i18n.error );
		}
		return json;
	}

	// -------------------------------------------------------------------------
	// Sidebar navigation
	// -------------------------------------------------------------------------
	const navItems   = document.querySelectorAll( '.ajcm-nav-item' );
	const sections   = document.querySelectorAll( '.ajcm-section' );
	const sidebar    = document.getElementById( 'ajcmSidebar' );
	const menuToggle = document.getElementById( 'ajcmMenuToggle' );

	// Overlay for mobile.
	const overlay = document.createElement( 'div' );
	overlay.className = 'ajcm-sidebar-overlay';
	document.body.appendChild( overlay );

	function showSection( key ) {
		sections.forEach( s => s.classList.remove( 'active' ) );
		navItems.forEach( n => n.classList.remove( 'active' ) );
		const target = document.getElementById( 'section-' + key );
		if ( target ) target.classList.add( 'active' );
		const navBtn = document.querySelector( '[data-section="' + key + '"]' );
		if ( navBtn ) navBtn.classList.add( 'active' );

		// Load section data.
		sectionLoaders[ key ] && sectionLoaders[ key ]();
	}

	navItems.forEach( item => {
		item.addEventListener( 'click', () => {
			showSection( item.dataset.section );
			if ( window.innerWidth <= 768 ) closeMobileMenu();
		} );
	} );

	// Nav links inside content (e.g. job alerts page).
	document.querySelectorAll( '.ajcm-nav-link[data-section]' ).forEach( link => {
		link.addEventListener( 'click', e => {
			e.preventDefault();
			showSection( link.dataset.section );
		} );
	} );

	// Mobile menu.
	if ( menuToggle ) {
		menuToggle.addEventListener( 'click', () => {
			sidebar.classList.add( 'open' );
			overlay.classList.add( 'show' );
		} );
	}

	function closeMobileMenu() {
		sidebar.classList.remove( 'open' );
		overlay.classList.remove( 'show' );
	}

	overlay.addEventListener( 'click', closeMobileMenu );

	// -------------------------------------------------------------------------
	// Dashboard stats loader
	// -------------------------------------------------------------------------
	async function loadStats() {
		try {
			const stats = await apiRequest( '/candidate/dashboard-stats' );
			const set   = ( id, val ) => { const el = document.getElementById( id ); if ( el ) el.textContent = val; };
			set( 'statCompletion',  stats.profile_completion + '%' );
			set( 'statApplications', stats.applications_count );
			set( 'statSavedJobs',    stats.saved_jobs_count );
			set( 'statResumes',      stats.resumes_count );

			// Update sidebar progress.
			const fill = document.getElementById( 'ajcmProgressFill' );
			if ( fill ) fill.style.width = stats.profile_completion + '%';
		} catch {}
	}

	// -------------------------------------------------------------------------
	// Profile form
	// -------------------------------------------------------------------------
	const profileForm = document.getElementById( 'ajcmProfileForm' );
	if ( profileForm ) {
		profileForm.addEventListener( 'submit', async e => {
			e.preventDefault();
			const btn      = profileForm.querySelector( '[type=submit]' );
			const original = btn.textContent;
			btn.textContent = i18n.saving;
			btn.disabled    = true;

			const fd   = new FormData( profileForm );
			const data = Object.fromEntries( fd.entries() );
			if ( data.is_current ) data.is_current = 1;

			try {
				await apiRequest( '/candidate/profile', 'POST', data );
				toast( i18n.saved );
				loadStats();
			} catch ( err ) {
				toast( err.message, 'error' );
			} finally {
				btn.textContent = original;
				btn.disabled    = false;
			}
		} );
	}

	// -------------------------------------------------------------------------
	// Profile photo upload
	// -------------------------------------------------------------------------
	const photoInput = document.getElementById( 'ajcmPhotoInput' );
	if ( photoInput ) {
		photoInput.addEventListener( 'change', async () => {
			if ( ! photoInput.files[0] ) return;
			const fd = new FormData();
			fd.append( 'action', 'ajcm_upload_photo' );
			fd.append( 'nonce',  ajcmData.ajaxNonce );
			fd.append( 'photo',  photoInput.files[0] );

			try {
				const res = await fetch( ajax, { method: 'POST', body: fd } );
				const json = await res.json();
				if ( json.success ) {
					const img = document.getElementById( 'ajcmProfilePhoto' );
					if ( img ) img.src = json.data.photo_url;
					toast( i18n.saved );
				} else {
					toast( json.data.message || i18n.error, 'error' );
				}
			} catch {
				toast( i18n.error, 'error' );
			}
		} );
	}

	// -------------------------------------------------------------------------
	// Geolocation (Browser API + OpenStreetMap Nominatim reverse geocoding)
	// -------------------------------------------------------------------------
	const detectBtn = document.getElementById( 'ajcmDetectLocation' );
	if ( detectBtn ) {
		detectBtn.addEventListener( 'click', () => {
			if ( ! navigator.geolocation ) {
				toast( i18n.location_denied, 'error' );
				return;
			}
			const original = detectBtn.textContent;
			detectBtn.textContent = i18n.detecting;
			detectBtn.disabled    = true;

			navigator.geolocation.getCurrentPosition(
				async pos => {
					const lat = pos.coords.latitude;
					const lng = pos.coords.longitude;

					// Reverse geocode via OpenStreetMap Nominatim.
					let address = {};
					try {
						const geoRes = await fetch(
							`https://nominatim.openstreetmap.org/reverse?lat=${lat}&lon=${lng}&format=json`,
							{ headers: { 'Accept-Language': 'en' } }
						);
						const geoData = await geoRes.json();
						const addr    = geoData.address || {};
						address = {
							country:  addr.country       || '',
							state:    addr.state          || addr.region        || '',
							district: addr.county        || addr.city_district  || '',
							city:     addr.city          || addr.town           || addr.village || '',
						};
					} catch {}

					// Auto-fill location fields.
					const set = ( id, val ) => { const el = document.getElementById( id ); if ( el ) el.value = val; };
					set( 'pf_country',  address.country  );
					set( 'pf_state',    address.state    );
					set( 'pf_district', address.district );
					set( 'pf_city',     address.city     );

					// Save to DB.
					try {
						await apiRequest( '/candidate/geolocation', 'POST', {
							latitude: lat, longitude: lng, ...address,
						} );
						toast( i18n.saved );
					} catch ( err ) {
						toast( err.message, 'error' );
					}

					detectBtn.textContent = original;
					detectBtn.disabled    = false;
				},
				() => {
					toast( i18n.location_denied, 'error' );
					detectBtn.textContent = original;
					detectBtn.disabled    = false;
				}
			);
		} );
	}

	// -------------------------------------------------------------------------
	// Education CRUD
	// -------------------------------------------------------------------------
	const eduForm       = document.getElementById( 'ajcmEducationForm' );
	const eduAddBtn     = document.getElementById( 'ajcmAddEducationBtn' );
	const eduSaveBtn    = document.getElementById( 'ajcmSaveEducation' );
	const eduCancelBtn  = document.getElementById( 'ajcmCancelEducation' );
	const eduListEl     = document.getElementById( 'ajcmEducationList' );

	function renderEducation( items ) {
		if ( ! eduListEl ) return;
		if ( ! items.length ) {
			eduListEl.innerHTML = '<div class="ajcm-empty">' + ( ajcmData.i18n.no_entries || 'No education entries yet.' ) + '</div>';
			return;
		}
		eduListEl.innerHTML = items.map( edu => `
			<div class="ajcm-entry-card" data-id="${ parseInt( edu.id, 10 ) }">
				<div class="ajcm-entry-card-body">
					<div class="ajcm-entry-card-title">${ escHtml( edu.degree ) }${ edu.field_of_study ? ' in ' + escHtml( edu.field_of_study ) : '' }</div>
					<div class="ajcm-entry-card-subtitle">${ escHtml( edu.institute ) }${ edu.grade ? ' &middot; ' + escHtml( edu.grade ) : '' }</div>
					<div class="ajcm-entry-card-date">${ edu.start_year || '' }${ edu.end_year ? ' – ' + edu.end_year : '' }</div>
					${ edu.description ? '<div class="ajcm-entry-card-desc">' + escHtml( edu.description ) + '</div>' : '' }
				</div>
				<div class="ajcm-entry-card-actions">
					<button class="ajcm-btn ajcm-btn-secondary ajcm-btn-sm edu-edit-btn" data-id="${ parseInt( edu.id, 10 ) }">✏️</button>
					<button class="ajcm-btn ajcm-btn-danger ajcm-btn-sm edu-delete-btn" data-id="${ parseInt( edu.id, 10 ) }">🗑️</button>
				</div>
			</div>
		` ).join( '' );

		eduListEl.querySelectorAll( '.edu-edit-btn' ).forEach( btn => {
			btn.addEventListener( 'click', () => openEditEducation( parseInt( btn.dataset.id, 10 ), items ) );
		} );
		eduListEl.querySelectorAll( '.edu-delete-btn' ).forEach( btn => {
			btn.addEventListener( 'click', () => deleteEducation( parseInt( btn.dataset.id, 10 ) ) );
		} );
	}

	async function loadEducation() {
		try {
			const items = await apiRequest( '/candidate/education' );
			renderEducation( items );
		} catch {}
	}

	function openAddEducation() {
		if ( ! eduForm ) return;
		document.getElementById( 'ajcmEducationFormTitle' ).textContent = ajcmData.i18n.add_education || 'Add Education';
		[ 'edu_id', 'edu_degree', 'edu_field', 'edu_institute', 'edu_start_year', 'edu_end_year', 'edu_grade', 'edu_description' ].forEach( id => {
			const el = document.getElementById( id );
			if ( el ) el.value = '';
		} );
		eduForm.style.display = 'block';
		eduForm.scrollIntoView( { behavior: 'smooth', block: 'start' } );
	}

	function openEditEducation( id, items ) {
		const edu = items.find( e => parseInt( e.id, 10 ) === id );
		if ( ! edu || ! eduForm ) return;
		document.getElementById( 'ajcmEducationFormTitle' ).textContent = 'Edit Education';
		document.getElementById( 'edu_id' ).value          = edu.id;
		document.getElementById( 'edu_degree' ).value      = edu.degree;
		document.getElementById( 'edu_field' ).value       = edu.field_of_study;
		document.getElementById( 'edu_institute' ).value   = edu.institute;
		document.getElementById( 'edu_start_year' ).value  = edu.start_year || '';
		document.getElementById( 'edu_end_year' ).value    = edu.end_year || '';
		document.getElementById( 'edu_grade' ).value       = edu.grade;
		document.getElementById( 'edu_description' ).value = edu.description || '';
		eduForm.style.display = 'block';
		eduForm.scrollIntoView( { behavior: 'smooth', block: 'start' } );
	}

	if ( eduAddBtn )    eduAddBtn.addEventListener( 'click', openAddEducation );
	if ( eduCancelBtn ) eduCancelBtn.addEventListener( 'click', () => { if ( eduForm ) eduForm.style.display = 'none'; } );

	if ( eduSaveBtn ) {
		eduSaveBtn.addEventListener( 'click', async () => {
			const id    = document.getElementById( 'edu_id' ).value;
			const data  = {
				degree:         document.getElementById( 'edu_degree' ).value,
				field_of_study: document.getElementById( 'edu_field' ).value,
				institute:      document.getElementById( 'edu_institute' ).value,
				start_year:     document.getElementById( 'edu_start_year' ).value || null,
				end_year:       document.getElementById( 'edu_end_year' ).value   || null,
				grade:          document.getElementById( 'edu_grade' ).value,
				description:    document.getElementById( 'edu_description' ).value,
			};

			try {
				if ( id ) {
					await apiRequest( '/candidate/education/' + id, 'PUT', data );
				} else {
					await apiRequest( '/candidate/education', 'POST', data );
				}
				toast( i18n.saved );
				if ( eduForm ) eduForm.style.display = 'none';
				loadEducation();
				loadStats();
			} catch ( err ) {
				toast( err.message, 'error' );
			}
		} );
	}

	async function deleteEducation( id ) {
		if ( ! confirm( i18n.confirm_delete ) ) return;
		try {
			await apiRequest( '/candidate/education/' + id, 'DELETE' );
			toast( i18n.saved );
			loadEducation();
			loadStats();
		} catch ( err ) {
			toast( err.message, 'error' );
		}
	}

	// -------------------------------------------------------------------------
	// Experience CRUD
	// -------------------------------------------------------------------------
	const expForm      = document.getElementById( 'ajcmExperienceForm' );
	const expAddBtn    = document.getElementById( 'ajcmAddExperienceBtn' );
	const expSaveBtn   = document.getElementById( 'ajcmSaveExperience' );
	const expCancelBtn = document.getElementById( 'ajcmCancelExperience' );
	const expListEl    = document.getElementById( 'ajcmExperienceList' );

	function renderExperience( items ) {
		if ( ! expListEl ) return;
		if ( ! items.length ) {
			expListEl.innerHTML = '<div class="ajcm-empty">No experience entries yet.</div>';
			return;
		}
		expListEl.innerHTML = items.map( exp => {
			const startDate = exp.start_date ? new Date( exp.start_date ).toLocaleDateString( 'en', { month: 'short', year: 'numeric' } ) : '';
			const endDate   = exp.is_current === '1' || exp.is_current === 1 ? 'Present' : ( exp.end_date ? new Date( exp.end_date ).toLocaleDateString( 'en', { month: 'short', year: 'numeric' } ) : '' );
			return `
			<div class="ajcm-entry-card" data-id="${ parseInt( exp.id, 10 ) }">
				<div class="ajcm-entry-card-body">
					<div class="ajcm-entry-card-title">${ escHtml( exp.job_title ) }</div>
					<div class="ajcm-entry-card-subtitle">${ escHtml( exp.company_name ) }${ exp.industry ? ' &middot; ' + escHtml( exp.industry ) : '' }</div>
					<div class="ajcm-entry-card-date">${ startDate }${ startDate || endDate ? ' – ' : '' }${ endDate }</div>
					${ exp.description ? '<div class="ajcm-entry-card-desc">' + escHtml( exp.description ) + '</div>' : '' }
				</div>
				<div class="ajcm-entry-card-actions">
					<button class="ajcm-btn ajcm-btn-secondary ajcm-btn-sm exp-edit-btn" data-id="${ parseInt( exp.id, 10 ) }">✏️</button>
					<button class="ajcm-btn ajcm-btn-danger ajcm-btn-sm exp-delete-btn" data-id="${ parseInt( exp.id, 10 ) }">🗑️</button>
				</div>
			</div>`;
		} ).join( '' );

		expListEl.querySelectorAll( '.exp-edit-btn' ).forEach( btn => {
			btn.addEventListener( 'click', () => openEditExperience( parseInt( btn.dataset.id, 10 ), items ) );
		} );
		expListEl.querySelectorAll( '.exp-delete-btn' ).forEach( btn => {
			btn.addEventListener( 'click', () => deleteExperience( parseInt( btn.dataset.id, 10 ) ) );
		} );
	}

	async function loadExperience() {
		try {
			const items = await apiRequest( '/candidate/experience' );
			renderExperience( items );
		} catch {}
	}

	function openAddExperience() {
		if ( ! expForm ) return;
		document.getElementById( 'ajcmExperienceFormTitle' ).textContent = 'Add Experience';
		[ 'exp_id', 'exp_job_title', 'exp_company', 'exp_industry', 'exp_start_date', 'exp_end_date', 'exp_description' ].forEach( id => {
			const el = document.getElementById( id );
			if ( el ) el.value = '';
		} );
		const cur = document.getElementById( 'exp_is_current' );
		if ( cur ) cur.checked = false;
		expForm.style.display = 'block';
		expForm.scrollIntoView( { behavior: 'smooth', block: 'start' } );
	}

	function openEditExperience( id, items ) {
		const exp = items.find( e => parseInt( e.id, 10 ) === id );
		if ( ! exp || ! expForm ) return;
		document.getElementById( 'ajcmExperienceFormTitle' ).textContent = 'Edit Experience';
		document.getElementById( 'exp_id' ).value          = exp.id;
		document.getElementById( 'exp_job_title' ).value   = exp.job_title;
		document.getElementById( 'exp_company' ).value     = exp.company_name;
		document.getElementById( 'exp_industry' ).value    = exp.industry || '';
		document.getElementById( 'exp_start_date' ).value  = exp.start_date || '';
		document.getElementById( 'exp_end_date' ).value    = exp.end_date || '';
		document.getElementById( 'exp_description' ).value = exp.description || '';
		const cur = document.getElementById( 'exp_is_current' );
		if ( cur ) cur.checked = ( exp.is_current === '1' || exp.is_current === 1 );
		expForm.style.display = 'block';
		expForm.scrollIntoView( { behavior: 'smooth', block: 'start' } );
	}

	if ( expAddBtn )    expAddBtn.addEventListener( 'click', openAddExperience );
	if ( expCancelBtn ) expCancelBtn.addEventListener( 'click', () => { if ( expForm ) expForm.style.display = 'none'; } );

	// Toggle end_date field based on is_current checkbox.
	const expIsCurrent = document.getElementById( 'exp_is_current' );
	const expEndDate   = document.getElementById( 'exp_end_date' );
	if ( expIsCurrent && expEndDate ) {
		expIsCurrent.addEventListener( 'change', () => {
			expEndDate.disabled = expIsCurrent.checked;
			if ( expIsCurrent.checked ) expEndDate.value = '';
		} );
	}

	if ( expSaveBtn ) {
		expSaveBtn.addEventListener( 'click', async () => {
			const id   = document.getElementById( 'exp_id' ).value;
			const data = {
				job_title:    document.getElementById( 'exp_job_title' ).value,
				company_name: document.getElementById( 'exp_company' ).value,
				industry:     document.getElementById( 'exp_industry' ).value,
				start_date:   document.getElementById( 'exp_start_date' ).value || null,
				end_date:     document.getElementById( 'exp_end_date' ).value   || null,
				is_current:   document.getElementById( 'exp_is_current' ).checked ? 1 : 0,
				description:  document.getElementById( 'exp_description' ).value,
			};

			try {
				if ( id ) {
					await apiRequest( '/candidate/experience/' + id, 'PUT', data );
				} else {
					await apiRequest( '/candidate/experience', 'POST', data );
				}
				toast( i18n.saved );
				if ( expForm ) expForm.style.display = 'none';
				loadExperience();
				loadStats();
			} catch ( err ) {
				toast( err.message, 'error' );
			}
		} );
	}

	async function deleteExperience( id ) {
		if ( ! confirm( i18n.confirm_delete ) ) return;
		try {
			await apiRequest( '/candidate/experience/' + id, 'DELETE' );
			toast( i18n.saved );
			loadExperience();
			loadStats();
		} catch ( err ) {
			toast( err.message, 'error' );
		}
	}

	// -------------------------------------------------------------------------
	// Skills CRUD
	// -------------------------------------------------------------------------
	const skillsListEl = document.getElementById( 'ajcmSkillsList' );
	const addSkillBtn  = document.getElementById( 'ajcmAddSkillBtn' );

	function renderSkills( items ) {
		if ( ! skillsListEl ) return;
		if ( ! items.length ) {
			skillsListEl.innerHTML = '<div class="ajcm-empty">No skills added yet.</div>';
			return;
		}
		skillsListEl.innerHTML = items.map( sk => `
			<span class="ajcm-skill-tag ${ escHtml( sk.skill_level ) }" data-id="${ parseInt( sk.id, 10 ) }">
				${ escHtml( sk.skill_name ) }
				<em style="opacity:.7; font-style:normal; font-size:11px;">${ escHtml( sk.skill_level ) }</em>
				<button class="ajcm-skill-remove skill-delete-btn" data-id="${ parseInt( sk.id, 10 ) }" title="Remove">×</button>
			</span>
		` ).join( '' );

		skillsListEl.querySelectorAll( '.skill-delete-btn' ).forEach( btn => {
			btn.addEventListener( 'click', () => deleteSkill( parseInt( btn.dataset.id, 10 ) ) );
		} );
	}

	async function loadSkills() {
		try {
			const items = await apiRequest( '/candidate/skills' );
			renderSkills( items );
		} catch {}
	}

	if ( addSkillBtn ) {
		addSkillBtn.addEventListener( 'click', async () => {
			const nameEl  = document.getElementById( 'ajcmNewSkillName' );
			const levelEl = document.getElementById( 'ajcmNewSkillLevel' );
			const name    = nameEl ? nameEl.value.trim() : '';
			const level   = levelEl ? levelEl.value : 'beginner';

			if ( ! name ) {
				toast( 'Please enter a skill name.', 'error' );
				return;
			}

			try {
				await apiRequest( '/candidate/skills', 'POST', { skill_name: name, skill_level: level } );
				if ( nameEl ) nameEl.value = '';
				toast( i18n.saved );
				loadSkills();
				loadStats();
			} catch ( err ) {
				toast( err.message, 'error' );
			}
		} );
	}

	async function deleteSkill( id ) {
		if ( ! confirm( i18n.confirm_delete ) ) return;
		try {
			await apiRequest( '/candidate/skills/' + id, 'DELETE' );
			loadSkills();
			loadStats();
		} catch ( err ) {
			toast( err.message, 'error' );
		}
	}

	// -------------------------------------------------------------------------
	// Resume builder
	// -------------------------------------------------------------------------
	const generateBtn       = document.getElementById( 'ajcmGenerateResume' );
	const printBtn          = document.getElementById( 'ajcmPrintResume' );
	const saveGeneratedBtn  = document.getElementById( 'ajcmSaveGeneratedResume' );
	const resumePreview     = document.getElementById( 'ajcmResumePreview' );
	let   generatedResumeHtml = '';

	if ( generateBtn ) {
		generateBtn.addEventListener( 'click', async () => {
			const original = generateBtn.textContent;
			generateBtn.textContent = i18n.saving;
			generateBtn.disabled    = true;

			try {
				const res = await apiRequest( '/candidate/resume-builder' );
				generatedResumeHtml = res.html;

				if ( resumePreview ) {
					resumePreview.style.display = 'block';
					// Render inside sandboxed iframe.
					const iframe = document.createElement( 'iframe' );
					iframe.style.cssText = 'width:100%; min-height:600px; border:none; display:block;';
					iframe.setAttribute( 'sandbox', 'allow-same-origin' );
					resumePreview.innerHTML = '';
					resumePreview.appendChild( iframe );
					const iDoc = iframe.contentDocument || iframe.contentWindow.document;
					iDoc.open();
					iDoc.write( generatedResumeHtml );
					iDoc.close();
				}

				if ( printBtn )         printBtn.style.display         = '';
				if ( saveGeneratedBtn ) saveGeneratedBtn.style.display = '';
				toast( 'Resume generated!' );
			} catch ( err ) {
				toast( err.message, 'error' );
			} finally {
				generateBtn.textContent = original;
				generateBtn.disabled    = false;
			}
		} );
	}

	if ( printBtn ) {
		printBtn.addEventListener( 'click', () => {
			if ( ! generatedResumeHtml ) return;
			const win = window.open( '', '_blank' );
			win.document.write( generatedResumeHtml );
			win.document.close();
			win.print();
		} );
	}

	if ( saveGeneratedBtn ) {
		saveGeneratedBtn.addEventListener( 'click', async () => {
			try {
				await apiRequest( '/candidate/resumes', 'POST', { title: 'Generated Resume', file_type: 'generated', visibility: 'employers_only' } );
				toast( i18n.saved );
				loadStats();
			} catch ( err ) {
				toast( err.message, 'error' );
			}
		} );
	}

	// -------------------------------------------------------------------------
	// Uploaded Resumes
	// -------------------------------------------------------------------------
	const resumeListEl      = document.getElementById( 'ajcmResumeList' );
	const uploadResumeBtn   = document.getElementById( 'ajcmUploadResumeBtn' );
	const resumeUploadForm  = document.getElementById( 'ajcmResumeUploadForm' );
	const doUploadBtn       = document.getElementById( 'ajcmDoUploadResume' );
	const cancelUploadBtn   = document.getElementById( 'ajcmCancelUploadResume' );

	function renderResumes( items ) {
		if ( ! resumeListEl ) return;
		if ( ! items.length ) {
			resumeListEl.innerHTML = '<div class="ajcm-empty">No resumes uploaded yet.</div>';
			return;
		}
		resumeListEl.innerHTML = items.map( r => `
			<div class="ajcm-entry-card" data-id="${ parseInt( r.id, 10 ) }">
				<div class="ajcm-entry-card-body">
					<div class="ajcm-entry-card-title">${ escHtml( r.title ) } ${ r.is_default === '1' || r.is_default === 1 ? '<span class="ajcm-badge ajcm-badge-viewed" style="margin-left:6px;">Default</span>' : '' }</div>
					<div class="ajcm-entry-card-subtitle">${ r.file_type.toUpperCase() } &middot; ${ escHtml( r.visibility.replace( '_', ' ' ) ) }</div>
					<div class="ajcm-entry-card-date">${ r.created_at || '' }</div>
				</div>
				<div class="ajcm-entry-card-actions">
					${ r.file_url ? `<a href="${ escUrl( r.file_url ) }" class="ajcm-btn ajcm-btn-secondary ajcm-btn-sm" target="_blank" rel="noopener">⬇️</a>` : '' }
					${ ( r.is_default === '1' || r.is_default === 1 ) ? '' : `<button class="ajcm-btn ajcm-btn-secondary ajcm-btn-sm resume-default-btn" data-id="${ parseInt( r.id, 10 ) }">⭐</button>` }
					<button class="ajcm-btn ajcm-btn-danger ajcm-btn-sm resume-delete-btn" data-id="${ parseInt( r.id, 10 ) }">🗑️</button>
				</div>
			</div>
		` ).join( '' );

		resumeListEl.querySelectorAll( '.resume-default-btn' ).forEach( btn => {
			btn.addEventListener( 'click', () => setDefaultResume( parseInt( btn.dataset.id, 10 ) ) );
		} );
		resumeListEl.querySelectorAll( '.resume-delete-btn' ).forEach( btn => {
			btn.addEventListener( 'click', () => deleteResume( parseInt( btn.dataset.id, 10 ) ) );
		} );
	}

	async function loadResumes() {
		try {
			const items = await apiRequest( '/candidate/resumes' );
			renderResumes( items );
		} catch {}
	}

	async function setDefaultResume( id ) {
		try {
			await apiRequest( '/candidate/resumes/' + id, 'PUT', { is_default: true } );
			loadResumes();
			toast( i18n.saved );
		} catch ( err ) {
			toast( err.message, 'error' );
		}
	}

	async function deleteResume( id ) {
		if ( ! confirm( i18n.confirm_delete ) ) return;
		try {
			await apiRequest( '/candidate/resumes/' + id, 'DELETE' );
			loadResumes();
			loadStats();
			toast( i18n.saved );
		} catch ( err ) {
			toast( err.message, 'error' );
		}
	}

	if ( uploadResumeBtn )  uploadResumeBtn.addEventListener( 'click', () => { if ( resumeUploadForm ) resumeUploadForm.style.display = 'block'; } );
	if ( cancelUploadBtn )  cancelUploadBtn.addEventListener( 'click', () => { if ( resumeUploadForm ) resumeUploadForm.style.display = 'none'; } );

	if ( doUploadBtn ) {
		doUploadBtn.addEventListener( 'click', async () => {
			const fileEl  = document.getElementById( 'resume_file' );
			const titleEl = document.getElementById( 'resume_title' );
			const visEl   = document.getElementById( 'resume_visibility' );
			const progWrap = document.getElementById( 'ajcmUploadProgress' );
			const progBar  = progWrap ? progWrap.querySelector( '.ajcm-upload-bar' ) : null;

			if ( ! fileEl || ! fileEl.files[0] ) {
				toast( 'Please select a file.', 'error' );
				return;
			}

			const fd = new FormData();
			fd.append( 'action',       'ajcm_upload_resume' );
			fd.append( 'nonce',        ajcmData.ajaxNonce );
			fd.append( 'resume_file',  fileEl.files[0] );
			fd.append( 'title',        titleEl ? titleEl.value : '' );
			fd.append( 'visibility',   visEl   ? visEl.value   : 'employers_only' );

			if ( progWrap ) progWrap.style.display = 'block';
			if ( progBar  ) progBar.style.width    = '60%';
			doUploadBtn.disabled = true;

			try {
				const res  = await fetch( ajax, { method: 'POST', body: fd } );
				const json = await res.json();
				if ( progBar ) progBar.style.width = '100%';

				if ( json.success ) {
					toast( i18n.saved );
					if ( resumeUploadForm ) resumeUploadForm.style.display = 'none';
					if ( fileEl ) fileEl.value = '';
					loadResumes();
					loadStats();
				} else {
					toast( json.data.message || i18n.error, 'error' );
				}
			} catch {
				toast( i18n.error, 'error' );
			} finally {
				if ( progWrap ) setTimeout( () => { progWrap.style.display = 'none'; if ( progBar ) progBar.style.width = '0'; }, 600 );
				doUploadBtn.disabled = false;
			}
		} );
	}

	// -------------------------------------------------------------------------
	// Applications
	// -------------------------------------------------------------------------
	const appListEl = document.getElementById( 'ajcmApplicationsList' );

	async function loadApplications() {
		if ( ! appListEl ) return;
		try {
			const res = await apiRequest( '/candidate/applications' );
			if ( ! res.table_exists || ! res.data.length ) {
				appListEl.innerHTML = '<div class="ajcm-empty">No applications yet.</div>';
				return;
			}
			const statusBadge = s => `<span class="ajcm-badge ajcm-badge-${ s }">${ s.replace( '_', ' ' ) }</span>`;
			appListEl.innerHTML = `
				<table class="ajcm-table">
					<thead><tr>
						<th>Job Title</th>
						<th>Applied</th>
						<th>Status</th>
					</tr></thead>
					<tbody>
						${ res.data.map( a => `
						<tr>
							<td>${ escHtml( a.job_id ? '#' + a.job_id : '–' ) }</td>
							<td>${ a.applied_at || '' }</td>
							<td>${ statusBadge( a.status || 'applied' ) }</td>
						</tr>
						` ).join( '' ) }
					</tbody>
				</table>
			`;
		} catch {}
	}

	// -------------------------------------------------------------------------
	// Saved Jobs
	// -------------------------------------------------------------------------
	const savedJobsListEl = document.getElementById( 'ajcmSavedJobsList' );

	function renderSavedJobs( items ) {
		if ( ! savedJobsListEl ) return;
		if ( ! items.length ) {
			savedJobsListEl.innerHTML = '<div class="ajcm-empty">No saved jobs yet.</div>';
			return;
		}
		savedJobsListEl.innerHTML = items.map( j => `
			<div class="ajcm-entry-card" data-id="${ parseInt( j.id, 10 ) }">
				<div class="ajcm-entry-card-body">
					<div class="ajcm-entry-card-title">${ escHtml( j.job_title || 'Job #' + j.job_id ) }</div>
					<div class="ajcm-entry-card-subtitle">${ escHtml( j.company_name ) }</div>
					<div class="ajcm-entry-card-date">${ j.saved_at || '' }</div>
				</div>
				<div class="ajcm-entry-card-actions">
					<button class="ajcm-btn ajcm-btn-danger ajcm-btn-sm saved-job-remove-btn" data-id="${ parseInt( j.id, 10 ) }">🗑️ Unsave</button>
				</div>
			</div>
		` ).join( '' );

		savedJobsListEl.querySelectorAll( '.saved-job-remove-btn' ).forEach( btn => {
			btn.addEventListener( 'click', async () => {
				try {
					await apiRequest( '/candidate/saved-jobs/' + btn.dataset.id, 'DELETE' );
					toast( 'Job removed.' );
					loadSavedJobs();
					loadStats();
				} catch ( err ) {
					toast( err.message, 'error' );
				}
			} );
		} );
	}

	async function loadSavedJobs() {
		try {
			const items = await apiRequest( '/candidate/saved-jobs' );
			renderSavedJobs( items );
		} catch {}
	}

	// -------------------------------------------------------------------------
	// Section loaders map
	// -------------------------------------------------------------------------
	const sectionLoaders = {
		overview:        loadStats,
		education:       loadEducation,
		experience:      loadExperience,
		skills:          loadSkills,
		resumes:         loadResumes,
		applications:    loadApplications,
		'saved-jobs':    loadSavedJobs,
		'resume-builder': () => {},
		profile:         () => {},
		'job-alerts':    () => {},
		settings:        () => {},
	};

	// -------------------------------------------------------------------------
	// Escape helpers
	// -------------------------------------------------------------------------
	function escHtml( str ) {
		if ( ! str ) return '';
		return String( str )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' )
			.replace( /'/g, '&#039;' );
	}

	function escUrl( url ) {
		try { return encodeURI( decodeURI( url ) ); } catch { return ''; }
	}

	// -------------------------------------------------------------------------
	// Bootstrap
	// -------------------------------------------------------------------------
	loadStats();

} )( jQuery );
