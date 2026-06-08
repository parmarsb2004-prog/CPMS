/**
 * CPMS Profile Setup - Main JavaScript
 * Handles 4-step form, validation, API calls, and state management
 */

let currentStep = 1;
const totalSteps = 4;
let profileData = {
    // Step 1
    fullName: '',
    phone: '',
    dob: '',
    gender: '',
    city: '',
    state: '',
    pincode: '',
    email: '',
    profilePhoto: null,
    // Step 2
    collegeName: '',
    branch: '',
    rollNumber: '',
    cgpa: '',
    currentYear: '',
    currentSemester: '',
    tenthPercent: '',
    twelfthPercent: '',
    backlogs: 0,
    yearOfPassing: '',
    // Step 3
    skills: [],
    summary: '',
    linkedinUrl: '',
    githubUrl: '',
    portfolioUrl: '',
    availability: 'Available',
    achievements: [],
    certifications: [],
    extraCurricular: [],
    projects: [{ title: '', techStack: '', description: '', link: '' }]
};

document.addEventListener('DOMContentLoaded', init);

async function init() {
    setupEventListeners();
    fillEmailField();
    await loadExistingProfile();
    renderSkills();
    renderProjects();
    updateStepIndicator();
}

function setupEventListeners() {
    // Form submission
    document.getElementById('profileForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        await submitProfile();
    });

    // Photo upload
    document.getElementById('profilePhoto').addEventListener('change', handlePhotoUpload);

    // Skill input enter key
    document.getElementById('skillInput').addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            addSkill();
        }
    });

    // Form input changes
    const inputs = document.querySelectorAll('input[type="text"], input[type="email"], input[type="tel"], input[type="date"], input[type="number"], input[type="url"], select, textarea');
    inputs.forEach(input => {
        input.addEventListener('change', syncFormData);
    });
}

function fillEmailField() {
    const email = localStorage.getItem('userEmail') || 'student@example.com';
    document.getElementById('email').value = email;
    profileData.email = email;
}

async function loadExistingProfile() {
    try {
        const response = await fetch('php/profile_api.php', {
            method: 'GET'
        });
        const result = await response.json();

        if (!result.success) {
            console.log('No existing profile found');
            return;
        }

        const data = result.data;
        if (!data) {
            console.log('Profile data is empty');
            return;
        }

        // Populate form with existing data
        profileData = {
            fullName: data.full_name || '',
            phone: data.phone || '',
            dob: data.dob || '',
            gender: data.gender || '',
            city: data.city || '',
            state: data.state || '',
            pincode: data.pincode || '',
            email: data.email || profileData.email,
            profilePhoto: null,
            collegeName: data.college_name || '',
            branch: data.branch || '',
            rollNumber: data.roll_number || '',
            cgpa: data.cgpa || '',
            currentYear: data.current_year || '',
            currentSemester: data.current_semester || '',
            tenthPercent: data.tenth_percent || '',
            twelfthPercent: data.twelfth_percent || '',
            backlogs: data.backlogs || 0,
            yearOfPassing: data.year_of_passing || '',
            skills: data.skills || [],
            summary: data.summary || '',
            linkedinUrl: data.linkedin_url || '',
            githubUrl: data.github_url || '',
            portfolioUrl: data.portfolio_url || '',
            availability: data.availability || 'Available',
            achievements: data.achievements || [],
            certifications: data.certifications || [],
            extraCurricular: data.extra_curricular || [],
            projects: data.projects || [{ title: '', techStack: '', description: '', link: '' }]
        };

        syncDataToForm();

    } catch (error) {
        console.error('Failed to load profile:', error);
    }
}

function syncDataToForm() {
    document.getElementById('fullName').value = profileData.fullName;
    document.getElementById('phone').value = profileData.phone;
    document.getElementById('dob').value = profileData.dob;
    document.getElementById('gender').value = profileData.gender;
    document.getElementById('city').value = profileData.city;
    document.getElementById('state').value = profileData.state;
    document.getElementById('pincode').value = profileData.pincode;
    document.getElementById('email').value = profileData.email;
    document.getElementById('collegeName').value = profileData.collegeName;
    document.getElementById('branch').value = profileData.branch;
    document.getElementById('rollNumber').value = profileData.rollNumber;
    document.getElementById('cgpa').value = profileData.cgpa;
    document.getElementById('currentYear').value = profileData.currentYear;
    document.getElementById('currentSemester').value = profileData.currentSemester;
    document.getElementById('tenthPercent').value = profileData.tenthPercent;
    document.getElementById('twelfthPercent').value = profileData.twelfthPercent;
    document.getElementById('backlogs').value = profileData.backlogs;
    document.getElementById('yearOfPassing').value = profileData.yearOfPassing;
    document.getElementById('summary').value = profileData.summary;
    document.getElementById('linkedinUrl').value = profileData.linkedinUrl;
    document.getElementById('githubUrl').value = profileData.githubUrl;
    document.getElementById('portfolioUrl').value = profileData.portfolioUrl;
    document.getElementById('availability').value = profileData.availability;
    
    // Multi-line fields
    document.getElementById('achievements').value = Array.isArray(profileData.achievements) 
        ? profileData.achievements.join('\n') 
        : profileData.achievements;
    
    document.getElementById('certifications').value = Array.isArray(profileData.certifications) 
        ? profileData.certifications.join('\n') 
        : profileData.certifications;
    
    document.getElementById('extraCurricular').value = Array.isArray(profileData.extraCurricular) 
        ? profileData.extraCurricular.join('\n') 
        : profileData.extraCurricular;
}

function syncFormData() {
    profileData.fullName = document.getElementById('fullName').value;
    profileData.phone = document.getElementById('phone').value;
    profileData.dob = document.getElementById('dob').value;
    profileData.gender = document.getElementById('gender').value;
    profileData.city = document.getElementById('city').value;
    profileData.state = document.getElementById('state').value;
    profileData.pincode = document.getElementById('pincode').value;
    profileData.collegeName = document.getElementById('collegeName').value;
    profileData.branch = document.getElementById('branch').value;
    profileData.rollNumber = document.getElementById('rollNumber').value;
    profileData.cgpa = document.getElementById('cgpa').value;
    profileData.currentYear = document.getElementById('currentYear').value;
    profileData.currentSemester = document.getElementById('currentSemester').value;
    profileData.tenthPercent = document.getElementById('tenthPercent').value;
    profileData.twelfthPercent = document.getElementById('twelfthPercent').value;
    profileData.backlogs = document.getElementById('backlogs').value;
    profileData.yearOfPassing = document.getElementById('yearOfPassing').value;
    profileData.summary = document.getElementById('summary').value;
    profileData.linkedinUrl = document.getElementById('linkedinUrl').value;
    profileData.githubUrl = document.getElementById('githubUrl').value;
    profileData.portfolioUrl = document.getElementById('portfolioUrl').value;
    profileData.availability = document.getElementById('availability').value;
    
    // Parse multi-line fields
    profileData.achievements = document.getElementById('achievements').value
        .split('\n')
        .map(line => line.trim())
        .filter(line => line);
    
    profileData.certifications = document.getElementById('certifications').value
        .split('\n')
        .map(line => line.trim())
        .filter(line => line);
    
    profileData.extraCurricular = document.getElementById('extraCurricular').value
        .split('\n')
        .map(line => line.trim())
        .filter(line => line);
}

function handlePhotoUpload(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = (event) => {
            profileData.profilePhoto = event.target.result;
            document.getElementById('photoPreview').src = profileData.profilePhoto;
            document.getElementById('photoPreview').classList.add('show');
        };
        reader.readAsDataURL(file);
    }
}

function addSkill() {
    const input = document.getElementById('skillInput');
    const skill = input.value.trim();

    if (!skill) {
        showError('Please enter a skill');
        return;
    }

    if (profileData.skills.includes(skill)) {
        showError('Skill already added');
        return;
    }

    profileData.skills.push(skill);
    input.value = '';
    renderSkills();
}

function removeSkill(index) {
    profileData.skills.splice(index, 1);
    renderSkills();
}

function renderSkills() {
    const container = document.getElementById('skillsContainer');
    container.innerHTML = profileData.skills.map((skill, i) => `
        <span class="skill-tag">
            ${skill}
            <button type="button" onclick="removeSkill(${i})">×</button>
        </span>
    `).join('');
}

function addProject() {
    profileData.projects.push({
        title: '',
        techStack: '',
        description: '',
        link: ''
    });
    renderProjects();
}

function removeProject(index) {
    if (profileData.projects.length > 1) {
        profileData.projects.splice(index, 1);
        renderProjects();
    }
}

function updateProjectField(index, field, value) {
    profileData.projects[index][field] = value;
}

function renderProjects() {
    const container = document.getElementById('projectsContainer');
    container.innerHTML = profileData.projects.map((project, i) => `
        <div class="project-card">
            <div class="project-header">
                <span class="project-number">Project ${i + 1}</span>
                ${profileData.projects.length > 1 ? `
                    <button type="button" onclick="removeProject(${i})" class="remove-project-btn">Remove</button>
                ` : ''}
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Project Title</label>
                    <input type="text" value="${project.title}" onchange="updateProjectField(${i}, 'title', this.value)" placeholder="Project name">
                </div>
                <div class="form-group">
                    <label>Tech Stack</label>
                    <input type="text" value="${project.techStack}" onchange="updateProjectField(${i}, 'techStack', this.value)" placeholder="e.g., React, Node.js, MongoDB">
                </div>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea onchange="updateProjectField(${i}, 'description', this.value)" placeholder="Project description...">${project.description}</textarea>
            </div>
            <div class="form-group">
                <label>Project Link</label>
                <input type="url" value="${project.link}" onchange="updateProjectField(${i}, 'link', this.value)" placeholder="https://github.com/...">
            </div>
        </div>
    `).join('');
}

function gotoStep(step) {
    if (step >= 1 && step <= totalSteps) {
        currentStep = step;
        showCurrentStep();
        updateStepIndicator();
    }
}

function nextStep() {
    if (!validateCurrentStep()) {
        return;
    }

    if (currentStep < totalSteps) {
        currentStep++;
        showCurrentStep();
        updateStepIndicator();

        if (currentStep === totalSteps) {
            renderReview();
        }

        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
}

function previousStep() {
    if (currentStep > 1) {
        currentStep--;
        showCurrentStep();
        updateStepIndicator();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
}

function validateCurrentStep() {
    syncFormData();

    if (currentStep === 1) {
        if (!profileData.fullName) {
            showError('Full name is required');
            return false;
        }
        if (!profileData.phone || !/^\d{10}$/.test(profileData.phone.replace(/\D/g, ''))) {
            showError('Valid 10-digit phone number is required');
            return false;
        }
        if (!profileData.dob) {
            showError('Date of birth is required');
            return false;
        }
        if (!profileData.gender) {
            showError('Gender is required');
            return false;
        }
        if (!profileData.city) {
            showError('City is required');
            return false;
        }
        if (!profileData.state) {
            showError('State is required');
            return false;
        }
        if (!profileData.pincode) {
            showError('Pincode is required');
            return false;
        }
    } else if (currentStep === 2) {
        if (!profileData.collegeName) {
            showError('College name is required');
            return false;
        }
        if (!profileData.branch) {
            showError('Branch is required');
            return false;
        }
        if (!profileData.rollNumber) {
            showError('Roll number is required');
            return false;
        }
        if (!profileData.cgpa || profileData.cgpa < 0 || profileData.cgpa > 10) {
            showError('Valid CGPA (0-10) is required');
            return false;
        }
        if (!profileData.currentYear) {
            showError('Current year is required');
            return false;
        }
        if (!profileData.currentSemester) {
            showError('Current semester is required');
            return false;
        }
        if (!profileData.tenthPercent) {
            showError('10th percentage is required');
            return false;
        }
        if (!profileData.twelfthPercent) {
            showError('12th percentage is required');
            return false;
        }
    } else if (currentStep === 3) {
        if (profileData.skills.length === 0) {
            showError('At least one skill is required');
            return false;
        }
        if (!profileData.linkedinUrl) {
            showError('LinkedIn URL is required');
            return false;
        }
        if (!profileData.githubUrl) {
            showError('GitHub URL is required');
            return false;
        }
        if (!profileData.portfolioUrl) {
            showError('Portfolio URL is required');
            return false;
        }
        // Validate projects
        for (let project of profileData.projects) {
            if (!project.title || !project.techStack || !project.description) {
                showError('All project fields (title, tech stack, description) are required');
                return false;
            }
        }
    }

    clearError();
    return true;
}

function showCurrentStep() {
    const steps = document.querySelectorAll('.step-content');
    steps.forEach((step, index) => {
        step.classList.toggle('active', index + 1 === currentStep);
    });

    // Update button visibility
    document.getElementById('prevBtn').style.display = currentStep === 1 ? 'none' : 'block';
    document.getElementById('nextBtn').style.display = currentStep === totalSteps ? 'none' : 'block';
    document.getElementById('draftBtn').style.display = currentStep === totalSteps ? 'none' : 'block';
    document.getElementById('submitBtn').style.display = currentStep === totalSteps ? 'block' : 'none';

    // Update progress bar
    const progressPercent = (currentStep / totalSteps) * 100;
    document.getElementById('progressBar').style.width = progressPercent + '%';
}

function updateStepIndicator() {
    const dots = document.querySelectorAll('.step-dot');
    dots.forEach((dot, index) => {
        dot.classList.toggle('active', index + 1 === currentStep);
        dot.classList.toggle('completed', index + 1 < currentStep);
    });
}

function renderReview() {
    syncFormData();

    // Personal Info Review
    const personalReview = `
        <div class="review-item">
            <span class="review-label">Full Name:</span>
            <span class="review-value">${profileData.fullName || '<i>Not provided</i>'}</span>
        </div>
        <div class="review-item">
            <span class="review-label">Phone:</span>
            <span class="review-value">${profileData.phone || '<i>Not provided</i>'}</span>
        </div>
        <div class="review-item">
            <span class="review-label">Date of Birth:</span>
            <span class="review-value">${profileData.dob || '<i>Not provided</i>'}</span>
        </div>
        <div class="review-item">
            <span class="review-label">Gender:</span>
            <span class="review-value">${profileData.gender || '<i>Not provided</i>'}</span>
        </div>
        <div class="review-item">
            <span class="review-label">City:</span>
            <span class="review-value">${profileData.city || '<i>Not provided</i>'}</span>
        </div>
        <div class="review-item">
            <span class="review-label">State:</span>
            <span class="review-value">${profileData.state || '<i>Not provided</i>'}</span>
        </div>
        <div class="review-item">
            <span class="review-label">Pincode:</span>
            <span class="review-value">${profileData.pincode || '<i>Not provided</i>'}</span>
        </div>
    `;
    document.getElementById('reviewPersonal').innerHTML = personalReview;

    // Academic Info Review
    const academicReview = `
        <div class="review-item">
            <span class="review-label">College:</span>
            <span class="review-value">${profileData.collegeName || '<i>Not provided</i>'}</span>
        </div>
        <div class="review-item">
            <span class="review-label">Branch:</span>
            <span class="review-value">${profileData.branch || '<i>Not provided</i>'}</span>
        </div>
        <div class="review-item">
            <span class="review-label">Roll Number:</span>
            <span class="review-value">${profileData.rollNumber || '<i>Not provided</i>'}</span>
        </div>
        <div class="review-item">
            <span class="review-label">CGPA:</span>
            <span class="review-value">${profileData.cgpa ? profileData.cgpa + ' / 10' : '<i>Not provided</i>'}</span>
        </div>
        <div class="review-item">
            <span class="review-label">Current Year:</span>
            <span class="review-value">${profileData.currentYear || '<i>Not provided</i>'}</span>
        </div>
        <div class="review-item">
            <span class="review-label">Current Semester:</span>
            <span class="review-value">${profileData.currentSemester || '<i>Not provided</i>'}</span>
        </div>
        <div class="review-item">
            <span class="review-label">10th %:</span>
            <span class="review-value">${profileData.tenthPercent || '<i>Not provided</i>'}</span>
        </div>
        <div class="review-item">
            <span class="review-label">12th %:</span>
            <span class="review-value">${profileData.twelfthPercent || '<i>Not provided</i>'}</span>
        </div>
        <div class="review-item">
            <span class="review-label">Backlogs:</span>
            <span class="review-value">${profileData.backlogs || '0'}</span>
        </div>
    `;
    document.getElementById('reviewAcademic').innerHTML = academicReview;

    // Skills Review
    const skillsReview = `
        <div class="review-item">
            <span class="review-label">Skills:</span>
            <span class="review-value">${profileData.skills.length > 0 ? profileData.skills.join(', ') : '<i>Not provided</i>'}</span>
        </div>
        <div class="review-item">
            <span class="review-label">Summary:</span>
            <span class="review-value">${profileData.summary || '<i>Not provided</i>'}</span>
        </div>
        <div class="review-item">
            <span class="review-label">LinkedIn:</span>
            <span class="review-value">${profileData.linkedinUrl ? `<a href="${profileData.linkedinUrl}" target="_blank">View</a>` : '<i>Not provided</i>'}</span>
        </div>
        <div class="review-item">
            <span class="review-label">GitHub:</span>
            <span class="review-value">${profileData.githubUrl ? `<a href="${profileData.githubUrl}" target="_blank">View</a>` : '<i>Not provided</i>'}</span>
        </div>
        <div class="review-item">
            <span class="review-label">Portfolio:</span>
            <span class="review-value">${profileData.portfolioUrl ? `<a href="${profileData.portfolioUrl}" target="_blank">View</a>` : '<i>Not provided</i>'}</span>
        </div>
    `;
    document.getElementById('reviewSkills').innerHTML = skillsReview;

    // Projects Review
    const projectsHtml = profileData.projects.map((p, i) => `
        <div style="margin-bottom: 15px; padding: 10px; background: #f0f0f0; border-radius: 6px;">
            <div class="review-item"><span class="review-label">Project ${i + 1}:</span><span class="review-value">${p.title || '<i>Not provided</i>'}</span></div>
            <div class="review-item"><span class="review-label">Tech:</span><span class="review-value">${p.techStack || '<i>Not provided</i>'}</span></div>
            <div class="review-item"><span class="review-label">Description:</span><span class="review-value">${p.description || '<i>Not provided</i>'}</span></div>
        </div>
    `).join('');

    const projectsReview = `
        ${projectsHtml}
        <div class="review-item">
            <span class="review-label">Achievements:</span>
            <span class="review-value">${profileData.achievements.length > 0 ? profileData.achievements.join(', ') : '<i>Not provided</i>'}</span>
        </div>
        <div class="review-item">
            <span class="review-label">Certifications:</span>
            <span class="review-value">${profileData.certifications.length > 0 ? profileData.certifications.join(', ') : '<i>Not provided</i>'}</span>
        </div>
        <div class="review-item">
            <span class="review-label">Extra Activities:</span>
            <span class="review-value">${profileData.extraCurricular.length > 0 ? profileData.extraCurricular.join(', ') : '<i>Not provided</i>'}</span>
        </div>
    `;
    document.getElementById('reviewProjects').innerHTML = projectsReview;
}

async function saveDraft() {
    syncFormData();

    const payload = serializeFormData(false);

    try {
        document.getElementById('draftBtn').disabled = true;
        const response = await fetch('php/profile_api.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        const result = await response.json();

        if (result.success) {
            showSuccess('Draft saved successfully! You can continue later.');
        } else {
            showError('Failed to save draft: ' + result.message);
        }
    } catch (error) {
        showError('An error occurred while saving draft: ' + error.message);
    } finally {
        document.getElementById('draftBtn').disabled = false;
    }
}

async function submitProfile() {
    syncFormData();

    // Final validation
    if (!validateCurrentStep()) {
        showError('Please complete all required fields before submitting.');
        return;
    }

    const payload = serializeFormData(true);  // is_draft = true for POST

    try {
        const submitBtn = document.getElementById('submitBtn');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="loading"></span> Submitting...';

        const response = await fetch('php/profile_api.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        const result = await response.json();

        if (result.success) {
            showSuccess('Profile submitted successfully! Redirecting to dashboard...');
            setTimeout(() => {
                window.location.href = 'student-dashboard.php';
            }, 2000);
        } else {
            showError('Failed to submit profile: ' + result.message);
            submitBtn.disabled = false;
            submitBtn.innerHTML = 'Submit Profile';
        }
    } catch (error) {
        showError('An error occurred: ' + error.message);
        document.getElementById('submitBtn').disabled = false;
        document.getElementById('submitBtn').innerHTML = 'Submit Profile';
    }
}

function serializeFormData(is_draft) {
    return {
        full_name: profileData.fullName,
        phone: profileData.phone,
        dob: profileData.dob,
        gender: profileData.gender,
        city: profileData.city,
        state: profileData.state,
        pincode: profileData.pincode,
        college_name: profileData.collegeName,
        branch: profileData.branch,
        roll_number: profileData.rollNumber,
        cgpa: profileData.cgpa,
        current_year: profileData.currentYear,
        current_semester: profileData.currentSemester,
        tenth_percent: profileData.tenthPercent,
        twelfth_percent: profileData.twelfthPercent,
        backlogs: profileData.backlogs,
        year_of_passing: profileData.yearOfPassing,
        skills: profileData.skills,
        summary: profileData.summary,
        linkedin_url: profileData.linkedinUrl,
        github_url: profileData.githubUrl,
        portfolio_url: profileData.portfolioUrl,
        availability: profileData.availability,
        achievements: profileData.achievements,
        certifications: profileData.certifications,
        extra_curricular: profileData.extraCurricular,
        projects: profileData.projects.filter(p => p.title && p.techStack && p.description),
        profile_photo: profileData.profilePhoto,
        is_draft: is_draft
    };
}

function showError(message) {
    const errorDiv = document.getElementById('errorMessage');
    errorDiv.textContent = message;
    errorDiv.classList.add('show');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function clearError() {
    const errorDiv = document.getElementById('errorMessage');
    errorDiv.removeClass = errorDiv.classList.remove('show');
}

function showSuccess(message) {
    const successDiv = document.getElementById('successMessage');
    successDiv.textContent = message;
    successDiv.classList.add('show');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
