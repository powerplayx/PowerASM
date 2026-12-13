<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

/**
 * Thai postal-code reference data used by the registration address search.
 */
final class Zipcode
{
    private function __construct()
    {
    }

    /**
     * Import or refresh rows from the legacy JSON file.
     *
     * @return array{valid: int, inserted: int, updated: int, unchanged: int}
     */
    public static function importFromJson(string $file): array
    {
        $raw = is_file($file) ? @file_get_contents($file) : false;
        $rows = is_string($raw) ? json_decode($raw, true) : null;

        if (!is_array($rows)) {
            throw new \RuntimeException('Cannot read zipcode data from ' . $file);
        }

        $valid = 0;
        $inserted = 0;
        $updated = 0;
        $unchanged = 0;

        Database::transaction(static function () use ($rows, &$valid, &$inserted, &$updated, &$unchanged): void {
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }

                $locationCode = trim((string) ($row['location_code'] ?? ''));
                $province = trim((string) ($row['province'] ?? ''));
                $amphur = trim((string) ($row['amphur'] ?? ''));
                $tambol = trim((string) ($row['tambol'] ?? ''));
                $zipcode = trim((string) ($row['zipcode'] ?? ''));

                if ($locationCode === '' || $province === '' || $amphur === '' || $tambol === '' || $zipcode === '') {
                    continue;
                }

                $valid++;
                $statement = Database::run(
                    'INSERT INTO zipcodes (location_code, province, amphur, tambol, zipcode)
                     VALUES (?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE
                        province = VALUES(province),
                        amphur = VALUES(amphur),
                        tambol = VALUES(tambol),
                        zipcode = VALUES(zipcode)',
                    [
                        mb_substr($locationCode, 0, 10),
                        mb_substr($province, 0, 120),
                        mb_substr($amphur, 0, 120),
                        mb_substr($tambol, 0, 120),
                        mb_substr($zipcode, 0, 10),
                    ]
                );

                $affected = $statement->rowCount();
                if ($affected === 1) {
                    $inserted++;
                } elseif ($affected === 2) {
                    $updated++;
                } else {
                    $unchanged++;
                }
            }
        });

        return [
            'valid' => $valid,
            'inserted' => $inserted,
            'updated' => $updated,
            'unchanged' => $unchanged,
        ];
    }

    /**
     * Partial-match search across tambol, amphur, province, postal code and
     * location code. Multiple words must all match.
     *
     * @return list<array<string, string>>
     */
    public static function search(string $query, int $limit = 12): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $limit = max(1, min(50, $limit));
        $tokens = array_values(array_filter(preg_split('/\s+/u', $query) ?: []));
        if ($tokens === []) {
            return [];
        }

        $where = [];
        $params = [];
        foreach ($tokens as $token) {
            $like = '%' . $token . '%';
            $where[] = '(tambol LIKE ? OR amphur LIKE ? OR province LIKE ? OR zipcode LIKE ? OR location_code LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $rankingLike = '%' . $query . '%';
        array_push($params, $rankingLike, $rankingLike, $rankingLike, $rankingLike);

        $sql = 'SELECT location_code, tambol, amphur, province, zipcode
                FROM zipcodes
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY
                    CASE
                        WHEN tambol LIKE ? THEN 0
                        WHEN amphur LIKE ? THEN 1
                        WHEN zipcode LIKE ? THEN 2
                        WHEN province LIKE ? THEN 3
                        ELSE 4
                    END,
                    tambol, amphur, province, zipcode
                LIMIT ' . $limit;

        return Database::fetchAll($sql, $params);
    }
}
