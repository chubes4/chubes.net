#!/usr/bin/env bash
#
# sweatpants-upgrade: keep Sweatpants on the tip of its main branch.
#
# Everything else on this host updates from GitHub Actions
# (.github/workflows/deploy-releases.yml). Sweatpants has no GitHub Releases
# to deploy, so it is the one piece updated here: once a night,
# sweatpants-upgrade.timer fast-forwards the checkout to origin/main,
# reinstalls it and restarts the service, and rolls back to the previous
# commit if the service doesn't come back.
#
# Usage: sweatpants-upgrade [--dry-run]
#
# Installed by deploy/host/install.sh. Source: chubes4/chubes.net.
set -Eeuo pipefail

export PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
export TMPDIR=/var/lib/datamachine/tmp
export HOME=/root

ROADIE=/usr/local/lib/wp-coding-agents/roadie/bin/roadie
NOTIFY_CHANNEL=${SWEATPANTS_UPGRADE_NOTIFY_CHANNEL:-1471183792227090704}

SWEATPANTS_DIR=/opt/sweatpants/sweatpants
SWEATPANTS_PIP=/opt/sweatpants/venv/bin/pip
SWEATPANTS_HEALTH=http://127.0.0.1:8420/docs

DRY_RUN=false
for arg in "$@"; do
	case "$arg" in
		--dry-run) DRY_RUN=true ;;
		*) echo "unknown argument: $arg" >&2; exit 2 ;;
	esac
done

REPORT=()
FAILED=false
report() { REPORT+=("$1"); echo "$1"; }
fail() { FAILED=true; report "FAILED: $1"; }

mkdir -p "$TMPDIR"

# Fast-forward, reinstall, restart; roll back on a failed health check.
upgrade_sweatpants() {
	local sp=(sudo -u sweatpants git -C "$SWEATPANTS_DIR") old new
	"${sp[@]}" fetch -q origin main 2>/dev/null || { fail "sweatpants: fetch failed"; return; }
	old=$("${sp[@]}" rev-parse HEAD)
	new=$("${sp[@]}" rev-parse origin/main)
	[ "$old" = "$new" ] && return 0
	if ! "${sp[@]}" merge-base --is-ancestor "$old" "$new"; then
		fail "sweatpants: checkout has diverged from origin/main, not touching it"; return
	fi
	if $DRY_RUN; then report "sweatpants: would update ${old:0:7} -> ${new:0:7} ($("${sp[@]}" rev-list --count "$old..$new") commits)"; return; fi

	sweatpants_up() {
		systemctl restart sweatpants.service || return 1
		for _ in $(seq 1 30); do
			[ "$(curl -s -o /dev/null -w '%{http_code}' "$SWEATPANTS_HEALTH")" = 200 ] && return 0
			sleep 2
		done
		return 1
	}
	if "${sp[@]}" merge -q --ff-only "$new" \
		&& sudo -u sweatpants "$SWEATPANTS_PIP" install -q -e "$SWEATPANTS_DIR" \
		&& sweatpants_up; then
		report "sweatpants: ${old:0:7} -> ${new:0:7}"
	else
		"${sp[@]}" reset -q --hard "$old"
		sudo -u sweatpants "$SWEATPANTS_PIP" install -q -e "$SWEATPANTS_DIR" || true
		sweatpants_up || true
		fail "sweatpants: update to ${new:0:7} failed, back on ${old:0:7}"
	fi
}

notify() {
	[ ${#REPORT[@]} -gt 0 ] || return 0
	$DRY_RUN && return 0
	local title="Sweatpants upgrade"
	$FAILED && title="$title: needs attention"
	local body
	body=$(printf '**%s**\n' "$title"; printf -- '- %s\n' "${REPORT[@]}")
	ROADIE_DATA_DIR=/root/.roadie "$ROADIE" send --notify-only -c "$NOTIFY_CHANNEL" -n "$title" -p "$body" >/dev/null 2>&1 \
		|| echo "could not post the report to Discord"
}

upgrade_sweatpants
notify
$FAILED && exit 1
exit 0
