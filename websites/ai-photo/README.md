# Viber AI

The original AI Time Machine / Outfit Swap showcase is preserved as `site.php`. The current `index.php` is the user-supplied homepage, kept byte-for-byte and excluded from Git because it contains credentials.

## Run

```sh
php -S 127.0.0.1:8092 -t .
```

Open `/site.php` for the original showcase, with local CSS, JavaScript, WebP artwork, and Lucide icons. Its buttons switch between the two supplied artworks and open full-size previews. The supplied root homepage has its own external service dependencies and requires PHP cURL and JSON.

## Deployment

Live: https://viberai.online/ on `35.241.105.124`.

`/app` and `/app/` serve the current homepage through an internal Caddy mapping, preserving query parameters. Paths beneath `/app/` resolve against the same public files so relative assets continue to load. The original showcase remains at `/site.php`.

The independent PHP 8.4 / Apache service runs behind Caddy with automatic HTTPS. Server files live under `~/viberai-photo/releases/<commit>/public`. Only `index.php`, `site.php`, and `assets/` are served; encrypted packages, deployment scripts, transport keys, and screenshots are excluded. cURL and JSON are checked before traffic is switched.

Deployment source is the `codex/viberai-php-site` branch in the existing repository, using `.github/workflows/viberai-photo.yml`. The private homepage is encrypted with the destination server's public transport key using RSA-OAEP-SHA256 and AES-256-CBC with a separate HMAC-SHA256 key; the server verifies integrity and decrypts it outside the GitHub runner. No plaintext homepage credentials are committed. `deploy.sh` validates PHP, required extensions, the original showcase, and Caddy before switching the domain, retains previous routing for rollback, and does not prune Docker data.

The container health check uses `/site.php`, so it does not call the supplied homepage's external service every 30 seconds. Homepage source integrity is verified against the uploaded file's SHA-256.
