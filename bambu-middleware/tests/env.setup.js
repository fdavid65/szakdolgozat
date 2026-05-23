if (!process.env.API_KEY || !String(process.env.API_KEY).trim()) {
  process.env.API_KEY = 'test-api-key';
}
