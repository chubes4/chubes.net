#!/usr/bin/env bash
#
# chubes-nightly-upgrade — keep chubes.net's infrastructure on its latest
# releases.
#
# The site code deploys from this repo (deploy.yml). Everything below has its
# own release cycle and is upgraded on the host instead, once a night, by
# chubes-nightly-upgrade.timer:
#
#   1. GitHub-release plugins (Intelligence, DocSync): install the latest
#      release zip when it is newer than the installed version. Rolled back
#      from a backup if the site or the plugin is unhealthy afterwards.
#   2. Sweatpants: fast-forward its checkout to origin/main, reinstall, restart.
#      Rolled back to the previous commit if the service doesn't come up.
#   3. wp-coding-agents: when its checkout is behind origin/main, start its own
#      upgrader (wp-coding-agents-upgrade start). That upgrades Homeboy (to the
#      version wp-coding-agents pins), Roadie, Pi, Data Machine and wp-codebox,
#      and restarts Roadie. It runs in its own systemd unit; its result is
#      reported on the next run.
#
# Roadie restarts end in-flight agent turns, so the run defers while any
# Roadie session has had activity in the last QUIET_MINUTES. The timer fires
# hourly through the night; the first quiet run does the work and later runs
# that night exit early.
#
# Usage: chubes-nightly-upgrade [--dry-run] [--force]
#   --dry-run  report what would change, change nothing
#   --force    skip the quiet check and the once-a-day guard
#
# Installed by deploy/host/install.sh. Source: chubes4/chubes.net.
set -Eeuo pipefail

export PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
export TMPDIR=/var/lib/datamachine/tmp
export HOME=/root

SITE=/var/www/chubes.net
SITE_URL=https://chubes.net
STATE_DIR=/var/lib/chubes-nightly-upgrade
BACKUP_DIR=/root/backups/nightly-upgrade
ROADIE_DB=/root/.roadie/discord-sessions.db
ROADIE=/usr/local/lib/wp-coding-agents/roadie/bin/roadie
WPCA_CHECKOUT=/opt/wp-coding-agents
WPCA_UPGRADE=/usr/local/sbin/wp-coding-agents-upgrade
WPCA_STATE=/var/lib/wp-coding-agents/self-upgrade.last
SWEATPANTS_DIR=/opt/sweatpants/sweatpants
SWEATPANTS_PIP=/opt/sweatpants/venv/bin/pip
SWEATPANTS_HEALTH=http://127.0.0.1:8420/docs
NOTIFY_CHANNEL=${CHUBES_UPGRADE_NOTIFY_CHANNEL:-1471183792227090704}
QUIET_MINUTES=${CHUBES_UPGRADE_QUIET_MINUTES:-30}

# slug  repo  release-asset
RELEASE_PLUGINS=(
	"intelligence chubes4/intelligence intelligence.zip"
	"docsync chubes4/docsync docsync.zip"
)

DRY_RUN=false
FORCE=false
for arg in "$@"; do
	case "$arg" in
		--dry-run) DRY_RUN=true ;;
		--force) FORCE=true ;;
		*) echo "unknown argument: $arg" >&2; exit 2 ;;
	esac
done

REPORT=()
FAILED=false
report() { REPORT+=("$1"); echo "$1"; }
fail() { FAILED=true; report "FAILED: $1"; }
wp_cli() { wp --allow-root --path="$SITE" --skip-themes "$@"; }

mkdir -p "$STATE_DIR" "$BACKUP_DIR" "$TMPDIR"
exec 9>"$STATE_DIR/lock"
flock -n 9 || { echo "another run holds the lock"; exit 0; }

today=$(date -u +%F)
if ! $FORCE && ! $DRY_RUN && [ "$(cat "$STATE_DIR/last-run" 2>/dev/null)" = "$today" ]; then
	echo "already ran today"
	exit 0
fi

# Defer while any Roadie session is active.
if ! $FORCE && [ -r "$ROADIE_DB" ]; then
	since=$(( ($(date +%s) - QUIET_MINUTES * 60) * 1000 ))
	busy=$(sqlite3 -readonly "$ROADIE_DB" "SELECT COUNT(DISTINCT session_id) FROM session_events WHERE timestamp > $since" 2>/dev/null || echo 0)
	if [ "${busy:-0}" -gt 0 ]; then
		echo "deferred: $busy Roadie session(s) active in the last ${QUIET_MINUTES}m"
		exit 0
	fi
fi

site_healthy() {
	local code
	code=$(curl -s -o /dev/null -w '%{http_code}' --max-time 30 "$SITE_URL/") || return 1
	[ "$code" = 200 ] && wp_cli eval 'echo "ok";' >/dev/null 2>&1
}

newer() { [ "$1" != "$2" ] && [ "$(printf '%s\n%s\n' "$1" "$2" | sort -V | tail -1)" = "$2" ]; }

# 1. GitHub-release plugins.
upgrade_release_plugin() {
	local slug=$1 repo=$2 asset=$3 dir installed latest owner work backup
	dir="$SITE/wp-content/plugins/$slug"
	installed=$(wp_cli plugin get "$slug" --field=version 2>/dev/null) || { fail "$slug: not installed"; return; }
	latest=$(gh release view -R "$repo" --json tagName -q .tagName 2>/dev/null) || { fail "$slug: cannot read releases of $repo"; return; }
	latest=${latest#v}
	newer "$installed" "$latest" || return 0
	if $DRY_RUN; then report "$slug: would upgrade $installed -> $latest"; return; fi

	work=$(mktemp -d)
	if ! gh release download "v$latest" -R "$repo" -p "$asset" -D "$work" >/dev/null 2>&1; then
		rm -rf "$work"; fail "$slug: download of $asset v$latest failed"; return
	fi
	owner=$(stat -c '%U:%G' "$dir")
	backup="$BACKUP_DIR/$slug-$installed-$(date -u +%Y%m%dT%H%M%SZ).tgz"
	tar czf "$backup" -C "$(dirname "$dir")" "$slug"

	if wp_cli plugin install "$work/$asset" --force >/dev/null 2>&1 \
		&& chown -R "$owner" "$dir" \
		&& wp_cli plugin is-active "$slug" \
		&& [ "$(wp_cli plugin get "$slug" --field=version 2>/dev/null)" = "$latest" ] \
		&& site_healthy; then
		report "$slug: $installed -> $latest"
	else
		rm -rf "$dir" && tar xzf "$backup" -C "$(dirname "$dir")"
		fail "$slug: upgrade to $latest unhealthy, restored $installed"
	fi
	rm -rf "$work"
}

# 2. Sweatpants.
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

# 3. wp-coding-agents (Homeboy, Roadie, Pi, Data Machine, wp-codebox).
# Sets WPCA_PENDING when its checkout is behind origin/main.
WPCA_PENDING=false
check_wp_coding_agents() {
	local head remote last
	last=$(cat "$WPCA_STATE" 2>/dev/null || true)
	if [ -n "$last" ] && [ "$last" != "$(cat "$STATE_DIR/wpca-reported" 2>/dev/null)" ]; then
		report "wp-coding-agents last upgrade: $last"
		$DRY_RUN || printf '%s' "$last" > "$STATE_DIR/wpca-reported"
	fi
	head=$(git -C "$WPCA_CHECKOUT" rev-parse HEAD)
	remote=$(git -C "$WPCA_CHECKOUT" ls-remote origin refs/heads/main | cut -f1)
	[ -n "$remote" ] || { fail "wp-coding-agents: cannot read origin/main"; return; }
	[ "$head" = "$remote" ] && return 0
	WPCA_PENDING=true
	if $DRY_RUN; then
		report "wp-coding-agents: would upgrade $(cat "$WPCA_CHECKOUT/VERSION") -> origin/main ${remote:0:7}"
	else
		report "wp-coding-agents: upgrading from $(cat "$WPCA_CHECKOUT/VERSION") to origin/main ${remote:0:7}; Roadie restarts when it finishes, result in the next report"
	fi
}

notify() {
	[ ${#REPORT[@]} -gt 0 ] || return 0
	$DRY_RUN && return 0
	local title="Nightly upgrade $today"
	$FAILED && title="$title: needs attention"
	local body
	body=$(printf '**%s**\n' "$title"; printf -- '- %s\n' "${REPORT[@]}")
	ROADIE_DATA_DIR=/root/.roadie "$ROADIE" send --notify-only -c "$NOTIFY_CHANNEL" -n "$title" -p "$body" >/dev/null 2>&1 \
		|| echo "could not post the report to Discord"
}

for entry in "${RELEASE_PLUGINS[@]}"; do
	# shellcheck disable=SC2086
	upgrade_release_plugin $entry
done
upgrade_sweatpants
check_wp_coding_agents

# Post before starting wp-coding-agents: it restarts Roadie.
notify
if $WPCA_PENDING && ! $DRY_RUN && ! "$WPCA_UPGRADE" start >/dev/null 2>&1; then
	REPORT=()
	fail "wp-coding-agents: upgrader refused to start (see: $WPCA_UPGRADE status)"
	notify
fi

$DRY_RUN || echo "$today" > "$STATE_DIR/last-run"
$FAILED && exit 1
exit 0
