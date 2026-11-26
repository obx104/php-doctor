<?php

declare(strict_types=1);

namespace PhpDoctor\Check;

use PhpDoctor\Result;

/**
 * 扩展检查：必需 / 推荐两档。
 */
final class ExtensionCheck implements CheckInterface
{
    /** 现代 PHP 项目普遍依赖，缺失基本跑不起来 */
    private const REQUIRED = [
        'json' => 'JSON 编解码，Composer 与绝大多数框架必用',
        'mbstring' => '多字节字符串处理，中文场景必需',
        'openssl' => 'HTTPS 请求与加解密',
        'curl' => 'HTTP 客户端，调用第三方接口',
        'pdo' => '数据库抽象层',
        'tokenizer' => '语法分析，Composer 与静态检查工具依赖',
        'ctype' => '字符类型判断，被大量库间接依赖',
        'filter' => '输入校验与过滤',
    ];

    /** 按业务场景按需安装 */
    private const RECOMMENDED = [
        'intl' => '国际化：日期、货币、排序规则',
        'zip' => '处理 zip / docx / xlsx 等压缩包格式',
        'gd' => '图片处理与验证码',
        'bcmath' => '高精度数值计算',
        'sodium' => '现代加密，Composer 2 签名校验依赖',
        'pdo_mysql' => '连接 MySQL',
        'exif' => '读取图片 EXIF 信息',
    ];

    public function category(): string
    {
        return 'PHP 扩展';
    }

    public function run(): array
    {
        $results = [];

        foreach (self::REQUIRED as $ext => $reason) {
            $results[] = $this->checkOne($ext, $reason, true);
        }

        foreach (self::RECOMMENDED as $ext => $reason) {
            $results[] = $this->checkOne($ext, $reason, false);
        }

        return $results;
    }

    private function checkOne(string $ext, string $reason, bool $required): Result
    {
        $title = 'ext-' . $ext;

        if (extension_loaded($ext)) {
            return Result::ok($title, '已启用');
        }

        if ($required) {
            return Result::fail($title, '未安装 — ' . $reason, '安装方式：apt install php-' . $ext . ' 或修改 php.ini 启用');
        }

        return Result::warn($title, '未安装 — ' . $reason, '仅在用到相关功能时安装，不影响基础运行');
    }
}
