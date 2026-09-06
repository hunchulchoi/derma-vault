<?php
declare(strict_types=1);
// Execute inside each deployed PHP service after recreation.
$bytes = static function (string $value): int {
    return (int) $value * match (strtolower(substr(trim($value), -1))) {
        'g' => 1024 ** 3, 'm' => 1024 ** 2, 'k' => 1024, default => 1,
    };
};
if ($bytes(ini_get('upload_max_filesize')) < 10 * 1024 ** 2
    || $bytes(ini_get('post_max_size')) < 12 * 1024 ** 2) {
    fwrite(STDERR, "FAIL: loaded PHP configuration does not support the promised 10 MiB uploads.\n");
    exit(1);
}
echo "PASS: loaded PHP upload and POST limits support 10 MiB files.\n";
