function loadPayloadBuilder() {
  jest.resetModules();
  return require('../../src/utils/printPayloadBuilder');
}

describe('printPayloadBuilder utility', () => {
  describe('buildLocalPrintPayload', () => {
    it('throws an error when fileName is not provided', () => {
      const { buildLocalPrintPayload } = loadPayloadBuilder();

      expect(() => buildLocalPrintPayload()).toThrow(
        'File name is required for print payload generation'
      );
    });

    it('applies default calibration and feature flags when options are omitted', () => {
      const { buildLocalPrintPayload } = loadPayloadBuilder();
      const payload = buildLocalPrintPayload('test.gcode');

      expect(payload.print.file).toBe('test.gcode');
      expect(payload.print.sequence_id).toEqual(expect.any(String));
      expect(payload.print.bed_leveling).toBe(true);
      expect(payload.print.flow_cali).toBe(true);
      expect(payload.print.vibration_cali).toBe(true);
      expect(payload.print.layer_inspect).toBe(false);
      expect(payload.print.timelapse).toBe(false);
    });

    it('overrides defaults with custom options when provided', () => {
      const { buildLocalPrintPayload } = loadPayloadBuilder();
      const payload = buildLocalPrintPayload('test.gcode', false, [0], {
        bedLevelling: false,
        flowCali: false,
        vibrationCali: false,
        layerInspect: true,
        timelapse: true
      });

      expect(payload.print.bed_leveling).toBe(false);
      expect(payload.print.flow_cali).toBe(false);
      expect(payload.print.vibration_cali).toBe(false);
      expect(payload.print.layer_inspect).toBe(true);
      expect(payload.print.timelapse).toBe(true);
    });

    it('builds AMS mapping correctly when AMS is disabled', () => {
      const { buildLocalPrintPayload } = loadPayloadBuilder();
      const payload = buildLocalPrintPayload('test.gcode', false, [0, 2]);

      expect(payload.print.use_ams).toBe(false);
      expect(payload.print.ams_mapping).toEqual([-1]);
    });

    it('builds AMS mapping correctly when AMS is enabled', () => {
      const { buildLocalPrintPayload } = loadPayloadBuilder();
      const payload = buildLocalPrintPayload('test.gcode', true, [0, 2]);

      expect(payload.print.use_ams).toBe(true);
      expect(payload.print.ams_mapping).toEqual([-1, -1, -1, 0, 2]);
    });

    it('filters invalid AMS slots and falls back safely', () => {
      const { buildLocalPrintPayload } = loadPayloadBuilder();
      const payload = buildLocalPrintPayload('test.gcode', true, ['bad', 9, -2]);

      expect(payload.print.use_ams).toBe(true);
      expect(payload.print.ams_mapping).toEqual([-1, -1, -1, -1, 0]);
    });
  });

  describe('buildLedControlPayload', () => {
    it('uses "on" mode by default', () => {
      const { buildLedControlPayload } = loadPayloadBuilder();
      const payload = buildLedControlPayload();

      expect(payload.system.led_mode).toBe('on');
      expect(payload.system.led_node).toBe('chamber_light');
    });

    it('uses "off" mode when explicitly requested', () => {
      const { buildLedControlPayload } = loadPayloadBuilder();
      const payload = buildLedControlPayload('off');

      expect(payload.system.led_mode).toBe('off');
    });

    it('falls back to "on" mode for invalid values', () => {
      const { buildLedControlPayload } = loadPayloadBuilder();
      const payload = buildLedControlPayload('invalid-mode');

      expect(payload.system.led_mode).toBe('on');
    });
  });

  describe('buildSpeedPayload', () => {
    it.each(['1', '2', '3', '4'])(
      'accepts valid speed level "%s"',
      (level) => {
        const { buildSpeedPayload } = loadPayloadBuilder();
        const payload = buildSpeedPayload(level);

        expect(payload.print.command).toBe('print_speed');
        expect(payload.print.param).toBe(level);
      }
    );

    it.each(['0', '5', 'fast', '', null, undefined])(
      'falls back to level "2" for invalid input: %s',
      (invalidLevel) => {
        const { buildSpeedPayload } = loadPayloadBuilder();
        const payload = buildSpeedPayload(invalidLevel);

        expect(payload.print.param).toBe('2');
      }
    );
  });
});
