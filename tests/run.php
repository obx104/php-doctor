<?php

declare(strict_types=1);

/*
 * 零依赖测试：php tests/run.php
 * 覆盖纯逻辑部分（配置解析、结果聚合、渲染输出），不依赖真实机器环境。
 */

spl_autoload_register(static function (string $class): void {
    $prefix = 'PhpDoctor\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

use PhpDoctor\Checker;
use PhpDoctor\Check\IniCheck;
use PhpDoctor\Check\RuntimeCheck;
use PhpDoctor\Result;
use PhpDoctor\Report\JsonRenderer;
use PhpDoctor\Report\Style;
use PhpDoctor\Report\TextRenderer;

$passed = 0;
$failed = 0;

function test(string $name, callable $fn): void
{
    global $passed, $failed;

    try {
        $fn();
        $passed++;
        echo "  \u{2714} " . $name . PHP_EOL;
    } catch (Throwable $e) {
        $failed++;
        echo "  \u{2716} " . $name . ' — ' . $e->getMessage() . PHP_EOL;
    }
}

function assertSame($expected, $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(
            ($message !== '' ? $message . '：' : '')
            . '期望 ' . var_export($expected, true) . '，实际 ' . var_export($actual, true)
        );
    }
}

function assertTrue(bool $condition, string $message = ''): void
{
    if (!$condition) {
        throw new RuntimeException($message !== '' ? $message : '断言失败');
    }
}

echo 'php-doctor tests' . PHP_EOL;

test('内存单位换算 G/M/K', function (): void {
    assertSame(1024 ** 3, IniCheck::toBytes('1G'));
    assertSame(256 * 1024 ** 2, IniCheck::toBytes('256M'));
    assertSame(512 * 1024, IniCheck::toBytes('512k'));
    assertSame(1048576, IniCheck::toBytes('1048576'));
});

test('内存单位换算不限制与非法值', function (): void {
    assertSame(-1, IniCheck::toBytes('-1'));
    assertSame(null, IniCheck::toBytes('abc'));
    assertSame(null, IniCheck::toBytes(''));
    assertSame(null, IniCheck::toBytes('12MB'));
});

test('字节数格式化', function (): void {
    assertSame('128M', IniCheck::formatBytes(128 * 1024 ** 2));
    assertSame('2G', IniCheck::formatBytes(2 * 1024 ** 3));
});

test('Result 工厂与状态判定', function (): void {
    $warn = Result::warn('t', 'd', 'h');
    assertSame(Result::WARN, $warn->level);
    assertSame('h', $warn->hint);
    assertTrue($warn->isWarn());
    assertTrue(!$warn->isFail());
    assertSame(['level' => 'warn', 'title' => 't', 'detail' => 'd', 'hint' => 'h'], $warn->toArray());
});

test('统计结果按等级累加', function (): void {
    $groups = [
        ['category' => 'A', 'results' => [Result::ok('1', 'x'), Result::ok('2', 'y')]],
        ['category' => 'B', 'results' => [Result::warn('3', 'z'), Result::fail('4', 'w', 'hint')]],
    ];
    assertSame(['ok' => 2, 'warn' => 1, 'fail' => 1], Checker::summarize($groups));
});

test('空分组不计入统计', function (): void {
    assertSame(['ok' => 0, 'warn' => 0, 'fail' => 0], Checker::summarize([]));
});

test('文本渲染包含标题、建议与结论', function (): void {
    $groups = [[
        'category' => '配置项',
        'results' => [Result::fail('memory_limit', '32M', '建议 256M')],
    ]];
    $text = (new TextRenderer(new Style(false)))->render($groups, '1.0.0');

    assertTrue(str_contains($text, 'memory_limit'), '缺少标题');
    assertTrue(str_contains($text, '建议 256M'), '缺少建议');
    assertTrue(str_contains($text, '共 1 项'), '缺少汇总');
    assertTrue(str_contains($text, '存在阻塞项'), '失败时应给出阻塞提示');
});

test('中文标题按显示宽度对齐', function (): void {
    assertSame(8, TextRenderer::displayWidth('整数位宽'));
    assertSame(12, TextRenderer::displayWidth('memory_limit'));
    assertSame(23, TextRenderer::displayWidth('session.cookie_httponly'));
});

test('关闭颜色后不残留转义序列', function (): void {
    $style = new Style(false);
    assertSame('abc', $style->red('abc'));
});

test('JSON 输出可解析且字段完整', function (): void {
    $groups = [[
        'category' => '运行环境',
        'results' => [Result::ok('PHP 版本', '8.3.0')],
    ]];
    $json = (new JsonRenderer())->render($groups, '1.0.0');
    $data = json_decode($json, true);

    assertTrue(is_array($data), 'JSON 解析失败');
    assertSame('php-doctor', $data['tool']);
    assertSame(1, $data['summary']['ok']);
    assertSame('运行环境', $data['groups'][0]['category']);
});

test('版本检查在本机给出合法结论', function (): void {
    foreach ((new RuntimeCheck())->run() as $result) {
        assertTrue(in_array($result->level, [Result::OK, Result::WARN, Result::FAIL], true), '等级非法');
    }
});

echo PHP_EOL . '通过 ' . $passed . '，失败 ' . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);
