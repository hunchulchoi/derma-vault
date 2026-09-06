<?php

declare(strict_types=1);

namespace DermaVault\Storage;

use Aws\S3\S3Client;
use InvalidArgumentException;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;

final class S3ObjectStorage implements ObjectStorage
{
    public function __construct(private readonly S3Client $client, private readonly string $bucket)
    {
        if (trim($bucket) === '') {
            throw new InvalidArgumentException('Object storage bucket is required.');
        }
    }

    public static function fromEnvironment(): self
    {
        $endpoint = self::environment('S3_ENDPOINT', 'AWS_ENDPOINT_URL_S3', 'AWS_ENDPOINT');
        $region = self::environment('S3_REGION', 'AWS_REGION') ?: 'us-east-1';
        $accessKey = self::environment('S3_ACCESS_KEY_ID', 'AWS_ACCESS_KEY_ID');
        $secretKey = self::environment('S3_SECRET_ACCESS_KEY', 'AWS_SECRET_ACCESS_KEY');

        $configuration = [
            'version' => 'latest',
            'region' => $region,
            'use_path_style_endpoint' => self::environmentBoolean('S3_FORCE_PATH_STYLE', 'AWS_S3_FORCE_PATH_STYLE'),
        ];

        if ($endpoint !== null) {
            $configuration['endpoint'] = $endpoint;
        }

        if ($accessKey !== null && $secretKey !== null) {
            $configuration['credentials'] = ['key' => $accessKey, 'secret' => $secretKey];
        }

        return new self(
            new S3Client($configuration),
            self::environment('S3_BUCKET', 'AWS_S3_BUCKET') ?? '',
        );
    }

    public function putPrivate(string $key, StreamInterface $body, string $contentType): void
    {
        $this->assertPrivateKey($key);
        $this->client->putObject([
            'Bucket' => $this->bucket,
            'Key' => $key,
            'Body' => $body,
            'ContentType' => $contentType,
        ]);
    }

    public static function assertTrustedRedirect(string $url): void
    {
        $endpoint = self::environment('S3_ENDPOINT', 'AWS_ENDPOINT_URL_S3', 'AWS_ENDPOINT');
        $trusted = $endpoint === null ? false : parse_url($endpoint);
        $target = parse_url($url);
        foreach ([$trusted, $target] as $parts) {
            if (
                ! is_array($parts)
                || ! isset($parts['host'], $parts['scheme'])
                || ! in_array(strtolower($parts['scheme']), ['https', 'http'], true)
                || isset($parts['user']) || isset($parts['pass'])
            ) {
                throw new InvalidArgumentException('Invalid evidence redirect origin.');
            }
        }

        $port = static fn (array $parts): int => $parts['port']
            ?? (strtolower($parts['scheme']) === 'https' ? 443 : 80);
        if (
            strtolower($target['host']) !== strtolower($trusted['host'])
            || strtolower($target['scheme']) !== strtolower($trusted['scheme'])
            || $port($target) !== $port($trusted)
            || preg_match('/[\x00-\x20\x7f\\\\]/', $url) === 1
        ) {
            throw new InvalidArgumentException('Untrusted evidence redirect origin.');
        }
    }

    public function temporaryUrl(string $key, int $ttlSeconds): UriInterface
    {
        $this->assertPrivateKey($key);

        if ($ttlSeconds < 1 || $ttlSeconds > 604800) {
            throw new InvalidArgumentException('Signed URL expiration must be between 1 second and 7 days.');
        }

        $request = $this->client->createPresignedRequest(
            $this->client->getCommand('GetObject', ['Bucket' => $this->bucket, 'Key' => $key]),
            '+' . $ttlSeconds . ' seconds',
        );

        return $request->getUri();
    }

    public function delete(string $key): void
    {
        $this->assertPrivateKey($key);
        $this->client->deleteObject(['Bucket' => $this->bucket, 'Key' => $key]);
    }

    public static function materialKey(): string
    {
        return 'materials/' . self::uuidV4();
    }

    public static function evidenceKey(): string
    {
        return 'evidence/' . self::uuidV4();
    }

    public static function isMaterialKey(string $key): bool
    {
        return self::isPrivateKey($key, 'materials');
    }

    public static function isEvidenceKey(string $key): bool
    {
        return self::isPrivateKey($key, 'evidence');
    }

    private function assertPrivateKey(string $key): void
    {
        if (! self::isPrivateKey($key)) {
            throw new InvalidArgumentException('Only generated private object keys may be used.');
        }
    }

    private static function isPrivateKey(string $key, ?string $prefix = null): bool
    {
        $keyPrefix = $prefix ?? '(?:materials|evidence)';
        $privateKeyPattern = '#^' . $keyPrefix . '/[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-'
            . '[89ab][0-9a-f]{3}-[0-9a-f]{12}$#i';

        return preg_match($privateKeyPattern, $key) === 1;
    }

    private static function uuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    private static function environment(string ...$names): ?string
    {
        foreach ($names as $name) {
            $value = getenv($name);
            if ($value !== false && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    private static function environmentBoolean(string ...$names): bool
    {
        return filter_var(self::environment(...$names) ?? 'false', FILTER_VALIDATE_BOOL);
    }
}
