const express = require('express');
const healthController = require('../../controllers/health.controller');
const printerRoutes = require('./printer.routes');
const cameraRoutes = require('./camera.routes');

const router = express.Router();

router.get('/health', healthController.getHealth);
router.use('/printers', printerRoutes);
router.use('/printer', printerRoutes);
router.use('/camera', cameraRoutes);

module.exports = router;
