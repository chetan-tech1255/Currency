<?php

function coin_support_normalize_text(string $value): string
{
    $value = preg_replace('/\s+/', ' ', trim($value));
    return strtolower((string) $value);
}

function coin_support_parse_numeric_value(string $value): ?float
{
    $value = trim($value);
    if ($value === '') {
        return null;
    }

    if (preg_match('/(\d[\d,]*(?:\.\d+)?)/', $value, $matches)) {
        return (float) str_replace(',', '', $matches[1]);
    }

    return null;
}

function coin_support_text_blob(array $coin): string
{
    return coin_support_normalize_text(implode(' ', [
        (string) ($coin['name'] ?? ''),
        (string) ($coin['period'] ?? ''),
        (string) ($coin['country'] ?? ''),
        (string) ($coin['origin'] ?? ''),
        (string) ($coin['material'] ?? ''),
        (string) ($coin['year_label'] ?? ($coin['year'] ?? '')),
        (string) ($coin['estimated_value'] ?? ($coin['value'] ?? '')),
        (string) ($coin['description'] ?? ''),
        (string) ($coin['significance'] ?? ''),
    ]));
}

function coin_support_guess_denomination(array $coin): string
{
    $blob = coin_support_text_blob($coin);
    $denominations = [
        'piece of eight' => 'Piece of Eight',
        'double eagle' => 'Double Eagle',
        'morgan dollar' => 'Dollar',
        'silver dollar' => 'Dollar',
        'gold dollar' => 'Dollar',
        'dollar' => 'Dollar',
        'sovereign' => 'Sovereign',
        'dirham' => 'Dirham',
        'dinar' => 'Dinar',
        'rupee' => 'Rupee',
        'denarius' => 'Denarius',
        'tetradrachm' => 'Tetradrachm',
        'aureus' => 'Aureus',
        'solidus' => 'Solidus',
        'stater' => 'Stater',
        'ducat' => 'Ducat',
        'dukat' => 'Ducat',
        'taler' => 'Taler',
        'thaler' => 'Thaler',
        'guinea' => 'Guinea',
        'peso' => 'Peso',
        'real' => 'Real',
        'franc' => 'Franc',
        'lira' => 'Lira',
        'cedi' => 'Cedi',
        'rand' => 'Rand',
        'pound' => 'Pound',
        'shilling' => 'Shilling',
        'cent' => 'Cent',
        'penny' => 'Penny',
        'nickel' => 'Nickel',
        'crown' => 'Crown',
        'mohur' => 'Mohur',
        'oban' => 'Oban',
        'yuan' => 'Yuan',
        'yen' => 'Yen',
        'won' => 'Won',
        'ruble' => 'Ruble',
        'krugerrand' => 'Krugerrand',
    ];

    foreach ($denominations as $needle => $label) {
        if (strpos($blob, $needle) !== false) {
            return $label;
        }
    }

    $name = trim((string) ($coin['name'] ?? ''));
    if ($name !== '') {
        $parts = preg_split('/\s+/', $name);
        if (is_array($parts) && count($parts) > 0) {
            return ucfirst(trim((string) end($parts)));
        }
    }

    return 'General';
}

function coin_support_guess_grade(array $coin): string
{
    $blob = coin_support_text_blob($coin);
    $quality = strtolower(trim((string) ($coin['data_quality'] ?? 'community')));
    $imageVerified = (int) ($coin['image_verified'] ?? 0) === 1;

    if (preg_match('/proof|mint state|uncirculated|gem/', $blob)) {
        return 'Mint';
    }

    if (preg_match('/worn|heavy circulation|damaged/', $blob)) {
        return 'Worn';
    }

    if ($quality === 'verified' && $imageVerified) {
        return 'Mint';
    }

    if ($quality === 'verified') {
        return 'Fine';
    }

    if ($quality === 'draft') {
        return 'Worn';
    }

    return 'Good';
}

function coin_support_guess_rarity(array $coin): string
{
    $score = 0;
    $blob = coin_support_text_blob($coin);
    $quality = strtolower(trim((string) ($coin['data_quality'] ?? 'community')));

    if ($quality === 'verified') {
        $score += 18;
    } elseif ($quality === 'draft') {
        $score += 2;
    } else {
        $score += 10;
    }

    if ((int) ($coin['image_verified'] ?? 0) === 1) {
        $score += 8;
    }

    if (preg_match('/rare|scarce|limited|unique|only|first|earliest|prototype|pattern|error|proof|key date|low mintage/', $blob)) {
        $score += 24;
    }

    $valueNumber = coin_support_parse_numeric_value((string) ($coin['estimated_value'] ?? ($coin['value'] ?? '')));
    if ($valueNumber !== null) {
        if ($valueNumber >= 10000) {
            $score += 28;
        } elseif ($valueNumber >= 1000) {
            $score += 20;
        } elseif ($valueNumber >= 100) {
            $score += 10;
        }
    }

    if (preg_match('/ancient|medieval|dynasty|empire|historic/', $blob)) {
        $score += 8;
    }

    if ($score >= 60) {
        return 'Legendary';
    }

    if ($score >= 45) {
        return 'Very Rare';
    }

    if ($score >= 30) {
        return 'Rare';
    }

    if ($score >= 18) {
        return 'Scarce';
    }

    return 'Common';
}

function coin_support_build_view(array $coin): array
{
    $year = trim((string) ($coin['year_label'] ?? ($coin['year'] ?? '')));
    $estimatedValue = trim((string) ($coin['estimated_value'] ?? ($coin['value'] ?? '')));
    $country = trim((string) ($coin['country'] ?? ''));
    $origin = trim((string) ($coin['origin'] ?? ''));
    $material = trim((string) ($coin['material'] ?? ''));

    return [
        'id' => (int) ($coin['id'] ?? 0),
        'name' => trim((string) ($coin['name'] ?? '')),
        'period' => trim((string) ($coin['period'] ?? '')),
        'country' => $country,
        'origin' => $origin,
        'mint' => $origin !== '' ? $origin : $country,
        'material' => $material,
        'year' => $year,
        'value' => $estimatedValue,
        'valueNumber' => coin_support_parse_numeric_value($estimatedValue),
        'description' => trim((string) ($coin['description'] ?? '')),
        'significance' => trim((string) ($coin['significance'] ?? '')),
        'image' => trim((string) ($coin['image'] ?? '')),
        'imageVerified' => (int) ($coin['image_verified'] ?? 0) === 1,
        'imageSource' => trim((string) ($coin['image_source'] ?? '')),
        'imageLicense' => trim((string) ($coin['image_license'] ?? '')),
        'imageAttribution' => trim((string) ($coin['image_attribution'] ?? '')),
        'sourceName' => trim((string) ($coin['source_name'] ?? '')),
        'sourceUrl' => trim((string) ($coin['source_url'] ?? '')),
        'sourceRefId' => trim((string) ($coin['source_ref_id'] ?? '')),
        'dataQuality' => trim((string) ($coin['data_quality'] ?? 'community')),
        'denomination' => coin_support_guess_denomination($coin),
        'grade' => coin_support_guess_grade($coin),
        'rarity' => coin_support_guess_rarity($coin),
        'searchBlob' => coin_support_text_blob($coin),
    ];
}

function coin_support_coin_matches_filters(array $coin, array $filters): bool
{
    $year = trim((string) ($filters['year'] ?? ''));
    $country = trim((string) ($filters['country'] ?? ''));
    $mint = trim((string) ($filters['mint'] ?? ''));
    $denomination = trim((string) ($filters['denomination'] ?? ''));
    $metal = trim((string) ($filters['metal'] ?? ''));
    $grade = trim((string) ($filters['grade'] ?? ''));
    $rarity = trim((string) ($filters['rarity'] ?? ''));
    $query = trim((string) ($filters['q'] ?? ''));
    $minValue = trim((string) ($filters['minValue'] ?? ''));
    $maxValue = trim((string) ($filters['maxValue'] ?? ''));

    $view = coin_support_build_view($coin);
    $searchBlob = $view['searchBlob'];

    if ($query !== '') {
        $queryTokens = preg_split('/\s+/', coin_support_normalize_text($query));
        foreach (array_filter((array) $queryTokens) as $token) {
            if ($token === '') {
                continue;
            }
            if (strpos($searchBlob, $token) === false) {
                return false;
            }
        }
    }

    if ($year !== '' && strpos(coin_support_normalize_text($view['year']), coin_support_normalize_text($year)) === false) {
        return false;
    }

    if ($country !== '' && coin_support_normalize_text($view['country']) !== coin_support_normalize_text($country)) {
        return false;
    }

    if ($mint !== '' && coin_support_normalize_text($view['mint']) !== coin_support_normalize_text($mint)) {
        return false;
    }

    if ($denomination !== '' && coin_support_normalize_text($view['denomination']) !== coin_support_normalize_text($denomination)) {
        return false;
    }

    if ($metal !== '' && coin_support_normalize_text($view['material']) !== coin_support_normalize_text($metal)) {
        return false;
    }

    if ($grade !== '' && coin_support_normalize_text($view['grade']) !== coin_support_normalize_text($grade)) {
        return false;
    }

    if ($rarity !== '' && coin_support_normalize_text($view['rarity']) !== coin_support_normalize_text($rarity)) {
        return false;
    }

    $valueNumber = $view['valueNumber'];
    if ($minValue !== '') {
        $minValueNum = (float) preg_replace('/[^0-9.]/', '', $minValue);
        if ($valueNumber === null || $valueNumber < $minValueNum) {
            return false;
        }
    }

    if ($maxValue !== '') {
        $maxValueNum = (float) preg_replace('/[^0-9.]/', '', $maxValue);
        if ($valueNumber === null || $valueNumber > $maxValueNum) {
            return false;
        }
    }

    return true;
}

function coin_support_collect_facets(array $coins): array
{
    $years = [];
    $countries = [];
    $mints = [];
    $denominations = [];
    $metals = [];
    $grades = [];
    $rarities = [];
    $values = [];

    foreach ($coins as $coin) {
        $view = coin_support_build_view($coin);
        foreach ([['years', $view['year']], ['countries', $view['country']], ['mints', $view['mint']], ['denominations', $view['denomination']], ['metals', $view['material']], ['grades', $view['grade']], ['rarities', $view['rarity']]] as [$bucket, $value]) {
            if ($value === '') {
                continue;
            }
            ${$bucket}[] = $value;
        }
        if ($view['valueNumber'] !== null) {
            $values[] = $view['valueNumber'];
        }
    }

    $uniqueSort = static function (array $items): array {
        $items = array_values(array_unique(array_filter(array_map('trim', $items))));
        sort($items, SORT_NATURAL | SORT_FLAG_CASE);
        return $items;
    };

    return [
        'years' => $uniqueSort($years),
        'countries' => $uniqueSort($countries),
        'mints' => $uniqueSort($mints),
        'denominations' => $uniqueSort($denominations),
        'metals' => $uniqueSort($metals),
        'grades' => $uniqueSort($grades),
        'rarities' => $uniqueSort($rarities),
        'valueRange' => [
            'min' => $values ? min($values) : null,
            'max' => $values ? max($values) : null,
        ],
    ];
}
