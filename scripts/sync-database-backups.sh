#!/usr/bin/env bash

# ============================================================
# SQLite adatbázismentések szinkronizálása a Contabo szerverről
#
# Normál futtatás:
#   ./scripts/sync-database-backups.sh
#   Új szerveroldali mentés + hiányzó mentések letöltése.
#
# Csak szinkronizáció:
#   ./scripts/sync-database-backups.sh --sync-only
#   Korábban elkészített mentések letöltése, új mentés nélkül.
#
# Súgó:
#   ./scripts/sync-database-backups.sh --help
#
# Célkönyvtár: database/backups/
# Meglévő mentéseket nem töröl és nem ír felül.
# ============================================================

set -euo pipefail

umask 077

# ============================================================

SSH_HOST="contabo"
REMOTE_PROJECT="/var/www/edzesek-release"

LOCAL_PROJECT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

LOCAL_BACKUPS="$LOCAL_PROJECT/database/backups"
REMOTE_BACKUPS="$REMOTE_PROJECT/database/backups"

# ============================================================

case "${1:-}" in
    "")
        echo "Új szerveroldali mentés készítése..."
        ssh "$SSH_HOST" "$REMOTE_PROJECT/scripts/backup-database.sh"
        ;;

    --sync-only)
        echo "Szinkronizálás új mentés készítése nélkül..."
        ;;

    --help|-h)
        echo "SQLite adatbázismentések szinkronizálása"
        echo
        echo "Használat:"
        echo "  $0              Új mentés és szinkronizáció"
        echo "  $0 --sync-only  Csak szinkronizáció"
        echo "  $0 --help       Súgó megjelenítése"
        exit 0
        ;;

    *)
        echo "Ismeretlen paraméter: $1" >&2
        echo "Használat: $0 [--sync-only|--help]" >&2
        exit 1
        ;;
esac

mkdir -p "$LOCAL_BACKUPS"

echo "Mentések szinkronizálása..."

rsync -av --ignore-existing \
    --include='database.sqlite.*' \
    --exclude='*' \
    "$SSH_HOST:$REMOTE_BACKUPS/" \
    "$LOCAL_BACKUPS/"

echo "Sikeres szinkronizáció."
