const request = require('supertest');
const config = require('../../src/config/config');

jest.mock('../../src/services/mqtt.service', () => ({
  sendCommand: jest.fn(() => true),
  sendToAllPrinters: jest.fn(),
  connectPrinter: jest.fn(),
  initializePrinters: jest.fn(),
  clientsBySerial: {}
}));

const mqttService = require('../../src/services/mqtt.service');
const app = require('../../src/app');

describe('Printer Print Payload Integration', () => {
  beforeEach(() => {
    mqttService.sendCommand.mockClear();
    mqttService.sendToAllPrinters.mockClear();
  });

  it('builds dynamic print payload with calibration overrides and defaults', async () => {
    const response = await request(app)
      .post('/api/v1/printers/TEST1234/print-file')
      .set('x-api-key', config.apiKey)
      .send({
        file: 'test.gcode',
        bedLevelling: false
      });

    expect(response.status).toBe(200);
    expect(mqttService.sendCommand).toHaveBeenCalledTimes(1);

    const [serial, payload] = mqttService.sendCommand.mock.calls[0];

    expect(serial).toBe('TEST1234');
    expect(payload).toEqual(
      expect.objectContaining({
        print: expect.objectContaining({
          file: 'test.gcode',
          bed_leveling: false,
          flow_cali: true,
          vibration_cali: true,
          layer_inspect: false,
          timelapse: false
        })
      })
    );
  });

  it('sends home-all command to fleet via gcode_line', async () => {
    mqttService.sendToAllPrinters.mockReturnValue({
      success: true,
      targetedPrinterCount: 2,
      targetedSerials: ['TEST1234', 'TEST5678']
    });

    const response = await request(app)
      .post('/api/v1/printers/fleet/home')
      .set('x-api-key', config.apiKey)
      .send();

    expect(response.status).toBe(200);
    expect(mqttService.sendToAllPrinters).toHaveBeenCalledTimes(1);
    expect(mqttService.sendToAllPrinters).toHaveBeenCalledWith({
      print: {
        command: 'gcode_line',
        sequence_id: '0',
        param: 'G28'
      }
    });
    expect(response.body).toEqual({
      success: true,
      message: 'Home command sent to fleet',
      targetedPrinterCount: 2
    });
  });
});
