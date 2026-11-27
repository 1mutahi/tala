const express = require('express');
const path = require('path');

const app = express();
const PORT = process.env.PORT || 3000;
const CHANNEL_ID = process.env.BLUEPAY_CHANNEL_ID || 'BP47840';
const API_SECRET = process.env.BLUEPAY_API_SECRET;

app.use(express.json());
app.use(express.static(__dirname));

app.get('/', (req, res) => {
  res.sendFile(path.join(__dirname, 'index.html'));
});

app.post('/api/stk-push', async (req, res) => {
  if (!API_SECRET) {
    return res.status(500).json({ ok: false, message: 'Missing BLUEPAY_API_SECRET environment variable' });
  }

  const amount = Math.round(Number(req.body?.amount || 0));
  const rawDigits = String(req.body?.phone || '').replace(/\D/g, '');
  const phone = rawDigits.startsWith('0') && rawDigits.length === 10
    ? '254' + rawDigits.slice(1)
    : rawDigits.length === 9
      ? '254' + rawDigits
      : rawDigits;

  const accountReference = String(req.body?.account_reference || '')
    .replace(/[^A-Za-z0-9_-]/g, '') || `TALA-${Date.now()}`;

  if (!Number.isFinite(amount) || amount < 1 || amount > 250000 || !/^254[17]\d{8}$/.test(phone)) {
    return res.status(400).json({ ok: false, message: 'Invalid amount or Kenyan phone number' });
  }

  try {
    const bpRes = await fetch('https://bluepay.co.ke/api/stk_push.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${API_SECRET}`
      },
      body: JSON.stringify({
        channel_id: CHANNEL_ID,
        phone,
        amount,
        account_reference: accountReference
      })
    });

    const text = await bpRes.text();
    let data;
    try {
      data = JSON.parse(text);
    } catch {
      data = { raw: text };
    }

    return res.status(bpRes.ok ? 200 : bpRes.status).json(data);
  } catch (err) {
    return res.status(502).json({ ok: false, message: 'Failed to reach BluePay API' });
  }
});

app.listen(PORT, '0.0.0.0', () => {
  console.log(`Server running on port ${PORT}`);
});