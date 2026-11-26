<?php

declare(strict_types=1);

namespace PhpDoctor;

use PhpDoctor\Check\CheckInterface;
use PhpDoctor\Check\ExtensionCheck;
use PhpDoctor\Check\IniCheck;
use PhpDoctor\Check\RuntimeCheck;
use PhpDoctor\Check\ToolingCheck;

/**
 * 按固定顺序执行所有检查，并把结果按分组收纳。
 */
final class Checker
{
    /** @var CheckInterface[] */
    private array $checks;

    public function __construct(?array $checks = null)
    {
        $this->checks = $checks ?? [
            new RuntimeCheck(),
            new ExtensionCheck(),
            new IniCheck(),
            new ToolingCheck(),
        ];
    }

    /**
     * @return array<int, array{category: string, results: Result[]}>
     */
    public function run(): array
    {
        $groups = [];

        foreach ($this->checks as $check) {
            $results = $check->run();
            if ($results === []) {
                continue;
            }
            $groups[] = [
                'category' => $check->category(),
                'results' => $results,
            ];
        }

        return $groups;
    }

    /**
     * @return array{ok: int, warn: int, fail: int}
     */
    public static function summarize(array $groups): array
    {
        $stats = ['ok' => 0, 'warn' => 0, 'fail' => 0];

        foreach ($groups as $group) {
            foreach ($group['results'] as $result) {
                /** @var Result $result */
                $stats[$result->level] = ($stats[$result->level] ?? 0) + 1;
            }
        }

        return $stats;
    }
}
