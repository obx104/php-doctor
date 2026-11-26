<?php

declare(strict_types=1);

namespace PhpDoctor\Check;

use PhpDoctor\Result;

/**
 * 关键 php.ini 配置项。
 */
final class IniCheck implements CheckInterface
{
    /** 内存软下限，低于它基本跑不动 Composer 与常见框架 */
    private const MEMORY_MIN = 128 * 1024 * 1024;
    private const MEMORY_RECOMMENDED = 256 * 1024 * 1024;

    public function category(): string
    {
        return '配置项';
    }

    public function run(): array
    {
        return [
            $this->memoryLimit(),
            $this->executionTime(),
            $this->timezone(),
            $this->displayErrors(),
            $this->exposePhp(),
            $this->allowUrlInclude(),
            $this->opcache(),
            $this->sessionCookie(),
        ];
    }

    public function memoryLimit(): Result
    {
        $raw = (string) ini_get('memory_limit');
        $bytes = self::toBytes($raw);
        $title = 'memory_limit';

        if ($bytes === null) {
            return Result::warn($title, $raw . '，无法解析', '建议显式写成 256M 之类可读的值');
        }

        if ($bytes < 0) {
            return Result::ok($title, $raw . '（不限制）');
        }

        if ($bytes < self::MEMORY_MIN) {
            return Result::fail(
                $title,
                $raw . '，低于 ' . self::formatBytes(self::MEMORY_MIN),
                'Composer 安装依赖或批量处理数据极易崩溃，建议提到 256M'
            );
        }

        if ($bytes < self::MEMORY_RECOMMENDED) {
            return Result::warn(
                $title,
                $raw . '，可用但偏紧',
                '建议提到 ' . self::formatBytes(self::MEMORY_RECOMMENDED) . '，日常开发更从容'
            );
        }

        return Result::ok($title, $raw);
    }

    public function executionTime(): Result
    {
        $raw = (string) ini_get('max_execution_time');
        $seconds = (int) $raw;
        $title = 'max_execution_time';

        if ($seconds === 0) {
            return Result::ok($title, $raw . '（不限制）');
        }

        if ($seconds < 30) {
            return Result::warn($title, $raw . 's，偏短', '导入数据、生成报表等长任务容易被中断，建议 30s 以上');
        }

        return Result::ok($title, $raw . 's');
    }

    public function timezone(): Result
    {
        $tz = (string) ini_get('date.timezone');
        $title = 'date.timezone';

        if ($tz === '') {
            return Result::warn($title, '未设置', '未设置时 PHP 会告警并使用 UTC，导致时间偏差 8 小时');
        }

        if (!in_array($tz, timezone_identifiers_list(), true)) {
            return Result::warn($title, $tz . '（不是合法时区标识）', '示例：Asia/Shanghai');
        }

        return Result::ok($title, $tz);
    }

    public function displayErrors(): Result
    {
        $title = 'display_errors';
        $on = self::iniBool('display_errors');

        if ($on) {
            return Result::warn(
                $title,
                'On',
                '开发环境可开启；线上会把路径、SQL、密钥回显给用户'
            );
        }

        return Result::ok($title, 'Off');
    }

    public function exposePhp(): Result
    {
        $title = 'expose_php';
        $on = self::iniBool('expose_php');

        if ($on) {
            return Result::warn($title, 'On', '响应头会暴露 PHP 版本，建议关闭');
        }

        return Result::ok($title, 'Off');
    }

    public function allowUrlInclude(): Result
    {
        $title = 'allow_url_include';
        $on = self::iniBool('allow_url_include');

        if ($on) {
            return Result::fail($title, 'On', '可被远程文件包含攻击利用，必须设为 Off');
        }

        return Result::ok($title, 'Off');
    }

    public function opcache(): Result
    {
        $title = 'opcache.enable';
        $enabled = self::iniBool('opcache.enable');

        if ($enabled) {
            return Result::ok($title, 'On');
        }

        return Result::warn($title, 'Off', '开启后脚本无需每次重新编译，常见场景可提速 2 倍以上');
    }

    public function sessionCookie(): Result
    {
        $title = 'session.cookie_httponly';
        $on = self::iniBool('session.cookie_httponly');

        if ($on) {
            return Result::ok($title, 'On');
        }

        return Result::warn($title, 'Off', '开启后 JS 读不到会话 Cookie，可显著降低 XSS 窃取风险');
    }

    /** 解析 128M / 1G / -1 这类配置值为字节数，-1 表示不限制 */
    public static function toBytes(string $value): ?int
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if ($value === '-1') {
            return -1;
        }

        if (!preg_match('/^(-?\d+)([KMGTP]?)$/i', $value, $m)) {
            return null;
        }

        $number = (int) $m[1];
        $unit = strtoupper($m[2]);
        $map = ['K' => 1024, 'M' => 1024 ** 2, 'G' => 1024 ** 3, 'T' => 1024 ** 4, 'P' => 1024 ** 5];

        return $number * ($map[$unit] ?? 1);
    }

    public static function formatBytes(int $bytes): string
    {
        if ($bytes >= 1024 ** 3) {
            return round($bytes / 1024 ** 3) . 'G';
        }

        return round($bytes / 1024 ** 2) . 'M';
    }

    private static function iniBool(string $key): bool
    {
        $value = strtolower(trim((string) ini_get($key)));

        return in_array($value, ['1', 'on', 'true', 'yes'], true);
    }
}
