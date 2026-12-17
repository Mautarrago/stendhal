#!/bin/sh
set -eu
umask 077
if ! grep -q ' /persist ' /proc/self/mountinfo; then
  echo 'Monte o volume persistente em /persist antes de iniciar.' >&2
  exit 1
fi
mkdir -p "$MIDIA_STORAGE" "$MIDIA_STORAGE/sessions"
chown www-data:www-data "$MIDIA_STORAGE" "$MIDIA_STORAGE/sessions"
chmod 700 "$MIDIA_STORAGE" "$MIDIA_STORAGE/sessions"
if [ -z "${MIDIA_SETUP_KEY:-}" ]; then
  KEYFILE="$MIDIA_STORAGE/setup.key"
  if [ ! -s "$KEYFILE" ]; then php -r 'echo bin2hex(random_bytes(24));' > "$KEYFILE"; chmod 600 "$KEYFILE"; fi
  MIDIA_SETUP_KEY=$(cat "$KEYFILE")
  if [ ! -s "$MIDIA_STORAGE/data.json" ]; then printf 'MídiaTV: chave temporária de instalação (guarde em segurança): %s\n' "$MIDIA_SETUP_KEY"; fi
fi
if [ "${#MIDIA_SETUP_KEY}" -lt 24 ]; then echo 'Chave de instalação inválida.' >&2; exit 1; fi
export MIDIA_SETUP_KEY
printf 'session.save_path="%s/sessions"\n' "$MIDIA_STORAGE" > /usr/local/etc/php/conf.d/midiatv-session.ini
exec apache2-foreground
