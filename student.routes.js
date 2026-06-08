const express = require('express');
const router = express.Router();
const { getProfile, updateProfile } = require('./student.controller');
const authenticate = require('./authenticate.middleware');

router.get('/profile', authenticate, getProfile);
router.put('/profile', authenticate, updateProfile);

module.exports = router;
