#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
COMPOSE_FILE="$ROOT_DIR/docker-compose.yml"
ACTION="${1:-status}"

is_running() {
    local status
    status="$(docker compose -f "$COMPOSE_FILE" ps --status running --services 2>/dev/null || true)"
    grep -qx "mysql" <<<"$status"
}

case "$ACTION" in
    start)
        if ! docker compose -f "$COMPOSE_FILE" up -d mysql; then
            echo "Không thể khởi động MySQL Docker trên 127.0.0.1:3306." >&2
            echo "Gợi ý: kiểm tra xem container hoặc tiến trình nào đang chiếm cổng 3306 (ví dụ: docker ps / ss -tlnp | grep 3306)." >&2
            exit 1
        fi

        echo "Đang chờ MySQL 8.4 sẵn sàng trên 127.0.0.1:3306..."
        for ((i = 1; i <= 60; i++)); do
            if docker compose -f "$COMPOSE_FILE" exec -T -e MYSQL_PWD=root mysql mysqladmin ping -h 127.0.0.1 -u root >/dev/null 2>&1; then
                docker compose -f "$COMPOSE_FILE" exec -T -e MYSQL_PWD=root mysql mysql -u root < "$ROOT_DIR/scripts/init-db.sql"
                echo "MySQL 8.4 đã sẵn sàng trên 127.0.0.1:3306 (hackmate / hackmate_testing)."
                exit 0
            fi
            sleep 1
        done

        echo "MySQL không phản hồi ping trong 60 giây." >&2
        exit 1
        ;;
    stop)
        docker compose -f "$COMPOSE_FILE" stop mysql
        echo "Đã dừng MySQL Docker (hackmate-mysql)."
        ;;
    status)
        if is_running; then
            echo "MySQL Docker (hackmate-mysql) đang chạy trên 127.0.0.1:3306."
        else
            echo "MySQL Docker (hackmate-mysql) đang tắt."
        fi
        ;;
    *)
        echo "Cách dùng: $0 {start|stop|status}" >&2
        exit 1
        ;;
esac
