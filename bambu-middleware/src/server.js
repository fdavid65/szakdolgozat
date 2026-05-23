const app = require('./app');
const config = require('./config/config');
const logger = require('./utils/logger');
const ci4Service = require('./services/ci4.service');
const mqttService = require('./services/mqtt.service');

async function initializeExternalServices() {
  const printers = await ci4Service.loadPrinters();
  mqttService.initializePrinters(printers);
  logger.info('External services initialized', { printerCount: printers.length });
}

async function bootstrap() {
  await initializeExternalServices();

  app.listen(config.port, '0.0.0.0', () => {
    logger.info(`IoT gateway running on http://localhost:${config.port} (0.0.0.0)`);
  });
}

bootstrap().catch((error) => {
  logger.error('Server bootstrap failed', { error: error.message });
  process.exit(1);
});

module.exports = {
  initializeExternalServices
};
