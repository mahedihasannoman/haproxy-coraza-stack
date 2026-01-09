# HAProxy + Coraza (SPOE) + NGINX/PHP demo

A minimal stack showing HAProxy fronting an NGINX/PHP app with Coraza WAF plugged in via SPOE. Useful as a reproducible playground to see how HAProxy can offload request inspection to Coraza using the OWASP CRS.

## What you get
- HAProxy listens on `localhost:8000`, ships requests to Coraza over SPOE, then proxies to the app.
- Coraza runs the OWASP Core Rule Set with recommended settings.
- NGINX serves a tiny PHP page via php-fpm, echoing request details for inspection.

Flow: `client → HAProxy (SPOE) → Coraza → HAProxy → NGINX → php-fpm`.

## Stack
| Component | Role | Key config |
| --- | --- | --- |
| HAProxy | Front proxy; SPOE client | [haproxy/haproxy.cfg](haproxy/haproxy.cfg) and [haproxy/coraza-spoe.cfg](haproxy/coraza-spoe.cfg) |
| Coraza SPOA | WAF engine (SPOE server) | [coraza-spoe/Dockerfile](coraza-spoe/Dockerfile) and [coraza-spoe/coraza.yaml](coraza-spoe/coraza.yaml) |
| NGINX | Web server | [web/nginx.conf](web/nginx.conf) |
| php-fpm | App runtime | [php/Dockerfile](php/Dockerfile) |
| Sample app | Simple PHP info page | [web/index.php](web/index.php) |

## Prerequisites
- Docker and Docker Compose v2 (`docker compose`) or v1 (`docker-compose`).
- Internet access on first build (Coraza SPOA source is cloned and built from GitHub).

## Run it
```sh
# from the repo root
docker compose up -d   # or: docker-compose up -d
```

### Verify
- Open http://localhost:8000
- Or curl: `curl -i http://localhost:8000/`
- Inspect HAProxy logs to see WAF metadata:
  ```sh
  docker compose logs -f haproxy
  ```

If Coraza blocks, you will see a `403` or redirect depending on the action reported by the WAF.

### Example: blocked request
Try a request with a simple SQL injection payload (OWASP CRS will flag it):

```sh
# Should be blocked (403) by Coraza
curl -i "http://localhost:8000/?id=1' OR '1'='1"
```

Or test with a command injection-like string:
```sh
# Should be blocked
curl -i "http://localhost:8000/?cmd=cat%20/etc/passwd"
```

Check HAProxy logs to confirm the block:
```sh
docker compose logs haproxy | grep "waf-action"
```

You should see entries like:
```
... waf-id: 123456 spoa-error: 0 waf-action: deny
```

### Stop / clean
```sh
docker compose down
# add -v to drop named/anonymous volumes if you create any later
docker compose down -v
```

## Tuning and customization
- **WAF rules**: Edit [coraza-spoe/coraza.yaml](coraza-spoe/coraza.yaml). By default it includes `@coraza.conf-recommended`, `@crs-setup.conf.example`, and `@owasp_crs/*.conf` with `SecRuleEngine On`.
- **App name**: HAProxy sets `txn.coraza.app` to `sample_app` and the SPOE message sends `app=str(sample_app)`; keep these aligned if you rename the application in Coraza config.
- **HAProxy behavior**: In [haproxy/haproxy.cfg](haproxy/haproxy.cfg) you can see how responses are handled: redirect if action is `redirect`, `deny` with 403 if action is `deny`, `silent-drop` if `drop`, and `500` on SPOE errors. Logging includes WAF IDs, errors, and actions.
- **Ports**: Public entry is `8000` on the host mapped to HAProxy `:80`. Coraza SPOA listens on `:9000` internally.
- **Rebuild after config changes**: `docker compose build coraza-spoe haproxy` (Coraza image bakes the YAML into the image).

## Troubleshooting
- **Build fails fetching Coraza SPOA**: ensure outbound HTTPS access; the build stage clones `https://github.com/corazawaf/coraza-spoa`.
- **Seeing 500s from HAProxy**: the SPOE filter sets `txn.coraza.error` on failures; check HAProxy logs for `spoa-error` and Coraza logs via `docker compose logs -f coraza-spoe`.
- **Rules not applying**: confirm the app name in HAProxy matches `default_application` in [coraza-spoe/coraza.yaml](coraza-spoe/coraza.yaml).

## File map
- [docker-compose.yml](docker-compose.yml) — service wiring
- [haproxy/haproxy.cfg](haproxy/haproxy.cfg) — frontend/backend plus SPOE filter
- [haproxy/coraza-spoe.cfg](haproxy/coraza-spoe.cfg) — SPOE agent/group/message definitions
- [coraza-spoe/Dockerfile](coraza-spoe/Dockerfile) — builds and packages Coraza SPOA
- [coraza-spoe/coraza.yaml](coraza-spoe/coraza.yaml) — Coraza/CRS config
- [web/nginx.conf](web/nginx.conf) — NGINX server for the PHP app
- [web/index.php](web/index.php) — sample PHP page
- [php/Dockerfile](php/Dockerfile) — php-fpm base
