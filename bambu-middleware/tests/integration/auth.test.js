const request = require('supertest');
const config = require('../../src/config/config');

jest.mock('../../src/services/printerState.service', () => ({
  getAllPrinters: jest.fn(() => [
    {
      serial: 'TEST1234',
      status: 'IDLE',
      progress: 0,
      materials: [],
      has_ams: false,
      is_busy: false
    }
  ]),
  getPrinter: jest.fn(),
  ensurePrinter: jest.fn(),
  setPrinter: jest.fn()
}));

const app = require('../../src/app');

describe('Authentication Middleware on Printer Routes', () => {
  it('returns HTTP 403 when x-api-key header is missing', async () => {
    const response = await request(app).get('/api/v1/printers');

    expect(response.status).toBe(403);
    expect(response.body).toEqual({ error: 'unauthorized' });
  });

  it('returns HTTP 403 when x-api-key header is invalid', async () => {
    const response = await request(app)
      .get('/api/v1/printers')
      .set('x-api-key', 'INVALID_KEY');

    expect(response.status).toBe(403);
    expect(response.body).toEqual({ error: 'unauthorized' });
  });

  it('returns HTTP 200 when x-api-key header is valid', async () => {
    const response = await request(app)
      .get('/api/v1/printers')
      .set('x-api-key', config.apiKey);

    expect(response.status).toBe(200);
    expect(Array.isArray(response.body)).toBe(true);
  });
});
