<?php

declare(strict_types=1);

namespace DermaVault\Tests\Smoke;

use PHPUnit\Framework\TestCase;

final class EnvironmentTest extends TestCase
{
    public function testRequiredStorageVariablesAreDeclared(): void
    {
        $examplePath = dirname(__DIR__, 2) . '/.env.example';
        self::assertFileExists($examplePath);

        $example = file_get_contents($examplePath);
        self::assertIsString($example);

        foreach ([
            'S3_ENDPOINT',
            'S3_BUCKET',
            'S3_ACCESS_KEY_ID',
            'S3_SECRET_ACCESS_KEY',
            'S3_REGION',
        ] as $key) {
            self::assertStringContainsString($key . '=', $example);
        }
    }

    public function testPhpunitConfigurationDefersDatabaseSettingsToTheEnvironment(): void
    {
        $configuration = file_get_contents(dirname(__DIR__, 2) . '/phpunit.xml.dist');
        self::assertIsString($configuration);

        foreach (['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'] as $key) {
            self::assertStringNotContainsString('<env name="' . $key . '"', $configuration);
        }
    }
}
