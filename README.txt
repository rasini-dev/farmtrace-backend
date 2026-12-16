FARMLINK API (Laravel 11 + Sanctum + MySQL)

HOW TO RUN (Windows + Laragon)
1. Open Laragon and click "Start All".
2. Extract this zip (for example to C:\laragon\www\farmlink-backend).
3. Laragon > Terminal, then:   cd C:\laragon\www\farmlink-backend   and run:   setup.bat
   It downloads Laravel, copies the FarmLink code, creates the farmtrace database, tables and demo data.
   Needs internet and about 1 GB free disk space. Takes about 5 minutes.
4. Double-click start.bat and keep that window open. The API runs at http://localhost:8000
5. In the frontend folder set  NEXT_PUBLIC_API_URL=http://localhost:8000/api  in .env.local and run npm run dev.

DEMO LOGINS (password: password123)
  admin@farmtrace.test
  farmer3@farmtrace.test  (Green Farm)   farmer1@farmtrace.test (Sunny Valley)   farmer2@farmtrace.test (Hilltop)
  retailer@farmtrace.test (Fresh Mart)
You can also log in with the phone number, for example 0722223333.

OTHER FILES
  reset-db.bat  - wipe the database and load the demo data again
  overlay\      - the FarmLink code (models, controllers, routes, migrations, seeders, tests)
  Tests:  cd api  then  php artisan test   (uncomment the sqlite lines in phpunit.xml first)

OPTIONS (api\.env)
  REQUIRE_APPROVAL=true   new accounts stay Pending until an admin approves them
  FRONTEND_URL            the website address allowed by CORS (default http://localhost:3000)

WHAT THE API DOES
  Auth (email or phone), roles (farmer, retailer, admin), vegetable listings with photo and auto batch ID, requests and orders with stock locking,
  delivery details, payments (cash on delivery or bank transfer reference, confirmed by the farmer, no money is held), ratings, disputes,
  QR trace page data, alerts, admin approval, listing moderation, order cancel, announcements and an audit log.
  Still demo only in the website: chat, surplus listings and the farm map.

NOW CONNECTED TO THE API (live mode)
  Chat (polls every 4 seconds), surplus produce, the farm map (farm locations come from each farmer's registered district), and your buying preferences (saved per account).

SHOW IT ONLINE FOR FREE (for a viva or phone QR scans)
  Option 1 - tunnel from your laptop (no hosting account): install cloudflared or ngrok, then
      cloudflared tunnel --url http://localhost:8000      (gives a public https address for the API)
  Put that address plus /api in the frontend  .env.local  as NEXT_PUBLIC_API_URL, and set FRONTEND_URL in api\.env to your website address.
  Option 2 - Vercel for the website (free hobby plan). Set NEXT_PUBLIC_API_URL there. The API still needs somewhere that runs PHP and MySQL.
  Free plans and limits change, so check each service before you rely on it. Keep your laptop and the tunnel running during the demo.

REAL-TIME CHAT (WebSocket, optional but recommended)
  After setup.bat works, run setup-websocket.bat once. It installs Laravel Reverb, turns on broadcasting, and writes frontend-env-lines.txt.
  Copy those 4 lines into the frontend .env.local and restart npm run dev. start.bat then starts the API and the WebSocket server together.
  If you skip it, or it fails, chat still works and refreshes every few seconds.

PROFILE
  Profile page now saves to the account: name, phone, farm or shop name, district, photo, bank details for payments (farmers), and password change.

PUT IT ONLINE
  See DEPLOY.md (website on Vercel, API on any Docker host, free tunnel for demos). deploy\ has a Dockerfile and a production .env example.
