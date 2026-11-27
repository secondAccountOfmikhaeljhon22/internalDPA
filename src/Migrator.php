<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Menjalankan file SQL di direktori migrations secara berurutan.
 * Setiap migration hanya dijalankan sekali dan dicatat di schema_migrations.
 */
final class Migrator
{
    private const TABLE = 'schema_migrations';

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return list<array{version:string, status:string}>
     */
    public function run(string $directory): array
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS ' . self::TABLE . ' (
                version VARCHAR(64) NOT NULL PRIMARY KEY,
                applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $applied = $this->applied();
        $results = [];
        $files = glob(rtrim($directory, '/\\') . '/*.sql') ?: [];
        sort($files, SORT_STRING);

        foreach ($files as $file) {
            $version = basename($file);

            if (isset($applied[$version])) {
                $results[] = ['version' => $version, 'status' => 'skipped'];
                continue;
            }

            $sql = (string) file_get_contents($file);

            foreach ($this->statements($sql) as $statement) {
                $this->pdo->exec($statement);
            }

            $insert = $this->pdo->prepare('INSERT INTO ' . self::TABLE . ' (version) VALUES (?)');
            $insert->execute([$version]);

            $results[] = ['version' => $version, 'status' => 'applied'];
        }

        return $results;
    }

    /**
     * @return array<string, true>
     */
    private function applied(): array
    {
        $versions = [];

        foreach ($this->pdo->query('SELECT version FROM ' . self::TABLE) as $row) {
            $versions[(string) $row['version']] = true;
        }

        return $versions;
    }

    /**
     * @return list<string>
     */
    private function statements(string $sql): array
    {
        // Hilangkan komentar baris agar tidak ikut tereksekusi.
        $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? '';

        $statements = preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [];

        return array_values(array_filter(
            array_map(static fn (string $statement): string => trim($statement), $statements),
            static fn (string $statement): bool => $statement !== ''
        ));
    }
}
