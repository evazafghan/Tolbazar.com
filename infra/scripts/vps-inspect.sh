#!/usr/bin/env bash
# TolBazar — VPS inspection (Phase 2, step 1). STRICTLY READ-ONLY.
# Changes nothing on the server. Prints hardware, OS, network and service facts
# needed to size and configure the stack. No secrets, keys or passwords are printed.
#
#   curl -fsSL <raw-url>/infra/scripts/vps-inspect.sh -o vps-inspect.sh   (or copy it)
#   sudo bash vps-inspect.sh | tee vps-inspect.txt
#
# Send vps-inspect.txt back to the development team.
set -u
export LC_ALL=C

section() { printf '\n===== %s =====\n' "$1"; }
have()    { command -v "$1" >/dev/null 2>&1; }
run()     { "$@" 2>&1 || true; }

section "TIMESTAMP"
date -u +%Y-%m-%dT%H:%M:%SZ
[[ $EUID -eq 0 ]] && echo "running as: root" || echo "running as: $(id -un) (some details need sudo)"

section "OPERATING SYSTEM"
run cat /etc/os-release
run uname -srmo
have systemd-detect-virt && echo "virtualization: $(systemd-detect-virt 2>/dev/null)"
have hostnamectl && run hostnamectl
echo "timezone: $(cat /etc/timezone 2>/dev/null || timedatectl show -p Timezone --value 2>/dev/null)"
have timedatectl && run timedatectl show -p NTPSynchronized

section "CPU"
run nproc
run lscpu | grep -E '^(Model name|CPU\(s\)|Thread|Core|Socket|Flags)' | sed 's/^Flags:.*\(avx2\).*/Flags: (avx2 present)/'
grep -q avx /proc/cpuinfo && echo "avx: yes" || echo "avx: no (affects some search engines)"

section "MEMORY"
run free -h
run swapon --show

section "STORAGE"
run df -hT -x tmpfs -x devtmpfs -x squashfs
run lsblk -o NAME,SIZE,TYPE,FSTYPE,MOUNTPOINT,ROTA
echo "(ROTA=0 → SSD/NVMe, ROTA=1 → spinning disk)"

section "NETWORK"
run ip -brief address
run ip route
echo "IPv6 global address present: $(ip -6 addr show scope global 2>/dev/null | grep -q inet6 && echo yes || echo no)"
run cat /etc/resolv.conf
echo "-- public IPv4 as seen externally --"
if have curl; then run curl -4 -fsS --max-time 5 https://ifconfig.me; echo; fi

section "LISTENING PORTS"
if have ss; then run ss -tulpn; else run netstat -tulpn; fi

section "FIREWALL"
have ufw && run ufw status verbose
have nft && run nft list ruleset | head -n 60
have iptables && run iptables -S | head -n 40

section "SSH CONFIGURATION (effective, non-secret)"
if have sshd; then
  run sshd -T | grep -Ei '^(port|permitrootlogin|passwordauthentication|kbdinteractiveauthentication|pubkeyauthentication|maxauthtries|allowusers|allowgroups) '
fi
echo "-- users with login shells --"
awk -F: '$7 !~ /(nologin|false)$/ {print $1" uid="$3" shell="$7}' /etc/passwd
echo "-- sudo/admin group members --"
run getent group sudo
run getent group wheel
echo "-- authorized_keys present (counts only) --"
for d in /root /home/*; do
  f="$d/.ssh/authorized_keys"; [[ -f $f ]] && echo "$f: $(grep -c . "$f") key(s)"
done

section "RUNNING SERVICES"
have systemctl && run systemctl list-units --type=service --state=running --no-pager --no-legend | awk '{print $1}'
echo "-- notable software --"
for b in docker podman nginx apache2 httpd mysql mariadb psql postgres redis-server php node cpanel plesk certbot fail2ban-client unattended-upgrade; do
  have "$b" && echo "$b: $(command -v "$b")"
done
have docker && run docker version --format 'docker server {{.Server.Version}}'
have docker && run docker ps --format '{{.Names}}  {{.Image}}  {{.Status}}'
[[ -d /usr/local/cpanel ]] && echo "cPanel detected"
[[ -d /usr/local/psa ]] && echo "Plesk detected"

section "PACKAGE UPDATES"
if have apt-get; then
  run apt-get -s upgrade | grep -E '^[0-9]+ upgraded'
  [[ -f /var/run/reboot-required ]] && echo "REBOOT REQUIRED" || echo "no reboot pending"
fi

section "LIMITS"
echo "open files (ulimit -n): $(ulimit -n)"
run sysctl net.core.somaxconn vm.overcommit_memory vm.swappiness fs.file-max

section "DONE"
echo "No changes were made to this server."
