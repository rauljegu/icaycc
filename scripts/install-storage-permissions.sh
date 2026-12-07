#!/usr/bin/env bash
# Instalación única por servidor. Ejecutar como root.
set -Eeuo pipefail

if [[ "$EUID" -ne 0 ]]; then
    echo "Ejecuta como root: sudo bash $0 DOCUMENT_ROOT PHP_USER DEPLOY_USER" >&2
    exit 1
fi

if [[ $# -ne 3 ]]; then
    echo "Uso: $0 DOCUMENT_ROOT PHP_USER DEPLOY_USER" >&2
    exit 1
fi

DOCROOT="$(realpath -e "$1")"
PHP_USER="$2"
DEPLOY_USER="$3"
SOURCE_DIR="$(cd "$(dirname "$0")" && pwd)"
SOURCE_SCRIPT="$SOURCE_DIR/icaycc-storage-permissions"

[[ -d "$DOCROOT" ]] || { echo 'ERROR: DocumentRoot inexistente.' >&2; exit 1; }
id "$PHP_USER" >/dev/null 2>&1 || { echo "ERROR: no existe PHP_USER: $PHP_USER" >&2; exit 1; }
id "$DEPLOY_USER" >/dev/null 2>&1 || { echo "ERROR: no existe DEPLOY_USER: $DEPLOY_USER" >&2; exit 1; }
command -v setfacl >/dev/null || { echo 'ERROR: instala acl (setfacl).' >&2; exit 1; }
[[ -f "$DOCROOT/config/upload-directories.txt" ]] || {
    echo "ERROR: falta $DOCROOT/config/upload-directories.txt. Despliega primero el repositorio." >&2
    exit 1
}

install -d -o root -g root -m 0755 /etc/icaycc
printf '%s\n%s\n' "$DOCROOT" "$PHP_USER" > /etc/icaycc/storage.conf
chown root:root /etc/icaycc/storage.conf
chmod 0600 /etc/icaycc/storage.conf

install -o root -g root -m 0755 "$SOURCE_SCRIPT" /usr/local/sbin/icaycc-storage-permissions

SUDOERS_FILE="/etc/sudoers.d/icaycc-storage-permissions"
printf '%s ALL=(root) NOPASSWD: /usr/local/sbin/icaycc-storage-permissions\n' "$DEPLOY_USER" > "$SUDOERS_FILE"
chmod 0440 "$SUDOERS_FILE"
visudo -cf "$SUDOERS_FILE"

# Ejecutar la configuración inicial inmediatamente.
/usr/local/sbin/icaycc-storage-permissions

echo
echo "Instalación terminada para: $DOCROOT"
echo "Usuario PHP: $PHP_USER"
echo "Usuario de despliegue autorizado: $DEPLOY_USER"
