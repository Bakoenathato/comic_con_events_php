#!/usr/bin/env bash
set -euo pipefail

# Use system PHP, or fall back to MAMP's PHP binary on macOS if not in PATH
if command -v php >/dev/null 2>&1; then
    PHP_BIN="php"
elif [ -x "/Applications/MAMP/bin/php/php8.2.0/bin/php" ]; then
    PHP_BIN="/Applications/MAMP/bin/php/php8.2.0/bin/php"
else
    # Pick the newest PHP version installed inside MAMP
    PHP_BIN=$(ls -d /Applications/MAMP/bin/php/php*/bin/php 2>/dev/null | sort -V | tail -n 1 || true)
fi

if [ -z "${PHP_BIN:-}" ]; then
    echo "Error: PHP CLI not found. Add PHP to your PATH or update PHP_BIN in this script." >&2
    exit 1
fi

# Accept password as an argument, or prompt securely without echoing characters
if [ $# -ge 1 ]; then
    PLAIN_PASSWORD="$1"
else
    read -rsp "Enter password to hash: " PLAIN_PASSWORD
    echo ""
fi

if [ -z "$PLAIN_PASSWORD" ]; then
    echo "Error: Password cannot be empty." >&2
    exit 1
fi

# Generate bcrypt hash safely via environment variable (avoids shell escaping issues)
HASH=$(PLAIN_PASSWORD="$PLAIN_PASSWORD" "$PHP_BIN" -r 'echo password_hash(getenv("PLAIN_PASSWORD"), PASSWORD_BCRYPT);')

echo ""
echo "Bcrypt Hash:"
echo "$HASH"
echo ""
echo "SQL Seed Snippet:"
echo "INSERT INTO users (username, password_hash) VALUES ('new_user', '$HASH');"
