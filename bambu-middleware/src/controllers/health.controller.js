function getHealth(request, response) {
  response.json({
    status: 'ok',
    uptime: process.uptime(),
    timestamp: Date.now()
  });
}

module.exports = {
  getHealth
};
