#!/usr/bin/env bash
# Boot wrapper: sync image-baked code (custom plugin/theme, vendor/, pinned
# third-party plugins) into the persistent docroot volume, then run the stock
# WordPress entrypoint. Runs on every start so redeploys update code on a
# reused volume. Uploads and wp-config.php (salts) are never touched.
set -euo pipefail

docker-entrypoint.sh "$@" &
server_pid=$!

until [ -d /var/www/html/wp-content ]; do sleep 1; done
for path in plugins/derma-vault plugins/relevanssi plugins/two-factor themes/derma-vault; do
	rm -rf "/var/www/html/wp-content/${path:?}"
	cp -a "/opt/derma/wp-content/$path" "/var/www/html/wp-content/$path"
done
rm -rf /var/www/html/vendor
cp -a /opt/derma/vendor /var/www/html/vendor
chown -R www-data:www-data \
	/var/www/html/vendor \
	/var/www/html/wp-content/plugins/derma-vault \
	/var/www/html/wp-content/plugins/relevanssi \
	/var/www/html/wp-content/plugins/two-factor \
	/var/www/html/wp-content/themes/derma-vault

wait "$server_pid"
