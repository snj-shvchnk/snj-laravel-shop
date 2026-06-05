# seed-api.ps1 — наповнення Snj Laravel Shop через REST API (Windows / PowerShell)
#
# Файли:
#   seed-api.ps1   — цей скрипт (очистка + POST через Invoke-RestMethod)
#   seed-data.json — українські назви категорій і товарів (UTF-8)
#   seed-api.sh    — те саме для Linux/macOS/Git Bash (curl + jq)
#
# Що робить:
#   1. DELETE — видаляє всі товари, потім усі категорії
#   2. POST   — створює 5 категорій з seed-data.json
#   3. POST   — створює 25 товарів (по 5 у кожній категорії)
#
# Запуск:
#   .\seed-api.ps1
#   .\seed-api.ps1 -BaseUrl "http://127.0.0.1:8000"

param(
    [string]$BaseUrl = ""
)

if (-not $BaseUrl) {
    $envFile = Join-Path $PSScriptRoot ".env"
    if (Test-Path $envFile) {
        $line = Select-String -Path $envFile -Pattern '^APP_URL=(.+)$' | Select-Object -First 1
        if ($line) {
            $BaseUrl = $line.Matches.Groups[1].Value.Trim().Trim('"').Trim("'")
        }
    }
    if (-not $BaseUrl) {
        $BaseUrl = "http://127.0.0.1:8000"
    }
}

$ErrorActionPreference = "Stop"
$headers = @{ "Accept" = "application/json" }
$dataPath = Join-Path $PSScriptRoot "seed-data.json"
$seed = Get-Content -Path $dataPath -Raw -Encoding UTF8 | ConvertFrom-Json

function Invoke-Api {
    param(
        [string]$Method,
        [string]$Uri,
        [string]$Body = $null
    )

    $params = @{
        Method      = $Method
        Uri         = $Uri
        Headers     = $headers
        ContentType = "application/json; charset=utf-8"
    }

    if ($Body) { $params.Body = $Body }

    return Invoke-RestMethod @params
}

Write-Host "Base URL: $BaseUrl"

Write-Host "`n[1/3] Deleting products..."
do {
    $page = Invoke-Api GET "$BaseUrl/api/products"
    foreach ($item in $page.data) {
        Invoke-Api DELETE "$BaseUrl/api/products/$($item.id)" | Out-Null
        Write-Host "  deleted product #$($item.id)"
    }
} while ($page.meta.current_page -lt $page.meta.last_page)

Write-Host "`n[1/3] Deleting categories..."
foreach ($item in (Invoke-Api GET "$BaseUrl/api/categories").data) {
    Invoke-Api DELETE "$BaseUrl/api/categories/$($item.id)" | Out-Null
    Write-Host "  deleted category #$($item.id)"
}

Write-Host "`n[2/3] Creating categories..."
$categoryIds = @{}
foreach ($cat in $seed.categories) {
    $body = (@{ name = $cat.name; slug = $cat.slug } | ConvertTo-Json -Compress)
    $created = Invoke-Api POST "$BaseUrl/api/categories" $body
    $categoryIds[$cat.slug] = $created.data.id
    Write-Host "  + $($cat.name) (id=$($created.data.id))"
}

Write-Host "`n[3/3] Creating products..."
foreach ($prod in $seed.products) {
    $payload = @{
        name        = $prod.name
        sku         = $prod.sku
        price       = [decimal]$prod.price
        is_active   = $true
        category_id = [int]$categoryIds[$prod.category]
    } | ConvertTo-Json -Compress

    Invoke-Api POST "$BaseUrl/api/products" $payload | Out-Null
    Write-Host "  + [$($prod.sku)] $($prod.name)"
}

Write-Host "`n--- Summary ---"
foreach ($cat in (Invoke-Api GET "$BaseUrl/api/categories").data) {
    $count = (Invoke-Api GET "$BaseUrl/api/products?category_id=$($cat.id)").meta.total
    Write-Host "  $($cat.name): $count products"
}
$total = (Invoke-Api GET "$BaseUrl/api/products").meta.total
Write-Host "Total products: $total"
