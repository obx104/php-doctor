<?php

declare(strict_types=1);

namespace PhpDoctor\Report;

use PhpDoctor\Checker;

/**
 * 机器可读输出，方便接入 CI 或监控脚本。
 */
final class JsonRenderer
{
    public function render(array $groups, string $version): string
    {
        $payload = [
            'tool' => 'php-doctor',
            'version' => $version,
            'generatedAt' => date(DATE_ATOM),
            'runtime' => [
                'php' => PHP_VERSION,
                'sapi' => PHP_SAPI,
                'os' => PHP_OS_FAMILY,
                'arch' => PHP_INT_SIZE * 8 . '-bit',
            ],
            'summary' => Checker::summarize($groups),
            'groups' => array_map(static function (array $group): array {
                return [
                    'category' => $group['category'],
                    'results' => array_map(static fn ($result) => $result->toArray(), $group['results']),
                ];
            }, $groups),
        ];

        return json_encode(
            $payload,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ) . PHP_EOL;
    }
}
