const ci4Service = require('../services/ci4.service');
const cameraService = require('../services/camera.service');

function streamPrinterCamera(request, response) {
  const serial = request.params.serial;
  const stream = cameraService.streamPrinterCamera(serial, request, response);
  if (!stream) {
    return response.status(404).send('Printer not found');
  }
  return null;
}

async function streamExternalCamera(request, response) {
  try {
    const camera = await ci4Service.loadExternalCameraById(request.params.id);
    if (!camera) {
      return response.status(404).send('Camera not found');
    }

    const rtspUrl = cameraService.buildExternalRtspUrl(camera);
    cameraService.streamExternalCamera(rtspUrl, request, response);
    return null;
  } catch (error) {
    return response.status(500).send(error.message);
  }
}

module.exports = {
  streamPrinterCamera,
  streamExternalCamera
};
