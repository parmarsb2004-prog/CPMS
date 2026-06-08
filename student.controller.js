const Student = require('./Student');

const getProfile = async (req, res) => {
  try {
    const studentId = req.user?.id;
    if (!studentId) {
      return res.status(401).json({ success: false, message: 'Unauthorized' });
    }

    const student = await Student.findById(studentId).lean();
    if (!student) {
      return res.status(404).json({ success: false, message: 'Student profile not found' });
    }

    res.status(200).json({ success: true, student });
  } catch (err) {
    console.error('getProfile error:', err);
    res.status(500).json({ success: false, message: err.message });
  }
};

const updateProfile = async (req, res) => {
  try {
    const studentId = req.user?.id;
    if (!studentId) {
      return res.status(401).json({ success: false, message: 'Unauthorized' });
    }

    const payload = { ...req.body };

    if (payload.skills && typeof payload.skills === 'string') {
      payload.skills = payload.skills
        .split(',')
        .map((skill) => skill.trim())
        .filter(Boolean);
    }

    if (payload.achievements && typeof payload.achievements === 'string') {
      payload.achievements = payload.achievements
        .split('\n')
        .map((line) => line.trim())
        .filter(Boolean);
    }

    if (payload.certifications && typeof payload.certifications === 'string') {
      payload.certifications = payload.certifications
        .split('\n')
        .map((line) => line.trim())
        .filter(Boolean);
    }

    if (payload.projects && typeof payload.projects === 'string') {
      try {
        payload.projects = JSON.parse(payload.projects);
      } catch (parseError) {
        payload.projects = [];
      }
    }

    if (payload.backlogs !== undefined) {
      payload.backlogs = Number(payload.backlogs);
    }

    if (payload.cgpa !== undefined && payload.cgpa !== '') {
      payload.cgpa = Number(payload.cgpa);
    }

    const updated = await Student.findByIdAndUpdate(
      studentId,
      { $set: payload },
      { new: true, runValidators: false, upsert: false }
    );

    if (!updated) {
      return res.status(404).json({ success: false, message: 'Student not found' });
    }

    res.status(200).json({
      success: true,
      message: 'Profile updated successfully',
      student: updated
    });
  } catch (err) {
    console.error('updateProfile error:', err);
    res.status(500).json({ success: false, message: err.message });
  }
};

module.exports = {
  getProfile,
  updateProfile
};
