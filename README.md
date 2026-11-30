# APIDoc

基于 eoLinker 二次开发的 API 文档与协作管理平台，用于集中维护接口文档、
Mock、接口测试及项目协作数据。

## 主要功能

- 项目管理、成员协作与权限控制
- 接口文档、分组、请求参数和响应参数维护
- Mock 数据、接口测试和自动化测试用例
- 状态码、数据字典及项目文档管理
- 状态码 Excel 导入和项目数据导入导出

## 技术栈

- 前端：AngularJS，仓库已包含构建后的静态资源
- 后端：PHP 8.3、RTP 框架
- 数据库：MySQL 或 MariaDB
- Docker 运行环境：Alpine 3.24、Nginx、PHP-FPM、Supervisor

> PHP 安全下限为 **8.3.36**。Docker 构建会自动检查版本，低于该版本时直接失败。

## 环境配置

复制配置模板：

```bash
cp env.example .env
```

Windows 也可以使用：

```bat
copy env.example .env
```

编辑 `.env`，至少设置以下数据库配置：

| 变量 | 说明 | 默认值 |
| --- | --- | --- |
| `DB_HOST` | 数据库主机名或地址 | 无，必须配置 |
| `DB_PORT` | 数据库端口 | `3306` |
| `DB_USER` | 数据库用户名 | 无，必须配置 |
| `DB_PASSWORD` | 数据库密码；空密码写成 `DB_PASSWORD=` | 无，必须配置 |
| `DB_DATABASE` | 数据库名称 | 无，必须配置 |

还可配置 `ALLOW_REGISTER`、`ALLOW_UPDATE`、`WEBSITE_NAME` 和 `LANGUAGE`，
具体示例见 [env.example](env.example)。布尔值支持 `true/false`、`1/0`、
`on/off` 和 `yes/no`。

- 真实 `.env` 已被 Git 和 Docker 构建上下文忽略，不要提交或复制到镜像中。
- 已存在的系统或 Web 服务器环境变量优先于 `.env`，包括显式空密码。
- 密码包含首尾空白、换行、空白后紧跟 `#`，或以引号开头时使用双引号；普通值无需引号。
  双引号值中的换行、回车和制表符分别写成 `\n`、`\r`、`\t`。
- 不要将 `.env` 放在可公开下载的位置；Apache/Nginx 必须拒绝直接访问
  `/.env`，配置示例见下文。

## Docker 部署

### 1. 准备数据库

应用需要连接一个已经初始化的数据库。以下示例创建名为 `apidoc` 的数据库：

```bash
mysql -h 127.0.0.1 -P 3306 -u root -p \
  -e "CREATE DATABASE IF NOT EXISTS apidoc DEFAULT CHARACTER SET utf8 COLLATE utf8_bin;"

mysql -h 127.0.0.1 -P 3306 -u root -p apidoc \
  < server/RTP/db/eolinker_os_mysql.sql
```

> **注意：** 初始化 SQL 包含 `DROP TABLE IF EXISTS`，只应在空数据库中执行。
> 已有数据的环境请先备份，不要重复执行初始化脚本。

确保 `.env` 中的账号已被授予该数据库的连接和读写权限。

### 2. 构建镜像

```bash
docker build --pull -t apidoc:php83 .
```

镜像构建成功后可检查 PHP 版本：

```bash
docker run --rm apidoc:php83 php -v
```

### 3. 启动容器

Docker 启动前，将 `.env` 中的 `DB_HOST` 改为容器可访问的数据库地址，然后运行：

```bash
docker run -d \
  --name apidoc \
  --restart unless-stopped \
  --env-file .env \
  -p 8080:8080 \
  apidoc:php83
```

访问：<http://localhost:8080>

在 Docker Desktop 中，`host.docker.internal` 通常用于访问宿主机服务；在 Linux 上，
可以使用宿主机实际地址，或按需添加：

```text
--add-host=host.docker.internal:host-gateway
```

容器内的 `127.0.0.1` 指向容器自身，不是宿主机上的 MySQL。还需要确保 MySQL
监听地址和账号授权允许容器连接。也可以用 `-e DB_HOST=...` 等参数代替
`--env-file`，显式环境变量具有更高优先级。

> Docker 的 `--env-file` 不会剥离值两侧的引号。模板和安装器生成的普通值均不
> 添加引号；如果手工使用了带引号的复杂值，请改用显式 `-e`，或将 `.env` 只读
> 挂载到 `/www/wwwroot/.env`，由 PHP 按本文规则解析。

### 4. 检查运行状态

```bash
docker ps --filter name=apidoc
docker logs apidoc
docker exec apidoc php -v
docker exec apidoc nginx -t
docker exec apidoc php-fpm83 -t
```

停止容器：

```bash
docker stop apidoc
```

## 本地开发

### 环境要求

- PHP 8.3.36 或更高的 8.3.x 补丁版本
- Apache 或 Nginx，并启用 PHP 支持
- MySQL 或 MariaDB
- PHP 扩展：`pdo_mysql`、`mbstring`、`curl`、`gd`、`xml`、`zip`、`fileinfo`

### 配置步骤

1. 将 Web 站点根目录指向项目根目录。
2. 按上文创建并初始化数据库。
3. 执行 `cp env.example .env`，填写本地数据库配置。
4. 移除旧的 Apache `SetEnv DB_*` 配置，避免其覆盖 `.env`。
5. 确保 Web 服务器禁止访问 `/.env`。Apache 2.4 可使用：

   ```apache
   <FilesMatch "^\.env">
       Require all denied
   </FilesMatch>
   ```

6. 访问站点首页，后端请求由 `server/index.php` 处理。

也可以继续使用系统环境变量或容器密钥管理服务注入配置，但不要将真实账号或
密码写回 `server/RTP/config/eo_config.php`。安装和更新流程生成的 PHP 配置只
包含环境加载逻辑，数据库凭据仅写入根目录 `.env`。

## 项目结构

```text
.
├── index.php                    # 前端页面入口
├── env.example                  # 无真实凭据的环境配置模板
├── assets/                      # 前端静态资源及 Excel 模板
├── server/
│   ├── index.php                # 后端 API 入口
│   ├── RTP/config/env.php       # .env 解析及环境配置加载
│   ├── RTP/config/eo_config.php # 无凭据的配置入口
│   └── Server/Web/              # Controller、Module、DAO 分层
├── docker/                      # Nginx 和 Supervisor 配置
├── Dockerfile
└── startup.sh                   # 容器进程启动脚本
```

## 生产部署注意事项

- 定期重新构建镜像以获取 PHP 8.3 安全补丁，不要删除构建期版本检查。
- 使用独立的数据库账号和强密码，并限制 MySQL 的网络访问范围。
- 限制 `.env` 的文件系统权限，并确认 HTTP 访问 `/.env` 返回 403 或 404。
- 上线前检查 `server/RTP/rtp.inc.php` 中的调试和错误显示配置。
- 如不对公众开放注册，请在 `.env` 中设置 `ALLOW_REGISTER=false`。
- 升级或迁移前备份数据库；业务数据以 MySQL/MariaDB 中的数据为准。
