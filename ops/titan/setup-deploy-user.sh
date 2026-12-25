#!/usr/bin/env bash
#
# Prepares Titan for Spark deploys by a restricted account. Run it as root on
# Titan. docs/Guides/Deployment.md gives the order of the steps.
#
#   setup-deploy-user.sh install '<public key>'  Create the account and install spark-release.
#   setup-deploy-user.sh switch                  Give the account the release directories.
#   setup-deploy-user.sh rollback                Give them back to the previous owner.

set -euo pipefail

readonly DEPLOY_USER=spark-deploy
readonly PREVIOUS_USER=will
readonly DEPLOY_PATH=/srv/spark
readonly HELPER=/usr/local/sbin/spark-release
readonly SUDOERS=/etc/sudoers.d/spark-release
# Every host path the Spark containers can write to (titan/spark/compose.yaml in cronxco/universe).
readonly CONTAINER_PATHS=(/srv/spark /srv/caddy)

here=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)

die() {
    echo "error: $1" >&2
    exit 1
}

# Only the directories Deployer writes to. The shared .env and storage keep their owners.
give_releases_to() {
    chown -h "$1" "$DEPLOY_PATH" "$DEPLOY_PATH/releases"
    chown -hR "$1" "$DEPLOY_PATH/.dep"
}

# Deployed code runs as root in the containers, so it could leave a setuid program or a disk
# device in a shared directory for the deploy account to use on the host. Make the host ignore both.
block_setuid_and_devices() {
    local path options
    for path in "${CONTAINER_PATHS[@]}"; do
        [[ -d $path && ! -L $path ]] || die "$path is not a directory"
        if ! findmnt --mountpoint "$path" >/dev/null; then
            grep -qE "^[^#]*[[:space:]]${path}[[:space:]]" /etc/fstab ||
                printf '%s %s none bind,nosuid,nodev 0 0\n' "$path" "$path" >>/etc/fstab
            mount "$path"
        fi
        options=",$(findmnt -n -o OPTIONS --mountpoint "$path" | tail -n 1),"
        [[ $options == *,nosuid,* && $options == *,nodev,* ]] ||
            die "$path must be mounted with nosuid and nodev; check /etc/fstab"
    done
}

install_account() {
    local public_key=$1 home sshd_config scratch
    [[ $public_key =~ ^ssh-ed25519\ [A-Za-z0-9+/=]+(\ [A-Za-z0-9@._-]+)?$ ]] ||
        die "pass the new ssh-ed25519 public key in quotes"

    block_setuid_and_devices

    id "$DEPLOY_USER" >/dev/null 2>&1 || useradd --create-home --shell /bin/bash "$DEPLOY_USER"
    home=$(getent passwd "$DEPLOY_USER" | cut -d: -f6)
    install -d -m 700 -o "$DEPLOY_USER" -g "$DEPLOY_USER" "$home/.ssh"
    printf 'restrict %s\n' "$public_key" >"$home/.ssh/authorized_keys"
    chown "$DEPLOY_USER:$DEPLOY_USER" "$home/.ssh/authorized_keys"
    chmod 600 "$home/.ssh/authorized_keys"

    install -m 755 -o root -g root "$here/spark-release" "$HELPER"

    # The previous user keeps access so deploys work before and after the switch.
    scratch=$(mktemp)
    printf '%s ALL=(root) NOPASSWD: %s\n' "$DEPLOY_USER" "$HELPER" "$PREVIOUS_USER" "$HELPER" >"$scratch"
    visudo -cf "$scratch" >/dev/null || die "generated sudoers file is invalid"
    install -m 440 -o root -g root "$scratch" "$SUDOERS"
    rm -f "$scratch"

    echo "Installed. $DEPLOY_USER belongs to: $(id -nG "$DEPLOY_USER")"

    sshd_config=$(sshd -T 2>/dev/null | grep -Ei '^(allowusers|allowgroups) ' || true)
    if [[ -n $sshd_config ]]; then
        echo "SSH limits who may log in. Check that these settings admit $DEPLOY_USER:"
        echo "$sshd_config"
    fi

    echo "Host key to store in GitHub as TITAN_KNOWN_HOSTS (replace HOST and PORT with the deploy address):"
    awk '{ print "[HOST]:PORT " $1 " " $2 }' /etc/ssh/ssh_host_ed25519_key.pub
}

switch_owner() {
    id "$DEPLOY_USER" >/dev/null 2>&1 || die "run install first"
    [[ ! -e $DEPLOY_PATH/.dep/deploy.lock ]] || die "a deploy is running"
    give_releases_to "$DEPLOY_USER"

    if ! runuser -u "$DEPLOY_USER" -- test -f "$DEPLOY_PATH/shared/.env" ||
        ! runuser -u "$DEPLOY_USER" -- test -d "$DEPLOY_PATH/shared/storage/logs"; then
        give_releases_to "$PREVIOUS_USER"
        die "$DEPLOY_USER cannot reach $DEPLOY_PATH/shared; ownership was put back"
    fi
    echo "$DEPLOY_USER now owns the release directories."
}

[[ $EUID -eq 0 ]] || die "run this as root"

case "${1:-}" in
    install) install_account "${2:-}" ;;
    switch) switch_owner ;;
    rollback)
        give_releases_to "$PREVIOUS_USER"
        echo "$PREVIOUS_USER owns the release directories again."
        ;;
    *) die "usage: $0 install '<public key>' | switch | rollback" ;;
esac
