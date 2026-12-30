#!/usr/bin/env bash
# >>> Instalar y activar las protecciones Apache de Saint Cine
set -euo pipefail

if [[ "$(id -u)" -ne 0 ]]; then
    echo "Ejecuta este script con sudo para instalar la configuración de Apache." >&2
    exit 1
fi

script_dir="$(cd -- "$(dirname -- "$0")" && pwd)"
source_conf="$script_dir/saintcine-security.conf"
target_conf="/etc/apache2/conf-available/saintcine-security.conf"
target_link="/etc/apache2/conf-enabled/saintcine-security.conf"
created_conf=0
created_link=0

if [[ -e "$target_conf" ]]; then
    if ! cmp -s "$source_conf" "$target_conf"; then
        echo "Ya existe una configuración saintcine-security distinta; no se sobrescribió." >&2
        exit 1
    fi
else
    install -m 0644 "$source_conf" "$target_conf"
    created_conf=1
fi

if [[ ! -e "$target_link" ]]; then
    if ! a2enconf saintcine-security; then
        [[ "$created_conf" -eq 1 ]] && rm -f "$target_conf"
        exit 1
    fi
    created_link=1
fi

if ! apache2ctl configtest; then
    if [[ "$created_link" -eq 1 ]]; then
        a2disconf saintcine-security || true
    fi
    if [[ "$created_conf" -eq 1 ]]; then
        rm -f "$target_conf"
    fi
    exit 1
fi

apache2ctl -k graceful
echo "Protecciones de Saint Cine cargadas. Comprueba los estados HTTP de .git, database, tests y documentos internos."
