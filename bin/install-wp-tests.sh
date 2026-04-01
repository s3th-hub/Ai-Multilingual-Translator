#!/usr/bin/env bash
# bin/install-wp-tests.sh
# Sets up the WordPress PHPUnit test library.
#
# Usage:
#   bash bin/install-wp-tests.sh wordpress_test root root localhost latest
#
# Arguments:
#   $1 DB name   (default: wordpress_test)
#   $2 DB user   (default: root)
#   $3 DB pass   (default: root)
#   $4 DB host   (default: localhost)
#   $5 WP ver    (default: latest)

set -e

DB_NAME="${1:-wordpress_test}"
DB_USER="${2:-root}"
DB_PASS="${3:-root}"
DB_HOST="${4:-localhost}"
WP_VERSION="${5:-latest}"

WP_TESTS_DIR="${WP_TESTS_DIR:-/tmp/wordpress-tests-lib}"
WP_CORE_DIR="${WP_CORE_DIR:-/tmp/wordpress}"

download() {
    if command -v curl &>/dev/null; then
        curl -s "$1" >"$2"
    elif command -v wget &>/dev/null; then
        wget -nv -O "$2" "$1"
    fi
}

# ── Resolve WP version ───────────────────────────────────────────────────
if [ "$WP_VERSION" = "latest" ]; then
    LATEST=$(curl -s https://api.wordpress.org/core/version-check/1.7/ | grep '"version"' | head -1 | sed 's/[^0-9.]//g')
    WP_VERSION="$LATEST"
fi

echo "Installing WordPress $WP_VERSION test suite…"

# ── Download WP core ─────────────────────────────────────────────────────
if [ ! -d "$WP_CORE_DIR" ]; then
    mkdir -p "$WP_CORE_DIR"
    download "https://wordpress.org/wordpress-${WP_VERSION}.tar.gz" /tmp/wp.tar.gz
    tar --strip-components=1 -zxf /tmp/wp.tar.gz -C "$WP_CORE_DIR"
fi

# ── Download test suite ──────────────────────────────────────────────────
if [ ! -d "$WP_TESTS_DIR" ]; then
    mkdir -p "$WP_TESTS_DIR"
    svn co --quiet "https://develop.svn.wordpress.org/tags/${WP_VERSION}/tests/phpunit/includes/" "$WP_TESTS_DIR/includes" 2>/dev/null || \
    svn co --quiet "https://develop.svn.wordpress.org/trunk/tests/phpunit/includes/" "$WP_TESTS_DIR/includes"
    svn co --quiet "https://develop.svn.wordpress.org/tags/${WP_VERSION}/tests/phpunit/data/" "$WP_TESTS_DIR/data" 2>/dev/null || true
fi

# ── Write wp-tests-config.php ────────────────────────────────────────────
cat >"$WP_TESTS_DIR/wp-tests-config.php" <<CONFIG
<?php
define( 'ABSPATH',        '${WP_CORE_DIR}/' );
define( 'WP_DEFAULT_THEME', 'default' );

define( 'DB_NAME',   '${DB_NAME}' );
define( 'DB_USER',   '${DB_USER}' );
define( 'DB_PASSWORD', '${DB_PASS}' );
define( 'DB_HOST',   '${DB_HOST}' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

\$table_prefix = 'wptests_';
define( 'WP_TESTS_DOMAIN', 'localhost' );
define( 'WP_TESTS_EMAIL',  'admin@example.com' );
define( 'WP_TESTS_TITLE',  'Test Blog' );
define( 'WP_PHP_BINARY',   'php' );
define( 'WPLANG', '' );
CONFIG

# ── Create test database ─────────────────────────────────────────────────
mysqladmin create "$DB_NAME" --user="$DB_USER" --password="$DB_PASS" --host="$DB_HOST" 2>/dev/null || true

echo "✅ Done. Run: WP_TESTS_DIR=${WP_TESTS_DIR} vendor/bin/phpunit"
