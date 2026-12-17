#!/usr/bin/env bash
# load <dump.sql|dump.sql.gz>
# Import a production dump into its own database (DUMP_DB) next to the local shop's. The local shop keeps running
# on its own data; nothing is stopped, rewritten or disabled, because no application ever connects to this copy.
# Afterwards: CE_DB=shopware_enrich ./enrich.sh extract
set -euo pipefail
source "$(dirname "$0")/../config.sh"
DUMP="${1:-}"
[[ -f "$DUMP" ]] || die "usage: enrich.sh load <dump.sql[.gz]>"
[[ "$DUMP_DB" =~ ^[a-z0-9_]+$ && "$DUMP_DB" != "$APP_DB" ]] || die "DUMP_DB must be a separate database"

cat_dump() { case "$DUMP" in *.gz) zcat -- "$DUMP" ;; *) cat -- "$DUMP" ;; esac; }
info "checking dump $(du -h "$DUMP" | cut -f1)"
[[ "$DUMP" != *.gz ]] || gzip -t "$DUMP" || die "not a valid gzip file"
[[ "$(cat_dump | tail -n 3 | grep -c "Dump completed")" -ge 1 ]] || die "dump looks truncated (no 'Dump completed' trailer)"
[[ "$(cat_dump | grep -a -c 'CREATE TABLE `product`')" -ge 1 ]] || die "no product table in the dump: is this a Shopware dump?"
# such a dump would choose its own database, possibly the local shop's
[[ "$(cat_dump | grep -a -c -i -E '^(USE |CREATE DATABASE|DROP DATABASE)' || true)" == 0 ]] || die "the dump selects a database itself: export only the shop database, without CREATE DATABASE/USE"

info "importing into '$DUMP_DB' (the local shop's '$APP_DB' is not touched)"
sql -e "DROP DATABASE IF EXISTS \`$DUMP_DB\`; CREATE DATABASE \`$DUMP_DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
cat_dump | sed -E '/enable the sandbox mode/d; s/DEFINER=`[^`]+`@`[^`]+`//g' | sql "$DUMP_DB"
sql "$DUMP_DB" -t -e "SELECT COUNT(*) products, MAX(created_at) newest_product FROM product"
info "done. Next: CE_DB=$DUMP_DB ./enrich.sh extract"
