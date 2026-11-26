<?php

declare(strict_types=1);

namespace PhpDoctor\Report;

use PhpDoctor\Checker;
use PhpDoctor\Result;

/**
 * 终端友好的文本报告。
 */
final class TextRenderer
{
    /** 检查项名称列宽，需覆盖 session.cookie_httponly 这类最长键名 */
    private const TITLE_WIDTH = 24;

    private Style $style;

    public function __construct(?Style $style = null)
    {
        $this->style = $style ?? new Style();
    }

    public function render(array $groups, string $version): string
    {
        $out = [];
        $out[] = $this->style->bold('php-doctor ' . $version)
            . $this->style->gray('  ·  PHP ' . PHP_VERSION . ' (' . PHP_SAPI . ')  ·  ' . PHP_OS_FAMILY);
        $out[] = '';

        foreach ($groups as $group) {
            $out[] = $this->style->bold($group['category']);
            foreach ($group['results'] as $result) {
                $out[] = $this->line($result);
            }
            $out[] = '';
        }

        $out[] = $this->summary($groups);

        return implode(PHP_EOL, $out) . PHP_EOL;
    }

    private function line(Result $result): string
    {
        [$icon, $color] = $this->marker($result->level);
        $padded = $this->pad($result->title, self::TITLE_WIDTH);

        $line = '  ' . $color($icon) . ' ' . $padded . '  ' . $result->detail;

        if ($result->hint !== null) {
            $line .= PHP_EOL . '    ' . $this->style->gray('↳ ' . $result->hint);
        }

        return $line;
    }

    /** @return array{0: string, 1: callable-string} */
    private function marker(string $level): array
    {
        return match ($level) {
            Result::FAIL => ['✖', [$this->style, 'red']],
            Result::WARN => ['!', [$this->style, 'yellow']],
            default => ['✔', [$this->style, 'green']],
        };
    }

    public function summary(array $groups): string
    {
        $stats = Checker::summarize($groups);
        $total = $stats['ok'] + $stats['warn'] + $stats['fail'];

        $parts = [
            $this->style->green($stats['ok'] . ' 通过'),
            $this->style->yellow($stats['warn'] . ' 警告'),
            $this->style->red($stats['fail'] . ' 失败'),
        ];

        $conclusion = $stats['fail'] > 0
            ? $this->style->red('存在阻塞项，建议先处理失败项')
            : ($stats['warn'] > 0
                ? $this->style->yellow('可运行，仍有优化空间')
                : $this->style->green('全部检查通过'));

        return $this->style->bold('共 ' . $total . ' 项')
            . '：' . implode(' / ', $parts) . PHP_EOL
            . '  ' . $conclusion;
    }

    /** 按终端显示宽度对齐（中文占 2 列） */
    private function pad(string $text, int $width): string
    {
        return $text . str_repeat(' ', max(0, $width - self::displayWidth($text)));
    }

    /**
     * 计算终端显示宽度。
     * 不依赖 mbstring：项目本就要检查 mbstring 是否安装，不能反过来依赖它。
     */
    public static function displayWidth(string $text): int
    {
        $cjk = preg_match_all(
            '/[\x{1100}-\x{115F}\x{2E80}-\x{303E}\x{3041}-\x{33FF}\x{3400}-\x{4DBF}'
            . '\x{4E00}-\x{9FFF}\x{A000}-\x{A4CF}\x{AC00}-\x{D7A3}\x{F900}-\x{FAFF}'
            . '\x{FE30}-\x{FE6F}\x{FF00}-\x{FF60}\x{FFE0}-\x{FFE6}]/u',
            $text
        );

        if ($cjk === false || $cjk === 0) {
            return strlen($text);
        }

        // 每个命中字符是 3 字节、占 2 列，故整体宽度 = 字节数 - 命中数
        return strlen($text) - $cjk;
    }
}
