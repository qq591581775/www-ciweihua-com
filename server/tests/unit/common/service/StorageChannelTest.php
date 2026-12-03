<?php

declare(strict_types=1);

namespace tests\unit\common\service;

use app\common\service\storage\StorageManager;
use app\common\service\storage\engine\Local;
use PHPUnit\Framework\TestCase;

/**
 * 云存储通道验证：五引擎注册 + 本地引擎真实落盘 / 删除.
 */
class StorageChannelTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir() . '/movesay-storage-' . bin2hex(random_bytes(4));
        mkdir($this->root, 0755, true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->root)) {
            foreach (glob($this->root . '/*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($this->root);
        }
        parent::tearDown();
    }

    public function testStorageRegistersFiveEngines(): void
    {
        $options = StorageManager::options();

        foreach (['local', 'aliyun', 'qcloud', 'qiniu', 's3'] as $name) {
            $this->assertArrayHasKey($name, $options);
        }
        $this->assertSame('local', StorageManager::default());
    }

    public function testLocalEngineUploadsAndDeletesRealFile(): void
    {
        $source = $this->root . '/source.txt';
        file_put_contents($source, 'movesay');

        $engine = new Local(['root' => $this->root, 'prefix' => 'uploads']);
        $result = $engine->upload($source, 'demo/hello.txt');

        $this->assertSame('uploads/demo/hello.txt', $result['key']);
        $this->assertSame(7, $result['size']);
        $this->assertSame('/uploads/demo/hello.txt', $result['url']);
        $this->assertFileExists($this->root . '/uploads/demo/hello.txt');

        $this->assertTrue($engine->delete('demo/hello.txt'));
        $this->assertFileDoesNotExist($this->root . '/uploads/demo/hello.txt');
    }

    public function testLocalEngineRejectsMissingSource(): void
    {
        $engine = new Local(['root' => $this->root]);

        $this->expectExceptionMessage('本地文件不存在或不可读');
        $engine->upload($this->root . '/missing.txt', 'demo/missing.txt');
    }
}
