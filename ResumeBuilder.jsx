import React, { useState, useEffect } from 'react';
import axios from 'axios';
import ResumeForm from './ResumeForm';
import LiveResumePreview from './LiveResumePreview';

const ResumeBuilder = () => {
  const [resumeData, setResumeData] = useState({
    fullName: '',
    email: '',
    phone: '',
    branch: '',
    college: '',
    collegeName: '',
    rollNo: '',
    rollNumber: '',
    cgpa: '',
    skills: [],
    projects: [],
    experience: [],
    summary: '',
    photo: '',
    profilePhoto: '',
    availability: 'Available',
    achievements: [],
    certifications: [],
    extraCurricular: ''
  });

  const [loading, setLoading] = useState(true);

  useEffect(() => {
    fetchStudentProfile();
  }, []);

  const fetchStudentProfile = async () => {
    try {
      const token = localStorage.getItem('token');
      const response = await axios.get('/api/student/profile', {
        headers: { Authorization: `Bearer ${token}` }
      });
      const profile = response.data.student || response.data || {};

      const skills = Array.isArray(profile.skills)
        ? profile.skills
        : (profile.skills || '').split(',').map((s) => s.trim()).filter(Boolean);

      const achievements = Array.isArray(profile.achievements)
        ? profile.achievements
        : (profile.achievements || '').split('\n').map((line) => line.trim()).filter(Boolean);

      const certifications = Array.isArray(profile.certifications)
        ? profile.certifications
        : (profile.certifications || '').split('\n').map((line) => line.trim()).filter(Boolean);

      setResumeData({
        fullName: profile.fullName || profile.name || '',
        email: profile.email || '',
        phone: profile.phone || profile.mobile || '',
        branch: profile.branch || profile.department || '',
        college: profile.collegeName || profile.college || profile.institution || 'UVPCE',
        collegeName: profile.collegeName || profile.college || profile.institution || '',
        rollNo: profile.rollNumber || profile.rollNo || profile.enrollmentNo || profile.roll_number || '',
        rollNumber: profile.rollNumber || profile.rollNo || profile.enrollmentNo || profile.roll_number || '',
        cgpa: profile.cgpa != null ? String(profile.cgpa) : '',
        skills,
        projects: Array.isArray(profile.projects) ? profile.projects : [],
        experience: Array.isArray(profile.experience) ? profile.experience : [],
        summary: profile.summary || profile.objective || '',
        photo: profile.profilePhoto || profile.photo || profile.profileImage || '',
        profilePhoto: profile.profilePhoto || profile.photo || profile.profileImage || '',
        availability: profile.availability || 'Available',
        achievements,
        certifications,
        extraCurricular: profile.extraCurricular || profile.extras || ''
      });
      setLoading(false);
    } catch (err) {
      console.error('Failed to fetch profile:', err);
      setLoading(false);
    }
  };

  const handleDataChange = (field, value) => {
    setResumeData(prev => ({ ...prev, [field]: value }));
  };

  const handleUpdateProfile = async () => {
    try {
      const token = localStorage.getItem('token');
      await axios.put('/api/student/profile', {
        ...resumeData,
        skills: Array.isArray(resumeData.skills)
          ? resumeData.skills
          : resumeData.skills.split(',').map((s) => s.trim()).filter(Boolean),
        achievements: Array.isArray(resumeData.achievements)
          ? resumeData.achievements
          : resumeData.achievements.split('\n').map((line) => line.trim()).filter(Boolean),
        certifications: Array.isArray(resumeData.certifications)
          ? resumeData.certifications
          : resumeData.certifications.split('\n').map((line) => line.trim()).filter(Boolean),
        projects: resumeData.projects,
        photo: resumeData.profilePhoto || resumeData.photo,
        profilePhoto: resumeData.profilePhoto || resumeData.photo
      }, { headers: { Authorization: `Bearer ${token}` } });

      await fetchStudentProfile();
      alert('Profile updated! Resume preview refreshed.');
    } catch (err) {
      alert('Update failed: ' + (err.response?.data?.message || err.message));
    }
  };

  if (loading) return <div>Loading...</div>;

  return (
    <div style={{ display: 'flex', gap: '20px', padding: '20px' }}>
      <div style={{ flex: 1 }}>
        <ResumeForm
          data={resumeData}
          onChange={handleDataChange}
          onUpdateProfile={handleUpdateProfile}
        />
      </div>
      <div style={{ flex: 1 }}>
        <LiveResumePreview data={resumeData} />
      </div>
    </div>
  );
};

export default ResumeBuilder;