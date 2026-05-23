const path = require('path');

const LOG_LEVELS = {
  ERROR: 'ERROR',
  WARN: 'WARN',
  INFO: 'INFO',
  DEBUG: 'DEBUG'
};

function requireApiKey() {
  const apiKey = process.env.API_KEY;

  if (!apiKey || !String(apiKey).trim()) {
    throw new Error(
      'API_KEY environment variable is required. Copy .env.example to .env and set API_KEY before starting the gateway.'
    );
  }

  return String(apiKey).trim();
}

module.exports = {
  env: process.env.NODE_ENV || 'development',
  port: Number(process.env.PORT || 3000),
  apiKey: requireApiKey(),
  logLevel: process.env.LOG_LEVEL || LOG_LEVELS.INFO,
  ci4ApiUrl: process.env.CI4_API_URL || 'http://admin.exkluziv3d.local/api/printers',
  ci4CameraApiBaseUrl: process.env.CI4_CAMERA_API_BASE_URL || 'http://admin.exkluziv3d.local/api/cameras',
  uploadsDirectory: process.env.UPLOADS_DIRECTORY || path.join(process.cwd(), 'uploads'),
  mqtt: {
    port: Number(process.env.MQTT_PORT || 8883),
    protocol: process.env.MQTT_PROTOCOL || 'mqtts',
    username: process.env.MQTT_USERNAME || 'bblp',
    connectTimeoutMs: Number(process.env.MQTT_CONNECT_TIMEOUT_MS || 5000),
    keepaliveSeconds: Number(process.env.MQTT_KEEPALIVE_SECONDS || 30),
    reconnectMaxDelayMs: Number(process.env.MQTT_RECONNECT_MAX_DELAY_MS || 10000)
  },
  ftp: {
    port: Number(process.env.FTP_PORT || 990),
    user: process.env.FTP_USER || 'bblp'
  },
  camera: {
    tlsPort: Number(process.env.CAMERA_TLS_PORT || 6000),
    rtspPort: Number(process.env.CAMERA_RTSP_PORT || 554),
    streamPath: process.env.CAMERA_STREAM_PATH || '/stream1'
  },
  logLevels: LOG_LEVELS
};
