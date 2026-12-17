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
unset MIDIA_SETUP_KEY
su -s /bin/sh www-data -c 'MIDIA_STORAGE=/persist/midiatv php' <<'PHP'
<?php
declare(strict_types=1);
require '/var/www/html/lib.php';
db(function (&$d) {
    if (count($d['users']) !== 0) return;
    $i = id();
    $d['users'][$i] = [
        'id' => $i,
        'email' => 'admin@midiatv.local',
        'password' => '$2y$12$swR/3uKmREpCGqJhxVrqueDG2TcRIfRQpvLHJnu6ZNOlv0jjsFr.6',
        'role' => 'admin',
        'company' => null,
        'active' => true
    ];
}, true);
PHP
printf 'session.save_path="%s/sessions"\n' "$MIDIA_STORAGE" > /usr/local/etc/php/conf.d/midiatv-session.ini
exec apache2-foreground
