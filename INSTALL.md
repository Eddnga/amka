# Putting the shop online

`amka-shop.zip` has the PHP packages already inside, so no Composer or terminal is needed on the server. To make it yourself
from this project (in PowerShell, in the project folder, after committing your changes):

    git archive --prefix=amka-shop/ -o ..\amka-build.zip HEAD
    Expand-Archive ..\amka-build.zip ..\amka-build
    cd ..\amka-build\amka-shop
    composer install --no-dev --optimize-autoloader
    cd ..
    tar -a -c -f ..\amka-shop.zip amka-shop

## 1. Point amka.therebirthofaqueen.com at the server

1. In the hosting panel where the shop will live, create the subdomain `amka.therebirthofaqueen.com`, and note the server's IP address.
2. The domain's DNS is at **Cloudflare**. There, under DNS, add one record: type **A**, name `amka`, value = that IP address.
   Start with the cloud **grey** (DNS only), turn on SSL for the subdomain in the hosting panel, and check the padlock works.
   Then the cloud can be made orange, with SSL/TLS set to **Full (strict)**. Never use "Flexible": it can loop.
3. Leave every other record as it is, above all the ones for email (MX, and TXT for SPF/DKIM).

## 2. Upload

1. Make a MySQL database and user in the hosting panel. Note the name, user and password.
2. Upload `amka-shop.zip` to your home folder (not inside `public_html`) and extract it. You get a folder `amka-shop`.
3. Set the subdomain's document root to `amka-shop/public`, with PHP 8.3 or newer.
   If the host can't change it, copy what is inside `amka-shop/public` (with the hidden `.htaccess`) into the subdomain's
   own folder, next to `amka-shop`. It finds the rest by itself.

## 3. Settings

Copy `amka-shop/.env.example` to `amka-shop/.env` and fill in:

- `APP_KEY`: on your PC run `php -r "echo 'base64:'.base64_encode(random_bytes(32));"`. Set it once and never change it.
- `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- `SETUP_TOKEN`: on your PC run `php -r "echo bin2hex(random_bytes(24));"`
- The mailbox details (`MAIL_...`), so orders arrive by email. If the host blocks mail ports (Chajio does), use
  `MAIL_MAILER=bridge` and put `bridge/mail-bridge.php` on the server where the mailbox lives, with the same key in both.

Keep these codes out of chats.

## 4. Switch it on

1. Open `https://amka.therebirthofaqueen.com/setup/YOUR-SETUP-TOKEN`.
2. Press **Set up / update the database**, then create the first admin.
3. Empty `SETUP_TOKEN=` in `.env`. The setup page disappears.
4. Sign in at `/admin`.

## 5. First things to do in the dashboard

1. **Site settings**: check the WhatsApp number and the order email under Orders and contact, press **Send a test email**, then send yourself a test order.
   Under **Site settings → Newsletter**, set how many emails an hour your hosting allows.
2. **People**: add a cashier, a storekeeper and someone for production, each with their own sign-in.
3. **Materials**: add suppliers and materials, and receive what is in the store today.
4. **Products**: add each product with a photo, price and recipe. For pieces already made, use Stock → Correct → "Already had these".
5. **Designer hub, Prices**: add what you charge designers for a day, a month and a year.
6. Before opening, cancel the test order.

## 6. Link it from therebirthofaqueen.com

On the main website, change these to `https://amka.therebirthofaqueen.com`:

- Social Enterprises page: the "Buy or partner with Amka" button
- Footer: "Shop our enterprises" (it goes to the empty /shop page now)
- The old `/shop` page: redirect it to the new address

## Updating later

Keep `.env`, `public/uploads` and `storage` on the server: they hold the settings, photos, delivery papers and logs. Replace `app`, `bootstrap/app.php`, `config`,
`database/migrations`, `resources`, `routes`, `vendor` and `public/css`, `js`, `fonts`, `images`, `vendor`. Then set `SETUP_TOKEN` again and press
the database button.

## Backups

Every week at least: export the MySQL database in the hosting panel, and download `public/uploads` and `storage/app/private` (the delivery papers).

## Check after going live

- `https://amka.therebirthofaqueen.com/.env` must say Forbidden or Not found.
- `/setup/anything` must say not found.
- `APP_DEBUG=false` and `APP_ENV=production` in `.env`.
