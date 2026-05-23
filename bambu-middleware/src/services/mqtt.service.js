const mqtt = require('mqtt');
const config = require('../config/config');
const logger = require('../utils/logger');
const printerStateService = require('./printerState.service');

const clientsBySerial = {};
const reconnectAttemptsBySerial = {};

function normalizeColor(hexColor) {
  if (!hexColor || hexColor.length < 6) {
    return null;
  }
  return `#${hexColor.substring(0, 6)}`;
}

function extractMaterials(printData) {
  const materials = [];

  if (printData.ams && Array.isArray(printData.ams.ams)) {
    printData.ams.ams.forEach((unit) => {
      if (!unit.tray) {
        return;
      }

      unit.tray.forEach((tray) => {
        if (!tray || tray.state !== 3) {
          return;
        }

        materials.push({
          type: tray.tray_type || null,
          color: normalizeColor(tray.tray_color),
          slot: tray.id,
          source: 'AMS'
        });
      });
    });
  }

  if (printData.vt_tray && printData.vt_tray.tray_type) {
    materials.push({
      type: printData.vt_tray.tray_type,
      color: normalizeColor(printData.vt_tray.tray_color),
      source: 'external'
    });
  }

  return materials;
}

function getReconnectDelayMs(serial) {
  const attempt = reconnectAttemptsBySerial[serial] || 0;
  const delay = Math.min(2000 * (2 ** attempt), config.mqtt.reconnectMaxDelayMs);
  reconnectAttemptsBySerial[serial] = attempt + 1;
  return delay;
}

function publishPushAll(client, serial) {
  client.publish(
    `device/${serial}/request`,
    JSON.stringify({
      pushing: {
        sequence_id: Date.now().toString(),
        command: 'pushall'
      }
    })
  );
}

function updatePrinterState(serial, incomingPrintData) {
  const printer = printerStateService.ensurePrinter(serial);
  printer.raw = {
    ...printer.raw,
    ...incomingPrintData
  };

  const raw = printer.raw;
  const extractedMaterials = extractMaterials(raw);

  if (incomingPrintData.gcode_state && incomingPrintData.gcode_state !== printer.status) {
    logger.info('Printer state changed', { serial, state: incomingPrintData.gcode_state });
  }

  if (raw.print_error && raw.print_error !== 0) {
    logger.warn('Printer reported print error', { serial, code: raw.print_error });
  }

  printerStateService.setPrinter(serial, {
    status: raw.gcode_state || printer.status,
    progress: raw.mc_percent ?? printer.progress,
    nozzle: raw.nozzle_temper ?? printer.nozzle,
    bed: raw.bed_temper ?? printer.bed,
    cooling: parseInt(raw.cooling_fan_speed || printer.cooling || 0, 10),
    aux: parseInt(raw.big_fan1_speed || printer.aux || 0, 10),
    chamberFan: parseInt(raw.big_fan2_speed || printer.chamberFan || 0, 10),
    heatbreak: parseInt(raw.heatbreak_fan_speed || printer.heatbreak || 0, 10),
    wifi: raw.wifi_signal || printer.wifi,
    ams: raw.ams || printer.ams,
    materials: extractedMaterials.length > 0 ? extractedMaterials : printer.materials,
    has_ams: (extractedMaterials.length > 0 ? extractedMaterials : printer.materials).some(
      (material) => material.source === 'AMS'
    ),
    is_busy: ['RUNNING', 'PREPARE'].includes(raw.gcode_state || printer.status),
    raw
  });
}

function connectPrinter(printer, delayMs = 0) {
  if (clientsBySerial[printer.serial]) {
    return;
  }

  setTimeout(() => {
    logger.info('Connecting to printer MQTT broker', {
      serial: printer.serial,
      ip: printer.ip,
      delayMs
    });

    const client = mqtt.connect({
      host: printer.ip,
      port: config.mqtt.port,
      protocol: config.mqtt.protocol,
      username: config.mqtt.username,
      password: printer.accessCode,
      rejectUnauthorized: false,
      clientId: `bambu_${Math.random().toString(16).slice(2, 10)}`,
      keepalive: config.mqtt.keepaliveSeconds,
      reconnectPeriod: 0,
      connectTimeout: config.mqtt.connectTimeoutMs
    });

    printerStateService.ensurePrinter(printer.serial, {
      serial: printer.serial,
      ip: printer.ip,
      accessCode: printer.accessCode,
      status: 'connecting'
    });

    client.on('connect', () => {
      reconnectAttemptsBySerial[printer.serial] = 0;
      client.subscribe(`device/${printer.serial}/report`);
      logger.info('Connected to printer MQTT broker', { serial: printer.serial });

      setTimeout(() => {
        publishPushAll(client, printer.serial);
      }, 2000);
    });

    client.on('message', (_, payload) => {
      try {
        const data = JSON.parse(payload.toString());
        if (!data.print) {
          return;
        }
        updatePrinterState(printer.serial, data.print);
      } catch (error) {
        logger.error('Failed to parse MQTT payload', {
          serial: printer.serial,
          error: error.message
        });
      }
    });

    client.on('error', (error) => {
      logger.error('MQTT client error', { serial: printer.serial, error: error.message });
    });

    client.on('close', () => {
      logger.warn('MQTT connection closed', { serial: printer.serial });
      printerStateService.setPrinter(printer.serial, { status: 'offline' });
      delete clientsBySerial[printer.serial];

      const nextDelay = getReconnectDelayMs(printer.serial);
      connectPrinter(printer, nextDelay);
    });

    clientsBySerial[printer.serial] = client;
  }, delayMs);
}

function sendCommand(serial, payload) {
  const client = clientsBySerial[serial];
  if (!client) {
    logger.warn('Cannot send command to disconnected printer', { serial });
    return false;
  }

  client.publish(`device/${serial}/request`, JSON.stringify(payload));
  logger.debug('Published MQTT command', { serial, payload });
  return true;
}

function sendToAllPrinters(payload) {
  const serializedPayload = JSON.stringify(payload);
  const connectedSerials = Object.entries(clientsBySerial)
    .filter(([, client]) => client && client.connected)
    .map(([serial]) => serial);

  connectedSerials.forEach((serial) => {
    clientsBySerial[serial].publish(`device/${serial}/request`, serializedPayload);
  });

  logger.info('Published bulk MQTT command', {
    targetedPrinterCount: connectedSerials.length,
    payload
  });

  return {
    success: connectedSerials.length > 0,
    targetedPrinterCount: connectedSerials.length,
    targetedSerials: connectedSerials
  };
}

function initializePrinters(printers) {
  printers.forEach((printer) => connectPrinter(printer));
}

module.exports = {
  connectPrinter,
  initializePrinters,
  sendCommand,
  sendToAllPrinters,
  clientsBySerial
};
