#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SERVER_DIR="$ROOT_DIR/server"
CLIENT_DIR="$ROOT_DIR/client"

"$ROOT_DIR/scripts/mysql.sh" start

API_PID=""
CLIENT_PID=""

cleanup() {
    local exit_code=$?
    if [[ -n "$CLIENT_PID" ]]; then
        pkill -TERM -P "$CLIENT_PID" 2>/dev/null || true
        kill "$CLIENT_PID" 2>/dev/null || true
    fi
    if [[ -n "$API_PID" ]]; then
        pkill -TERM -P "$API_PID" 2>/dev/null || true
        kill "$API_PID" 2>/dev/null || true
    fi
    exit "$exit_code"
}

trap cleanup INT TERM EXIT

(
    cd "$SERVER_DIR"
    PHP_CLI_SERVER_WORKERS=4 exec php artisan serve --host=127.0.0.1 --port=5000
) &
API_PID=$!

(
    cd "$CLIENT_DIR"
    exec npm run dev
) &
CLIENT_PID=$!

echo ""
echo "HackMate Arena đang chạy:"
echo "  Client : http://localhost:5173"
echo "  API    : http://localhost:5000/api"
echo "  DB     : 127.0.0.1:3306 (hackmate)"
echo ""
echo "Nhấn Ctrl+C để dừng Laravel API và Vite (MySQL Docker vẫn giữ nguyên; dùng npm run db:stop để tắt DB)."

wait "$API_PID" "$CLIENT_PID"
