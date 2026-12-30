# syntax=docker/dockerfile:1.7
#
# TelMore (plain PHP 8.5 on FrankenPHP, calling the original Perl engine).
#
# Code is baked in and opcache never revalidates, so deploying means
# rebuilding. No database, volumes or secrets: the container keeps no state.

ARG PHP_VERSION=8.5.14
ARG FRANKENPHP_VERSION=1.14.3

FROM dunglas/frankenphp:${FRANKENPHP_VERSION}-php${PHP_VERSION}-trixie

# Caddy keeps small state files; /tmp is the only writable path at runtime.
ENV SERVER_PORT=8080 \
    XDG_CONFIG_HOME=/tmp/caddy/config \
    XDG_DATA_HOME=/tmp/caddy/data

WORKDIR /app

# The base image happens to contain Perl for its own build tools. TelMore needs
# the full package (JSON::PP, FindBin), so it is asked for by name.
RUN apt-get update \
 && apt-get install -y --no-install-recommends perl \
 && rm -rf /var/lib/apt/lists/*

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/Caddyfile /etc/frankenphp/Caddyfile

# Only public/ is served. The engine and the shared PHP sit beside it.
COPY common.php extensions.php ./
COPY engine ./engine
COPY public ./public

# Files stay root's, readable but not writable by the server's user, whatever
# the clone's umask. A syntax error or a missing Perl module fails the build.
RUN chmod -R a+rX,go-w /app /etc/frankenphp/Caddyfile /usr/local/etc/php/conf.d/zz-app.ini \
 && groupadd --system --gid 1000 app \
 && useradd --system --uid 1000 --gid app --home /app --shell /usr/sbin/nologin app \
 && find /app -name '*.php' -print0 | xargs -0 -n1 php -l \
 && perl engine/generate.pl noun puli 3 > /dev/null

USER app

EXPOSE 8080

# Goes through PHP and the Perl engine, so it fails when either does.
HEALTHCHECK --interval=30s --timeout=8s --start-period=20s --retries=5 \
    CMD curl -fsS -o /dev/null "http://127.0.0.1:${SERVER_PORT}/api.php?mode=noun&word=puli&class=3" || exit 1

CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
