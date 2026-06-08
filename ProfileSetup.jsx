import React, { useEffect, useState } from 'react';
import axios from 'axios';
import { useNavigate } from 'react-router-dom';

const initialProfileData = {
  fullName: '',
  email: '',
  phone: '',
  dateOfBirth: '',
  gender: '',
  city: '',
  state: '',
  pincode: '',
  profilePhoto: '',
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
  skills: [],
  summary: '',
  linkedIn: '',
  github: '',
  portfolio: '',
  availability: 'Available',
  achievements: '',
  certifications: '',
  extraCurricular: '',
  projects: [{ title: '', techStack: '', description: '', link: '' }]
};

const availabilityOptions = [
  'Available',
  'Busy',
  'Interviewing',
  'Not Available'
];

const currentYears = ['1st Year', '2nd Year', '3rd Year', '4th Year'];
const semesters = ['1', '2', '3', '4', '5', '6', '7', '8'];

const ProfileSetup = () => {
  const [step, setStep] = useState(1);
  const [profileData, setProfileData] = useState(initialProfileData);
  const [skillInput, setSkillInput] = useState('');
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const navigate = useNavigate();

  useEffect(() => {
    const loadProfile = async () => {
      try {
        const token = localStorage.getItem('token');
        const response = await axios.get('/api/student/profile', {
          headers: { Authorization: `Bearer ${token}` }
        });
        const p = response.data.student || response.data || {};

        setProfileData({
          fullName: p.fullName || p.name || '',
          email: p.email || p.username || '',
          phone: p.phone || p.mobile || '',
          dateOfBirth: p.dateOfBirth || p.dob || '',
          gender: p.gender || '',
          city: p.city || '',
          state: p.state || '',
          pincode: p.pincode || '',
          profilePhoto: p.profilePhoto || p.photo || '',
          collegeName: p.collegeName || p.college || p.institution || '',
          branch: p.branch || p.department || '',
          rollNumber: p.rollNumber || p.rollNo || p.enrollmentNo || '',
          cgpa: p.cgpa != null ? String(p.cgpa) : '',
          currentYear: p.currentYear || '',
          currentSemester: p.currentSemester != null ? String(p.currentSemester) : '',
          tenthPercent: p.tenthPercent || p.tenth || '',
          twelfthPercent: p.twelfthPercent || p.twelfth || '',
          backlogs: p.backlogs != null ? p.backlogs : 0,
          yearOfPassing: p.yearOfPassing || '',
          skills: Array.isArray(p.skills)
            ? p.skills
            : (p.skills || '').split(',').map((s) => s.trim()).filter(Boolean),
          summary: p.summary || p.objective || '',
          linkedIn: p.linkedIn || p.linkedin || '',
          github: p.github || p.githubUrl || '',
          portfolio: p.portfolio || p.portfolioUrl || '',
          availability: p.availability || 'Available',
          achievements: Array.isArray(p.achievements) ? p.achievements.join('\n') : p.achievements || '',
          certifications: Array.isArray(p.certifications) ? p.certifications.join('\n') : p.certifications || '',
          extraCurricular: p.extraCurricular || p.extras || '',
          projects: Array.isArray(p.projects) && p.projects.length > 0
            ? p.projects.map((proj) => ({
                title: proj.title || '',
                techStack: proj.techStack || proj.technologies || proj.tech || '',
                description: proj.description || '',
                link: proj.link || ''
              }))
            : [{ title: '', techStack: '', description: '', link: '' }]
        });
      } catch (err) {
        console.error('Could not load student profile:', err);
      } finally {
        setLoading(false);
      }
    };

    loadProfile();
  }, []);

  const handleChange = (field, value) => {
    setProfileData((prev) => ({ ...prev, [field]: value }));
  };

  const handlePhotoUpload = (event) => {
    const file = event.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onloadend = () => {
      handleChange('profilePhoto', reader.result);
    };
    reader.readAsDataURL(file);
  };

  const addSkill = () => {
    const skill = skillInput.trim();
    if (!skill) return;
    if (!profileData.skills.includes(skill)) {
      handleChange('skills', [...profileData.skills, skill]);
    }
    setSkillInput('');
  };

  const removeSkill = (index) => {
    handleChange('skills', profileData.skills.filter((_, i) => i !== index));
  };

  const handleProjectField = (index, field, value) => {
    const nextProjects = profileData.projects.map((project, i) =>
      i === index ? { ...project, [field]: value } : project
    );
    handleChange('projects', nextProjects);
  };

  const addProject = () => {
    handleChange('projects', [
      ...profileData.projects,
      { title: '', techStack: '', description: '', link: '' }
    ]);
  };

  const removeProject = (index) => {
    handleChange('projects', profileData.projects.filter((_, i) => i !== index));
  };

  const buildPayload = () => ({
    ...profileData,
    skills: profileData.skills,
    achievements: profileData.achievements
      .split('\n')
      .map((item) => item.trim())
      .filter(Boolean),
    certifications: profileData.certifications
      .split('\n')
      .map((item) => item.trim())
      .filter(Boolean),
    backlogs: Number(profileData.backlogs || 0),
    cgpa: profileData.cgpa !== '' ? Number(profileData.cgpa) : undefined,
    projects: profileData.projects.map((project) => ({
      title: project.title || '',
      techStack: project.techStack || '',
      description: project.description || '',
      link: project.link || ''
    }))
  });

  const handleSaveDraft = async () => {
    setSaving(true);
    try {
      const token = localStorage.getItem('token');
      await axios.put('/api/student/profile', buildPayload(), {
        headers: { Authorization: `Bearer ${token}` }
      });
      alert('Draft saved successfully.');
    } catch (err) {
      console.error('Draft save failed:', err);
      alert('Unable to save draft.');
    } finally {
      setSaving(false);
    }
  };

  const handleSubmit = async () => {
    setSaving(true);
    try {
      const token = localStorage.getItem('token');
      const response = await axios.put('/api/student/profile', buildPayload(), {
        headers: { Authorization: `Bearer ${token}` }
      });
      if (response.data && response.data.success) {
        alert('Profile submitted successfully!');
        navigate('/student/dashboard');
      } else {
        alert(response.data.message || 'Submission failed.');
      }
    } catch (err) {
      console.error('Submit failed:', err);
      alert('Unable to submit profile.');
    } finally {
      setSaving(false);
    }
  };

  const renderMissing = (value) => {
    if (value === undefined || value === null || value === '') {
      return <span style={{ color: '#c62828' }}>Not added yet</span>;
      }
    if (Array.isArray(value) && value.length === 0) {
      return <span style={{ color: '#c62828' }}>Not added yet</span>;
    }
    return value;
  };

  const renderSummaryValue = (value, fallback) => {
    if (value === undefined || value === null || value === '') {
      return <span style={{ color: '#c62828' }}>{fallback || 'Not added yet'}</span>;
    }
    if (Array.isArray(value) && value.length === 0) {
      return <span style={{ color: '#c62828' }}>{fallback || 'Not added yet'}</span>;
    }
    return Array.isArray(value) ? value.join(', ') : value;
  };

  if (loading) {
    return <div style={{ padding: '24px' }}>Loading profile...</div>;
  }

  return (
    <div style={{ maxWidth: '980px', margin: '0 auto', padding: '24px' }}>
      <h1 style={{ marginBottom: '12px' }}>Student Profile Setup</h1>
      <div style={{ display: 'flex', gap: '12px', flexWrap: 'wrap', marginBottom: '24px' }}>
        {['Personal Info', 'Academic Info', 'Skills & Projects', 'Review & Submit'].map((label, index) => {
          const current = index + 1;
          const isActive = current === step;
          return (
            <button
              key={label}
              type="button"
              onClick={() => setStep(current)}
              style={{
                flex: '1 1 180px',
                padding: '12px 16px',
                border: isActive ? '2px solid #006666' : '1px solid #ccc',
                backgroundColor: isActive ? '#e8f5f5' : 'white',
                color: '#222',
                cursor: 'pointer'
              }}
            >
              {label}
            </button>
          );
        })}
      </div>

      {step === 1 && (
        <div>
          <h2>Step 1 — Personal Info</h2>
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px' }}>
            <div>
              <label>Full Name</label>
              <input
                type="text"
                value={profileData.fullName}
                onChange={(e) => handleChange('fullName', e.target.value)}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              />
            </div>
            <div>
              <label>Email</label>
              <input
                type="email"
                value={profileData.email}
                readOnly
                style={{ width: '100%', padding: '10px', marginTop: '6px', backgroundColor: '#f5f5f5' }}
              />
            </div>
            <div>
              <label>Phone</label>
              <input
                type="tel"
                value={profileData.phone}
                onChange={(e) => handleChange('phone', e.target.value)}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              />
            </div>
            <div>
              <label>Date of Birth</label>
              <input
                type="date"
                value={profileData.dateOfBirth}
                onChange={(e) => handleChange('dateOfBirth', e.target.value)}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              />
            </div>
            <div>
              <label>Gender</label>
              <select
                value={profileData.gender}
                onChange={(e) => handleChange('gender', e.target.value)}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              >
                <option value="">Select gender</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
                <option value="Other">Other</option>
              </select>
            </div>
            <div />
            <div>
              <label>City</label>
              <input
                type="text"
                value={profileData.city}
                onChange={(e) => handleChange('city', e.target.value)}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              />
            </div>
            <div>
              <label>State</label>
              <input
                type="text"
                value={profileData.state}
                onChange={(e) => handleChange('state', e.target.value)}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              />
            </div>
            <div>
              <label>Pincode</label>
              <input
                type="text"
                value={profileData.pincode}
                onChange={(e) => handleChange('pincode', e.target.value)}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              />
            </div>
            <div style={{ gridColumn: '1 / -1' }}>
              <label>Profile Photo</label>
              <input
                type="file"
                accept="image/*"
                onChange={handlePhotoUpload}
                style={{ display: 'block', marginTop: '6px' }}
              />
              {profileData.profilePhoto && (
                <img
                  src={profileData.profilePhoto}
                  alt="Profile Preview"
                  style={{ maxWidth: '120px', maxHeight: '120px', marginTop: '12px', borderRadius: '8px', border: '1px solid #ddd' }}
                />
              )}
            </div>
          </div>
        </div>
      )}

      {step === 2 && (
        <div>
          <h2>Step 2 — Academic Info</h2>
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px' }}>
            <div>
              <label>College Name</label>
              <input
                type="text"
                value={profileData.collegeName}
                onChange={(e) => handleChange('collegeName', e.target.value)}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              />
            </div>
            <div>
              <label>Branch</label>
              <input
                type="text"
                value={profileData.branch}
                onChange={(e) => handleChange('branch', e.target.value)}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              />
            </div>
            <div>
              <label>Roll Number</label>
              <input
                type="text"
                value={profileData.rollNumber}
                onChange={(e) => handleChange('rollNumber', e.target.value)}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              />
            </div>
            <div>
              <label>CGPA (0-10)</label>
              <input
                type="number"
                min="0"
                max="10"
                step="0.01"
                value={profileData.cgpa}
                onChange={(e) => handleChange('cgpa', e.target.value)}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              />
            </div>
            <div>
              <label>Current Year</label>
              <select
                value={profileData.currentYear}
                onChange={(e) => handleChange('currentYear', e.target.value)}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              >
                <option value="">Select year</option>
                {currentYears.map((year) => (
                  <option key={year} value={year}>{year}</option>
                ))}
              </select>
            </div>
            <div>
              <label>Current Semester</label>
              <select
                value={profileData.currentSemester}
                onChange={(e) => handleChange('currentSemester', e.target.value)}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              >
                <option value="">Select semester</option>
                {semesters.map((sem) => (
                  <option key={sem} value={sem}>{sem}</option>
                ))}
              </select>
            </div>
            <div>
              <label>10th Percentage</label>
              <input
                type="text"
                value={profileData.tenthPercent}
                onChange={(e) => handleChange('tenthPercent', e.target.value)}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              />
            </div>
            <div>
              <label>12th Percentage</label>
              <input
                type="text"
                value={profileData.twelfthPercent}
                onChange={(e) => handleChange('twelfthPercent', e.target.value)}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              />
            </div>
            <div>
              <label>Backlogs</label>
              <input
                type="number"
                min="0"
                step="1"
                value={profileData.backlogs}
                onChange={(e) => handleChange('backlogs', e.target.value)}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              />
            </div>
            <div>
              <label>Year of Passing</label>
              <input
                type="text"
                value={profileData.yearOfPassing}
                onChange={(e) => handleChange('yearOfPassing', e.target.value)}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              />
            </div>
          </div>
        </div>
      )}

      {step === 3 && (
        <div>
          <h2>Step 3 — Skills, Links & Projects</h2>
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px' }}>
            <div style={{ gridColumn: '1 / -1' }}>
              <label>Skills</label>
              <div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap', marginBottom: '8px' }}>
                {profileData.skills.map((skill, index) => (
                  <span
                    key={`${skill}-${index}`}
                    style={{
                      padding: '8px 10px',
                      backgroundColor: '#e0f2f1',
                      borderRadius: '20px',
                      display: 'inline-flex',
                      alignItems: 'center',
                      gap: '6px'
                    }}
                  >
                    {skill}
                    <button
                      type="button"
                      onClick={() => removeSkill(index)}
                      style={{ border: 'none', background: 'transparent', cursor: 'pointer' }}
                    >
                      ×
                    </button>
                  </span>
                ))}
              </div>
              <div style={{ display: 'flex', gap: '8px' }}>
                <input
                  type="text"
                  placeholder="Add skill and press Enter"
                  value={skillInput}
                  onChange={(e) => setSkillInput(e.target.value)}
                  onKeyDown={(e) => {
                    if (e.key === 'Enter') {
                      e.preventDefault();
                      addSkill();
                    }
                  }}
                  style={{ flex: 1, padding: '10px' }}
                />
                <button type="button" onClick={addSkill} style={{ padding: '10px 16px' }}>
                  Add
                </button>
              </div>
            </div>
            <div>
              <label>Summary / Objective</label>
              <textarea
                value={profileData.summary}
                onChange={(e) => handleChange('summary', e.target.value)}
                rows={5}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              />
            </div>
            <div>
              <label>LinkedIn URL</label>
              <input
                type="url"
                value={profileData.linkedIn}
                onChange={(e) => handleChange('linkedIn', e.target.value)}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              />
            </div>
            <div>
              <label>GitHub URL</label>
              <input
                type="url"
                value={profileData.github}
                onChange={(e) => handleChange('github', e.target.value)}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              />
            </div>
            <div>
              <label>Portfolio URL</label>
              <input
                type="url"
                value={profileData.portfolio}
                onChange={(e) => handleChange('portfolio', e.target.value)}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              />
            </div>
            <div>
              <label>Availability</label>
              <select
                value={profileData.availability}
                onChange={(e) => handleChange('availability', e.target.value)}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              >
                {availabilityOptions.map((option) => (
                  <option key={option} value={option}>{option}</option>
                ))}
              </select>
            </div>
            <div>
              <label>Achievements</label>
              <textarea
                value={profileData.achievements}
                onChange={(e) => handleChange('achievements', e.target.value)}
                placeholder="One achievement per line"
                rows={4}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              />
            </div>
            <div>
              <label>Certifications</label>
              <textarea
                value={profileData.certifications}
                onChange={(e) => handleChange('certifications', e.target.value)}
                placeholder="One certification per line"
                rows={4}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              />
            </div>
            <div style={{ gridColumn: '1 / -1' }}>
              <label>Extra Curricular</label>
              <textarea
                value={profileData.extraCurricular}
                onChange={(e) => handleChange('extraCurricular', e.target.value)}
                rows={4}
                style={{ width: '100%', padding: '10px', marginTop: '6px' }}
              />
            </div>
            <div style={{ gridColumn: '1 / -1' }}>
              <label>Projects</label>
              {profileData.projects.map((project, index) => (
                <div key={index} style={{ border: '1px solid #ddd', borderRadius: '8px', padding: '16px', marginTop: '12px' }}>
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px' }}>
                    <strong>Project {index + 1}</strong>
                    {profileData.projects.length > 1 && (
                      <button type="button" onClick={() => removeProject(index)} style={{ color: '#c62828', background: 'transparent', border: 'none', cursor: 'pointer' }}>
                        Remove
                      </button>
                    )}
                  </div>
                  <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px' }}>
                    <div>
                      <label>Title</label>
                      <input
                        type="text"
                        value={project.title}
                        onChange={(e) => handleProjectField(index, 'title', e.target.value)}
                        style={{ width: '100%', padding: '10px', marginTop: '6px' }}
                      />
                    </div>
                    <div>
                      <label>Tech Stack</label>
                      <input
                        type="text"
                        value={project.techStack}
                        onChange={(e) => handleProjectField(index, 'techStack', e.target.value)}
                        style={{ width: '100%', padding: '10px', marginTop: '6px' }}
                      />
                    </div>
                    <div style={{ gridColumn: '1 / -1' }}>
                      <label>Description</label>
                      <textarea
                        value={project.description}
                        onChange={(e) => handleProjectField(index, 'description', e.target.value)}
                        rows={3}
                        style={{ width: '100%', padding: '10px', marginTop: '6px' }}
                      />
                    </div>
                    <div style={{ gridColumn: '1 / -1' }}>
                      <label>Project Link</label>
                      <input
                        type="url"
                        value={project.link}
                        onChange={(e) => handleProjectField(index, 'link', e.target.value)}
                        style={{ width: '100%', padding: '10px', marginTop: '6px' }}
                      />
                    </div>
                  </div>
                </div>
              ))}
              <button type="button" onClick={addProject} style={{ marginTop: '16px', padding: '10px 16px' }}>
                Add another project
              </button>
            </div>
          </div>
        </div>
      )}

      {step === 4 && (
        <div>
          <h2>Step 4 — Review & Submit</h2>
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '20px' }}>
            <div style={{ padding: '18px', border: '1px solid #ddd', borderRadius: '10px' }}>
              <h3>Personal Info</h3>
              <p><strong>Full Name:</strong> {renderSummaryValue(profileData.fullName)}</p>
              <p><strong>Email:</strong> {renderSummaryValue(profileData.email)}</p>
              <p><strong>Phone:</strong> {renderSummaryValue(profileData.phone)}</p>
              <p><strong>Date of Birth:</strong> {renderSummaryValue(profileData.dateOfBirth)}</p>
              <p><strong>Gender:</strong> {renderSummaryValue(profileData.gender)}</p>
              <p><strong>City:</strong> {renderSummaryValue(profileData.city)}</p>
              <p><strong>State:</strong> {renderSummaryValue(profileData.state)}</p>
              <p><strong>Pincode:</strong> {renderSummaryValue(profileData.pincode)}</p>
              <p><strong>Profile Photo:</strong> {profileData.profilePhoto ? 'Uploaded' : <span style={{ color: '#c62828' }}>Not added yet</span>}</p>
            </div>
            <div style={{ padding: '18px', border: '1px solid #ddd', borderRadius: '10px' }}>
              <h3>Academic Info</h3>
              <p><strong>College:</strong> {renderSummaryValue(profileData.collegeName)}</p>
              <p><strong>Branch:</strong> {renderSummaryValue(profileData.branch)}</p>
              <p><strong>Roll Number:</strong> {renderSummaryValue(profileData.rollNumber)}</p>
              <p><strong>CGPA:</strong> {renderSummaryValue(profileData.cgpa)}</p>
              <p><strong>Current Year:</strong> {renderSummaryValue(profileData.currentYear)}</p>
              <p><strong>Current Semester:</strong> {renderSummaryValue(profileData.currentSemester)}</p>
              <p><strong>10th Percent:</strong> {renderSummaryValue(profileData.tenthPercent)}</p>
              <p><strong>12th Percent:</strong> {renderSummaryValue(profileData.twelfthPercent)}</p>
              <p><strong>Backlogs:</strong> {renderSummaryValue(profileData.backlogs, '0')}</p>
              <p><strong>Year of Passing:</strong> {renderSummaryValue(profileData.yearOfPassing)}</p>
            </div>
            <div style={{ padding: '18px', border: '1px solid #ddd', borderRadius: '10px', gridColumn: '1 / -1' }}>
              <h3>Skills, Links & Projects</h3>
              <p><strong>Skills:</strong> {renderSummaryValue(profileData.skills)}</p>
              <p><strong>Summary/Objectives:</strong> {renderSummaryValue(profileData.summary)}</p>
              <p><strong>LinkedIn:</strong> {renderSummaryValue(profileData.linkedIn)}</p>
              <p><strong>GitHub:</strong> {renderSummaryValue(profileData.github)}</p>
              <p><strong>Portfolio:</strong> {renderSummaryValue(profileData.portfolio)}</p>
              <p><strong>Availability:</strong> {renderSummaryValue(profileData.availability)}</p>
              <p><strong>Achievements:</strong> {renderSummaryValue(profileData.achievements || '')}</p>
              <p><strong>Certifications:</strong> {renderSummaryValue(profileData.certifications || '')}</p>
              <p><strong>Extra Curricular:</strong> {renderSummaryValue(profileData.extraCurricular)}</p>
              <div>
                <strong>Projects:</strong>
                {profileData.projects.map((project, index) => (
                  <div key={index} style={{ paddingLeft: '10px', marginTop: '8px' }}>
                    <p><strong>Title:</strong> {renderSummaryValue(project.title)}</p>
                    <p><strong>Tech Stack:</strong> {renderSummaryValue(project.techStack)}</p>
                    <p><strong>Description:</strong> {renderSummaryValue(project.description)}</p>
                    <p><strong>Link:</strong> {renderSummaryValue(project.link)}</p>
                  </div>
                ))}
              </div>
            </div>
          </div>
        </div>
      )}

      <div style={{ marginTop: '24px', display: 'flex', justifyContent: 'space-between', gap: '12px', flexWrap: 'wrap' }}>
        <div>
          {step > 1 && (
            <button type="button" onClick={() => setStep(step - 1)} style={{ padding: '12px 18px' }}>
              Previous
            </button>
          )}
          {step < 4 && (
            <button type="button" onClick={() => setStep(step + 1)} style={{ marginLeft: '10px', padding: '12px 18px' }}>
              Next
            </button>
          )}
        </div>

        <div style={{ display: 'flex', gap: '10px', flexWrap: 'wrap' }}>
          <button type="button" onClick={handleSaveDraft} disabled={saving} style={{ padding: '12px 18px', backgroundColor: '#1976d2', color: 'white', border: 'none', cursor: 'pointer' }}>
            {saving ? 'Saving...' : 'Save Draft'}
          </button>
          {step === 4 && (
            <button type="button" onClick={handleSubmit} disabled={saving} style={{ padding: '12px 18px', backgroundColor: '#2e7d32', color: 'white', border: 'none', cursor: 'pointer' }}>
              {saving ? 'Submitting...' : 'Submit Profile'}
            </button>
          )}
        </div>
      </div>
    </div>
  );
};

export default ProfileSetup;
