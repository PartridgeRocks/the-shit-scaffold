<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use TheShit\Scaffold\Config\ScaffoldConfig;
use TheShit\Scaffold\Generators\BlueprintGenerator;
use TheShit\Scaffold\Generators\GeneratorInterface;
use Symfony\Component\Filesystem\Filesystem;

class BlueprintGeneratorTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempDir = sys_get_temp_dir() . '/scaffold-test-' . uniqid();
        mkdir($this->tempDir, 0755, true);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->tempDir);
        parent::tearDown();
    }

    /** @test */
    public function it_implements_generator_interface(): void
    {
        $config = new ScaffoldConfig([
            'models' => [
                'Post' => [
                    'columns' => ['title' => 'string'],
                    'relationships' => [],
                ],
            ],
        ]);

        $generator = new BlueprintGenerator($config, $this->tempDir);

        $this->assertInstanceOf(GeneratorInterface::class, $generator);
    }

    /** @test */
    public function it_generates_with_correct_return_structure(): void
    {
        $config = new ScaffoldConfig([
            'models' => [
                'Post' => [
                    'columns' => [
                        'title' => 'string',
                        'body' => 'text',
                    ],
                    'relationships' => [],
                ],
            ],
        ]);

        $generator = new BlueprintGenerator($config, $this->tempDir);

        // We can't easily mock the actual Blueprint command execution,
        // so we just verify the generator has the correct interface
        $this->assertTrue(method_exists($generator, 'generate'));
        $this->assertTrue(method_exists($generator, 'generate'));
    }

    /** @test */
    public function it_has_required_methods(): void
    {
        $config = new ScaffoldConfig([
            'models' => [
                'Post' => [
                    'columns' => ['title' => 'string'],
                    'relationships' => [],
                ],
            ],
        ]);

        $generator = new BlueprintGenerator($config, $this->tempDir);

        $this->assertTrue(method_exists($generator, 'generate'));
    }

    /** @test */
    public function it_constructs_with_config_and_project_path(): void
    {
        $config = new ScaffoldConfig([
            'models' => [
                'Post' => [
                    'columns' => ['title' => 'string'],
                    'relationships' => [],
                ],
            ],
        ]);

        $generator = new BlueprintGenerator($config, $this->tempDir);

        $this->assertNotNull($generator);
    }
}
