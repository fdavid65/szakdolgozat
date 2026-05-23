const config = require('../config/config');

const levelWeight = {
  ERROR: 0,
  WARN: 1,
  INFO: 2,
  DEBUG: 3
};

// ANSI szinkodok a terminalhoz
const colors = {
  DEBUG: '\x1b[90m', // Szurke
  INFO: '\x1b[36m',  // Ciankek
  WARN: '\x1b[33m',  // Sarga
  ERROR: '\x1b[31m', // Piros
  RESET: '\x1b[0m'   // Szin torlese
};

function shouldLog(level) {
  const normalizedTarget = String(config.logLevel || 'INFO').toUpperCase();
  const targetWeight = levelWeight[normalizedTarget] ?? levelWeight.INFO;
  const currentWeight = levelWeight[level] ?? levelWeight.INFO;
  return currentWeight <= targetWeight;
}

function write(level, message, meta) {
  if (!shouldLog(level)) {
    return;
  }

  const timestamp = new Date().toISOString();
  const safeMessage = typeof message === 'string' ? message : JSON.stringify(message);
  
  // A [LEVEL] resz szinezese
  const color = colors[level] || colors.RESET;
  const coloredLevel = `${color}[${level}]${colors.RESET}`;

  const parts = [`[${timestamp}]`, coloredLevel, safeMessage];

  if (meta !== undefined) {
    try {
      parts.push(typeof meta === 'string' ? meta : JSON.stringify(meta));
    } catch (error) {
      parts.push('[unserializable-meta]');
    }
  }

  const outputString = `${parts.join(' ')}\n`;

  // Standard output routing (Error menjen a stderr-re)
  if (level === 'ERROR') {
    process.stderr.write(outputString);
  } else {
    process.stdout.write(outputString);
  }
}

module.exports = {
  error(message, meta) {
    write('ERROR', message, meta);
  },
  warn(message, meta) {
    write('WARN', message, meta);
  },
  info(message, meta) {
    write('INFO', message, meta);
  },
  debug(message, meta) {
    write('DEBUG', message, meta);
  }
};