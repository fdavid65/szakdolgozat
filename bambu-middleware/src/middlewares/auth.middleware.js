const config = require('../config/config');
const Logger = require('../utils/logger');

function apiKeyAuthMiddleware(request, response, next) {
  // Mounted at /api/v1 — only the exact /health route stays public.
  if (request.path === '/health') {
    return next();
  }

  // 2. Jelszó keresése (Először a Fejlécben, aztán az URL Paraméterben)
  // Így a böngészős <img> tagek is működnek: ?apiKey=...
  const token = request.headers['x-api-key'] || request.query.apiKey;

  // 3. Biztonsági ellenőrzés
  if (token !== config.apiKey) {
    Logger.warn('Unauthorized access attempt', { 
      ip: request.ip, 
      path: request.path 
    });
    
    return response.status(403).json({ error: 'unauthorized' });
  }

  return next();
}

module.exports = {
  apiKeyAuthMiddleware
};