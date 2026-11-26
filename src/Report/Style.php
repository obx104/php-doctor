<?php

declare(strict_types=1);

namespace PhpDoctor\Report;

/**
 * 极简 ANSI 着色器，不依赖扩展；--no-color 或 NO_COLOR 环境下自动降级为纯文本。
 */
final class Style
{
    private bool $enabled;

    public function __construct(?bool $enabled = null)
    {
        $this->enabled = $enabled ?? $this->supportsColor();
    }

    public function green(string $text): string
    {
        return $this->wrap('32', $text);
    }

    public function yellow(string $text): string
    {
        return $this->wrap('33', $text);
    }

    public function red(string $text): string
    {
        return $this->wrap('31', $text);
    }

    public function gray(string $text): string
    {
        return $this->wrap('90', $text);
    }

    public function bold(string $text): string
    {
        return $this->wrap('1', $text);
    }

    private function wrap(string $code, string $text): string
    {
        if (!$this->enabled) {
            return $text;
        }

        return "\033[" . $code . 'm' . $text . "\033[0m";
    }

    private function supportsColor(): bool
    {
        if (getenv('NO_COLOR') !== false) {
            return false;
        }

        if (function_exists('stream_isatty')) {
            return @stream_isatty(STDOUT);
        }

        if (function_exists('posix_isatty')) {
            return @posix_isatty(STDOUT);
        }

        return false;
    }
}
