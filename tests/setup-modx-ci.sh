#!/usr/bin/env bash
set -euo pipefail
version="${1:?MODX version required}"
case "$version" in 2.8.10|3.2.5) ;; *) exit 2 ;; esac
site="$RUNNER_TEMP/modx-$version-pl"
curl --fail --location --retry 3 "https://modx.s3.amazonaws.com/releases/$version/modx-$version-pl.zip" -o "$RUNNER_TEMP/modx.zip"
unzip -tq "$RUNNER_TEMP/modx.zip"
unzip -q "$RUNNER_TEMP/modx.zip" -d "$RUNNER_TEMP"
test -d "$site/setup"
cat > "$RUNNER_TEMP/modx-config.xml" <<EOF
<modx>
  <database_type>mysql</database_type>
  <database_server>127.0.0.1:3306</database_server>
  <database>modx</database>
  <database_user>modx</database_user>
  <database_password>ci-modx</database_password>
  <database_connection_charset>utf8mb4</database_connection_charset>
  <database_charset>utf8mb4</database_charset>
  <database_collation>utf8mb4_general_ci</database_collation>
  <table_prefix>modx_</table_prefix>
  <http_host>127.0.0.1:8080</http_host>
  <https_port>443</https_port>
  <inplace>0</inplace>
  <unpacked>0</unpacked>
  <language>en</language>
  <cmsadmin>ci-admin</cmsadmin>
  <cmspassword>DisposableCiPassword987!</cmspassword>
  <cmsadminemail>ci@example.invalid</cmsadminemail>
  <core_path>$site/core/</core_path>
  <context_mgr_path>$site/manager/</context_mgr_path>
  <context_mgr_url>/manager/</context_mgr_url>
  <context_connectors_path>$site/connectors/</context_connectors_path>
  <context_connectors_url>/connectors/</context_connectors_url>
  <context_web_path>$site/</context_web_path>
  <context_web_url>/</context_web_url>
  <remove_setup_directory>0</remove_setup_directory>
</modx>
EOF
(cd "$site/setup" && php ./index.php --installmode=new --config="$RUNNER_TEMP/modx-config.xml")
test -f "$site/config.core.php"
test -s "$site/core/config/config.inc.php"
echo "MODX_SITE=$site" >> "$GITHUB_ENV"
