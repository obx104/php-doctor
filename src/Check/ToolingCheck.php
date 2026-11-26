<?php

declare(strict_types=1);

namespace PhpDoctor\Check;

use PhpDoctor\Result;

/**
 * 工程与工具链：Composer、依赖目录、Git。
 */
final class ToolingCheck implements CheckInterface
{
    public function category(): string
    {
        return '工程与工具';
    }

    public function run(): array
    {
        return [
            $this->composer(),
            $this->project(),
            $this->git(),
        ];
    }

    private function composer(): Result
    {
        $title = 'Composer';

        if (!function_exists('shell_exec')) {
            return Result::warn($title, 'shell_exec 被禁用，无法检测', '可通过 composer --version 手动确认');
        }

        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        if (in_array('shell_exec', $disabled, true)) {
            return Result::warn($title, 'shell_exec 在 disable_functions 中', '可通过 composer --version 手动确认');
        }

        $output = @shell_exec('composer --version 2>/dev/null');
        $version = $output === null ? '' : trim($output);

        if ($version === '') {
            return Result::warn($title, '未检测到 composer', '安装：curl -sS https://getcomposer.org/installer | php');
        }

        return Result::ok($title, $version);
    }

    private function project(): Result
    {
        $cwd = getcwd() ?: '.';
        $composerJson = $cwd . DIRECTORY_SEPARATOR . 'composer.json';
        $vendor = $cwd . DIRECTORY_SEPARATOR . 'vendor';
        $title = '当前项目';

        if (!is_file($composerJson)) {
            return Result::ok($title, '不是 Composer 项目目录，跳过依赖检查');
        }

        $data = json_decode((string) file_get_contents($composerJson), true);
        $name = is_array($data) && isset($data['name']) ? (string) $data['name'] : '未声明包名';
        $type = is_array($data) && isset($data['type']) ? (string) $data['type'] : 'library';

        // 只依赖 php 本身与扩展（platform 包）时，不需要 vendor 目录
        $packages = 0;
        foreach (['require', 'require-dev'] as $key) {
            foreach ((array) ($data[$key] ?? []) as $package => $constraint) {
                if ($package === 'php' || str_starts_with($package, 'ext-') || str_starts_with($package, 'lib-')) {
                    continue;
                }
                $packages++;
            }
        }

        if ($packages === 0) {
            return Result::ok($title, $name . '，无第三方依赖，无需安装');
        }

        if (!is_dir($vendor)) {
            return Result::warn($title, $name . '，依赖尚未安装', '执行 composer install 生成 vendor 目录');
        }

        if (!is_file($cwd . DIRECTORY_SEPARATOR . 'composer.lock')) {
            // 库类项目通常不提交 lock，只有应用（project）才需要锁定版本
            return $type === 'project'
                ? Result::warn($title, $name . '，缺少 composer.lock', '应用类项目应提交 composer.lock，保证线上依赖版本一致')
                : Result::ok($title, $name . '，库项目不强制提交 composer.lock');
        }

        return Result::ok($title, $name . '，依赖已安装');
    }

    private function git(): Result
    {
        $title = 'Git';

        if (!function_exists('shell_exec')) {
            return Result::warn($title, 'shell_exec 被禁用，无法检测');
        }

        $output = @shell_exec('git --version 2>/dev/null');
        $version = $output === null ? '' : trim($output);

        if ($version === '') {
            return Result::warn($title, '未检测到 git', '安装 Git 后才能把项目推送到 GitHub');
        }

        return Result::ok($title, $version);
    }
}
