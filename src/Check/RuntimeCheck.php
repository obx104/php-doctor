<?php

declare(strict_types=1);

namespace PhpDoctor\Check;

use PhpDoctor\Result;

/**
 * 运行环境：版本、位数、SAPI。
 */
final class RuntimeCheck implements CheckInterface
{
    /** 项目自身要求的最低版本 */
    public const MIN_VERSION = '8.0.0';

    /** 推荐使用的版本，新项目建议从这里起步 */
    public const RECOMMENDED_VERSION = '8.3.0';

    public function category(): string
    {
        return '运行环境';
    }

    public function run(): array
    {
        return [
            $this->versionResult(),
            $this->archResult(),
            $this->sapiResult(),
        ];
    }

    private function versionResult(): Result
    {
        $current = PHP_VERSION;
        $title = 'PHP 版本';

        if (version_compare($current, '7.4.0', '<')) {
            return Result::fail($title, $current . '，低于最低要求 ' . self::MIN_VERSION, '请升级到 PHP 8.3 或更高版本');
        }

        if (version_compare($current, self::MIN_VERSION, '<')) {
            return Result::fail(
                $title,
                $current . '，低于最低要求 ' . self::MIN_VERSION,
                'PHP 8.0 以下已停止安全维护，建议尽快升级'
            );
        }

        if (version_compare($current, self::RECOMMENDED_VERSION, '<')) {
            return Result::warn(
                $title,
                $current . '，满足要求但低于推荐版本',
                '推荐升级到 ' . self::RECOMMENDED_VERSION . '+，性能与类型系统更完善'
            );
        }

        return Result::ok($title, $current . '（要求 >= ' . self::MIN_VERSION . '）');
    }

    private function archResult(): Result
    {
        $title = '整数位宽';

        if (PHP_INT_SIZE >= 8) {
            return Result::ok($title, '64 位（PHP_INT_SIZE = ' . PHP_INT_SIZE . '）');
        }

        return Result::warn(
            $title,
            '32 位（PHP_INT_SIZE = ' . PHP_INT_SIZE . '）',
            '时间戳、文件大小、大整数运算在 32 位下容易溢出'
        );
    }

    private function sapiResult(): Result
    {
        $title = '运行模式';
        $sapi = PHP_SAPI;
        $zts = (bool) (defined('ZTS') && ZTS);
        $debug = (bool) (defined('PHP_DEBUG') && PHP_DEBUG);

        $parts = [$sapi, $zts ? 'ZTS' : 'NTS'];
        if ($debug) {
            $parts[] = 'debug';
        }

        if ($debug) {
            return Result::warn($title, implode(' / ', $parts), 'debug 版本性能明显偏低，生产环境请改用正式包');
        }

        return Result::ok($title, implode(' / ', $parts));
    }
}
