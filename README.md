<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
# ilabs360-backend-laravel-filament
# ilabs360server
# Laravel_Filament_Portfo

## Image uploads

Set `CLOUDINARY_CLOUD_NAME`, `CLOUDINARY_API_KEY`, and `CLOUDINARY_API_SECRET` in `.env`. Run
`php artisan config:clear` after changing them. The application stores the HTTPS URL returned
by Cloudinary, so the existing `CLOUDINARY_SECURE_URL` setting is optional.

Filament uploads image fields and rich-text attachments directly from the Laravel server to
Cloudinary when saving. Existing public-disk image fields still work and can be copied to
Cloudinary with the migration command below.

New uploads appear under section folders in the Cloudinary Media Library. Each blog post
has one folder under `blogs/` for its featured image and editor images. New posts use
a stable folder key, while older posts use `blog-<id>`. Run `php artisan migrate` before
creating new posts. The default `CLOUDINARY_FOLDER_MODE=dynamic` sets the Media Library
folder explicitly. For a legacy fixed-folder environment, set
`CLOUDINARY_FOLDER_MODE=fixed` and enable Auto-create folders in Cloudinary.

To copy images from the public disk:

```sh
php artisan images:migrate-to-cloudinary --dry-run
php artisan images:migrate-to-cloudinary
```

Run the migration where the portfolio database and its original public-disk files are
available. It updates each image field after upload and keeps the original files. Existing
image links embedded in rich text continue to use their stored URLs.

Deleting a record cleans up Cloudinary images it no longer references. Saving an edit
cleans up removed images after the save succeeds, including when an upload replaces an
existing image. Images shared with another record remain available. Failed cleanup
requests are sent to the configured queue for retry. Run `php artisan queue:work` to
process those retries with the database queue.

## Customer feedback API

Run `php artisan migrate` to add feedback photos and publication status to testimonials.

- `POST /api/testimonials` accepts multipart form data. Send `name`, `star` (1–5), and
  `description` (up to 5,000 characters). Optionally append up to six `images[]` files.
  Each photo can be up to 1 MiB and must be JPEG, PNG, WebP, or GIF.
- Send `Accept: application/json` and let the browser set the multipart boundary.
  A successful submission returns HTTP 201 with the testimonial ID and `status: pending`.
- `GET /api/testimonials` returns published testimonials, with photo URLs in `images`.
  Render the customer name and feedback as text. Use `sort=newest` (default), `sort=oldest`,
  `sort=highest_rated`, or `sort=lowest_rated`. Use `star=5` to filter by rating.
  Adding `page` or `per_page` enables pagination and includes `meta` in the response.
- In Filament, open **Testimonials**, filter by **Pending**, and switch on **Published**
  after reviewing the feedback and photos.

## Visitor chat: setup and React contract

1. Set `QUEUE_CONNECTION=database` (keep the jobs table on the same DB connection as chat so messages and notification jobs commit together). Keep a stable server-side `APP_KEY` for encrypted settings. Set `PORTFOLIO_URL=https://portfolio.example` for absolute links; the frontend paths assumed are /projects/{slug}, /blogs/{slug} and /about. Allow the React origin in the application's CORS configuration.
2. Run `php artisan migrate` and supervise `php artisan queue:work database` in production. Restart workers after deploying. Failed notifications retry with backoff up to eight attempts; inspect `php artisan queue:failed` and use `php artisan queue:retry <job-uuid>` after correcting a persistent failure.
3. Create a bot with Telegram's @BotFather (/newbot). Open the bot's private chat and send /start. Before registering a webhook, use the Bot API getUpdates method privately to find your message's from.id and chat.id. In Filament → Telegram Settings (admin only), save the bot token, both IDs, and a random webhook secret (e.g. output of `openssl rand -hex 32`). Neither secret belongs in React or public portfolio settings.
4. Register the publicly reachable HTTPS Laravel endpoint from a trusted terminal with the same values (placeholders below). Repeat when rotating the bot or secret. Check getWebhookInfo for delivery errors.

~~~sh
curl -X POST 'https://api.telegram.org/bot<BOT_TOKEN>/setWebhook' \
  --data-urlencode 'url=https://api.example/api/chat/telegram' \
  --data-urlencode 'secret_token=<WEBHOOK_SECRET>' \
  --data-urlencode 'allowed_updates=["message"]'
~~~

### React requests

Send `Accept: application/json` on every request and `Content-Type: application/json` for POST. Opening the widget makes no request. Render message text as text, not HTML.

| Action | Request | Example JSON response |
|---|---|---|
| First submit | POST /api/chat/conversations with `{"text":"Tell me about Atlas"}` | 201 `{"success":true,"data":{"conversation_id":"<uuid>","token":"<64-hex-secret>","message_id":1}}` |
| Follow-up | POST /api/chat/conversations/<uuid>/messages with `Authorization: Bearer <64-hex-secret>` and `{"text":"Is there a demo?"}` | 201 `{"success":true,"data":{"conversation_id":"<uuid>","message_id":3}}` |
| Poll | GET /api/chat/conversations/<uuid>/messages?after=1 with the same Authorization header | 200 `{"success":true,"data":[{"id":2,"sender":"assistant","text":"Atlas: A project tracker — https://portfolio.example/projects/atlas"},{"id":3,"sender":"visitor","text":"Is there a demo?"},{"id":4,"sender":"owner","text":"Yes, see the project page."}],"next_cursor":4}` |

Keep the token private; never put it in a URL. Begin polling at 0 for full history. Advance only to the returned next_cursor, not the last sent message ID. Results are ascending, at most 100; an empty page preserves the cursor. Store/deduplicate by message id. POST is not idempotent. Blank or over-2000-character messages and invalid cursors return 422; missing/wrong credentials or unknown conversations return 404. Respect 429 Retry-After (per-IP limits per minute: 10 starts, 20 follow-ups, 120 polls).

To verify with the real bot, start two website conversations, then use Telegram **Reply** on the older notification. Only that visitor should see the owner text. New messages from that visitor still notify you but get no automatic answer until you reply /resume to one of their notifications. Unthreaded messages are ignored.
