<?php

declare(strict_types=1);

function respondJson(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function cleanString(?string $value): string
{
    return trim((string) $value);
}

function isValidUid(string $uid): bool
{
    return preg_match('/^[A-Fa-f0-9]{8,32}$/', $uid) === 1;
}

function maskIdentifier(?string $fullId): string
{
    $digits = preg_replace('/\D+/', '', (string) $fullId);
    if ($digits === null || $digits === '') {
        return 'XXXX';
    }

    $lastFour = substr($digits, -4);
    return str_repeat('X', max(0, strlen($digits) - 4)) . $lastFour;
}

function normalizeName(string $name): string
{
    $name = strtolower(trim($name));
    $name = preg_replace('/\s+/', ' ', $name);
    return (string) $name;
}

function parseJsonInput(): array
{
    $raw = file_get_contents('php://input') ?: '';
    if ($raw === '') {
        return $_POST;
    }

    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        return $decoded;
    }

    return $_POST;
}
