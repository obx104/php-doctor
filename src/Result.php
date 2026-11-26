<?php

declare(strict_types=1);

namespace PhpDoctor;

/**
 * 单条体检结果。
 *
 * 只承载「结论 + 依据 + 建议」，不负责任何输出格式，方便文本/JSON 两种渲染器复用。
 */
final class Result
{
    public const OK = 'ok';
    public const WARN = 'warn';
    public const FAIL = 'fail';

    public function __construct(
        public string $level,
        public string $title,
        public string $detail,
        public ?string $hint = null
    ) {
    }

    public static function ok(string $title, string $detail, ?string $hint = null): self
    {
        return new self(self::OK, $title, $detail, $hint);
    }

    public static function warn(string $title, string $detail, ?string $hint = null): self
    {
        return new self(self::WARN, $title, $detail, $hint);
    }

    public static function fail(string $title, string $detail, ?string $hint = null): self
    {
        return new self(self::FAIL, $title, $detail, $hint);
    }

    public function isFail(): bool
    {
        return $this->level === self::FAIL;
    }

    public function isWarn(): bool
    {
        return $this->level === self::WARN;
    }

    public function toArray(): array
    {
        return [
            'level' => $this->level,
            'title' => $this->title,
            'detail' => $this->detail,
            'hint' => $this->hint,
        ];
    }
}
