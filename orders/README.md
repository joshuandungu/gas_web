# M-Pesa STK Push – PHP Mini Project (XAMPP-ready)

This is a drop-in demo you can run on XAMPP to accept M-Pesa Lipa na M-Pesa Online (STK Push) payments and save callbacks to MySQL.

## 1) Folder placement
Place this folder inside your XAMPP `htdocs` as `htdocs/mpesa` so public endpoints are accessible at:
- `http://localhost/mpesa/index.php`
- `http://localhost/mpesa/initiate_stk.php`
- `http://localhost/mpesa/callback.php`

## 2) Database
Open phpMyAdmin and run `db/db.sql` (or import it) to create the database and tables.

## 3) Configure credentials
Edit `env.php` and set:
- Daraja: `CONSUMER_KEY`, `CONSUMER_SECRET`, `BUSINESS_SHORTCODE`, `PASSKEY`, `CALLBACK_URL`
- DB: set your local MySQL credentials

> NOTE: While on localhost, expose your server to the internet with **ngrok**:
> - Install ngrok
> - Run: `ngrok http 80`
> - Use the generated HTTPS URL like `https://abcd-1234.ngrok-free.app/mpesa/callback.php` as your `CALLBACK_URL`

## 4) Test flow
1. Start Apache/MySQL in XAMPP
2. Browse to `http://localhost/mpesa/index.php`
3. Enter **test** MSISDN and KES amount (1 KES works in sandbox)
4. Click **Pay with M-Pesa**
5. Watch the JSON response
6. When Safaricom hits your callback, records appear in tables:
   - `mpesa_stk_requests` is updated with `ResultCode/ResultDesc`
   - `mpesa_stk_callbacks` stores callback details

The latest raw callback is also appended to `db/last_callback.json` for inspection.

## 5) Going live
- Switch `ENV` to `production` in `env.php`
- Replace sandbox shortcode/passkey with live ones
- Replace endpoints in your Daraja app to production (handled by `ENV` switch)
- Secure your server with HTTPS (use a real domain + TLS)
- Validate inputs, handle idempotency, and verify amounts match order totals

## 6) Plug into your e‑commerce site
- After you create an order, redirect or AJAX-post to `initiate_stk.php` with `phone` and `amount`
- Use the returned `CheckoutRequestID` to poll `query_status.php?checkout=...` or wait for the callback to mark the order as PAID
- **Always verify** the amount and `ResultCode === 0` before fulfilling the order

---
**Security tips**
- Never commit real keys to version control
- Use prepared statements (PDO here is prepared)
- Validate Kenyan numbers as `2547XXXXXXXX`
- Log and monitor callbacks
