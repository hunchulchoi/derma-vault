<?php
declare(strict_types=1);

// Offline metadata/integrity checks only. This helper never executes SQL or config.
function refuse(string $message): never { throw new RuntimeException($message); }
function inventory(string $prefix, string $file): array
{
    if (!preg_match('/^[A-Za-z][A-Za-z0-9_]*_$/D', $prefix)) { refuse('Invalid table prefix.'); }
    $required = ['commentmeta', 'comments', 'links', 'options', 'postmeta', 'posts', 'term_relationships', 'term_taxonomy', 'termmeta', 'terms', 'usermeta', 'users', 'derma_vault_audit_log'];
    $allowed = array_map(static fn ($suffix) => $prefix . $suffix, [...$required, 'relevanssi', 'relevanssi_log', 'relevanssi_stopwords']);
    $tables = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!$tables || count($tables) !== count(array_unique($tables))) { refuse('Empty or duplicate table inventory.'); }
    foreach ($tables as $table) { if (!in_array($table, $allowed, true)) { refuse('Table inventory includes an unsupported or foreign table.'); } }
    foreach ($required as $suffix) { if (!in_array($prefix . $suffix, $tables, true)) { refuse('Required instance table missing.'); } }
    sort($tables, SORT_STRING);
    return $tables;
}
function sqlInventory(string $path, array $tables): array
{
    $created = []; $rows = array_fill_keys($tables, 0);
    $file = fopen($path, 'rb');
    while (($line = fgets($file)) !== false) {
        if (preg_match('/^CREATE TABLE `([^`]+)`/', $line, $match)) { $created[] = $match[1]; }
        if (preg_match('/^INSERT INTO `([^`]+)` VALUES /', $line, $match)) {
            if (!array_key_exists($match[1], $rows)) { refuse('SQL inserts reference foreign tables.'); }
            $rows[$match[1]]++;
        }
    }
    fclose($file); sort($created, SORT_STRING);
    if ($created !== $tables) { refuse('SQL table inventory differs from confirmed instance.'); }
    // This is an inventory check, NOT a SQL execution safety parser.
    return $rows;
}
function objectInventory(string $directory): array
{
    $result = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)) as $entry) {
        $key = substr($entry->getPathname(), strlen($directory) + 1);
        if ($entry->isLink() || !$entry->isFile() || !preg_match('#^(materials|evidence)/[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$#iD', $key)) { refuse('Unsupported object path or file type.'); }
        $result[$key] = hash_file('sha256', $entry->getPathname());
    }
    ksort($result, SORT_STRING); return $result;
}
function tarInventory(string $path): array
{
    // Parse the fixed tar subset produced by our writer. Never extract archives.
    $file = fopen($path, 'rb'); $objects = []; $seen = []; $roots = [];
    while (true) {
        $header = fread($file, 512);
        if ($header === str_repeat("\0", 512)) {
            $tail = stream_get_contents($file);
            if (trim($tail, "\0") !== '') { refuse('Unexpected trailing archive data.'); }
            break;
        }
        if (strlen($header) !== 512) { refuse('Truncated archive.'); }
        $checksum = substr($header, 148, 8);
        $checkHeader = substr_replace($header, str_repeat(' ', 8), 148, 8);
        if (array_sum(unpack('C*', $checkHeader)) !== octdec(trim($checksum, " \0"))) { refuse('Invalid tar header checksum.'); }
        $name = rtrim(substr($header, 0, 100), "\0");
        $prefix = rtrim(substr($header, 345, 155), "\0");
        if ($prefix !== '') { $name = $prefix . '/' . $name; }
        $type = $header[156]; $rawSize = trim(substr($header, 124, 12), " \0");
        if (!preg_match('/^[0-7]+$/D', $rawSize)) { refuse('Unsupported tar size.'); }
        $size = octdec($rawSize);
        if (isset($seen[$name])) { refuse('Duplicate archive path.'); } $seen[$name] = true;
        if ($type === '5' && in_array($name, ['materials/', 'evidence/'], true) && $size === 0) { $roots[] = $name; continue; }
        if (!in_array($type, ['0', "\0"], true) || !preg_match('#^(materials|evidence)/[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$#iD', $name)) { refuse('Unsafe archive member path or type.'); }
        $hash = hash_init('sha256'); $remaining = $size;
        while ($remaining > 0) {
            $chunk = fread($file, min(1048576, $remaining));
            if ($chunk === '') { refuse('Truncated archive member.'); }
            hash_update($hash, $chunk); $remaining -= strlen($chunk);
        }
        $padding = (512 - ($size % 512)) % 512;
        if ($padding && strlen(fread($file, $padding)) !== $padding) { refuse('Truncated archive padding.'); }
        $objects[$name] = hash_final($hash);
    }
    fclose($file); sort($roots);
    if ($roots !== ['evidence/', 'materials/']) { refuse('Missing archive roots.'); }
    ksort($objects, SORT_STRING); return $objects;
}
try {
    $mode = $argv[1] ?? '';
    if ($mode === 'inventory') { echo implode(',', inventory($argv[2], $argv[3])); exit; }
    if ($mode === 'cipherchecks') {
        $directory = $argv[2];
        $expected = ['database.sql.age', 'evidence-versions.json.age', 'manifest.json.age', 'materials-versions.json.age', 'minio-objects.tar.age', 'runtime-config.php.age', 'tables.txt.age'];
        $seen = [];
        if (is_link("$directory/SHA256SUMS")) { refuse('Symlinked checksums.'); }
        foreach (file("$directory/SHA256SUMS", FILE_IGNORE_NEW_LINES) as $line) {
            if (!preg_match('/^([a-f0-9]{64})  ([a-z.-]+)$/D', $line, $match) || !in_array($match[2], $expected, true) || isset($seen[$match[2]])) { refuse('Invalid checksum inventory.'); }
            $path = "$directory/" . $match[2];
            if (is_link($path) || !is_file($path) || !hash_equals($match[1], hash_file('sha256', $path))) { refuse('Ciphertext checksum mismatch.'); }
            $seen[$match[2]] = true;
        }
        $names = array_keys($seen); sort($names);
        if ($names !== $expected) { refuse('Required ciphertext checksum missing.'); }
        exit;
    }
    $stage = $argv[2]; $scope = $argv[3];
    $artifacts = ['database.sql', 'minio-objects.tar', 'runtime-config.php', 'materials-versions.json', 'evidence-versions.json', 'tables.txt'];
    if ($mode === 'create') {
        $tables = inventory($argv[4], "$stage/tables.txt");
        $manifest = ['format' => 2, 'scope' => $scope, 'table_prefix' => $argv[4], 'tables' => $tables,
            'sql_rows' => sqlInventory("$stage/database.sql", $tables), 'objects' => objectInventory("$stage/objects"),
            'artifacts' => [], 'recovery_status' => 'offline artifacts only; live restore disabled'];
        foreach ($artifacts as $name) { $manifest['artifacts'][$name] = hash_file('sha256', "$stage/$name"); }
        file_put_contents("$stage/manifest.json", json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    } elseif ($mode === 'verify') {
        $manifest = json_decode(file_get_contents("$stage/manifest.json"), true, flags: JSON_THROW_ON_ERROR);
        if (($manifest['format'] ?? null) !== 2 || ($manifest['scope'] ?? null) !== $scope || array_keys($manifest['artifacts'] ?? []) !== $artifacts) { refuse('Encrypted manifest format, artifact set or scope mismatch.'); }
        foreach ($artifacts as $name) { if (!hash_equals($manifest['artifacts'][$name], hash_file('sha256', "$stage/$name"))) { refuse('Decrypted artifact does not match encrypted manifest.'); } }
        $tables = inventory($manifest['table_prefix'], "$stage/tables.txt");
        if ($tables !== $manifest['tables'] || sqlInventory("$stage/database.sql", $tables) !== $manifest['sql_rows']) { refuse('SQL/table inventory mismatch.'); }
        if (tarInventory("$stage/minio-objects.tar") !== $manifest['objects']) { refuse('Object inventory or content mismatch.'); }
        foreach (['materials', 'evidence'] as $prefix) { json_decode(file_get_contents("$stage/$prefix-versions.json"), true, flags: JSON_THROW_ON_ERROR); }
        $config = file_get_contents("$stage/runtime-config.php");
        foreach (['AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT'] as $key) {
            if (!str_contains($config, "'" . $key . "'") && !str_contains($config, '"' . $key . '"')) { refuse('Runtime configuration salt/key definition missing.'); }
        }
        echo 'PASS: decrypted artifacts, encrypted manifest, exact table/row inventory, config artifact and object paths/content verified offline.' . PHP_EOL;
    } else { refuse('Unknown recovery metadata operation.'); }
} catch (Throwable $error) { fwrite(STDERR, 'Recovery metadata refused: ' . $error->getMessage() . PHP_EOL); exit(1); }
