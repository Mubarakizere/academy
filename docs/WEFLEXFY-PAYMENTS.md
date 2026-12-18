# Weflexfy Payments

The intake application checkout charges the saved course tuition amount in **RWF**. Students complete payment in the Weflexfy hosted checkout iframe; the available payment methods, including cards for international students, are controlled by the Weflexfy merchant account.

## Prices

The default course prices are:

- Lashes Artistry Masterclass: **350,000 RWF**
- Pro Makeup Artistry Masterclass: **450,000 RWF**

An admin can change these under **Admin → Course Prices**. Each new application stores a snapshot of the chosen course price and any promo discount; changing a course price does not change existing applications.

## Server configuration

Set these variables in the server environment. Keep the access key and secret key private and never place them in frontend JavaScript:

    WEFLEXFY_BASE_URL=https://api.weflexfy.com
    WEFLEXFY_ACCESS_KEY=your_access_key
    WEFLEXFY_SECRET_KEY=your_webhook_secret
    WEFLEXFY_TRANSFER_RECIPIENT=+250780000000
    WEFLEXFY_TRANSFER_PERCENTAGE=100

WEFLEXFY_TRANSFER_RECIPIENT must be the academy's Weflexfy recipient phone in international format. The single transfer is configured for 100% because the API requires transfer percentages to total 100. Influencer commissions remain tracked in the academy and are paid manually by an admin.

## Provider dashboard

1. Enable card payments for the merchant account so the hosted checkout can offer cards to international applicants.
2. Register the exact public webhook URL `https://academy.divahousebeauty.com/weflexfy/webhook` (HTTPS, no trailing slash — trailing slashes redirect with 301 and break POST delivery). (`/webhooks/weflexfy` is also kept as an alias.)
3. Use the app's Secret Key as WEFLEXFY_SECRET_KEY.
4. Make sure the provider signs webhook tokens with an HMAC JWT algorithm (HS256, HS384, or HS512); the receiver verifies the JWT before processing it.

The provider's guide lists the webhook secret but does not name its JWT algorithm. This implementation accepts only the HMAC algorithms above and rejects unsigned, expired, malformed, or otherwise signed tokens.

## Deployment

After applying the new payment table migration, clear cached Laravel configuration so the server reads its environment values:

    php artisan migrate --force
    php artisan config:clear

The payment attempt and transfer references are stored per application. The browser's iframe messages update only the page; the verified payment webhook is what marks an application paid.

## Automated GitHub Actions deployment

Pushes to `main` trigger `.github/workflows/deploy.yml`, which runs `WeflexfyPaymentTest`, builds frontend assets, syncs to the cPanel Laravel root over SSH while preserving `.env`, `storage/`, and live SQLite databases, and runs `php artisan migrate --force` and `php artisan optimize:clear`. Store `SSH_HOST`, `SSH_PORT`, `SSH_USERNAME`, `SSH_PRIVATE_KEY`, and `DEPLOY_PATH` under **Settings → Secrets and variables → Actions → Repository secrets**.
