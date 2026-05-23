let sequenceCounter = 1;

function buildAmsMapping(useAms, amsSlots) {
  if (!useAms) {
    return [-1];
  }

  const normalizedSlots = Array.isArray(amsSlots) && amsSlots.length > 0 ? amsSlots : [0];
  const validSlots = normalizedSlots
    .map((slot) => Number(slot))
    .filter((slot) => Number.isInteger(slot) && slot >= 0 && slot <= 3);
  const slotsToMap = validSlots.length > 0 ? validSlots : [0];
  const mapping = [-1, -1, -1, -1, -1];
  let destinationIndex = mapping.length - 1;

  for (let sourceIndex = slotsToMap.length - 1; sourceIndex >= 0 && destinationIndex >= 0; sourceIndex -= 1) {
    mapping[destinationIndex] = slotsToMap[sourceIndex];
    destinationIndex -= 1;
  }

  return mapping;
}

function buildLocalPrintPayload(fileName, useAms = false, amsSlots = [0], options = {}) {
  if (!fileName) {
    throw new Error('File name is required for print payload generation');
  }

  const sequenceId = String(sequenceCounter++);
  const {
    bedLevelling = true,
    flowCali = true,
    vibrationCali = true,
    layerInspect = false,
    timelapse = false
  } = options;

  return {
    print: {
      command: 'project_file',
      sequence_id: sequenceId,
      param: 'Metadata/plate_1.gcode',
      project_id: '0',
      profile_id: '0',
      task_id: '0',
      subtask_id: '0',
      subtask_name: '',
      file: fileName,
      url: `ftp:///${fileName}`,
      md5: '',
      bed_type: 'auto',
      timelapse,
      bed_leveling: bedLevelling,
      flow_cali: flowCali,
      vibration_cali: vibrationCali,
      layer_inspect: layerInspect,
      use_ams: Boolean(useAms),
      ams_mapping: buildAmsMapping(Boolean(useAms), amsSlots)
    }
  };
}

function buildLedControlPayload(mode = 'on') {
  const normalizedMode = String(mode).toLowerCase() === 'off' ? 'off' : 'on';

  return {
    system: {
      command: 'ledctrl',
      led_node: 'chamber_light',
      led_mode: normalizedMode,
      led_on_time: 500,
      led_off_time: 500,
      loop_times: 1,
      interval_time: 1000
    }
  };
}

function buildSpeedPayload(level = '2') {
  const normalizedLevel = String(level);
  const allowedLevels = new Set(['1', '2', '3', '4']);

  return {
    print: {
      command: 'print_speed',
      param: allowedLevels.has(normalizedLevel) ? normalizedLevel : '2'
    }
  };
}

module.exports = {
  buildLocalPrintPayload,
  buildLedControlPayload,
  buildSpeedPayload
};
