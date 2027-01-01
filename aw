#!/usr/bin/env bash
# aw | Tsubasa terminal menu
aw_menu() {
  set -u
  set -o pipefail
  umask 077
  local home=/opt/anonway-tsubasa unit=anonway-tsubasa.service
  local service="/etc/systemd/system/$unit" shortcut=/usr/local/bin/aw
  local cyan='' green='' reset='' yellow='' state choice
  if [[ -t 1 && -z ${NO_COLOR:-} ]]; then
    cyan=$'\e[1;36m'; green=$'\e[1;32m'; yellow=$'\e[1;33m'; reset=$'\e[0m'
  fi
  ask() {
    local answer
    read -rp "$1 [y/N] " answer && [[ $answer == [yY] ]]
  }
  ipv4() {
    local octet
    [[ $1 =~ ^([0-9]{1,3}\.){3}[0-9]{1,3}$ ]] || return 1
    for octet in ${1//./ }; do (( 10#$octet <= 255 )) || return 1; done
  }
  status() {
    if [[ ! -f $service ]]; then state='未安装'
    elif systemctl is-active --quiet "$unit"; then state="${green}运行中${reset}"
    else state="${yellow}未运行${reset}"; fi
  }
  show_menu() {
    printf '\n%s  AW  /  Tsubasa     %s%s\n' "$cyan" "$state" "$reset"
    printf '  ──────────────────────────────────────\n'
    local fec_state=关
    if [[ -f $service ]] && grep -Eq '^ExecStart=.* -fec(=true)?( |$)' "$service"; then fec_state=开; fi
    local installed='未检测到'
    if [[ -x $home/tsubasa-tun && -f $service ]]; then
      installed=$("$home/tsubasa-tun" -version 2>/dev/null | awk '$1=="tsubasa-tun" && $2 ~ /^[0-9]+[.][0-9]+$/ {print $2;exit}') || installed=''
    fi
    printf '  已安装  %-12s  菜单目标  314.67\n' "${installed:-未知}"
    printf '  UDP 15300    Streams + Multi    FEC %s\n\n' "$fec_state"
    printf '  %s1%s  安装服务         %s2%s  显示节点链接\n' "$cyan" "$reset" "$cyan" "$reset"
    printf '  %s3%s  手机扫码         %s4%s  运行状态\n' "$cyan" "$reset" "$cyan" "$reset"
    printf '  5  启动或重启       6  停止服务\n'
    printf '  7  最近日志         8  保存本地命令 aw\n'
    printf '  9  升级 / 切换模式  10 回滚到升级前\n'
    printf '  11 切换 FEC 纠错（增加流量）\n'
    printf '  0  退出\n  ──────────────────────────────────────\n'
  }
  save_menu() (
    set -e
    if [[ -e $shortcut || -L $shortcut ]]; then
      grep -qxF '# aw | Tsubasa terminal menu' "$shortcut" || { echo '已有其他 aw 命令，未覆盖。'; exit 1; }
    elif command -v aw >/dev/null; then
      echo '已有其他 aw 命令，未覆盖。'; exit 1
    fi
    mkdir -p /usr/local/bin
    tmp=$(mktemp /usr/local/bin/.aw.XXXXXX) || exit 1
    trap 'rm -f -- "$tmp"' EXIT
    {
      printf '%s\n' '#!/usr/bin/env bash' '# aw | Tsubasa terminal menu'
      declare -f aw_menu
      printf '%s\n' 'aw_menu "$@"'
    } > "$tmp"
    bash -n "$tmp" || exit 1
    chmod 755 "$tmp"
    mv -fT "$tmp" "$shortcut" || exit 1
    echo '已保存。下次输入 aw 即可。'
  )
  node() (
    set -e
    [[ -r $home/password.env ]] || { echo '未找到节点，请先安装服务。'; exit 1; }
    key=$(sed -n 's/^TSUBASA_PASSWORD=//p' "$home/password.env")
    [[ $key =~ ^[A-Za-z0-9._~-]+$ ]] || { echo '密码格式不兼容，请检查 password.env。'; exit 1; }
    name='HK-Tsubasa'
    [[ ! -s $home/node-name ]] || name=$(<"$home/node-name")
    [[ $name =~ ^[A-Za-z0-9._~-]+$ ]] || name=HK-Tsubasa
    ip=$(ip -4 route get 1.1.1.1 | awk '{for(i=1;i<NF;i++) if($i=="src"){print $(i+1);exit}}') || ip=''
    if [[ -n ${SSH_CONNECTION:-} ]]; then
      read -r _ _ localip _ <<< "$SSH_CONNECTION"
      if ipv4 "$localip"; then ip=$localip; fi
    fi
    read -rp "  VPS 公网 IPv4（回车使用 $ip） " addr
    addr=${addr:-$ip}
    ipv4 "$addr" || { echo 'IPv4 地址无效。'; exit 1; }
    link="tsubasa://$key@$addr:15300#$name"
    echo '  含节点密码，请勿截图分享。'
    if [[ $1 == qr ]]; then
      if ! command -v qrencode >/dev/null; then
        ask '安装本地二维码工具 qrencode？' || exit 0
        apt-get update -qq
        apt-get install -y -qq qrencode
      fi
      printf %s "$link" | qrencode -t ANSIUTF8 -m 2
    else
      printf '\n%s\n\n' "$link"
    fi
  )
  fetch_release() {
    local pkg=tsubasa-314.67-linux-amd64
    curl -fLsS --retry 2 --connect-timeout 10 --max-time 150 -o "$tmp/ts.tgz" "https://github.com/AFK-in-RL/tsubasa/releases/download/v314.67/$pkg.tar.gz"
    echo "a439c6a53f8eefae12d12689581eded398e61914ad8ba9dae3129459c531b96b  $tmp/ts.tgz" | sha256sum -c -
    tar -xzf "$tmp/ts.tgz" -C "$tmp" --strip-components=1 "$pkg/tsubasa-tun"
    chmod 755 "$tmp/tsubasa-tun"
    "$tmp/tsubasa-tun" -version | grep -F 'tsubasa-tun 314.67 '
  }
  choose_transport() {
    transport=udp
    if [[ ${1:-} == auto ]]; then
      if ! ask '当前启用了 FakeTCP。改成仅 UDP？'; then transport=auto; fi
      return 0
    fi
    echo '默认 UDP。可选同时接收 Windows FakeTCP，需 TCP 15300 空闲及原始套接字权限，会使用防火墙规则。'
    if ask '同时启用 FakeTCP？'; then
      local busy
      busy=$(ss -H -ltn 'sport = :15300')
      [[ -z $busy ]] || { echo 'TCP 15300 已占用。'; exit 1; }
      transport=auto
    fi
  }
  apply_pair() {
    local src=$1
    systemctl stop "$unit" || return 1
    install -m 755 "$src/tsubasa-tun" "$home/tsubasa-tun" || return 1
    install -m 644 "$src/unit" "$service" || return 1
    systemctl daemon-reload || return 1
    systemctl start "$unit" || return 1
    sleep 3
    systemctl is-active --quiet "$unit" && ss -H -lun 'sport = :15300' | grep -q .
  }
  change_release() (
    set -e
    local tmp transport backup="$home/before-314.67" action=$1 current
    [[ $(uname -m) == x86_64 && -x $home/tsubasa-tun && -f $service && -s $home/password.env ]] || { echo '未识别到现有 aw 服务。'; exit 1; }
    exec 9>"$home/.aw.lock"
    flock -n 9 || { echo '另一项升级正在运行。'; exit 1; }
    current=$(grep '^ExecStart=' "$service")
    [[ $current == "ExecStart=$home/tsubasa-tun -mode server -listen :15300 "* && $current == *" -gateway"* && $current == *" -streams"* ]] || { echo '非标准启动参数，保留现状。'; exit 1; }
    tmp=$(mktemp -d)
    trap 'rm -f -- "$tmp/ts.tgz" "$tmp/tsubasa-tun" "$tmp/unit" "$tmp/prev/tsubasa-tun" "$tmp/prev/unit"; rmdir "$tmp/prev" "$tmp" 2>/dev/null || true' EXIT
    mkdir "$tmp/prev"
    cp "$home/tsubasa-tun" "$tmp/prev/"
    cp "$service" "$tmp/prev/unit"
    if [[ $action == fec ]]; then
      "$home/tsubasa-tun" -version | grep -qF 'tsubasa-tun 314.67 ' || { echo '请先选择 9 升级到 314.67。'; exit 1; }
      if [[ " $current " == *" -fec "* ]]; then
        ask '关闭 FEC 并重启？请同步关闭客户端的 FEC。' || exit 0
        sed -E '/^ExecStart=/s/ -fec( |$)/\1/' "$service" > "$tmp/unit"
      elif [[ $current == *" -fec="* ]]; then
        echo '检测到手动设置的 FEC 参数，未改动。'; exit 1
      else
        ask '开启 FEC 并重启？会额外消耗流量，需在客户端同步开启。' || exit 0
        sed '/^ExecStart=/s/$/ -fec/' "$service" > "$tmp/unit"
      fi
      cp "$tmp/prev/tsubasa-tun" "$tmp/tsubasa-tun"
    elif [[ $action == rollback ]]; then
      if [[ ! -d $backup && -d $home/before-313.71 ]]; then
        echo '仅找到此前升级的备份，请核对版本。'
        backup="$home/before-313.71"
      elif [[ ! -d $backup && -d $home/before-313 ]]; then
        echo '未找到 314.67 的备份，以下为早期安装时的备份，可能需要旧客户端。'
        backup="$home/before-313"
      fi
      [[ -x $backup/tsubasa-tun && -s $backup/unit ]] || { echo '没有升级前备份。'; exit 1; }
      "$backup/tsubasa-tun" -version || true
      ask '恢复升级前的服务和程序？连接将中断。' || exit 0
      cp "$backup/tsubasa-tun" "$backup/unit" "$tmp/"
    else
      echo '314.67 兼容 310、312、313、314 系列客户端，不支持旧版真实 TCP 15301。保留密码、节点名和 UDP 15300。'
      if "$home/tsubasa-tun" -version 2>/dev/null | grep -qF 'tsubasa-tun 314.67 '; then
        echo '当前与菜单目标相同。仅需查看状态请取消，选 4。'
      fi
      ask '升级或重新配置？现有连接将中断。' || exit 0
      if [[ " $current " == *" -transport auto "* ]]; then
        choose_transport auto
      else
        choose_transport
      fi
      fetch_release
      sed -E '/^ExecStart=/ { s/ -tcp-listen :15301( |$)/ /g; s/ -transport (udp|auto)( |$)/ /g; s/ -multi( |$)/ /g; s/ +$//; s/$/ -multi -transport '"$transport"'/; }' "$service" > "$tmp/unit"
      if grep -q '^ExecStart=.* -tcp-listen' "$tmp/unit"; then echo '检测到自定义 TCP 监听，未修改。'; exit 1; fi
      if [[ ! -e $backup ]]; then
        mkdir "$backup"
        cp "$tmp/prev/tsubasa-tun" "$tmp/prev/unit" "$backup/"
      fi
      [[ -x $backup/tsubasa-tun && -s $backup/unit ]] || { echo '请检查备份。'; exit 1; }
    fi
    if apply_pair "$tmp"; then
      echo '服务运行中，UDP 15300 已监听。请在客户端实测。'
      save_menu || echo '未能保存本地菜单。'
    else
      echo '切换失败，恢复操作前的版本。'
      apply_pair "$tmp/prev" || echo '恢复失败，请检查 systemctl status anonway-tsubasa'
      exit 1
    fi
  )
  install_server() (
    set -e
    [[ $(uname -m) == x86_64 && -f /etc/debian_version ]] || { echo '安装仅支持 Debian / Ubuntu x86_64。'; exit 1; }
    [[ -c /dev/net/tun ]] || { echo '请先在 VPS 面板启用 TUN。'; exit 1; }
    [[ ! -e $service && ! -e $home/password.env && ! -e $home/tsubasa-tun ]] || { echo '检测到已有安装，已保留原服务。选 2 查看链接，选 8 保存菜单。'; exit 1; }
    echo '将安装 Tsubasa 314.67，启用转发、NAT 和开机自启。'
    echo '使用 10.9.0.0/24、UDP 15300，上游网关会管理 NAT 和防火墙规则。'
    ask '确认安装？' || exit 0
    read -rp '节点名（英文、数字、点、横线或下划线，默认 HK-Tsubasa） ' label
    label=${label:-HK-Tsubasa}
    [[ $label =~ ^[A-Za-z0-9._~-]{1,48}$ ]] || { echo '节点名无效。'; exit 1; }
    apt-get update -qq
    apt-get install -y -qq curl ca-certificates iptables iproute2 openssl qrencode
    udp=$(ss -H -lun 'sport = :15300')
    choose_transport
    [[ -z $udp ]] || { echo '端口已占用。'; exit 1; }
    routes=$(ip -4 route show table all match 10.9.0.0/24; ip -4 route show table all root 10.9.0.0/24)
    if grep -qvE '^(default |$)' <<< "$routes"; then echo '隧道网段与已有路由冲突。'; exit 1; fi
    tmp=$(mktemp -d)
    trap 'rm -f -- "$tmp/ts.tgz" "$tmp/tsubasa-tun" "$tmp/unit"; rmdir "$tmp"' EXIT
    fetch_release
    key=$(openssl rand -hex 24)
    install -d -m 700 "$home"
    install -m 755 "$tmp/tsubasa-tun" "$home/tsubasa-tun"
    printf 'TSUBASA_PASSWORD=%s\n' "$key" > "$home/password.env"
    printf '%s\n' "$label" > "$home/node-name"
    cat > "$tmp/unit" <<UNIT
[Unit]
Description=AnonWay Tsubasa
After=network-online.target
Wants=network-online.target
[Service]
EnvironmentFile=$home/password.env
ExecStart=$home/tsubasa-tun -mode server -listen :15300 -tun-addr 10.9.0.1/24 -gateway -streams -multi -transport $transport
Restart=on-failure
RestartSec=5s
TimeoutStopSec=20s
[Install]
WantedBy=multi-user.target
UNIT
    install -m 644 "$tmp/unit" "$service"
    systemctl daemon-reload
    systemctl enable --now "$unit"
    sleep 2
    systemctl is-active --quiet "$unit" || { echo '启动失败，选 7 检查日志。'; exit 1; }
    echo '服务已启动。'
    save_menu || echo '未能保存本地菜单。'
    node link
  )
  if [[ ${1:-} == --preview ]]; then state='菜单预览'; show_menu; return; fi
  if (( EUID != 0 )) || [[ ! -d /run/systemd/system ]]; then echo '请在使用 systemd 的 Linux VPS 上以 root 运行。'; return 1; fi
  [[ -t 0 ]] || exec </dev/tty || return 1
  while true; do
    status
    show_menu
    read -rp '  请选择 › ' choice || break
    case "$choice" in
      1) install_server ;;
      2) node link ;;
      3) node qr ;;
      4) "$home/tsubasa-tun" -version; systemctl --no-pager status "$unit" -n 0; ss -lntu '( sport = :15300 or sport = :15301 )' ;;
      5) if ask '启动或重启服务？现有连接会中断。'; then systemctl restart "$unit"; fi ;;
      6) if ask '停止服务并断开连接？'; then systemctl stop "$unit"; fi ;;
      7) journalctl -u "$unit" --no-pager -n 20 ;;
      8) save_menu ;;
      9) change_release upgrade ;;
      10) change_release rollback ;;
      11) change_release fec ;;
      0|q) break ;;
      *) echo '请输入 0 至 11。' ;;
    esac
    if (( $? != 0 )); then echo '  操作未完成，请查看上方提示。'; fi
    read -rp '  回车返回菜单 ' _ || break
  done
}
aw_menu "$@"
