const express = require('express');
const cors = require('cors');
const apiV1Routes = require('./routes/v1');
const { apiKeyAuthMiddleware } = require('./middlewares/auth.middleware');

const app = express();

app.use(cors());
app.use(express.json());
app.use(express.urlencoded({ extended: true }));
app.use(express.text({ type: ['text/plain', 'text/*'] }));
app.use('/api/v1', apiKeyAuthMiddleware, apiV1Routes);

module.exports = app;
