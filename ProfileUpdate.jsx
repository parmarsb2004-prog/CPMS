import React, { useState } from 'react';

const ProfileUpdate = ({ data, onChange, onUpdateProfile }) => {
  const [newProject, setNewProject] = useState({ title: '', description: '', technologies: '', link: '' });
  const [newExperience, setNewExperience] = useState({ company: '', role: '', duration: '', description: '' });

  const handlePhotoUpload = (e) => {
    const file = e.target.files[0];
    if (file) {
      const reader = new FileReader();
      reader.onload = () => {
        onChange('photo', reader.result);
      };
      reader.readAsDataURL(file);
    }
  };

  const addProject = () => {
    if (newProject.title) {
      const projects = [...data.projects, {
        ...newProject,
        technologies: newProject.technologies.split(',').map(t => t.trim()).filter(t => t)
      }];
      onChange('projects', projects);
      setNewProject({ title: '', description: '', technologies: '', link: '' });
    }
  };

  const removeProject = (index) => {
    const projects = data.projects.filter((_, i) => i !== index);
    onChange('projects', projects);
  };

  const addExperience = () => {
    if (newExperience.company && newExperience.role) {
      const experience = [...data.experience, newExperience];
      onChange('experience', experience);
      setNewExperience({ company: '', role: '', duration: '', description: '' });
    }
  };

  const removeExperience = (index) => {
    const experience = data.experience.filter((_, i) => i !== index);
    onChange('experience', experience);
  };

  return (
    <div style={{ maxWidth: '600px', margin: '0 auto', padding: '20px' }}>
      <h2>Update Profile</h2>

      <div style={{ marginBottom: '15px' }}>
        <label>Profile Photo</label>
        <input type="file" accept="image/*" onChange={handlePhotoUpload} />
        {data.photo && <img src={data.photo} alt="Preview" style={{ width: '50px', height: '50px', borderRadius: '50%', marginTop: '10px' }} />}
      </div>

      <div style={{ marginBottom: '15px' }}>
        <label>Full Name</label>
        <input type="text" value={data.fullName} onChange={(e) => onChange('fullName', e.target.value)} style={{ width: '100%', padding: '8px' }} />
      </div>

      <div style={{ marginBottom: '15px' }}>
        <label>Email</label>
        <input type="email" value={data.email} readOnly style={{ width: '100%', padding: '8px' }} />
      </div>

      <div style={{ marginBottom: '15px' }}>
        <label>Phone</label>
        <input type="text" value={data.phone} onChange={(e) => onChange('phone', e.target.value)} style={{ width: '100%', padding: '8px' }} />
      </div>

      <div style={{ marginBottom: '15px' }}>
        <label>Branch</label>
        <input type="text" value={data.branch} onChange={(e) => onChange('branch', e.target.value)} style={{ width: '100%', padding: '8px' }} />
      </div>

      <div style={{ marginBottom: '15px' }}>
        <label>College</label>
        <input type="text" value={data.college} onChange={(e) => onChange('college', e.target.value)} style={{ width: '100%', padding: '8px' }} />
      </div>

      <div style={{ marginBottom: '15px' }}>
        <label>Roll Number</label>
        <input type="text" value={data.rollNo} onChange={(e) => onChange('rollNo', e.target.value)} style={{ width: '100%', padding: '8px' }} />
      </div>

      <div style={{ marginBottom: '15px' }}>
        <label>CGPA</label>
        <input type="number" step="0.01" min="0" max="10" value={data.cgpa} onChange={(e) => onChange('cgpa', e.target.value)} style={{ width: '100%', padding: '8px' }} />
      </div>

      <div style={{ marginBottom: '15px' }}>
        <label>Skills (comma-separated)</label>
        <input type="text" value={Array.isArray(data.skills) ? data.skills.join(', ') : data.skills} onChange={(e) => onChange('skills', e.target.value)} style={{ width: '100%', padding: '8px' }} />
      </div>

      <div style={{ marginBottom: '15px' }}>
        <label>Objective/Summary</label>
        <textarea value={data.summary} onChange={(e) => onChange('summary', e.target.value)} style={{ width: '100%', padding: '8px', minHeight: '60px' }} />
      </div>

      <div style={{ marginBottom: '15px' }}>
        <label>Projects</label>
        {data.projects.map((proj, i) => (
          <div key={i} style={{ border: '1px solid #ccc', padding: '10px', marginBottom: '10px' }}>
            <div><strong>{proj.title}</strong> <button onClick={() => removeProject(i)}>Remove</button></div>
            <div>{proj.description}</div>
            <div>Tech: {Array.isArray(proj.technologies) ? proj.technologies.join(', ') : proj.technologies}</div>
          </div>
        ))}
        <div style={{ border: '1px solid #ccc', padding: '10px' }}>
          <input placeholder="Title" value={newProject.title} onChange={(e) => setNewProject({ ...newProject, title: e.target.value })} style={{ width: '100%', marginBottom: '5px' }} />
          <textarea placeholder="Description" value={newProject.description} onChange={(e) => setNewProject({ ...newProject, description: e.target.value })} style={{ width: '100%', marginBottom: '5px' }} />
          <input placeholder="Technologies (comma-separated)" value={newProject.technologies} onChange={(e) => setNewProject({ ...newProject, technologies: e.target.value })} style={{ width: '100%', marginBottom: '5px' }} />
          <input placeholder="Link" value={newProject.link} onChange={(e) => setNewProject({ ...newProject, link: e.target.value })} style={{ width: '100%', marginBottom: '5px' }} />
          <button onClick={addProject}>Add Project</button>
        </div>
      </div>

      <div style={{ marginBottom: '15px' }}>
        <label>Experience</label>
        {data.experience.map((exp, i) => (
          <div key={i} style={{ border: '1px solid #ccc', padding: '10px', marginBottom: '10px' }}>
            <div><strong>{exp.role} at {exp.company}</strong> <button onClick={() => removeExperience(i)}>Remove</button></div>
            <div>{exp.duration}</div>
            <div>{exp.description}</div>
          </div>
        ))}
        <div style={{ border: '1px solid #ccc', padding: '10px' }}>
          <input placeholder="Company" value={newExperience.company} onChange={(e) => setNewExperience({ ...newExperience, company: e.target.value })} style={{ width: '100%', marginBottom: '5px' }} />
          <input placeholder="Role" value={newExperience.role} onChange={(e) => setNewExperience({ ...newExperience, role: e.target.value })} style={{ width: '100%', marginBottom: '5px' }} />
          <input placeholder="Duration" value={newExperience.duration} onChange={(e) => setNewExperience({ ...newExperience, duration: e.target.value })} style={{ width: '100%', marginBottom: '5px' }} />
          <textarea placeholder="Description" value={newExperience.description} onChange={(e) => setNewExperience({ ...newExperience, description: e.target.value })} style={{ width: '100%', marginBottom: '5px' }} />
          <button onClick={addExperience}>Add Experience</button>
        </div>
      </div>

      <div style={{ marginBottom: '15px' }}>
        <label>Achievements (one per line)</label>
        <textarea value={data.achievements.join('\n')} onChange={(e) => onChange('achievements', e.target.value.split('\n').filter(a => a.trim()))} style={{ width: '100%', padding: '8px', minHeight: '60px' }} />
      </div>

      <div style={{ marginBottom: '15px' }}>
        <label>Certifications (one per line)</label>
        <textarea value={data.certifications.join('\n')} onChange={(e) => onChange('certifications', e.target.value.split('\n').filter(c => c.trim()))} style={{ width: '100%', padding: '8px', minHeight: '60px' }} />
      </div>

      <button onClick={onUpdateProfile} style={{ padding: '10px 20px', backgroundColor: '#006666', color: 'white', border: 'none', cursor: 'pointer' }}>
        Update Profile
      </button>
    </div>
  );
};

export default ProfileUpdate;