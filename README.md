# Amka Creations: shop, POS, production

Laravel 13, PHP 8.3 or newer, MySQL (or SQLite). Runs at https://amka.therebirthofaqueen.com

- **Shop**: products, sizes, basket, orders by WhatsApp or email
- **POS** (`/admin/pos`): counter sales, cash / M-Pesa / card / bank, change, 80 mm receipts, barcode scanner
- **Orders**: new → confirmed → ready → completed, payments, delivery cost, cancel and restock
- **Production**: materials and suppliers → recipe → batch → stages → quality → finished stock, with real cost per piece
- **Trace**: type an order, batch or invoice number to follow a piece from raw material to customer
- **Designer hub** (`app/Support/Hub.php`): fashion designers who work at Amka, charged by the day, month or year. Amka's material they take leaves the normal stock and goes on their bill; material they bring is counted apart. Payments, balances and statements
- **Inventory**: tools, equipment and supplies. The team asks for items, the store desk logs who takes and returns them with a signature and a printable slip, and late returns show on the first screen. Raw materials and finished products keep their own stock under Production
- **Deliveries**: several items or materials received together, with the delivery note, invoice and receipt as photos or PDFs. The papers are private (`storage/app/private/papers`), and deliveries without papers are easy to find
- **Newsletter**: people subscribe in the shop footer; editors write (Summernote), admins send. `app/Support/Newsletters.php` sends in small groups while the page is open, within an hourly limit, and never twice to the same person. Every email has an unsubscribe link
- **Visitor insights** (`app/Support/Insights.php`): visitors, where they come from, products looked at, and how many order. No cookies; internet addresses are deleted once the town is known
- **Site settings**: shop details, orders, social links, logos, Google and receipts, for admins
- **Reports, Shop content, People** (admin, production, cashier, storekeeper, editor)
- **Blog**: posts written with Summernote (kept in `public/vendor/summernote`), with photos, drafts and dates. What is written is cleaned by `app/Support/Html.php` before it is saved
- **Editor**: writes the blog, and changes the shop's words and pictures, and product descriptions and photos. Never prices, stock, recipes, or where orders go

Setting it up: see INSTALL.md.

## On your PC

Needs PHP 8.3 or newer and Composer.

    git clone https://github.com/Eddnga/amka
    cd amka
    composer install
    composer local-setup
    php artisan serve

Shop: http://127.0.0.1:8000, dashboard: http://127.0.0.1:8000/admin

To start again with fresh sample data: `php artisan migrate:fresh`, then `php artisan db:seed --class=DemoSeeder`.

Sample sign-ins: admin@demo.test, production@demo.test, cashier@demo.test, store@demo.test, editor@demo.test, password `demo-password`.
To add only two sample blog posts to what you already have: `php artisan db:seed --class=BlogSeeder`.
The sample data refuses to load when APP_ENV=production.

Tests: `vendor/bin/phpunit`

## Where things are

- `app/Support/Stock.php`: the only place stock changes. Everything is a lot (a delivery or a finished batch), used oldest first.
- `app/Support/Production.php`: what happens to a batch. `app/Support/Orders.php`: orders and POS sales. `app/Support/Inventory.php`: every change in the store. `app/Support/Deliveries.php`: receiving goods and their papers.
- `app/Support/Content.php`: every text and setting in Shop content. Add a line there and it appears in the dashboard.
