#!/usr/bin/env bash
# seed-api.sh — наповнення Snj Laravel Shop через REST API (curl)
#
# Файли:
#   seed-api.sh    — цей скрипт (очистка + POST через curl)
#   seed-data.json — українські назви категорій і товарів (UTF-8)
#   seed-api.ps1   — те саме для Windows PowerShell
#
# Що робить:
#   1. DELETE — видаляє всі товари, потім усі категорії
#   2. POST   — створює 5 категорій з seed-data.json
#   3. POST   — створює 25 товарів (по 5 у кожній категорії)
#
# Запуск:
#   chmod +x seed-api.sh && ./seed-api.sh
#   BASE_URL=http://127.0.0.1:8000 ./seed-api.sh

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
BASE_URL="${BASE_URL:-}"
if [ -z "$BASE_URL" ] && [ -f "${SCRIPT_DIR}/.env" ]; then
  BASE_URL="$(grep -E '^APP_URL=' "${SCRIPT_DIR}/.env" | head -n1 | cut -d= -f2- | tr -d '"')"
fi
BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
DATA_FILE="${SCRIPT_DIR}/seed-data.json"
HDR=(-H "Content-Type: application/json" -H "Accept: application/json")

api() {
  local method="$1" path="$2"
  shift 2
  curl -s -X "$method" "${BASE_URL}${path}" "${HDR[@]}" "$@"
}

echo "Base URL: $BASE_URL"

echo ""
echo "[1/3] Deleting products..."
while true; do
  ids=$(api GET /api/products | jq -r '.data[].id')
  [ -z "$ids" ] && break
  for id in $ids; do
    api DELETE "/api/products/${id}" > /dev/null
    echo "  deleted product #${id}"
  done
done

echo ""
echo "[1/3] Deleting categories..."
for id in $(api GET /api/categories | jq -r '.data[].id'); do
  api DELETE "/api/categories/${id}" > /dev/null
  echo "  deleted category #${id}"
done

echo ""
echo "[2/3] Creating categories..."
declare -A CAT_IDS
while IFS= read -r row; do
  name=$(echo "$row" | jq -r '.name')
  slug=$(echo "$row" | jq -r '.slug')
  id=$(api POST /api/categories -d "{\"name\":$(echo "$name" | jq -Rs .),\"slug\":\"${slug}\"}" | jq -r '.data.id')
  CAT_IDS["$slug"]="$id"
  echo "  + ${name} (id=${id})"
done < <(jq -c '.categories[]' "$DATA_FILE")

echo ""
echo "[3/3] Creating products..."
while IFS= read -r row; do
  name=$(echo "$row" | jq -r '.name')
  sku=$(echo "$row" | jq -r '.sku')
  price=$(echo "$row" | jq -r '.price')
  cat_slug=$(echo "$row" | jq -r '.category')
  cat_id="${CAT_IDS[$cat_slug]}"
  api POST /api/products -d "$(jq -n \
    --arg name "$name" \
    --arg sku "$sku" \
    --argjson price "$price" \
    --argjson cat_id "$cat_id" \
    '{name:$name, sku:$sku, price:$price, is_active:true, category_id:$cat_id}')" > /dev/null
  echo "  + [${sku}] ${name}"
done < <(jq -c '.products[]' "$DATA_FILE")

echo ""
echo "--- Summary ---"
while IFS= read -r row; do
  id=$(echo "$row" | jq -r '.id')
  name=$(echo "$row" | jq -r '.name')
  count=$(api GET "/api/products?category_id=${id}" | jq -r '.meta.total')
  echo "  ${name}: ${count} products"
done < <(api GET /api/categories | jq -c '.data[]')

total=$(api GET /api/products | jq -r '.meta.total')
echo "Total products: ${total}"
