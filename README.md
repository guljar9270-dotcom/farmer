# Farmer PDF API — Vercel Setup

Clean, Vercel-ready package generated from `farmerpdfmain (2).zip`.

## What Was Cleaned & Added
- **Removed suspicious/unsafe files:** All duplicate `File_upload.php`, `File_upload copy.php`, `autoload_sign.php`, `sign.php`, and `.env` files were removed.
- **Added Vercel entrypoint (`api/index.php`):** Sets `K_PATH_CACHE` to `/tmp/` (writable on Vercel) and routes to `print_api.php` from the project root so all `statelogo/` and PNG paths work without modification.
- **Added config files:** `vercel.json`, `api/php.ini`, `composer.json`, `.vercelignore`, and `.gitignore`.

## Deploy to Vercel (CLI)
```bash
npm i -g vercel
vercel login
vercel --prod
```

## Deploy via GitHub
1. Push this extracted folder to a new **private** GitHub repository.
2. Import the repository on [vercel.com/new](https://vercel.com/new).
3. If your `.env` had any API keys or database credentials, add them in **Settings → Environment Variables** on Vercel.
4. Click **Deploy**.
