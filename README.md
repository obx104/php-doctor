# php-doctor

一条命令体检 PHP 运行环境：**版本、扩展、关键 php.ini 配置、工具链**，终端出彩色报告，也可输出 JSON 接进 CI。

零第三方依赖，不装 Composer 也能直接跑。

## 为什么需要它

「在我机器上是好的」大多源于环境差异：少个 `mbstring`、`memory_limit` 只有 32M、`date.timezone` 没设导致时间差 8 小时、线上 `display_errors` 还开着。这些坑排查起来零碎，`php-doctor` 把它们收敛成一份带**建议**的清单，一条命令就能看清。

## 快速开始

```bash
git clone https://github.com/<your-name>/php-doctor.git
cd php-doctor

php bin/php-doctor
```

也可以全局安装：

```bash
composer global require php-doctor/php-doctor
php-doctor
```

## 输出示例

```text
php-doctor 1.0.0  ·  PHP 8.3.6 (cli)  ·  Linux

运行环境
  ✔ PHP 版本               8.3.6（要求 >= 8.0.0）
  ✔ 整数位宽               64 位（PHP_INT_SIZE = 8）
  ✔ 运行模式               cli / NTS

PHP 扩展
  ✔ ext-json               已启用
  ✖ ext-mbstring           未安装 — 多字节字符串处理，中文场景必需
                            ↳ 安装方式：apt install php-mbstring

配置项
  ! memory_limit           128M，可用但偏紧
                            ↳ 建议提到 256M，日常开发更从容

共 28 项：24 通过 / 3 警告 / 1 失败
  存在阻塞项，建议先处理失败项
```

标记含义：

| 标记 | 等级 | 说明 |
| --- | --- | --- |
| ✔ | ok | 符合预期 |
| ! | warn | 能跑，但有优化/风险空间 |
| ✖ | fail | 会阻塞常见项目，建议优先处理 |

## 选项

```text
--json          以 JSON 输出，便于脚本解析
--no-color      关闭颜色（管道、日志场景）
--strict, -s    出现警告也返回非零退出码
--version, -V   显示版本
--help, -h      显示帮助
```

退出码：`0` 无失败项；`1` 有失败项（`--strict` 下含警告）；`2` 参数错误。

## 接入 CI

```yaml
- name: PHP 环境体检
  run: php bin/php-doctor --strict --no-color
```

`--json` 适合喂给监控或自建看板：

```bash
php bin/php-doctor --json > php-doctor.json
```

## 检查项一览

- **运行环境**：PHP 版本（≥8.0 必需，≥8.3 推荐）、64 位、SAPI / ZTS / debug 构建
- **扩展**：`json` `mbstring` `openssl` `curl` `pdo` `tokenizer` `ctype` `filter` 为必需；`intl` `zip` `gd` `bcmath` `sodium` `pdo_mysql` `exif` 为推荐
- **配置项**：`memory_limit`、`max_execution_time`、`date.timezone`、`display_errors`、`expose_php`、`allow_url_include`、`opcache.enable`、`session.cookie_httponly`
- **工程与工具**：Composer、当前目录依赖安装状态与 `composer.lock`、Git

## 自定义

想加自己的检查项，实现一个 `CheckInterface` 即可：

```php
namespace App\Check;

use PhpDoctor\Check\CheckInterface;
use PhpDoctor\Result;

final class RedisCheck implements CheckInterface
{
    public function category(): string
    {
        return '业务依赖';
    }

    public function run(): array
    {
        return extension_loaded('redis')
            ? [Result::ok('ext-redis', '已启用')]
            : [Result::fail('ext-redis', '未安装', 'apt install php-redis')];
    }
}
```

然后 `new Checker([...])` 传入自己的检查列表。

## 开发

```bash
php tests/run.php      # 零依赖测试
composer test          # 同上
```

## 中文编码说明（避免乱码）

项目所有源码、README、输出均为 **UTF-8 无 BOM**，这是避免中文乱码的前提，使用时请注意：

- **Windows 终端**：默认 GBK 代码页会把中文显示成乱码，先执行 `chcp 65001` 切到 UTF-8；Windows Terminal / VS Code 内置终端一般已默认 UTF-8。
- **Git**：配置 `git config --global core.autocrlf input`（Linux/macOS）或 `true`（Windows），并确保编辑器以 UTF-8 保存，避免换行符与编码混用。
- **编辑器**：VS Code 右下角编码选择 `UTF-8`，不要用 `GB2312/GBK`；保存时不要加 BOM。
- **导出到文件**：`php bin/php-doctor > report.txt` 在 Windows PowerShell 下默认是 UTF-16LE，建议改用 `php bin/php-doctor | Out-File -Encoding utf8 report.txt`。
- **JSON 输出**：已使用 `JSON_UNESCAPED_UNICODE`，中文不会被转成 `\uXXXX` 转义。

## 贡献

欢迎提 Issue 与 PR。提交前请跑一遍 `php tests/run.php`，并保持零依赖。

## License

[MIT](LICENSE)
