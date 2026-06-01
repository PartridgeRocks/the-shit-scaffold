<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use TheShit\Scaffold\Commands\ValidateCommand;
use TheShit\Scaffold\Config\ScaffoldConfig;
use Illuminate\Console\Application as Artisan;
use Illuminate\Container\Container;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

class ValidateCommandTest extends TestCase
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
    public function it_validates_a_valid_configuration(): void
    {
        $configFile = $this->tempDir . '/config.json';
        $config = [
            'models' => [
                'Post' => [
                    'columns' => [
                        'title' => 'string',
                        'body' => 'text',
                        'published' => 'boolean',
                    ],
                    'relationships' => [],
                ],
                'Category' => [
                    'columns' => [
                        'name' => 'string',
                    ],
                    'relationships' => [],
                ],
            ],
        ];

        file_put_contents($configFile, json_encode($config));

        // Create a minimal Artisan app for testing
        $container = new Container();
        $artisan = new Artisan($container, null, '1.0');
        $artisan->add(new ValidateCommand());

        $command = $artisan->find('scaffold:validate');
        $tester = new CommandTester($command);
        $exitCode = $tester->execute(['config' => $configFile]);

        $this->assertEquals(0, $exitCode);
        $this->assertStringContainsString('valid', strtolower($tester->getDisplay()));
    }

    /** @test */
    public function it_fails_validation_for_invalid_configuration(): void
    {
        $configFile = $this->tempDir . '/config.json';
        $config = [
            'models' => [
                'InvalidName' => [ // Not PascalCase
                    'columns' => [
                        'title' => 'string',
                    ],
                    'relationships' => [],
                ],
            ],
        ];

        file_put_contents($configFile, json_encode($config));

        $container = new Container();
        $artisan = new Artisan($container, null, '1.0');
        $artisan->add(new ValidateCommand());

        $command = $artisan->find('scaffold:validate');
        $tester = new CommandTester($command);
        $exitCode = $tester->execute(['config' => $configFile]);

        $this->assertEquals(1, $exitCode);
        $this->assertStringContainsString('failed', strtolower($tester->getDisplay()));
    }

    /** @test */
    public function it_reports_config_file_not_found(): void
    {
        $container = new Container();
        $artisan = new Artisan($container, null, '1.0');
        $artisan->add(new ValidateCommand());

        $command = $artisan->find('scaffold:validate');
        $tester = new CommandTester($command);
        $exitCode = $tester->execute(['config' => '/nonexistent/config.json']);

        $this->assertEquals(1, $exitCode);
        $this->assertStringContainsString('not found', $tester->getDisplay());
    }
}
