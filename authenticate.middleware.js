// Replace this placeholder with your actual authentication middleware.
// It must populate req.user.id for the student profile routes.
module.exports = (req, res, next) => {
  if (!req.user || !req.user.id) {
    return res.status(401).json({ success: false, message: 'Unauthorized' });
  }
  next();
};
