# AW · Tsubasa 终端菜单

适用于使用 systemd 的 Debian / Ubuntu x86_64 VPS。安装和管理需要 root 权限。脚本会以 root 权限执行，建议先阅读 [脚本](aw)。

```bash
bash <(curl -fsSL https://raw.githubusercontent.com/Edmine/aw/main/aw)
```

仅打开菜单不会改动系统。选 1 安装时输入节点名，例如 BAGE。安装成功后直接输入 `aw` 即可再次打开菜单。已用相同路径和服务名部署的机器可以选 8 保存快捷命令，无需重装。选 2 显示链接，选 3 在终端生成二维码。在 NAT 环境中请确认或输入实际公网 IPv4。

本地 aw 是保存的菜单副本。更新时在每台服务器重新运行上方命令，确认菜单目标是 314.67，选 9。已安装版本指磁盘上的程序，成功切换后菜单会自动保存。升级会中断连接，保留节点名、密码及 UDP 15300，首次升级到此版本时单独备份原程序与服务单元。已启用 FakeTCP 的服务器默认保留原模式。选 10 回滚前会显示备份的程序版本。选 4 可查版本。仅适用于默认 aw 服务。

314.67 兼容 310、312、313、314 系列（包括 313.71），与 300/301 不互通，已移除真实 TCP 15301。默认只启用 UDP。可选同时启用 FakeTCP（TCP 15300，需允许该端口及原始套接字权限）。Windows 客户端需管理员和 WinDivert，Android 使用 UDP。多设备建议使用 Streams，IP 包模式请给设备分配不同隧道 IP。

选择 11 可开关 UDP 纠错（FEC），默认关闭。修改会重启服务并中断已有连接，失败时尝试恢复。请在客户端同步开关，分享链接中不包含此选项。该模式会增加流量，建议只在 UDP 丢包明显时对比测试。

安装使用 [Tsubasa v314.67](https://github.com/AFK-in-RL/tsubasa/releases/tag/v314.67) 的官方 Linux amd64 包，验证固定 SHA256，安装必要依赖，使用 UDP 15300、Streams、Multi 和 10.9.0.0/24。网关会配置转发与 NAT，需要 TUN。服务随系统启动，停止后下次开机仍会启动。上游网关会管理 NAT 和防火墙规则，请按需限制访问来源。

兼容 `anonway-tsubasa.service` 和 `/opt/anonway-tsubasa/password.env`，密码保存在服务器上。链接和二维码都包含完整凭据，避免分享或上传截图。二维码由本机 qrencode 生成。导出的链接默认使用 UDP。

脚本未附带上游程序。使用上游软件前请阅读其许可和声明。

Required Notice: Copyright 2026 AFK-in-RL (https://github.com/AFK-in-RL)
