#!/usr/bin/env bash
# Deploy the supplied private homepage and the independent original showcase.
set -euo pipefail
release_id=${1:?Release identifier required}
[[ "$release_id" =~ ^[a-f0-9]{40}$ ]] || exit 2
base="$HOME/viberai-photo"
release="$base/releases/$release_id"
caddy=rh-videoproduct-caddy-1
config=/opt/rh-videoproduct/Caddyfile
service="viberai-photo-${release_id:0:12}"
mkdir -p "$base/releases"
exec 9>"$base/deploy.lock"
flock -n 9 || { echo 'Another Viber AI deployment is active.'; exit 1; }
python3 "$release/homepage-transport.py" decrypt "$base/private-deploy/homepage.pem" \
    "$release/homepage.enc.json" "$release/public/index.php"
[[ -f "$release/public/index.php" ]] || { echo 'Missing website package.'; exit 1; }
[[ -f "$release/public/site.php" ]] || { echo 'Missing original showcase.'; exit 1; }
network=$(docker inspect --format '{{range $name, $net := .NetworkSettings.Networks}}{{$name}}{{"\n"}}{{end}}' "$caddy" | head -1)
[[ -n "$network" ]] || { echo 'Caddy network is unavailable.'; exit 1; }
old_service=''
[[ ! -f "$base/current-service" ]] || old_service=$(cat "$base/current-service")
candidate="$base/Caddyfile.candidate"
backup="$base/Caddyfile.before-$release_id"
sudo -n cp "$config" "$backup"
sudo -n chown "$(id -u):$(id -g)" "$backup"
python3 - "$backup" "$candidate" "$service" <<'PY'
import pathlib, re, sys
source, destination, service = sys.argv[1:]
text = pathlib.Path(source).read_text()
begin, end = '# BEGIN VIBERAI PHOTO', '# END VIBERAI PHOTO'
block = f'''{begin}
viberai.online {{
    encode zstd gzip
    header -Server
    handle /app {{
        rewrite * /index.php
        reverse_proxy {service}:80
    }}
    handle_path /app/* {{
        reverse_proxy {service}:80
    }}
    handle {{
        reverse_proxy {service}:80
    }}
}}
{end}'''
if begin in text:
    if text.count(begin) != 1 or text.count(end) != 1:
        raise SystemExit('Ambiguous Viber AI configuration; no changes applied.')
    text = re.sub(re.escape(begin) + r'.*?' + re.escape(end), lambda _: block, text, flags=re.S)
elif re.search(r'(?<![\w.-])viberai\.online(?![\w.-])', text):
    raise SystemExit('Domain already configured outside this deployment; no changes applied.')
else:
    text = text.rstrip() + '\n\n' + block + '\n'
pathlib.Path(destination).write_text(text)
PY
docker build --pull -t viberai-php-runtime:8.4-curl - < "$release/Dockerfile" > "$base/runtime-build.log" 2>&1 || { echo 'PHP runtime build failed.'; exit 1; }
created=0
applied=0
rollback() {
    code=$?
    if [[ $code -ne 0 ]]; then
        if [[ $applied -eq 1 ]]; then
            sudo -n tee "$config" < "$backup" >/dev/null
            docker exec "$caddy" caddy reload --config /etc/caddy/Caddyfile --adapter caddyfile >/dev/null 2>&1 || true
        fi
        [[ $created -eq 0 ]] || docker rm -f "$service" >/dev/null 2>&1 || true
        echo 'Viber AI deployment failed; previous routing retained.'
    fi
}
trap rollback EXIT
if ! docker inspect "$service" >/dev/null 2>&1; then
    docker run -d --name "$service" --network "$network" \
      --restart unless-stopped --memory 256m --cpus 0.5 \
      --read-only --tmpfs /tmp --tmpfs /var/run/apache2 --tmpfs /var/lock/apache2 \
      --log-opt max-size=2m --log-opt max-file=2 \
      --mount "type=bind,src=$release/public,dst=/var/www/html,readonly" \
      --health-cmd 'php -r '\''exit(str_contains(@file_get_contents("http://127.0.0.1/site.php") ?: "", "Viber AI") ? 0 : 1);'\''' \
      --health-interval 30s --health-timeout 5s --health-start-period 10s --health-retries 3 \
      viberai-php-runtime:8.4-curl >/dev/null
    created=1
fi
docker exec "$service" php -l /var/www/html/index.php >/dev/null
docker exec "$service" php -l /var/www/html/site.php >/dev/null
docker exec "$service" php -r 'exit(extension_loaded("curl") && extension_loaded("json") ? 0 : 1);'
ready=0
for attempt in $(seq 1 20); do
    if docker exec "$service" php -r 'exit(str_contains(@file_get_contents("http://127.0.0.1/site.php") ?: "", "Viber AI") ? 0 : 1);' >/dev/null 2>&1; then ready=1; break; fi
    sleep 1
done
[[ $ready -eq 1 ]] || { echo 'PHP health check failed.'; exit 1; }
docker exec -i "$caddy" caddy validate --config /dev/stdin --adapter caddyfile < "$candidate" > "$base/caddy-validation.log" 2>&1 || { echo 'Caddy validation failed.'; exit 1; }
applied=1
# Preserve the inode: Caddy has a single-file read-only bind mount.
sudo -n tee "$config" < "$candidate" >/dev/null
docker exec "$caddy" caddy reload --config /etc/caddy/Caddyfile --adapter caddyfile > "$base/caddy-reload.log" 2>&1
docker exec "$caddy" wget -q -O - "http://$service/site.php" > "$base/health.html"
python3 - "$base/health.html" <<'PY'
import pathlib, sys
html = pathlib.Path(sys.argv[1]).read_text()
assert '<title>Viber AI' in html and 'tab-outfit-swap' in html
assert '<?php' not in html
PY
printf '%s\n' "$service" > "$base/current-service"
ln -sfn "$release" "$base/current"
if [[ "$old_service" =~ ^viberai-photo-[a-f0-9]{12}$ && "$old_service" != "$service" ]]; then
    docker stop "$old_service" >/dev/null
fi
trap - EXIT
docker exec "$service" sha256sum /var/www/html/index.php | cut -d' ' -f1 | tr -d '\n'
echo ' homepage checksum verified on server.'
echo 'Supplied homepage deployed; original showcase available at /site.php.'
