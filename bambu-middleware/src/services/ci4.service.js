const config = require('../config/config');
const logger = require('../utils/logger');

async function safeJsonResponse(response) {
  const rawText = await response.text();

  if (!response.ok) {
    throw new Error(`CI4 request failed with status ${response.status}: ${rawText}`);
  }

  return JSON.parse(rawText);
}

async function loadPrinters() {
  try {
    const response = await fetch(config.ci4ApiUrl, {
      headers: {
        'x-api-key': config.apiKey
      }
    });

    const data = await safeJsonResponse(response);
    logger.info('Loaded printers from CI4', { count: data.length });

    return data.map((printer) => ({
      serial: printer.serial,
      ip: printer.ip,
      accessCode: printer.accessCode
    }));
  } catch (error) {
    logger.error('Failed to load printers from CI4', { error: error.message });
    return [];
  }
}

async function loadExternalCameraById(cameraId) {
  try {
    const response = await fetch(`${config.ci4CameraApiBaseUrl}/${cameraId}`, {
      headers: {
        'x-api-key': config.apiKey
      }
    });

    const camera = await safeJsonResponse(response);
    logger.info('Loaded external camera from CI4', { cameraId });
    return camera;
  } catch (error) {
    logger.error('Failed to load external camera from CI4', {
      cameraId,
      error: error.message
    });
    return null;
  }
}

module.exports = {
  loadPrinters,
  loadExternalCameraById
};
