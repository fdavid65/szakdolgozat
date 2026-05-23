const multer = require('multer');
const config = require('../config/config');

const upload = multer({
  dest: config.uploadsDirectory
});

module.exports = {
  uploadSingleFileMiddleware: upload.single('file')
};
