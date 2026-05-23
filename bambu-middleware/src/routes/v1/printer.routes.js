const express = require('express');
const printerController = require('../../controllers/printer.controller');
const { uploadSingleFileMiddleware } = require('../../middlewares/upload.middleware');

const router = express.Router();

router.post('/fleet/pause', printerController.pauseAll);
router.post('/fleet/resume', printerController.resumeAll);
router.post('/fleet/stop', printerController.stopAll);
router.post('/fleet/home', printerController.homeAll);
router.post('/fleet/light', printerController.setLightAll);
router.post('/fleet/speed', printerController.setSpeedAll);

router.get('/', printerController.listPrinters);
router.get('/:serial', printerController.getPrinterBySerial);
router.get('/:serial/raw', printerController.getPrinterRawState);
router.get('/:serial/print-status', printerController.getPrinterPrintStatus);

router.post('/:serial/pause', printerController.pausePrint);
router.post('/:serial/resume', printerController.resumePrint);
router.post('/:serial/stop', printerController.stopPrint);
router.post('/:serial/speed', printerController.updatePrintSpeed);
router.post('/:serial/light', printerController.updatePrinterLight);
router.post('/:serial/gcode', printerController.sendGcode);
router.post('/:serial/print-file', printerController.printFile);
router.post('/:serial/print-gcode-file', printerController.printGcodeFile);
router.post('/:serial/print', printerController.startProjectPrint);
router.post('/:serial/upload-and-print', uploadSingleFileMiddleware, printerController.uploadAndPrint);

module.exports = router;
