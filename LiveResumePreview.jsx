import React from 'react';

const LiveResumePreview = ({ data }) => {
  const sidebarColor = '#006666';
  const mainBg = '#ffffff';

  const styles = {
    container: {
      width: '794px', // A4 width
      height: '1123px', // A4 height
      backgroundColor: mainBg,
      display: 'flex',
      fontFamily: "'Inter', 'Roboto', sans-serif",
      boxShadow: '0 0 10px rgba(0,0,0,0.1)',
      margin: '0 auto'
    },
    sidebar: {
      width: '30%',
      backgroundColor: sidebarColor,
      color: 'white',
      padding: '20px',
      display: 'flex',
      flexDirection: 'column',
      alignItems: 'center'
    },
    main: {
      width: '70%',
      padding: '20px',
      backgroundColor: mainBg
    },
    photo: {
      width: '90px',
      height: '90px',
      borderRadius: '50%',
      border: '3px solid white',
      objectFit: 'cover',
      marginBottom: '20px'
    },
    name: {
      fontSize: '22px',
      fontWeight: 'bold',
      color: sidebarColor,
      marginBottom: '10px',
      textAlign: 'center'
    },
    sectionHeader: {
      fontSize: '13px',
      fontWeight: 'bold',
      textTransform: 'uppercase',
      color: sidebarColor,
      borderBottom: `2px solid ${sidebarColor}`,
      paddingBottom: '5px',
      marginBottom: '10px'
    },
    bodyText: {
      fontSize: '11px',
      lineHeight: '1.4'
    },
    skillPill: {
      display: 'inline-block',
      backgroundColor: 'rgba(255,255,255,0.2)',
      color: 'white',
      padding: '5px 10px',
      borderRadius: '15px',
      margin: '2px',
      fontSize: '10px'
    },
    projectCard: {
      marginBottom: '15px',
      padding: '10px',
      border: '1px solid #ddd',
      borderRadius: '5px'
    }
  };

  const generateObjective = () => {
    if (data.summary) return data.summary;
    const branch = data.branch || 'Engineering';
    const skills = data.skills.length > 0 ? data.skills.slice(0, 3).join(', ') : 'various technologies';
    return `Motivated ${branch} student seeking opportunities to apply ${skills} skills in real-world projects.`;
  };

  return (
    <div style={styles.container}>
      {/* Sidebar */}
      <div style={styles.sidebar}>
        <img
          src={data.profilePhoto || data.photo || '/default-avatar.png'}
          alt="Profile"
          style={styles.photo}
        />
        <div style={{ textAlign: 'center', marginBottom: '20px' }}>
          <div>{data.email}</div>
          <div>{data.phone}</div>
          <div>{data.rollNumber || data.rollNo}</div>
        </div>
        {data.cgpa && (
          <div style={{ fontSize: '14px', fontWeight: 'bold', marginBottom: '20px' }}>
            CGPA: {data.cgpa}/10
          </div>
        )}
        {data.skills.length > 0 && (
          <div>
            <div style={{ fontSize: '12px', fontWeight: 'bold', marginBottom: '10px' }}>SKILLS</div>
            <div>
              {data.skills.map((skill, i) => (
                <span key={i} style={styles.skillPill}>{skill}</span>
              ))}
            </div>
          </div>
        )}
      </div>

      {/* Main Content */}
      <div style={styles.main}>
        <div style={styles.name}>{data.fullName}</div>
        <div style={{ marginBottom: '20px', fontSize: '12px', color: '#666' }}>
          {data.branch} | {data.collegeName || data.college}
        </div>

        <div style={styles.sectionHeader}>Objective</div>
        <div style={styles.bodyText}>{generateObjective()}</div>

        <div style={styles.sectionHeader}>Education</div>
        <div style={styles.bodyText}>
          B.Tech in {data.branch} | {data.college} | {new Date().getFullYear()} | CGPA: {data.cgpa}
        </div>

        {data.projects.length > 0 && (
          <>
            <div style={styles.sectionHeader}>Projects</div>
            {data.projects.map((proj, i) => (
              <div key={i} style={styles.projectCard}>
                <div style={{ fontWeight: 'bold', fontSize: '12px' }}>{proj.title || 'Project'}</div>
                <div style={styles.bodyText}>{proj.description || 'Description'}</div>
                <div style={{ fontSize: '10px', color: '#666' }}>
                  Tech: {proj.techStack || proj.technologies || proj.tech || 'N/A'}
                </div>
              </div>
            ))}
          </>
        )}

        {data.experience.length > 0 && (
          <>
            <div style={styles.sectionHeader}>Experience</div>
            {data.experience.map((exp, i) => (
              <div key={i} style={{ marginBottom: '10px' }}>
                <div style={{ fontWeight: 'bold', fontSize: '12px' }}>{exp.role} at {exp.company}</div>
                <div style={styles.bodyText}>{exp.duration}</div>
                <div style={styles.bodyText}>{exp.description}</div>
              </div>
            ))}
          </>
        )}

        {(data.achievements.length > 0 || data.certifications.length > 0) && (
          <>
            <div style={styles.sectionHeader}>Achievements & Certifications</div>
            <ul style={{ ...styles.bodyText, paddingLeft: '20px' }}>
              {data.achievements.map((ach, i) => <li key={i}>{ach}</li>)}
              {data.certifications.map((cert, i) => <li key={i}>{cert}</li>)}
            </ul>
          </>
        )}
      </div>
    </div>
  );
};

export default LiveResumePreview;