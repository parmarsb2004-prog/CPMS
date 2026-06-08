const mongoose = require('mongoose');

const ProjectSchema = new mongoose.Schema({
  title: { type: String, trim: true, default: '' },
  techStack: { type: String, trim: true, default: '' },
  description: { type: String, trim: true, default: '' },
  link: { type: String, trim: true, default: '' }
}, { _id: false });

const StudentSchema = new mongoose.Schema({
  fullName: { type: String, trim: true, default: '' },
  email: { type: String, required: true, trim: true, lowercase: true, unique: true },
  phone: { type: String, trim: true, default: '' },
  dateOfBirth: { type: String, trim: true, default: '' },
  gender: { type: String, trim: true, enum: ['Male', 'Female', 'Other', ''], default: '' },
  city: { type: String, trim: true, default: '' },
  state: { type: String, trim: true, default: '' },
  pincode: { type: String, trim: true, default: '' },
  profilePhoto: { type: String, default: '' },
  collegeName: { type: String, trim: true, default: '' },
  branch: { type: String, trim: true, default: '' },
  rollNumber: { type: String, trim: true, default: '' },
  cgpa: { type: Number, min: 0, max: 10, default: null },
  currentYear: { type: String, trim: true, default: '' },
  currentSemester: { type: String, trim: true, default: '' },
  tenthPercent: { type: String, trim: true, default: '' },
  twelfthPercent: { type: String, trim: true, default: '' },
  backlogs: { type: Number, default: 0 },
  yearOfPassing: { type: String, trim: true, default: '' },
  skills: { type: [String], default: [] },
  summary: { type: String, trim: true, default: '' },
  linkedIn: { type: String, trim: true, default: '' },
  github: { type: String, trim: true, default: '' },
  portfolio: { type: String, trim: true, default: '' },
  availability: {
    type: String,
    enum: ['Available', 'Busy', 'Interviewing', 'Not Available', ''],
    default: 'Available'
  },
  achievements: { type: [String], default: [] },
  certifications: { type: [String], default: [] },
  extraCurricular: { type: String, trim: true, default: '' },
  projects: { type: [ProjectSchema], default: [] }
}, { timestamps: true });

module.exports = mongoose.models.Student || mongoose.model('Student', StudentSchema);
