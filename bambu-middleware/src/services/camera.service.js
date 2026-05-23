const tls = require('tls');
const ffmpegPath = require('ffmpeg-static');
const ffmpeg = require('fluent-ffmpeg');
const config = require('../config/config');
const logger = require('../utils/logger');
const printerStateService = require('./printerState.service');

ffmpeg.setFfmpegPath(ffmpegPath);

function maskRtspUrl(value) {
  if (typeof value !== 'string' || value.length === 0) {
    return value;
  }

  return value.replace(/rtsp:\/\/[^@\s'"]+@/gi, 'rtsp://***@');
}

function buildExternalRtspUrl(camera) {
  if (!camera.ip || !camera.username || !camera.password) {
    throw new Error('Camera RTSP configuration is incomplete');
  }

  const encodedUsername = encodeURIComponent(camera.username);
  const encodedPassword = encodeURIComponent(camera.password);
  return `rtsp://${encodedUsername}:${encodedPassword}@${camera.ip}:${config.camera.rtspPort}${config.camera.streamPath}`;
}

function createPrinterCameraSocket(printer) {
  const socket = tls.connect({
    host: printer.ip,
    port: config.camera.tlsPort,
    rejectUnauthorized: false
  });

  socket.on('secureConnect', () => {
    const authPacket = Buffer.alloc(80);
    authPacket.writeUInt32LE(0x40, 0);
    authPacket.writeUInt32LE(0x3000, 4);
    authPacket.writeUInt32LE(0, 8);
    authPacket.writeUInt32LE(0, 12);

    Buffer.from('bblp').copy(authPacket, 16);
    Buffer.from(printer.accessCode).copy(authPacket, 48);

    socket.write(authPacket);
    logger.info('Printer camera socket authenticated', { serial: printer.serial });
  });

  return socket;
}

function setMjpegHeaders(response) {
  response.writeHead(200, {
    'Content-Type': 'multipart/x-mixed-replace; boundary=frame',
    'Cache-Control': 'no-cache',
    Connection: 'keep-alive',
    Pragma: 'no-cache'
  });
}

function streamPrinterCamera(serial, request, response) {
  const printer = printerStateService.getPrinter(serial);
  if (!printer) {
    return null;
  }

  setMjpegHeaders(response);

  const socket = createPrinterCameraSocket(printer);
  socket.setTimeout(10000);
  let buffer = Buffer.alloc(0);

  request.on('close', () => {
    socket.destroy();
  });

  socket.on('data', (chunk) => {
    buffer = Buffer.concat([buffer, chunk]);

    while (buffer.length > 16) {
      const imageSize = buffer.readUInt32LE(0);
      if (buffer.length < imageSize + 16) {
        break;
      }

      const image = buffer.slice(16, 16 + imageSize);
      if (image.length >= 2 && image[0] === 0xff && image[1] === 0xd8) {
        response.write('--frame\r\n');
        response.write('Content-Type: image/jpeg\r\n\r\n');
        response.write(image);
        response.write('\r\n');
      }

      buffer = buffer.slice(16 + imageSize);
    }
  });

  socket.on('timeout', () => {
    socket.destroy();
    response.end();
  });

  socket.on('error', (error) => {
    logger.error('Printer camera stream error', { serial, error: error.message });
    socket.destroy();
    response.end();
  });

  socket.on('close', () => {
    response.end();
  });

  return socket;
}

function streamExternalCamera(rtspUrl, request, response) {
  setMjpegHeaders(response);

  const stream = ffmpeg()
    .input(rtspUrl)
    .inputOptions(['-rtsp_transport', 'tcp'])
    .outputOptions(['-f', 'mjpeg', '-q:v', '5', '-r', '5'])
    .on('start', (command) => {
      logger.info('Started FFmpeg RTSP bridge', { command: maskRtspUrl(command) });
    })
    .on('error', (error) => {
      logger.error('FFmpeg RTSP bridge error', { error: error.message });
      response.end();
    })
    .on('end', () => {
      response.end();
    })
    .pipe();

  stream.on('data', (chunk) => {
    response.write('--frame\r\n');
    response.write('Content-Type: image/jpeg\r\n\r\n');
    response.write(chunk);
    response.write('\r\n');
  });

  request.on('close', () => {
    if (typeof stream.destroy === 'function') {
      stream.destroy();
    }
  });

  return stream;
}

module.exports = {
  maskRtspUrl,
  buildExternalRtspUrl,
  streamPrinterCamera,
  streamExternalCamera
};
