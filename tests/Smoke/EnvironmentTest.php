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
}
