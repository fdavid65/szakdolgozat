const ftp = require('basic-ftp');
const config = require('../config/config');
const logger = require('../utils/logger');

async function uploadToPrinter(printerIp, accessCode, localFilePath, remoteFileName) {
  const client = new ftp.Client();
  client.ftp.verbose = false;

  try {
    await client.access({
      host: printerIp,
      port: config.ftp.port,
      user: config.ftp.user,
      password: accessCode,
      secure: 'implicit',
      secureOptions: {
        rejectUnauthorized: false
      }
    });

    await client.uploadFrom(localFilePath, remoteFileName);
    logger.info('FTP upload completed', { printerIp, remoteFileName });
    return true;
  } catch (error) {
    logger.error('FTP upload failed', {
      printerIp,
      remoteFileName,
      error: error.message
    });
    return false;
  } finally {
    client.close();
  }
}

module.exports = {
  uploadToPrinter
};
