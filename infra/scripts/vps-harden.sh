#!/usr/bin/env bash
# TolBazar — Ubuntu VPS baseline hardening + Docker install (Phase 2).
#
# SAFE BY DEFAULT: without --apply it only prints what it would do.
# Idempotent: re-running converges to the same state.
#
# Usage (as root, on Ubuntu 22.04/24.04):
#   bash vps-harden.sh --deploy-user tolbazar --pubkey-file /root/tolbazar_deploy.pub            # dry run
#   bash vps-harden.sh --deploy-user tolbazar --pubkey-file /root/tolbazar_deploy.pub --apply    # do it
#
# Options:
#   --ssh-port N           SSH port to allow and configure (default: 22)
#   --keep-password-auth   do not disable SSH password login (NOT recommended)
#   --swap-gb N            swap size if none exists (default: auto)
#
# LOCKOUT PROTECTION: password/root SSH login is disabled only after the deploy
# user's key is installed and `sshd -t` validates. Keep your current SSH session
# open and test a NEW login as the deploy user before closing it.
set -euo pipefail

APPLY=0; DEPLOY_USER=""; PUBKEY_FILE=""; SSH_PORT=22; KEEP_PW=0; SWAP_GB=""
while [[ $# -gt 0 ]]; do
  case "$1" in
    --apply) APPLY=1 ;;
    --deploy-user) DEPLOY_USER="$2"; shift ;;
    --pubkey-file) PUBKEY_FILE="$2"; shift ;;
    --ssh-port) SSH_PORT="$2"; shift ;;
    --keep-password-auth) KEEP_PW=1 ;;
    --swap-gb) SWAP_GB="$2"; shift ;;
    -h|--help) sed -n '2,20p' "$0"; exit 0 ;;
    *) echo "unknown option: $1" >&2; exit 2 ;;
  esac
  shift
done

die()  { echo "ERROR: $*" >&2; exit 1; }
step() { printf '\n==> %s\n' "$*"; }
run()  { if [[ $APPLY -eq 1 ]]; then "$@"; else printf '    [dry-run] %s\n' "$*"; fi; }
write_file() { # write_file <path> <mode> ; content on stdin
  local path="$1" mode="$2" tmp; tmp="$(mktemp)"; cat >"$tmp"
  if [[ -f "$path" ]] && cmp -s "$tmp" "$path"; then echo "    unchanged: $path"; rm -f "$tmp"; return; fi
  if [[ $APPLY -eq 1 ]]; then install -m "$mode" "$tmp" "$path"; echo "    wrote: $path"; else echo "    [dry-run] write $path:"; sed 's/^/      | /' "$tmp"; fi
  rm -f "$tmp"
}

[[ $EUID -eq 0 ]] || die "run as root"
[[ -n "$DEPLOY_USER" && "$DEPLOY_USER" =~ ^[a-z_][a-z0-9_-]{0,31}$ ]] || die "--deploy-user is required (lowercase name)"
[[ -n "$PUBKEY_FILE" && -s "$PUBKEY_FILE" ]] || die "--pubkey-file must point to the deploy user's PUBLIC key"
grep -Eq '^(ssh-ed25519|ecdsa-sha2-nistp(256|384|521)|ssh-rsa) ' "$PUBKEY_FILE" || die "$PUBKEY_FILE does not look like an SSH public key"
[[ "$SSH_PORT" =~ ^[0-9]+$ && $SSH_PORT -ge 1 && $SSH_PORT -le 65535 ]] || die "invalid --ssh-port"
. /etc/os-release
[[ "$ID" == "ubuntu" ]] || die "this script supports Ubuntu only (found: $ID)"
case "$VERSION_ID" in 22.04|24.04) ;; *) echo "WARNING: untested Ubuntu $VERSION_ID" ;; esac
[[ $APPLY -eq 1 ]] && echo "MODE: APPLY" || echo "MODE: DRY RUN (add --apply to make changes)"
export DEBIAN_FRONTEND=noninteractive

step "1. System packages"
run apt-get update -q
run apt-get -y -q upgrade
run apt-get -y -q install ca-certificates curl gnupg ufw fail2ban unattended-upgrades \
    apt-listchanges age rclone jq chrony logrotate

step "2. Time & timezone (servers run in UTC; apps display Asia/Kabul)"
run timedatectl set-timezone UTC
run systemctl enable --now chrony

step "3. Deploy user '$DEPLOY_USER'"
if id "$DEPLOY_USER" >/dev/null 2>&1; then echo "    exists"; else run adduser --disabled-password --gecos "" "$DEPLOY_USER"; fi
run usermod -aG sudo "$DEPLOY_USER"
run install -d -m 700 -o "$DEPLOY_USER" -g "$DEPLOY_USER" "/home/$DEPLOY_USER/.ssh"
AUTH="/home/$DEPLOY_USER/.ssh/authorized_keys"
if [[ -f "$AUTH" ]] && grep -qxF "$(cat "$PUBKEY_FILE")" "$AUTH"; then echo "    key already authorized"
else run sh -c "cat '$PUBKEY_FILE' >> '$AUTH' && chown $DEPLOY_USER:$DEPLOY_USER '$AUTH' && chmod 600 '$AUTH'"; fi
echo "$DEPLOY_USER ALL=(ALL) NOPASSWD:ALL" | write_file "/etc/sudoers.d/90-$DEPLOY_USER" 0440
[[ $APPLY -eq 1 ]] && { visudo -cf "/etc/sudoers.d/90-$DEPLOY_USER" >/dev/null || die "sudoers validation failed"; }

step "4. Firewall (UFW): deny inbound except SSH, HTTP, HTTPS (before touching SSH)"
run ufw default deny incoming
run ufw default allow outgoing
run ufw allow "$SSH_PORT/tcp" comment ssh
if [[ "$SSH_PORT" != 22 ]]; then
  run ufw allow 22/tcp comment ssh-transition
  echo "    Port 22 stays open until you confirm the new port works; then run: ufw delete allow 22/tcp"
fi
run ufw allow 80/tcp comment http
run ufw allow 443/tcp comment https
run ufw --force enable
echo "    NOTE: Docker-published ports bypass UFW. The stack publishes ONLY nginx 80/443;"
echo "          PostgreSQL, Redis and Meilisearch are never published (internal networks)."

step "5. SSH hardening"
PW="no"; [[ $KEEP_PW -eq 1 ]] && PW="yes"
write_file /etc/ssh/sshd_config.d/10-tolbazar.conf 0644 <<EOF
# Managed by TolBazar vps-harden.sh
Port $SSH_PORT
PermitRootLogin no
PasswordAuthentication $PW
KbdInteractiveAuthentication no
PubkeyAuthentication yes
MaxAuthTries 3
LoginGraceTime 30
X11Forwarding no
AllowAgentForwarding no
ClientAliveInterval 300
ClientAliveCountMax 2
AllowUsers $DEPLOY_USER
EOF
if [[ $APPLY -eq 1 ]]; then
  [[ -s "$AUTH" ]] || die "refusing to restrict SSH: $AUTH is empty"
  sshd -t || die "sshd config invalid — NOT reloading (fix and re-run)"
  if systemctl is-active --quiet ssh.socket; then
    # Ubuntu 24.04 socket activation: the listening port comes from the socket unit.
    systemctl daemon-reload
    systemctl restart ssh.socket
  fi
  systemctl reload ssh 2>/dev/null || systemctl restart ssh 2>/dev/null || systemctl reload sshd
  echo "    sshd reloaded. KEEP THIS SESSION OPEN and test: ssh -p $SSH_PORT $DEPLOY_USER@<server-ip>"
fi

step "6. fail2ban (SSH brute force)"
write_file /etc/fail2ban/jail.d/tolbazar.conf 0644 <<EOF
[sshd]
enabled  = true
port     = $SSH_PORT
maxretry = 5
findtime = 10m
bantime  = 1h
EOF
run systemctl enable --now fail2ban
run systemctl restart fail2ban

step "7. Automatic security updates"
write_file /etc/apt/apt.conf.d/20auto-upgrades 0644 <<'EOF'
APT::Periodic::Update-Package-Lists "1";
APT::Periodic::Unattended-Upgrade "1";
APT::Periodic::AutocleanInterval "7";
EOF
write_file /etc/apt/apt.conf.d/52tolbazar-unattended 0644 <<'EOF'
Unattended-Upgrade::Allowed-Origins { "${distro_id}:${distro_codename}-security"; };
Unattended-Upgrade::Automatic-Reboot "false";
EOF

step "8. Swap (protects PostgreSQL from OOM kills on small VPS)"
if [[ -n "$(swapon --show --noheadings)" ]]; then echo "    swap already present"
else
  MEM_GB=$(( ($(awk '/MemTotal/{print $2}' /proc/meminfo) + 1048575) / 1048576 ))
  [[ -z "$SWAP_GB" ]] && SWAP_GB=$(( MEM_GB <= 4 ? MEM_GB : 4 ))
  run fallocate -l "${SWAP_GB}G" /swapfile
  run chmod 600 /swapfile
  run mkswap /swapfile
  run swapon /swapfile
  grep -q '^/swapfile ' /etc/fstab || run sh -c "echo '/swapfile none swap sw 0 0' >> /etc/fstab"
fi

step "9. Kernel settings"
write_file /etc/sysctl.d/90-tolbazar.conf 0644 <<'EOF'
vm.swappiness = 10
vm.overcommit_memory = 1
net.core.somaxconn = 4096
net.ipv4.tcp_max_syn_backlog = 4096
fs.file-max = 1048576
EOF
run sysctl --system

step "10. Docker Engine + Compose plugin (official repository)"
if command -v docker >/dev/null 2>&1; then echo "    docker present: $(docker --version)"
else
  run install -m 0755 -d /etc/apt/keyrings
  run sh -c "curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc && chmod a+r /etc/apt/keyrings/docker.asc"
  echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu $VERSION_CODENAME stable" \
    | write_file /etc/apt/sources.list.d/docker.list 0644
  run apt-get update -q
  run apt-get -y -q install docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
fi
write_file /etc/docker/daemon.json 0644 <<'EOF'
{
  "log-driver": "json-file",
  "log-opts": { "max-size": "20m", "max-file": "5" },
  "live-restore": true,
  "no-new-privileges": true
}
EOF
run systemctl enable --now docker
run systemctl restart docker
run usermod -aG docker "$DEPLOY_USER"

step "11. Application directories"
run install -d -m 750 -o "$DEPLOY_USER" -g "$DEPLOY_USER" /opt/tolbazar /var/backups/tolbazar
run install -d -m 750 -o root -g "$DEPLOY_USER" /etc/tolbazar

step "DONE"
[[ $APPLY -eq 1 ]] && echo "Hardening applied. Reboot if /var/run/reboot-required exists." || echo "Dry run complete. Review the plan above, then re-run with --apply."
