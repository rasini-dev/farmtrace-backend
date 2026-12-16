# Put FarmLink online (for a demo or a pilot)

I cannot deploy it for you: it needs your own accounts. Everything below is ready to use.
Free plans, limits and prices change, so check each service before you rely on it.

## 1. The website (Next.js) on Vercel
1. Put the frontend folder on GitHub. Import it in Vercel.
2. Environment variable: NEXT_PUBLIC_API_URL = https://your-api-address/api
3. Deploy. Vercel gives you an https address.

## 2. The API (Laravel)
You need two things: somewhere that runs PHP, and a MySQL database.
- Database: any hosted MySQL (some providers have a free tier). Note the host, name, user and password.
- API host: any Docker host. Steps:
  1. Copy deploy/Dockerfile and deploy/deploy-start.sh into the api folder (next to artisan). Push the api folder to GitHub (vendor is ignored by Laravel, that is correct).
  2. Create a Docker web service from that repository.
  3. Set the variables listed in deploy/env.production.example. FRONTEND_URL must be exactly the Vercel address. APP_URL must be the API address (photo links use it).
  4. First deploy keeps SEED=true to load demo accounts, then change it to false.

## 3. Things to know
- Uploaded photos are saved on the server disk. On most free hosts the disk is wiped on every redeploy. For a real pilot move uploads to object storage (S3 compatible) later.
- Free hosts usually cannot run the WebSocket server (Reverb). The chat then falls back to refreshing every few seconds, which works fine.
- `php artisan serve` is fine for a demo, not for many users. For a real launch use PHP-FPM with Nginx, or Laravel Octane.
- Change the demo passwords and use REQUIRE_APPROVAL=true before real farmers register.

## 4. No hosting at all? Use a tunnel from your laptop
cloudflared tunnel --url http://localhost:8000   (or ngrok http 8000) gives a temporary public API address.
Do the same for the website with port 3000 and set FRONTEND_URL and NEXT_PUBLIC_API_URL to those addresses.
