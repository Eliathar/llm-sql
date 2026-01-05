#!/usr/bin/env bash
set -e

echo "=== OS ==="
uname -a || true
echo

echo "=== PHP ==="
php -v || true
echo
echo "=== PHP modules ==="
php -m || true
echo
echo "=== Composer ==="
composer -V || true
echo
echo "=== Composer locked deps ==="
composer show --locked 2>/dev/null || true
echo

echo "=== Python ==="
python --version || true
which python || true
pip --version || true
echo
echo "=== pip freeze ==="
pip freeze || true
echo

echo "=== Redis ==="
redis-server --version || true
redis-cli --version || true
echo

echo "=== Ollama ==="
ollama --version || true
echo
ollama list || true
echo

echo "=== MySQL/MariaDB client ==="
mysql --version || true
