<?php

function coins_default_categories(): array
{
    return [
        ['slug' => 'ancient', 'name' => 'Ancient', 'icon' => 'AN', 'description' => 'Earliest forms of currency from ancient civilizations.', 'source_file' => 'ancient_coins_detail.json', 'sort_order' => 1],
        ['slug' => 'asian', 'name' => 'Asian', 'icon' => 'AS', 'description' => 'Coins from Asia including India, China, Japan, and nearby regions.', 'source_file' => 'asian_coins_detail.json', 'sort_order' => 2],
        ['slug' => 'european', 'name' => 'European', 'icon' => 'EU', 'description' => 'Historic and modern coinage from European kingdoms and nations.', 'source_file' => 'european_coins_detail.json', 'sort_order' => 3],
        ['slug' => 'islamic', 'name' => 'Islamic', 'icon' => 'IS', 'description' => 'Coins from Islamic empires and dynasties.', 'source_file' => 'islamic_coins_detail.json', 'sort_order' => 4],
        ['slug' => 'american', 'name' => 'American', 'icon' => 'AM', 'description' => 'Coins from North and South America across periods.', 'source_file' => 'american_coins_detail.json', 'sort_order' => 5],
        ['slug' => 'african', 'name' => 'African', 'icon' => 'AF', 'description' => 'Coins from African regions and kingdoms.', 'source_file' => 'african_coins_detail.json', 'sort_order' => 6],
        ['slug' => 'chinese', 'name' => 'Chinese', 'icon' => 'CH', 'description' => 'Imperial and modern coinage from China.', 'source_file' => 'chinese_coins_detail.json', 'sort_order' => 7],
        ['slug' => 'indian', 'name' => 'Indian', 'icon' => 'IN', 'description' => 'Coins from Indian dynasties and republic era.', 'source_file' => 'indian_coins_detail.json', 'sort_order' => 8],
        ['slug' => 'medieval', 'name' => 'Medieval', 'icon' => 'MD', 'description' => 'Coins from medieval eras around the world.', 'source_file' => 'medieval_coins_detail.json', 'sort_order' => 9],
        ['slug' => 'bullion', 'name' => 'Bullion', 'icon' => 'BU', 'description' => 'Modern bullion and investment-grade coinage.', 'source_file' => 'modern_bullion_detail.json', 'sort_order' => 10],
        ['slug' => 'world', 'name' => 'World', 'icon' => 'WD', 'description' => 'Broader world catalog for major coin types across countries and eras.', 'source_file' => 'world_coins_verified.json', 'sort_order' => 11],
    ];
}

function coins_normalize_text(string $value): string
{
    return strtolower(trim(preg_replace('/\s+/', ' ', $value)));
}

function coins_build_uniqueness_hash(
    string $name,
    string $country,
    string $yearLabel,
    string $material,
    string $period = '',
    string $origin = '',
    string $estimatedValue = '',
    string $description = '',
    string $significance = '',
    string $image = '',
    string $imageSource = '',
    string $imageLicense = '',
    string $imageAttribution = '',
    string $sourceName = '',
    string $sourceUrl = '',
    string $sourceRefId = '',
    string $dataQuality = ''
): string
{
    $raw = implode('|', [
        coins_normalize_text($name),
        coins_normalize_text($country),
        coins_normalize_text($yearLabel),
        coins_normalize_text($material),
        coins_normalize_text($period),
        coins_normalize_text($origin),
        coins_normalize_text($estimatedValue),
        coins_normalize_text($description),
        coins_normalize_text($significance),
        coins_normalize_text($dataQuality),
    ]);

    return sha1($raw);
}

function coins_build_record_hash(array $coin): string
{
    return coins_build_uniqueness_hash(
        (string) ($coin['name'] ?? ''),
        (string) ($coin['country'] ?? ($coin['origin'] ?? '')),
        (string) ($coin['year_label'] ?? ($coin['year'] ?? '')),
        (string) ($coin['material'] ?? ''),
        (string) ($coin['period'] ?? ''),
        (string) ($coin['origin'] ?? ''),
        (string) ($coin['estimated_value'] ?? ($coin['value'] ?? '')),
        (string) ($coin['description'] ?? ''),
        (string) ($coin['significance'] ?? ''),
        (string) ($coin['data_quality'] ?? 'community')
    );
}

function coins_record_score(array $coin): int
{
    $score = 0;
    $quality = trim((string) ($coin['data_quality'] ?? 'community'));

    if ($quality === 'verified') {
        $score += 300;
    } elseif ($quality === 'draft') {
        $score += 100;
    } else {
        $score += 200;
    }

    if ((int) ($coin['image_verified'] ?? 0) === 1) {
        $score += 75;
    }

    foreach (['name', 'period', 'country', 'origin', 'material', 'year_label', 'estimated_value', 'description', 'significance'] as $field) {
        if (trim((string) ($coin[$field] ?? '')) !== '') {
            $score += 10;
        }
    }

    if ((int) ($coin['is_active'] ?? 1) === 1) {
        $score += 5;
    }

    return $score;
}

function coins_select_better_record(array $current, array $candidate): array
{
    $currentScore = coins_record_score($current);
    $candidateScore = coins_record_score($candidate);

    if ($candidateScore !== $currentScore) {
        return $candidateScore > $currentScore ? $candidate : $current;
    }

    $currentUpdated = strtotime((string) ($current['updated_at'] ?? '')) ?: 0;
    $candidateUpdated = strtotime((string) ($candidate['updated_at'] ?? '')) ?: 0;
    if ($candidateUpdated !== $currentUpdated) {
        return $candidateUpdated > $currentUpdated ? $candidate : $current;
    }

    return ((int) $candidate['id']) > ((int) $current['id']) ? $candidate : $current;
}

function coins_normalize_existing_records(mysqli $conn): array
{
    $summary = [
        'updated' => 0,
        'removed' => 0,
    ];

    $result = $conn->query('SELECT id, category_id, name, period, country, origin, material, year_label, estimated_value, description, significance, image, image_source, image_license, image_attribution, image_verified, source_name, source_url, source_ref_id, data_quality, uniqueness_hash, is_active, updated_at FROM coins ORDER BY id ASC');
    if (!$result) {
        return $summary;
    }

    $groups = [];
    while ($row = $result->fetch_assoc()) {
        $hash = coins_build_record_hash($row);
        $row['_computed_hash'] = $hash;
        if (!isset($groups[$hash])) {
            $groups[$hash] = [];
        }
        $groups[$hash][] = $row;
    }

    $keepers = [];
    $deleteIds = [];
    foreach ($groups as $hash => $rows) {
        $keeper = $rows[0];
        foreach ($rows as $row) {
            $keeper = coins_select_better_record($keeper, $row);
        }

        $keepers[$hash] = $keeper;

        foreach ($rows as $row) {
            if ((int) $row['id'] !== (int) $keeper['id']) {
                $deleteIds[] = (int) $row['id'];
            }
        }
    }

    if ($deleteIds) {
        foreach (array_chunk($deleteIds, 100) as $chunk) {
            $idList = implode(',', array_map('intval', $chunk));
            if ($idList === '') {
                continue;
            }

            if ($conn->query("DELETE FROM coins WHERE id IN ($idList)")) {
                $summary['removed'] += $conn->affected_rows;
            }
        }
    }

    $updateStmt = $conn->prepare('UPDATE coins SET uniqueness_hash = ? WHERE id = ?');
    if ($updateStmt) {
        foreach ($keepers as $hash => $keeper) {
            if ((string) ($keeper['uniqueness_hash'] ?? '') !== $hash) {
                $id = (int) $keeper['id'];
                $updateStmt->bind_param('si', $hash, $id);
                if ($updateStmt->execute()) {
                    $summary['updated']++;
                }
            }
        }
        $updateStmt->close();
    }

    return $summary;
}

function coins_column_exists(mysqli $conn, string $table, string $column): bool
{
    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('ss', $table, $column);
    $stmt->execute();

    if (method_exists($stmt, 'get_result')) {
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        return (int) ($row['c'] ?? 0) > 0;
    }

    $stmt->bind_result($count);
    $stmt->fetch();
    $stmt->close();

    return (int) $count > 0;
}

function coins_ensure_tables(mysqli $conn): void
{
    $conn->query("CREATE TABLE IF NOT EXISTS coin_categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(80) NOT NULL UNIQUE,
        name VARCHAR(80) NOT NULL UNIQUE,
        icon VARCHAR(12) NOT NULL DEFAULT 'CN',
        description VARCHAR(255) NOT NULL DEFAULT '',
        source_file VARCHAR(120) DEFAULT NULL,
        sort_order INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS coins (
        id INT AUTO_INCREMENT PRIMARY KEY,
        category_id INT NOT NULL,
        name VARCHAR(180) NOT NULL,
        period VARCHAR(180) NOT NULL DEFAULT '',
        country VARCHAR(180) NOT NULL DEFAULT '',
        origin VARCHAR(180) NOT NULL DEFAULT '',
        material VARCHAR(120) NOT NULL DEFAULT '',
        year_label VARCHAR(80) NOT NULL DEFAULT '',
        estimated_value VARCHAR(120) NOT NULL DEFAULT '',
        description TEXT,
        significance TEXT,
        image VARCHAR(255) NOT NULL DEFAULT '',
        image_source VARCHAR(255) NOT NULL DEFAULT '',
        image_license VARCHAR(120) NOT NULL DEFAULT '',
        image_attribution VARCHAR(255) NOT NULL DEFAULT '',
        image_verified TINYINT(1) NOT NULL DEFAULT 0,
        source_name VARCHAR(180) NOT NULL DEFAULT '',
        source_url VARCHAR(255) NOT NULL DEFAULT '',
        source_ref_id VARCHAR(120) NOT NULL DEFAULT '',
        data_quality ENUM('verified','community','draft') NOT NULL DEFAULT 'community',
        uniqueness_hash CHAR(40) NOT NULL DEFAULT '',
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_category_id (category_id),
        INDEX idx_name (name),
        INDEX idx_country (country),
        INDEX idx_year_label (year_label),
        UNIQUE KEY uniq_coins_fingerprint (uniqueness_hash)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS coin_source_imports (
        id INT AUTO_INCREMENT PRIMARY KEY,
        source_file VARCHAR(120) NOT NULL UNIQUE,
        checksum CHAR(32) NOT NULL DEFAULT '',
        imported_rows INT NOT NULL DEFAULT 0,
        last_imported_at TIMESTAMP NULL DEFAULT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $categoryColumns = [
        'slug' => "VARCHAR(80) NOT NULL DEFAULT ''",
        'name' => "VARCHAR(80) NOT NULL DEFAULT ''",
        'icon' => "VARCHAR(12) NOT NULL DEFAULT 'CN'",
        'description' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'source_file' => 'VARCHAR(120) DEFAULT NULL',
        'sort_order' => 'INT NOT NULL DEFAULT 0',
        'is_active' => 'TINYINT(1) NOT NULL DEFAULT 1',
        'created_at' => 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP',
        'updated_at' => 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
    ];

    foreach ($categoryColumns as $column => $definition) {
        if (!coins_column_exists($conn, 'coin_categories', $column)) {
            $conn->query("ALTER TABLE coin_categories ADD COLUMN $column $definition");
        }
    }

    $coinColumns = [
        'category_id' => 'INT NOT NULL DEFAULT 1',
        'name' => "VARCHAR(180) NOT NULL DEFAULT ''",
        'period' => "VARCHAR(180) NOT NULL DEFAULT ''",
        'country' => "VARCHAR(180) NOT NULL DEFAULT ''",
        'origin' => "VARCHAR(180) NOT NULL DEFAULT ''",
        'material' => "VARCHAR(120) NOT NULL DEFAULT ''",
        'year_label' => "VARCHAR(80) NOT NULL DEFAULT ''",
        'estimated_value' => "VARCHAR(120) NOT NULL DEFAULT ''",
        'description' => 'TEXT',
        'significance' => 'TEXT',
        'image' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'image_source' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'image_license' => "VARCHAR(120) NOT NULL DEFAULT ''",
        'image_attribution' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'image_verified' => 'TINYINT(1) NOT NULL DEFAULT 0',
        'source_name' => "VARCHAR(180) NOT NULL DEFAULT ''",
        'source_url' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'source_ref_id' => "VARCHAR(120) NOT NULL DEFAULT ''",
        'data_quality' => "ENUM('verified','community','draft') NOT NULL DEFAULT 'community'",
        'uniqueness_hash' => "CHAR(40) NOT NULL DEFAULT ''",
        'is_active' => 'TINYINT(1) NOT NULL DEFAULT 1',
        'created_at' => 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP',
        'updated_at' => 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
    ];

    foreach ($coinColumns as $column => $definition) {
        if (!coins_column_exists($conn, 'coins', $column)) {
            $conn->query("ALTER TABLE coins ADD COLUMN $column $definition");
        }
    }

    $conn->query('ALTER TABLE coins ADD INDEX idx_category_id (category_id)');
    $conn->query('ALTER TABLE coins ADD INDEX idx_name (name)');
    $conn->query('ALTER TABLE coins ADD INDEX idx_country (country)');
    $conn->query('ALTER TABLE coins ADD INDEX idx_year_label (year_label)');
    $conn->query('ALTER TABLE coins ADD UNIQUE INDEX uniq_coins_fingerprint (uniqueness_hash)');
}


function coins_seed_categories_if_empty(mysqli $conn): void
{
    $select = $conn->prepare('SELECT id FROM coin_categories WHERE slug = ? OR name = ? LIMIT 1');
    $insert = $conn->prepare("INSERT INTO coin_categories (slug, name, icon, description, source_file, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
    $update = $conn->prepare('UPDATE coin_categories SET slug = ?, name = ?, icon = ?, description = ?, source_file = ?, sort_order = ?, is_active = 1 WHERE id = ?');

    if (!$select || !$insert || !$update) {
        if ($select) {
            $select->close();
        }
        if ($insert) {
            $insert->close();
        }
        if ($update) {
            $update->close();
        }
        return;
    }

    foreach (coins_default_categories() as $category) {
        $slug = $category['slug'];
        $name = $category['name'];
        $icon = $category['icon'];
        $description = $category['description'];
        $sourceFile = $category['source_file'];
        $sortOrder = (int) $category['sort_order'];

        $select->bind_param('ss', $slug, $name);
        $select->execute();
        $select->store_result();

        if ($select->num_rows > 0) {
            $select->bind_result($existingId);
            $select->fetch();
            $update->bind_param('sssssii', $slug, $name, $icon, $description, $sourceFile, $sortOrder, $existingId);
            $update->execute();
        } else {
            $insert->bind_param('sssssi', $slug, $name, $icon, $description, $sourceFile, $sortOrder);
            $insert->execute();
        }

        $select->free_result();
    }

    $select->close();
    $insert->close();
    $update->close();
}

function coins_decode_json_file(string $filePath): ?array
{
    if (!is_file($filePath)) {
        return null;
    }

    $raw = file_get_contents($filePath);
    if ($raw === false) {
        return null;
    }

    $attempts = [];
    $attempts[] = $raw;
    $attempts[] = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
    $attempts[] = str_replace("\x00", '', $raw);

    if (function_exists('mb_convert_encoding')) {
        foreach (['UTF-16LE', 'UTF-16BE', 'UTF-32LE', 'UTF-32BE', 'Windows-1252', 'ISO-8859-1'] as $encoding) {
            $attempts[] = mb_convert_encoding($raw, 'UTF-8', $encoding);
        }
    }

    foreach ($attempts as $candidate) {
        $decoded = json_decode((string) $candidate, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }

    return null;
}

function coins_seed_coins_from_json_if_empty(mysqli $conn): array
{
    $summary = ['inserted' => 0, 'skipped' => 0, 'errors' => 0];

    coins_normalize_existing_records($conn);

    $categoryMap = [];
    $catResult = $conn->query("SELECT id, source_file FROM coin_categories WHERE is_active = 1");
    if ($catResult) {
        while ($row = $catResult->fetch_assoc()) {
            $source = trim((string) ($row['source_file'] ?? ''));
            if ($source !== '') {
                $categoryMap[$source] = (int) $row['id'];
            }
        }
    }

    if (!$categoryMap) {
        return $summary;
    }

    $importStateStmt = $conn->prepare('SELECT checksum, imported_rows FROM coin_source_imports WHERE source_file = ? LIMIT 1');
    $importStateUpsertStmt = $conn->prepare("INSERT INTO coin_source_imports (source_file, checksum, imported_rows, last_imported_at)
        VALUES (?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE checksum = VALUES(checksum), imported_rows = VALUES(imported_rows), last_imported_at = NOW()");

    $insert = $conn->prepare("INSERT INTO coins (
            category_id, name, period, country, origin, material, year_label,
            estimated_value, description, significance, image,
            image_source, image_license, image_attribution, image_verified,
            source_name, source_url, source_ref_id, data_quality, uniqueness_hash,
            is_active
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");

    $exists = $conn->prepare('SELECT id FROM coins WHERE uniqueness_hash = ? LIMIT 1');

    if (!$insert || !$exists || !$importStateStmt || !$importStateUpsertStmt) {
        if ($insert) {
            $insert->close();
        }
        if ($exists) {
            $exists->close();
        }
        if ($importStateStmt) {
            $importStateStmt->close();
        }
        if ($importStateUpsertStmt) {
            $importStateUpsertStmt->close();
        }
        return $summary;
    }

    foreach ($categoryMap as $sourceFile => $categoryId) {
        $jsonPath = __DIR__ . '/../data/' . $sourceFile;
        if (!is_file($jsonPath)) {
            $summary['skipped']++;
            continue;
        }

        $checksum = md5_file($jsonPath) ?: '';
        $alreadyImported = false;
        if ($checksum !== '') {
            $importStateStmt->bind_param('s', $sourceFile);
            $importStateStmt->execute();
            if (method_exists($importStateStmt, 'get_result')) {
                $stateResult = $importStateStmt->get_result();
                if ($stateResult) {
                    $stateRow = $stateResult->fetch_assoc();
                    if ($stateRow && (string) ($stateRow['checksum'] ?? '') === $checksum && (int) ($stateRow['imported_rows'] ?? 0) > 0) {
                        $alreadyImported = true;
                    }
                }
            }
        }

        if ($alreadyImported) {
            $summary['skipped']++;
            continue;
        }

        $rows = coins_decode_json_file($jsonPath);
        if (!is_array($rows)) {
            $summary['errors']++;
            continue;
        }

        $fileInserted = 0;

        foreach ($rows as $coin) {
            if (!is_array($coin)) {
                $summary['skipped']++;
                continue;
            }

            $name = trim((string) ($coin['name'] ?? 'Unnamed Coin'));
            $period = trim((string) ($coin['period'] ?? ''));
            $country = trim((string) ($coin['country'] ?? ($coin['origin'] ?? '')));
            $origin = trim((string) ($coin['origin'] ?? ($coin['country'] ?? '')));
            $material = trim((string) ($coin['material'] ?? ''));
            $yearLabel = trim((string) ($coin['year'] ?? ''));
            $estimatedValue = trim((string) ($coin['value'] ?? ''));
            $description = trim((string) ($coin['description'] ?? ''));
            $significance = trim((string) ($coin['significance'] ?? ''));
            $image = trim((string) ($coin['image'] ?? ''));
            $imageSource = trim((string) ($coin['image_source'] ?? ($coin['source_url'] ?? '')));
            $imageLicense = trim((string) ($coin['image_license'] ?? ''));
            $imageAttribution = trim((string) ($coin['image_attribution'] ?? ''));
            $sourceName = trim((string) ($coin['source_name'] ?? 'Local Curated Dataset'));
            $sourceUrl = trim((string) ($coin['source_url'] ?? ''));
            $sourceRefId = trim((string) ($coin['source_ref_id'] ?? ''));
            $dataQuality = trim((string) ($coin['data_quality'] ?? 'community'));
            if (!in_array($dataQuality, ['verified', 'community', 'draft'], true)) {
                $dataQuality = 'community';
            }


            $imageVerifiedRaw = $coin['image_verified'] ?? null;
            $imageVerified = 0;
            if ($imageVerifiedRaw !== null) {
                $parsed = filter_var($imageVerifiedRaw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($parsed !== null) {
                    $imageVerified = $parsed ? 1 : 0;
                } else {
                    $imageVerified = ((int) $imageVerifiedRaw) === 1 ? 1 : 0;
                }
            } elseif ($dataQuality === 'verified') {
                $imageVerified = 1;
            }

            $uniquenessHash = coins_build_record_hash([
                'name' => $name,
                'period' => $period,
                'country' => $country,
                'origin' => $origin,
                'material' => $material,
                'year_label' => $yearLabel,
                'estimated_value' => $estimatedValue,
                'description' => $description,
                'significance' => $significance,
                'image' => $image,
                'image_source' => $imageSource,
                'image_license' => $imageLicense,
                'image_attribution' => $imageAttribution,
                'source_name' => $sourceName,
                'source_url' => $sourceUrl,
                'source_ref_id' => $sourceRefId,
                'data_quality' => $dataQuality,
            ]);

            if ($name === '') {
                $summary['skipped']++;
                continue;
            }

            $exists->bind_param('s', $uniquenessHash);
            $exists->execute();
            $exists->store_result();
            if ($exists->num_rows > 0) {
                $summary['skipped']++;
                $exists->free_result();
                continue;
            }
            $exists->free_result();

            $insertTypes = 'i' . str_repeat('s', 13) . 'i' . str_repeat('s', 5);
            $insert->bind_param(
                $insertTypes,
                $categoryId,
                $name,
                $period,
                $country,
                $origin,
                $material,
                $yearLabel,
                $estimatedValue,
                $description,
                $significance,
                $image,
                $imageSource,
                $imageLicense,
                $imageAttribution,
                $imageVerified,
                $sourceName,
                $sourceUrl,
                $sourceRefId,
                $dataQuality,
                $uniquenessHash
            );

            if ($insert->execute()) {
                $summary['inserted']++;
                $fileInserted++;
            } else {
                $summary['errors']++;
            }
        }

        $importStateUpsertStmt->bind_param('ssi', $sourceFile, $checksum, $fileInserted);
        $importStateUpsertStmt->execute();
    }

    $insert->close();
    $exists->close();
    $importStateStmt->close();
    $importStateUpsertStmt->close();

    return $summary;
}
