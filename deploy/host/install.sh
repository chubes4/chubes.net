#!/usr/bin/env bash
# Install the host-side pieces of chubes.net. Run as root from this directory:
#   sudo ./install.sh
set -euo pipefail
cd "$(dirname "$0")"

install -m 0755 chubes-nightly-upgrade.sh /usr/local/sbin/chubes-nightly-upgrade
install -m 0644 chubes-nightly-upgrade.service /etc/systemd/system/chubes-nightly-upgrade.service
install -m 0644 chubes-nightly-upgrade.timer /etc/systemd/system/chubes-nightly-upgrade.timer
install -m 0644 homeboy-staging.tmpfiles.conf /etc/tmpfiles.d/homeboy-staging.conf

systemd-tmpfiles --create /etc/tmpfiles.d/homeboy-staging.conf
systemctl daemon-reload
systemctl enable --now chubes-nightly-upgrade.timer
systemctl list-timers chubes-nightly-upgrade.timer --no-pager
