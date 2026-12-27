# ut-franken

UT 框架的 FrankenPHP 运行时桥接包。让 UT 框架跑在 [FrankenPHP](https://frankenphp.dev) 上：一个二进制同时承担 Web 服务器与 PHP 运行时，支持自动 HTTPS，无需 Nginx + PHP-FPM 组合。

与 ut-swoole、ut-workerman 同属 UT 常驻运行时系列，三者共用框架内核的同一常驻入口（`Kernel::Handle()`），业务代码零改动通用。

## 特性

- **单二进制部署**：下载 FrankenPHP 即可运行，无 PHP 扩展编译、无 FPM 配置
- **常驻 Worker 模式**：框架加载一次驻留内存，每请求免重复初始化，SSE/Websocket 友好
- **经典模式兜底**：去掉一行配置即退化为 FPM 式逐请求执行，兼容性满档
- **自动 HTTPS**：Caddy 内核，域名解析过去即自动签发证书（或手动放证书）
- **Windows / macOS / Linux** 全平台可用（ut-swoole 仅限 Linux）

## 环境要求

- PHP 8.2+（由 FrankenPHP 内嵌提供，宿主机无需另装 PHP）
- FrankenPHP 二进制（[Releases 下载](https://github.com/dunglas/frankenphp/releases)）
- UT 框架（composer 安装 ut-franken 时自动就位）

## 安装

在框架根目录执行：

```bash
composer require usualtool/ut-franken
```

## 部署三步

### 1. 下载 FrankenPHP

```bash
wget https://github.com/dunglas/frankenphp/releases/download/<版本>/frankenphp-linux-x86_64 -O /usr/local/bin/frankenphp
chmod +x /usr/local/bin/frankenphp
```

### 2. 配置环境变量

```bash
export UT_ROOT=/www/wwwroot/framework     # 框架根（autoload.php / open/ 所在层）
export UT_ADDR=:80                         # 监听地址；写域名则自动启用 HTTPS（80/443）
```

> 注意：`.ut.config` 中的 `APPURL` 必须与实际访问的域名/端口一致，否则模板资源路径与跳转全部指错（与 ut-swoole 同一个坑）。
>
> 小于 1024 的端口（80/443）Linux 上需要 root 权限或授予能力：`setcap cap_net_bind_service=+ep /usr/local/bin/frankenphp`，或 systemd 中加 `AmbientCapabilities=CAP_NET_BIND_SERVICE`。

### 3. 启动

```bash
frankenphp run --config vendor/usualtool/ut-franken/Caddyfile
```

## 两种运行形态

| Caddyfile 写法 | 效果 |
|---|---|
| `worker vendor/usualtool/ut-franken/franken-worker.php`（默认） | 常驻模式：框架驻留内存，性能最好，SSE 友好 |
| 注释掉 `worker` 行 | 经典模式：等同 FPM 逐请求执行，兼容兜底 |

## 生产环境 systemd 守护

```ini
# /etc/systemd/system/ut-franken.service
[Unit]
Description=UT Framework (FrankenPHP)
After=network.target

[Service]
Environment=UT_ROOT=/www/wwwroot/framework
Environment=UT_ADDR=:80
AmbientCapabilities=CAP_NET_BIND_SERVICE
WorkingDirectory=/www/wwwroot/framework
ExecStart=/usr/local/bin/frankenphp run --config /www/wwwroot/framework/vendor/usualtool/ut-franken/Caddyfile
Restart=always

[Install]
WantedBy=multi-user.target
```

```bash
systemctl enable --now ut-franken
```

## 宝塔用户（可选）

与 ut-swoole 部署方式一致：宝塔 Nginx 在前监听 80/443 挂证书，反代到 FrankenPHP 的本地端口（80 已被 Nginx 占用，此时后端用高位端口如 `UT_ADDR=:12345`，并把 `APPURL` 保持为对外域名）；FrankenPHP 只监听 127.0.0.1。SSE 流式响应请在反代位置加 `proxy_buffering off;`。

也可不用宝塔：Caddy 自动申请 Let's Encrypt 证书，`UT_ADDR=example.com` 即自动 HTTPS。

## 工作原理

```
浏览器 → FrankenPHP/Caddy（收请求、直出 open/ 静态资源）
       → franken-worker.php 常驻循环接收请求
       → Kernel::Bootstrap() 会话恢复 → Kernel::Handle() 环境注入/状态重置/路由分发
       → 返回 output/headers/status → worker 继续等待下一请求
```

每次请求框架不重启、配置不重读——这是常驻模式快于 PHP-FPM 的原因。

## 与 ut-swoole / ut-workerman 的选型

| | ut-franken | ut-swoole | ut-workerman |
|---|---|---|---|
| 额外依赖 | 无（自带运行时） | Swoole PHP 扩展 | Workerman 包 |
| 平台 | 全平台 | 仅 Linux | 全平台 |
| HTTPS | Caddy 自动 | 手动/反代 | 反代 |
| 协程/连接池 | 否 | 是 | 部分 |
| 适合场景 | 零门槛部署、SSE 应用 | 重度并发、Queue/Pool | 长连接服务 |

## 协议

Apache 2.0，与 UT 框架一致。
