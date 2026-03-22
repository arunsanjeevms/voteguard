<?php

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../config/app.php';

function calculateRisk(PDO $pdo, array $voter): array
{
    $issues = [];

    if (hasDuplicateId($pdo, (int) $voter['voter_id'], (string) $voter['full_id'])) {
        $issues[] = 'Duplicate identifier found in database';
    }

    if (hasNameSimilarity($pdo, (int) $voter['voter_id'], (string) $voter['name'])) {
        $issues[] = 'Name similarity detected with another voter record';
    }

    if (isRecordOutdated((string) $voter['last_updated'])) {
        $issues[] = 'Record has not been updated in over 10 years';
    }

    if (hasAgeAnomaly((int) $voter['age'])) {
        $issues[] = 'Age anomaly detected (<18 or >100)';
    }

    $score = count($issues);
    return [
        'score' => $score,
        'level' => riskLevelFromScore($score),
        'issues' => $issues,
    ];
}

function riskLevelFromScore(int $score): string
{
    if ($score <= RISK_LOW_MAX) {
        return 'LOW';
    }

    if ($score <= RISK_MEDIUM_MAX) {
        return 'MEDIUM';
    }

    return 'HIGH';
}

function hasDuplicateId(PDO $pdo, int $voterId, string $fullId): bool
{
    if (trim($fullId) === '') {
        return false;
    }

    $sql = 'SELECT COUNT(*) FROM voter_records WHERE full_id = :full_id AND voter_id <> :voter_id';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'full_id' => $fullId,
        'voter_id' => $voterId,
    ]);

    return (int) $stmt->fetchColumn() > 0;
}

function hasNameSimilarity(PDO $pdo, int $voterId, string $name): bool
{
    $normalizedCurrent = normalizeName($name);
    if ($normalizedCurrent === '') {
        return false;
    }

    $sql = 'SELECT name FROM voter_records WHERE voter_id <> :voter_id';
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['voter_id' => $voterId]);

    while ($row = $stmt->fetch()) {
        $candidate = normalizeName((string) $row['name']);
        if ($candidate === '') {
            continue;
        }

        similar_text($normalizedCurrent, $candidate, $percent);
        if ($percent >= 82.0) {
            return true;
        }
    }

    return false;
}

function isRecordOutdated(string $lastUpdated): bool
{
    $updatedAt = strtotime($lastUpdated);
    if ($updatedAt === false) {
        return true;
    }

    $tenYearsAgo = strtotime('-10 years');
    return $updatedAt < $tenYearsAgo;
}

function hasAgeAnomaly(int $age): bool
{
    return $age < 18 || $age > 100;
}
