const express = require('express');
const cameraController = require('../../controllers/camera.controller');

const router = express.Router();

router.get('/printer/:serial', cameraController.streamPrinterCamera);
router.get('/:serial', cameraController.streamPrinterCamera);
router.get('/external/:id', cameraController.streamExternalCamera);
router.get('/external-camera/:id', cameraController.streamExternalCamera);

module.exports = router;
