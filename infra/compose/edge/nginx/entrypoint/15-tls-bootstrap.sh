#!/bin/sh
# Runs inside the nginx container before config templating.
# For each site group, point /etc/nginx/certs/<group>/ at the Let's Encrypt
# certificate if it has been issued, otherwise at the host-generated self-signed
# placeholder, so Nginx can always start and serve the ACME challenge.
set -eu
for group in prod staging; do
  dest="/etc/nginx/certs/$group"
  mkdir -p "$dest"
  le="/etc/letsencrypt/live/tolbazar-$group"
  if [ -s "$le/fullchain.pem" ] && [ -s "$le/privkey.pem" ]; then
    src_crt="$le/fullchain.pem"; src_key="$le/privkey.pem"; kind="letsencrypt"
  elif [ -s "/etc/nginx/selfsigned/$group.crt" ]; then
    src_crt="/etc/nginx/selfsigned/$group.crt"; src_key="/etc/nginx/selfsigned/$group.key"; kind="self-signed placeholder"
  else
    echo "15-tls-bootstrap: no certificate for '$group' (run infra/scripts/edge.sh up)" >&2
    exit 1
  fi
  ln -sf "$src_crt" "$dest/fullchain.pem"
  ln -sf "$src_key" "$dest/privkey.pem"
  echo "15-tls-bootstrap: $group -> $kind"
done
