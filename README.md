# AW · Tsubasa 终端菜单

适用于使用 systemd 的 Debian / Ubuntu x86_64 VPS。安装和管理需要 root 权限。脚本会以 root 权限执行，建议先阅读 [脚本](aw)。

```bash
bash <(curl -fsSL https://raw.githubusercontent.com/Edmine/aw/main/aw)
```

仅打开菜单不会改动系统。选 1 安装时输入节点名，例如 BAGE。安装成功后直接输入 `aw` 即可再次打开菜单。已用相同路径和服务名部署的机器可以选 8 保存快捷命令，无需重装。选 2 显示链接，选 3 在终端生成二维码。在 NAT 环境中请确认或输入实际公网 IPv4。

安装使用 [Tsubasa v300.07](https://github.com/AFK-in-RL/tsubasa/releases/tag/v300.07) 的官方 Linux amd64 包，验证固定 SHA256，安装必要依赖，使用 UDP 15300、TCP 15301、Streams 和 10.9.0.0/24。网关会配置转发与 NAT，需要 TUN。服务随系统启动，停止后下次开机仍会启动。脚本不修改入站防火墙，请按需限制访问来源。

兼容 `anonway-tsubasa.service` 和 `/opt/anonway-tsubasa/password.env`，密码保存在服务器上。链接和二维码都包含完整凭据，避免分享或上传截图。二维码由本机 qrencode 生成。导出的链接默认使用 UDP，TCP 监听需在客户端单独配置。

脚本未附带上游程序。使用上游软件前请阅读其许可和声明。

Required Notice: Copyright 2026 AFK-in-RL (https://github.com/AFK-in-RL)
