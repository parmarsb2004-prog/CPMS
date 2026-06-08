<?php
require_once 'php/auth_check.php';
checkStudentAuth();
$userEmail = $_SESSION['email'] ?? $_SESSION['username'] ?? 'student@example.com';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Your Profile | CPMS</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .profile-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 900px;
            width: 100%;
            overflow: hidden;
        }

        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }

        .profile-header h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .profile-header p {
            font-size: 16px;
            opacity: 0.9;
        }

        .progress-bar-wrap {
            background: rgba(0, 0, 0, 0.1);
            height: 6px;
            margin-top: 20px;
        }

        .progress-bar {
            height: 100%;
            background: white;
            width: 25%;
            transition: width 0.3s ease;
        }

        .step-indicator {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .step-dot {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            border: 2px solid white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .step-dot.active {
            background: white;
            color: #667eea;
        }

        .step-dot.completed {
            background: #22c55e;
            border-color: #22c55e;
        }

        .profile-body {
            padding: 40px;
        }

        .step-content {
            display: none;
        }

        .step-content.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .step-title {
            font-size: 24px;
            margin-bottom: 10px;
            color: #333;
        }

        .step-description {
            font-size: 14px;
            color: #666;
            margin-bottom: 30px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
            font-size: 14px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .photo-upload-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            align-items: start;
        }

        .photo-preview-box {
            aspect-ratio: 1;
            border: 2px dashed #ddd;
            border-radius: 12px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: #f9f9f9;
            cursor: pointer;
            transition: border-color 0.3s ease;
        }

        .photo-preview-box:hover {
            border-color: #667eea;
        }

        .photo-preview-box img {
            max-width: 100%;
            max-height: 100%;
            border-radius: 8px;
            display: none;
        }

        .photo-preview-box img.show {
            display: block;
        }

        .photo-upload-text {
            text-align: center;
            color: #666;
        }

        .photo-upload-text .icon {
            font-size: 40px;
            margin-bottom: 10px;
        }

        .skills-container {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }

        .skill-tag {
            background: #667eea;
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .skill-tag button {
            background: none;
            border: none;
            color: white;
            cursor: pointer;
            font-size: 18px;
            padding: 0;
            line-height: 1;
        }

        .project-card {
            border: 1px solid #e0e0e0;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            background: #f9f9f9;
        }

        .project-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .project-number {
            font-weight: 600;
            color: #667eea;
        }

        .remove-project-btn {
            background: #ef4444;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
        }

        .remove-project-btn:hover {
            background: #cc0000;
        }

        .add-project-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            width: 100%;
            margin-top: 10px;
        }

        .add-project-btn:hover {
            background: #5568d3;
        }

        .review-section {
            background: #f9f9f9;
            border: 1px solid #e0e0e0;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .review-section h4 {
            margin-top: 0;
            margin-bottom: 15px;
            color: #333;
            font-size: 16px;
        }

        .review-item {
            padding: 10px 0;
            border-bottom: 1px solid #e0e0e0;
            font-size: 14px;
            display: flex;
            justify-content: space-between;
            gap: 20px;
        }

        .review-item:last-child {
            border-bottom: none;
        }

        .review-label {
            font-weight: 600;
            color: #666;
            flex: 1;
        }

        .review-value {
            color: #333;
            flex: 1;
            text-align: right;
        }

        .review-value.empty {
            color: #ef4444;
            font-style: italic;
        }

        .form-actions {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-top: 40px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .btn-secondary {
            background: #e5e7eb;
            color: #333;
        }

        .btn-secondary:hover {
            background: #d1d5db;
        }

        .btn-primary {
            background: #667eea;
            color: white;
            flex: 1;
            min-width: 150px;
        }

        .btn-primary:hover {
            background: #5568d3;
        }

        .btn-primary:disabled {
            background: #cbd5e0;
            cursor: not-allowed;
        }

        .btn-success {
            background: #22c55e;
            color: white;
            flex: 1;
            min-width: 200px;
        }

        .btn-success:hover {
            background: #16a34a;
        }

        .error-message {
            background: #fee;
            color: #c33;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #c33;
            display: none;
        }

        .error-message.show {
            display: block;
        }

        .success-message {
            background: #efe;
            color: #3c3;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #3c3;
            display: none;
        }

        .success-message.show {
            display: block;
        }

        .loading {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-right: 8px;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }
            100% {
                transform: rotate(360deg);
            }
        }

        @media (max-width: 768px) {
            .profile-header {
                padding: 30px 20px;
            }

            .profile-header h1 {
                font-size: 24px;
            }

            .profile-body {
                padding: 20px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .photo-upload-section {
                grid-template-columns: 1fr;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="profile-container">
        <div class="profile-header">
            <h1>Complete Your Profile</h1>
            <p>Help us understand you better. This takes just 5-10 minutes.</p>
            <div class="progress-bar-wrap">
                <div class="progress-bar" id="progressBar"></div>
            </div>
            <div class="step-indicator">
                <div class="step-dot active" onclick="gotoStep(1)">1</div>
                <div class="step-dot" onclick="gotoStep(2)">2</div>
                <div class="step-dot" onclick="gotoStep(3)">3</div>
                <div class="step-dot" onclick="gotoStep(4)">4</div>
            </div>
        </div>

        <div class="profile-body">
            <div class="error-message" id="errorMessage"></div>
            <div class="success-message" id="successMessage"></div>

            <form id="profileForm">
                <!-- STEP 1: Personal Info -->
                <div class="step-content active" data-step="1">
                    <h2 class="step-title">📋 Personal Information</h2>
                    <p class="step-description">Tell us about yourself</p>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="fullName">Full Name *</label>
                            <input type="text" id="fullName" name="fullName" placeholder="Your full name" required>
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone Number *</label>
                            <input type="tel" id="phone" name="phone" placeholder="10-digit number" pattern="[0-9]{10}">
                        </div>
                        <div class="form-group">
                            <label for="dob">Date of Birth *</label>
                            <input type="date" id="dob" name="dob" required>
                        </div>
                        <div class="form-group">
                            <label for="gender">Gender *</label>
                            <select id="gender" name="gender" required>
                                <option value="">Select gender</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="city">City *</label>
                            <input type="text" id="city" name="city" placeholder="Your city" required>
                        </div>
                        <div class="form-group">
                            <label for="state">State *</label>
                            <input type="text" id="state" name="state" placeholder="Your state" required>
                        </div>
                        <div class="form-group">
                            <label for="pincode">Pincode *</label>
                            <input type="text" id="pincode" name="pincode" placeholder="6-digit pincode" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email (Read-only)</label>
                            <input type="email" id="email" name="email" readonly style="background: #f5f5f5;">
                        </div>
                    </div>

                    <div class="photo-upload-section">
                        <div class="form-group">
                            <label for="profilePhoto">Profile Photo</label>
                            <input type="file" id="profilePhoto" name="profilePhoto" accept="image/*" style="display: none;">
                            <div class="photo-preview-box" id="photoBox" onclick="document.getElementById('profilePhoto').click()">
                                <div class="photo-upload-text">
                                    <div class="icon">📷</div>
                                    <div>Click to upload photo</div>
                                </div>
                                <img id="photoPreview" alt="Photo preview">
                            </div>
                        </div>
                        <div style="display: flex; flex-direction: column; justify-content: flex-end;">
                            <p style="color: #666; font-size: 13px; margin-bottom: 20px;">A clear headshot helps you stand out to recruiters.</p>
                        </div>
                    </div>
                </div>

                <!-- STEP 2: Academic Info -->
                <div class="step-content" data-step="2">
                    <h2 class="step-title">🎓 Academic Information</h2>
                    <p class="step-description">Your academic background</p>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="collegeName">College Name *</label>
                            <input type="text" id="collegeName" name="collegeName" placeholder="Your college" required>
                        </div>
                        <div class="form-group">
                            <label for="branch">Branch / Department *</label>
                            <input type="text" id="branch" name="branch" placeholder="e.g., Computer Science" required>
                        </div>
                        <div class="form-group">
                            <label for="rollNumber">Roll Number *</label>
                            <input type="text" id="rollNumber" name="rollNumber" placeholder="Your roll number" required>
                        </div>
                        <div class="form-group">
                            <label for="cgpa">CGPA (0-10) *</label>
                            <input type="number" id="cgpa" name="cgpa" min="0" max="10" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label for="currentYear">Current Year *</label>
                            <select id="currentYear" name="currentYear" required>
                                <option value="">Select year</option>
                                <option value="1">1st Year</option>
                                <option value="2">2nd Year</option>
                                <option value="3">3rd Year</option>
                                <option value="4">4th Year</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="currentSemester">Current Semester *</label>
                            <select id="currentSemester" name="currentSemester" required>
                                <option value="">Select semester</option>
                                <option value="1">1</option>
                                <option value="2">2</option>
                                <option value="3">3</option>
                                <option value="4">4</option>
                                <option value="5">5</option>
                                <option value="6">6</option>
                                <option value="7">7</option>
                                <option value="8">8</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="tenthPercent">10th Percentage *</label>
                            <input type="number" id="tenthPercent" name="tenthPercent" min="0" max="100" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label for="twelfthPercent">12th Percentage *</label>
                            <input type="number" id="twelfthPercent" name="twelfthPercent" min="0" max="100" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label for="backlogs">Backlogs (Number)</label>
                            <input type="number" id="backlogs" name="backlogs" min="0" value="0">
                        </div>
                        <div class="form-group">
                            <label for="yearOfPassing">Year of Passing</label>
                            <input type="text" id="yearOfPassing" name="yearOfPassing" placeholder="e.g., 2025">
                        </div>
                    </div>
                </div>

                <!-- STEP 3: Skills & Projects -->
                <div class="step-content" data-step="3">
                    <h2 class="step-title">💼 Skills, Links & Projects</h2>
                    <p class="step-description">Showcase your expertise and accomplishments</p>

                    <div class="form-group" style="margin-bottom: 30px;">
                        <label for="skillInput">Skills (Add one by one)</label>
                        <div style="display: flex; gap: 10px;">
                            <input type="text" id="skillInput" placeholder="e.g., Python, React, SQL" style="flex: 1;">
                            <button type="button" onclick="addSkill()" class="btn btn-primary" style="flex: 0 0 auto; min-width: 100px;">Add Skill</button>
                        </div>
                        <div class="skills-container" id="skillsContainer"></div>
                    </div>

                    <div class="form-group">
                        <label for="summary">Professional Summary</label>
                        <textarea id="summary" name="summary" placeholder="Brief summary about yourself..."></textarea>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="linkedinUrl">LinkedIn URL</label>
                            <input type="url" id="linkedinUrl" name="linkedinUrl" placeholder="https://linkedin.com/in/...">
                        </div>
                        <div class="form-group">
                            <label for="githubUrl">GitHub URL</label>
                            <input type="url" id="githubUrl" name="githubUrl" placeholder="https://github.com/...">
                        </div>
                        <div class="form-group">
                            <label for="portfolioUrl">Portfolio URL</label>
                            <input type="url" id="portfolioUrl" name="portfolioUrl" placeholder="https://your-portfolio.com">
                        </div>
                        <div class="form-group">
                            <label for="availability">Availability</label>
                            <select id="availability" name="availability">
                                <option value="Available">Available</option>
                                <option value="Busy">Busy</option>
                                <option value="Placed">Already Placed</option>
                                <option value="Not Available">Not Available</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-grid" style="margin-top: 30px;">
                        <div class="form-group">
                            <label for="achievements">Achievements</label>
                            <textarea id="achievements" name="achievements" placeholder="One per line..."></textarea>
                        </div>
                        <div class="form-group">
                            <label for="certifications">Certifications</label>
                            <textarea id="certifications" name="certifications" placeholder="One per line..."></textarea>
                        </div>
                        <div class="form-group">
                            <label for="extraCurricular">Extra Curricular Activities</label>
                            <textarea id="extraCurricular" name="extraCurricular" placeholder="One per line..."></textarea>
                        </div>
                    </div>

                    <div style="margin-top: 30px;">
                        <h3 style="margin-bottom: 15px;">Projects</h3>
                        <div id="projectsContainer"></div>
                        <button type="button" onclick="addProject()" class="add-project-btn">+ Add Another Project</button>
                    </div>
                </div>

                <!-- STEP 4: Review & Submit -->
                <div class="step-content" data-step="4">
                    <h2 class="step-title">✅ Review & Submit</h2>
                    <p class="step-description">Review your information before submitting</p>

                    <div class="review-section">
                        <h4>📋 Personal Information</h4>
                        <div id="reviewPersonal"></div>
                    </div>

                    <div class="review-section">
                        <h4>🎓 Academic Information</h4>
                        <div id="reviewAcademic"></div>
                    </div>

                    <div class="review-section">
                        <h4>💼 Skills & Links</h4>
                        <div id="reviewSkills"></div>
                    </div>

                    <div class="review-section">
                        <h4>📝 Projects & Achievements</h4>
                        <div id="reviewProjects"></div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" onclick="previousStep()" class="btn btn-secondary" id="prevBtn" style="display: none;">← Previous</button>
                    <button type="button" onclick="nextStep()" class="btn btn-primary" id="nextBtn">Next Step →</button>
                    <button type="button" onclick="saveDraft()" class="btn btn-secondary" id="draftBtn">Save as Draft</button>
                    <button type="submit" class="btn btn-success" id="submitBtn" style="display: none;">Submit Profile</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Store email in localStorage for JS to use
        localStorage.setItem('userEmail', '<?php echo htmlspecialchars($userEmail); ?>');
    </script>
    <script src="js/profile-setup.js"></script>
</body>
</html>
