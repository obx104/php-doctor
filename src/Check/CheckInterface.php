<?php

declare(strict_types=1);

namespace PhpDoctor\Check;

use PhpDoctor\Result;

interface CheckInterface
{
    /** 分组名，用于报告分段展示 */
    public function category(): string;

    /** @return Result[] */
    public function run(): array;
}
