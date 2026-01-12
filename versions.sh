#!/usr/bin/env bash
set -e

ROOT_DIR="$(cd "$(dirname "$0")" && pwd)"
APP_DIR="$ROOT_DIR/app"

echo "# Entorno de ejecución – LLM-SQL"
echo
echo "Generado el: $(date)"
echo

echo "## Sistema operativo"
uname -a || true
echo

echo "## PHP"
php -v || true
echo

echo "### Extensiones PHP cargadas"
php -m || true
echo

echo "## Composer"
composer -V || true
echo

echo "### Dependencias PHP (composer.lock)"
if [ -f "$APP_DIR/composer.lock" ]; then
  cd "$APP_DIR"
  composer show --locked || true
else
  echo "No existe composer.lock en app/"
fi
echo

PYTHON_BIN=$(command -v python3 || command -v python)

echo "## Python"
$PYTHON_BIN --version || true
which $PYTHON_BIN || true
$PYTHON_BIN -m pip --version || true
echo

echo "### Paquetes Python (pip freeze)"
$PYTHON_BIN -m pip freeze || true
echo


echo "## Redis"
redis-server --version || true
redis-cli --version || true
echo

echo "## Ollama"
ollama --version || true
echo
ollama list || true
echo

echo "## Cliente MySQL / MariaDB"
mysql --version || true
echo
