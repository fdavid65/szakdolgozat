const printers = {};

function ensurePrinter(serial, partialState = {}) {
  if (!printers[serial]) {
    printers[serial] = {
      serial,
      status: 'offline',
      progress: 0,
      nozzle: 0,
      bed: 0,
      cooling: 0,
      aux: 0,
      chamberFan: 0,
      heatbreak: 0,
      wifi: null,
      materials: [],
      has_ams: false,
      is_busy: false,
      raw: {},
      ...partialState
    };
  }

  return printers[serial];
}

function setPrinter(serial, nextState) {
  printers[serial] = {
    ...ensurePrinter(serial),
    ...nextState
  };
  return printers[serial];
}

function getPrinter(serial) {
  return printers[serial] || null;
}

function getAllPrinters() {
  return Object.values(printers);
}

module.exports = {
  ensurePrinter,
  setPrinter,
  getPrinter,
  getAllPrinters
};
