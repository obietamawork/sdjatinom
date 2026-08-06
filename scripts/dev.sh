#!/usr/bin/env bash
set -euo pipefail

# ============================================
# SD Negeri 1 Jatinom — Development Scripts
# ============================================
# Usage: source scripts/dev.sh
# Then use: dev-start, dev-stop, dev-benchmark

dev-start() {
    echo "==> Starting app and database..."
    docker compose up -d app database
    echo "==> App: http://localhost:8080"
}

dev-stop() {
    echo "==> Stopping containers..."
    docker compose down
}

dev-restart() {
    dev-stop
    dev-start
}

dev-benchmark() {
    local url="${1:-http://localhost:8080/}"
    local count="${2:-10}"

    echo "==> Benchmark: $url ($count requests)"
    echo ""

    for i in $(seq 1 "$count"); do
        curl -o /dev/null -s -w "Request $i: status=%{http_code} ttfb=%{time_starttransfer}s total=%{time_total}s\n" "$url"
    done
}

dev-clear() {
    echo "==> Clearing Laravel cache..."
    docker compose exec -T app php artisan optimize:clear
}

dev-logs() {
    echo "==> Tailing app logs..."
    docker compose logs -f app
}

dev-shell() {
    echo "==> Opening shell in app container..."
    docker compose exec app bash
}

echo "SDN 1 Jatinom Development Scripts loaded."
echo "Available commands: dev-start, dev-stop, dev-restart, dev-benchmark, dev-clear, dev-logs, dev-shell"