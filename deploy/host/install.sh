#!/usr/bin/env bash
# Install the host-side pieces of chubes.net. Run as root from this directory:
#   sudo ./install.sh
set -euo pipefail
cd "$(dirname "$0")"

# Retired: replaced by .github/workflows/deploy-releases.yml.
if [ -f /etc/systemd/system/chubes-nightly-upgrade.timer ]; then
	systemctl disable --now chubes-nightly-upgrade.timer || true
	rm -f /etc/systemd/system/chubes-nightly-upgrade.{timer,service} /usr/local/sbin/chubes-nightly-upgrade
fi

install -m 0755 sweatpants-upgrade.sh /usr/local/sbin/sweatpants-upgrade
install -m 0644 sweatpants-upgrade.service /etc/systemd/system/sweatpants-upgrade.service
install -m 0644 sweatpants-upgrade.timer /etc/systemd/system/sweatpants-upgrade.timer
install -m 0644 homeboy-staging.tmpfiles.conf /etc/tmpfiles.d/homeboy-staging.conf

systemd-tmpfiles --create /etc/tmpfiles.d/homeboy-staging.conf
systemctl daemon-reload
systemctl enable --now sweatpants-upgrade.timer
systemctl list-timers sweatpants-upgrade.timer --no-pager
