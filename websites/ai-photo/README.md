# Viber AI

Independent PHP showcase for the AI Time Machine and Outfit Swap reference artworks.

## Run

```sh
php -S 127.0.0.1:8092 -t .
```

The page renders via PHP, with local CSS, JavaScript, WebP artwork, and Lucide icons. It does not upload photographs or call generation APIs. Buttons switch between the two supplied artworks and open full-size previews.

## Deployment

Target: `viberai.online` on `35.241.105.124`. Run as an independent service behind Caddy; do not replace the NodeList application. Only publish this directory. No database or credentials are required by the page.
