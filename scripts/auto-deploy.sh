#!/bin/sh
# Run "sh scripts/auto-deploy.sh setup" once, then schedule "run" in cPanel.
set -eu
cd "$(dirname "$0")/.."
state="$HOME/.midnight-invoice-deploy"
key="$state/github"
remote=git@github.com:rawahnugud/midnight-travel-invoices.git

if [ "${1:-}" = setup ]; then
    umask 077
    mkdir -p "$state"
    chmod 700 "$state"
    if [ ! -e "$key" ] && [ ! -e "$key.pub" ]; then
        ssh-keygen -q -t ed25519 -N '' -C 'midnight-invoices-cpanel' -f "$key"
    fi
    test -s "$key" && test -s "$key.pub" || { echo 'Incomplete key pair. Check the deployment directory.' >&2; exit 1; }
    # GitHub's published Ed25519 host key, separate from user SSH settings.
    echo 'github.com ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIOMqqnkVzrm0SdG6UOoqKLsabgH5C9okWi0dh2l9GKJl' > "$state/known_hosts"
    printf '%s\n' "$PATH" > "$state/path"
    echo 'Add this public key to the invoice repository as a read-only deploy key:'
    cat "$key.pub"
    exit 0
fi

case "${1:-}" in
    run|retry) ;;
    *) echo 'Usage: sh scripts/auto-deploy.sh setup|run|retry' >&2; exit 2 ;;
esac
test -s "$key" || { echo 'Run setup first.' >&2; exit 1; }
# Cron typically has a shorter PATH than the cPanel terminal.
export PATH="$(cat "$state/path")"
exec 9>"$state/lock"
flock -n 9 || exit 1
if [ -e "$state/pending" ] && [ "$1" != retry ]; then
    echo 'Deployment paused. Check the last error before running retry.' >&2
    exit 1
fi
test "$(git symbolic-ref --short HEAD)" = main || { echo 'Expected main.' >&2; exit 1; }
test -z "$(git status --porcelain --untracked-files=no)" || { echo 'Tracked files have local changes.' >&2; exit 1; }
export GIT_SSH_COMMAND="ssh -F /dev/null -i '$key' -o IdentitiesOnly=yes -o BatchMode=yes -o ConnectTimeout=15 -o StrictHostKeyChecking=yes -o UserKnownHostsFile='$state/known_hosts' -o GlobalKnownHostsFile=/dev/null"
git fetch --quiet --no-tags "$remote" refs/heads/main:refs/midnight/invoice-main
target=$(git rev-parse refs/midnight/invoice-main)
git merge-base --is-ancestor HEAD "$target" || { echo 'Cannot fast-forward to GitHub main.' >&2; exit 1; }
if [ "$(git rev-parse HEAD)" = "$target" ] && [ "$(cat "$state/deployed" 2>/dev/null || true)" = "$target" ]; then
    exit 0
fi
for tool in php composer; do command -v "$tool" >/dev/null || { echo "Missing $tool in PATH." >&2; exit 1; }; done
echo "$target" > "$state/pending"
git merge --ff-only "$target"
sh scripts/update-cpanel.sh
mv "$state/pending" "$state/deployed"
echo "Deployed $target"
