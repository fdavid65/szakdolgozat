const fs = require('fs');
const mqttService = require('../services/mqtt.service');
const ftpService = require('../services/ftp.service');
const printerStateService = require('../services/printerState.service');
const {
  buildLocalPrintPayload,
  buildLedControlPayload,
  buildSpeedPayload
} = require('../utils/printPayloadBuilder');
const logger = require('../utils/logger');

function listPrinters(request, response) {
  const printers = printerStateService.getAllPrinters().map((printer) => ({
    serial: printer.serial,
    status: printer.status,
    progress: printer.progress,
    materials: printer.materials || [],
    has_ams: printer.has_ams || false,
    is_busy: printer.is_busy || false
  }));

  response.json(printers);
}

function getPrinterBySerial(request, response) {
  const printer = printerStateService.getPrinter(request.params.serial);
  if (!printer) {
    return response.status(404).json({ error: 'Not found' });
  }
  return response.json(printer);
}

function getPrinterRawState(request, response) {
  const printer = printerStateService.getPrinter(request.params.serial);
  if (!printer) {
    return response.status(404).json({ error: 'Not found' });
  }
  return response.json(printer.raw || {});
}

function getPrinterPrintStatus(request, response) {
  const printer = printerStateService.getPrinter(request.params.serial);
  if (!printer) {
    return response.status(404).json({ success: false, error: 'Printer not found' });
  }

  const raw = printer.raw || {};
  return response.json({
    success: true,
    serial: printer.serial,
    status: printer.status,
    file: raw.gcode_file || null,
    progress: raw.mc_percent ?? null,
    layer: raw.layer_num ?? null,
    total_layers: raw.total_layer_num ?? null,
    remaining_time: raw.mc_remaining_time ?? null
  });
}

function sendSimplePrintCommand(command) {
  return (request, response) => {
    const ok = mqttService.sendCommand(request.params.serial, { print: { command } });
    response.json({ ok });
  };
}

function updatePrintSpeed(request, response) {
  const { level } = request.body;
  const ok = mqttService.sendCommand(request.params.serial, {
    print: {
      command: 'print_speed',
      param: String(level || 2)
    }
  });

  response.json({ success: ok, message: ok ? 'speed changed' : 'printer not connected' });
}

function updatePrinterLight(request, response) {
  const { node = 'chamber_light', mode = 'on' } = request.body;
  const ok = mqttService.sendCommand(request.params.serial, {
    system: {
      command: 'ledctrl',
      led_node: node,
      led_mode: mode,
      led_on_time: 500,
      led_off_time: 500,
      loop_times: 1,
      interval_time: 1000
    }
  });

  response.json({ success: ok, message: ok ? 'light updated' : 'printer not connected' });
}

function sendGcode(request, response) {
  const { gcode } = request.body;
  if (!gcode) {
    return response.status(400).json({ success: false, error: 'Missing gcode' });
  }

  const ok = mqttService.sendCommand(request.params.serial, {
    print: {
      command: 'gcode_line',
      param: gcode
    }
  });

  if (!ok) {
    return response.status(404).json({ success: false, error: 'Printer not connected' });
  }

  return response.json({ success: true, message: `G-code sent: ${gcode}` });
}

function parseStrictBoolean(value) {
  if (value === true || value === false) {
    return value;
  }

  if (typeof value === 'number' && (value === 0 || value === 1)) {
    return value === 1;
  }

  if (typeof value === 'string') {
    const normalizedValue = value.trim().toLowerCase();
    if (normalizedValue === 'true' || normalizedValue === '1') {
      return true;
    }
    if (normalizedValue === 'false' || normalizedValue === '0') {
      return false;
    }
  }

  return undefined;
}

function firstDefinedField(requestBody, fieldNames) {
  if (!requestBody || typeof requestBody !== 'object') {
    return undefined;
  }

  for (const name of fieldNames) {
    const value = requestBody[name];
    if (value !== undefined && value !== null && value !== '') {
      return value;
    }
  }

  return undefined;
}

function parseAmsSlots(rawAmsSlots) {
  if (rawAmsSlots === undefined || rawAmsSlots === null || rawAmsSlots === '') {
    return [0];
  }

  try {
    const parsed = typeof rawAmsSlots === 'string' ? JSON.parse(rawAmsSlots) : rawAmsSlots;
    if (!Array.isArray(parsed) || parsed.length === 0) {
      return [0];
    }

    const normalized = parsed
      .map((slot) => Number(slot))
      .filter((slot) => Number.isInteger(slot) && slot >= 0 && slot <= 3);

    return normalized.length > 0 ? normalized : [0];
  } catch (error) {
    return [0];
  }
}

function sendAmsChangeFilament(serial, slot) {
  return mqttService.sendCommand(serial, {
    print: {
      sequence_id: Date.now().toString(),
      command: 'ams_change_filament',
      target: Number(slot),
      curr_temp: 0,
      tar_temp: 0
    }
  });
}

function printFile(request, response) {
  const requestBody = parseRequestBody(request);
  const { file } = requestBody;

  if (!file) {
    return response.status(400).json({ error: 'file required' });
  }

  const useAmsValue = firstDefinedField(requestBody, ['useAms', 'use_ams']);
  const amsSlotsValue = firstDefinedField(requestBody, ['amsSlots', 'ams_slots']);
  const forceAmsChangeValue = firstDefinedField(requestBody, ['forceAmsChange', 'force_ams_change']);

  const parsedAmsSlots = parseAmsSlots(amsSlotsValue);
  const shouldUseAms = parseStrictBoolean(useAmsValue) === true;
  const shouldForceAmsChange = parseStrictBoolean(forceAmsChangeValue) === true;

  const printOptions = {
    bedLevelling: parseStrictBoolean(
      firstDefinedField(requestBody, ['bedLevelling', 'bed_leveling', 'bed_levelling'])
    ),
    flowCali: parseStrictBoolean(firstDefinedField(requestBody, ['flowCali', 'flow_cali'])),
    vibrationCali: parseStrictBoolean(
      firstDefinedField(requestBody, ['vibrationCali', 'vibration_cali'])
    ),
    layerInspect: parseStrictBoolean(
      firstDefinedField(requestBody, ['layerInspect', 'layer_inspect'])
    ),
    timelapse: parseStrictBoolean(firstDefinedField(requestBody, ['timelapse']))
  };

  const payload = buildLocalPrintPayload(
    file,
    shouldUseAms,
    parsedAmsSlots,
    printOptions
  );

  if (shouldUseAms && shouldForceAmsChange) {
    sendAmsChangeFilament(request.params.serial, parsedAmsSlots[0]);
  }

  const ok = mqttService.sendCommand(request.params.serial, payload);
  return response.json({ ok });
}

async function uploadAndPrint(request, response) {
  const serial = request.params.serial;
  const printer = printerStateService.getPrinter(serial);

  if (!printer) {
    return response.status(404).json({ error: 'Printer offline or not found' });
  }

  if (!request.file) {
    return response.status(400).json({ error: 'File is required' });
  }

  const remoteFileName = request.file.originalname;
  const localFilePath = request.file.path;

  const requestBody = parseRequestBody(request);
  const useAmsValue = firstDefinedField(requestBody, ['useAms', 'use_ams']);
  const amsSlotsValue = firstDefinedField(requestBody, ['amsSlots', 'ams_slots']);
  const forceAmsChangeValue = firstDefinedField(requestBody, ['forceAmsChange', 'force_ams_change']);

  const useAms = parseStrictBoolean(useAmsValue) === true;
  const amsSlots = parseAmsSlots(amsSlotsValue);
  const shouldForceAmsChange = parseStrictBoolean(forceAmsChangeValue) === true;

  try {
    const uploadSuccess = await ftpService.uploadToPrinter(
      printer.ip,
      printer.accessCode,
      localFilePath,
      remoteFileName
    );

    if (!uploadSuccess) {
      return response.status(500).json({ error: 'FTP upload failed' });
    }

    const printOptions = {
      bedLevelling: parseStrictBoolean(
        firstDefinedField(requestBody, ['bedLevelling', 'bed_leveling', 'bed_levelling'])
      ),
      flowCali: parseStrictBoolean(firstDefinedField(requestBody, ['flowCali', 'flow_cali'])),
      vibrationCali: parseStrictBoolean(
        firstDefinedField(requestBody, ['vibrationCali', 'vibration_cali'])
      ),
      layerInspect: parseStrictBoolean(
        firstDefinedField(requestBody, ['layerInspect', 'layer_inspect'])
      ),
      timelapse: parseStrictBoolean(firstDefinedField(requestBody, ['timelapse']))
    };

    const payload = buildLocalPrintPayload(remoteFileName, useAms, amsSlots, printOptions);
    if (useAms && shouldForceAmsChange) {
      sendAmsChangeFilament(serial, amsSlots[0]);
    }
    const ok = mqttService.sendCommand(serial, payload);

    return response.json({
      ok,
      message: 'File uploaded successfully and print started'
    });
  } catch (error) {
    logger.error('Upload and print operation failed', { serial, error: error.message });
    return response.status(500).json({ error: error.message });
  } finally {
    if (fs.existsSync(localFilePath)) {
      fs.unlinkSync(localFilePath);
    }
  }
}

function printGcodeFile(request, response) {
  const { file } = request.body;
  if (!file) {
    return response.status(400).json({ success: false, error: 'Missing file' });
  }

  const ok = mqttService.sendCommand(request.params.serial, {
    print: {
      sequence_id: Date.now().toString(),
      command: 'gcode_file',
      param: file
    }
  });

  return response.json({
    success: ok,
    message: ok ? `Printing started: ${file}` : 'Printer not connected'
  });
}

function startProjectPrint(request, response) {
  const { file } = request.body;
  const payload = {
    print: {
      sequence_id: Date.now().toString(),
      command: 'project_file',
      param: 'Metadata/plate_1.gcode',
      project_id: '0',
      profile_id: '0',
      task_id: '0',
      subtask_id: '0',
      subtask_name: file,
      file,
      url: 'file:///mnt/sdcard',
      md5: '',
      timelapse: false,
      bed_type: 'auto',
      bed_leveling: true,
      flow_cali: true,
      vibration_cali: true,
      layer_inspect: false,
      ams_mapping: '',
      use_ams: false
    }
  };

  const ok = mqttService.sendCommand(request.params.serial, payload);
  response.json({ success: ok });
}

function buildBulkPrintCommandPayload(command) {
  return {
    print: {
      command,
      sequence_id: '0',
      param: ''
    }
  };
}

function parseRequestBody(request) {
  if (!request) {
    return {};
  }

  if (request.body && typeof request.body === 'object') {
    return request.body;
  }

  if (typeof request.body === 'string') {
    const rawBody = request.body.trim();

    try {
      const parsed = JSON.parse(rawBody);
      return parsed && typeof parsed === 'object' ? parsed : {};
    } catch (error) {
      const normalizedBody = rawBody.replace(/^\{?|\}?$/g, '');
      const keyValuePairs = normalizedBody
        .split(/[,&\n]/)
        .map((entry) => entry.trim())
        .filter(Boolean);

      const parsedFallback = {};

      keyValuePairs.forEach((entry) => {
        const [rawKey, rawValue] = entry.split('=').length > 1
          ? entry.split('=')
          : entry.split(':');

        if (!rawKey || rawValue === undefined) {
          return;
        }

        const key = rawKey.replace(/^["']?|["']?$/g, '').trim();
        const value = rawValue.replace(/^["']?|["']?$/g, '').trim();

        if (key) {
          parsedFallback[key] = value;
        }
      });

      return parsedFallback;
    }
  }

  return {};
}

function pauseAll(request, response) {
  const result = mqttService.sendToAllPrinters(buildBulkPrintCommandPayload('pause'));
  return response.status(200).json({
    success: result.success,
    message: 'Pause command sent to fleet',
    targetedPrinterCount: result.targetedPrinterCount
  });
}

function resumeAll(request, response) {
  const result = mqttService.sendToAllPrinters(buildBulkPrintCommandPayload('resume'));
  return response.status(200).json({
    success: result.success,
    message: 'Resume command sent to fleet',
    targetedPrinterCount: result.targetedPrinterCount
  });
}

function stopAll(request, response) {
  const result = mqttService.sendToAllPrinters(buildBulkPrintCommandPayload('stop'));
  return response.status(200).json({
    success: result.success,
    message: 'Stop command sent to fleet',
    targetedPrinterCount: result.targetedPrinterCount
  });
}

function homeAll(request, response) {
  const result = mqttService.sendToAllPrinters({
    print: {
      command: 'gcode_line',
      sequence_id: '0',
      param: 'G28'
    }
  });

  return response.status(200).json({
    success: result.success,
    message: 'Home command sent to fleet',
    targetedPrinterCount: result.targetedPrinterCount
  });
}

function setLightAll(request, response) {
  const requestBody = parseRequestBody(request);
  const mode = String(requestBody.mode ?? 'on').toLowerCase();
  if (!['on', 'off'].includes(mode)) {
    return response.status(400).json({
      success: false,
      error: 'Invalid mode. Allowed values: on, off'
    });
  }

  const result = mqttService.sendToAllPrinters(buildLedControlPayload(mode));
  return response.status(200).json({
    success: result.success,
    message: `Light command "${mode}" sent to fleet`,
    targetedPrinterCount: result.targetedPrinterCount
  });
}

function setSpeedAll(request, response) {
  const requestBody = parseRequestBody(request);
  const level = String(requestBody.level ?? '');
  if (!['1', '2', '3', '4'].includes(level)) {
    return response.status(400).json({
      success: false,
      error: 'Invalid level. Allowed values: 1, 2, 3, 4'
    });
  }

  const result = mqttService.sendToAllPrinters(buildSpeedPayload(level));
  return response.status(200).json({
    success: result.success,
    message: `Speed level "${level}" sent to fleet`,
    targetedPrinterCount: result.targetedPrinterCount
  });
}

module.exports = {
  listPrinters,
  getPrinterBySerial,
  getPrinterRawState,
  getPrinterPrintStatus,
  pauseAll,
  resumeAll,
  stopAll,
  homeAll,
  setLightAll,
  setSpeedAll,
  pausePrint: sendSimplePrintCommand('pause'),
  resumePrint: sendSimplePrintCommand('resume'),
  stopPrint: sendSimplePrintCommand('stop'),
  updatePrintSpeed,
  updatePrinterLight,
  sendGcode,
  printFile,
  uploadAndPrint,
  printGcodeFile,
  startProjectPrint
};
