#!/usr/bin/env bash
set -e

ROOT_DIR="$(cd "$(dirname "$0")" && pwd)"
PROJECT_DIR="$ROOT_DIR"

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
if [ -f "$PROJECT_DIR/composer.lock" ]; then
  cd "$PROJECT_DIR"
  composer show --locked || true
else
  echo "No existe composer.lock en la raíz del proyecto."
fi
echo

echo "## Python"
python3 --version || true
which python3 || true
pip3 --version || true
echo

echo "### Paquetes Python (pip freeze)"
pip3 freeze || true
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
