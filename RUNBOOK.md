# TelMore runbook

## What runs where

| Piece | Where |
|---|---|
| Public address | `https://sirius.dbmi.pitt.edu/TelMore/` |
| Container | `telmore` (Compose project `telmore`, image `telmore:latest`), 127.0.0.1:52025 |
| Inside it | FrankenPHP 1.14 / PHP 8.5 serving `public/`, which runs `engine/generate.pl` with Debian's Perl 5.40 for every word |
| TLS, routing, rate limit | The host's nginx (`deploy/`). The prefix is stripped; the site's links are all relative |

There is no database, volume, secret or `.env`. The container can be deleted
and recreated at any time without losing anything.

## Deploying

```sh
docker image tag telmore:latest telmore:previous      # for rollback
docker compose build --pull
docker compose up -d
docker compose ps                                     # healthy within 30 s
python3 tests/smoke.py http://127.0.0.1:52025/
python3 tests/smoke.py https://sirius.dbmi.pitt.edu/TelMore/
```

- Code is baked into the image and opcache never revalidates: changing code
  means rebuilding.
- The smoke test makes about as many requests as nginx's burst allows (30).
  Run twice in a row through nginx, it can meet a 429; wait ten seconds.
- **Rollback**: `docker image tag telmore:previous telmore:latest`, then
  `docker compose up -d`.

### Updating PHP, FrankenPHP and Perl

These are the only dependencies. PHP and FrankenPHP are pinned at the top of
the `Dockerfile`; change them there after a security release and deploy. Perl
comes from Debian 13, and only a rebuild without the cache picks up its fixes:
`docker compose build --pull --no-cache`.

## nginx

First time only, as root. `deploy/nginx-upstream.conf` and
`deploy/nginx-locations.conf` hold the lines and say where each goes. Back up
the files you change first, then:

```sh
nginx -t && systemctl reload nginx
```

`/TelMore/telmore.zip` and `/TelMore/TelMoreWeb.tar` are older downloads in
the host's document root. They have their own `location =` rules, because
`/TelMore/` would otherwise send them to the container. So does
`TelMore-research.zip`.

**To take the site down**: restore the nginx files, `nginx -t`, reload,
then `docker compose down`.

## Limits

| Limit | Where |
|---|---|
| 6 requests a second per address, bursts of 30 (429 after) | nginx, shared with the other sites on the host |
| 16 KiB per request (413) | nginx and `docker/Caddyfile`; `public/batch.php` checks too |
| 10 words per batch (400) | `public/batch.php` |
| 5 s per word (500) | `common.php` |
| 8 requests at once, the rest wait | `num_threads` in `docker/Caddyfile` |
| 1 CPU, 256 MB, 128 processes | `docker-compose.yml` |

A full batch can take up to 50 s, inside nginx's 60 s.

## When something is wrong

| Symptom | Look at |
|---|---|
| 502 from nginx | `docker compose ps`, `docker compose logs --tail=50` |
| Container unhealthy | The check generates one noun, so PHP or Perl failed: `docker compose exec telmore perl engine/generate.pl noun puli 3` |
| "Generation failed" (500) | The app does not log the reason. Run the same word as above, with `noun <word> <class>` or `verb <word>` |
| `frankenphp: Operation not permitted` at startup | `cap_add: NET_BIND_SERVICE` was removed from `docker-compose.yml` |
| A new file in `public/` is a 404 | The image was not rebuilt |

## Working on the code

- `engine/lib_*` are the published 2006 files. Do not edit or reformat them.
- The PHP is formatted with Pint (`pint.json`); TelMore has no Composer, so
  run it from another project's `vendor/bin/pint`.
- The order of the fields inside each JSON row changes from call to call
  (Perl's hash order). Compare API output as data, not as text.
