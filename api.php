<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/lib/helpers.php';
require_once __DIR__ . '/lib/risk_engine.php';
require_once __DIR__ . '/lib/voter_repository.php';

$pdo = getDb();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = cleanString($_GET['action'] ?? $_POST['action'] ?? '');
$action = $action === '' ? 'health' : $action;

try {
    if ($method === 'POST' && $action === 'scan') {
        $input = parseJsonInput();
        $uid = strtoupper(cleanString($input['uid'] ?? ''));

        if (!isValidUid($uid)) {
            respondJson([
                'ok' => false,
                'message' => 'Invalid UID format',
            ], 422);
        }

        $alreadyVerified = hasBeenScannedBefore($pdo, $uid);
        $voter = findVoterByUid($pdo, $uid);

        if ($voter === null) {
            $risk = [
                'score' => 1,
                'level' => 'MEDIUM',
                'issues' => ['No mapped voter record for this RFID UID'],
            ];

            $scanId = logScan($pdo, null, $uid, $risk, $alreadyVerified);

            respondJson([
                'ok' => true,
                'scan_id' => $scanId,
                'uid' => $uid,
                'voter' => null,
                'risk' => $risk,
                'already_verified' => $alreadyVerified,
                'decision_note' => 'Decision support only. Final approval must be human-based.',
            ]);
        }

        $risk = calculateRisk($pdo, $voter);
        $scanId = logScan($pdo, (int) $voter['voter_id'], $uid, $risk, $alreadyVerified);

        $safeVoter = $voter;
        $safeVoter['masked_id'] = maskIdentifier((string) $voter['full_id']);
        unset($safeVoter['full_id']);

        respondJson([
            'ok' => true,
            'scan_id' => $scanId,
            'uid' => $uid,
            'voter' => $safeVoter,
            'risk' => $risk,
            'already_verified' => $alreadyVerified,
            'decision_note' => 'Decision support only. Final approval must be human-based.',
        ]);
    }

    if ($method === 'GET' && $action === 'vote_check') {
        $uid = strtoupper(cleanString($_GET['uid'] ?? ''));

        if (!isValidUid($uid)) {
            respondJson([
                'ok' => false,
                'message' => 'Invalid UID format',
            ], 422);
        }

        $voter = findVoterByUid($pdo, $uid);
        if ($voter === null) {
            respondJson([
                'ok' => true,
                'uid' => $uid,
                'eligibility' => [
                    'status' => 'NOT_FOUND',
                    'label' => 'Record Not Found',
                    'advisory' => 'No voter mapped for this RFID UID. Manual intervention required.',
                ],
                'voter' => null,
                'decision_note' => 'Decision support only. Final approval must be human-based.',
            ]);
        }

        $risk = calculateRisk($pdo, $voter);
        $isAdult = (int) $voter['age'] >= 18;
        $voteRecord = getVoteRecordByVoterId($pdo, (int) $voter['voter_id']);

        $status = 'REVIEW';
        $label = 'Manual Review Needed';
        $advisory = 'Record found but requires officer validation before vote approval.';

        if ($voteRecord !== null) {
            $status = 'ALREADY_VOTED';
            $label = 'Already Voted';
            $advisory = 'This voter has already cast a vote in this election.';
        } elseif (!$isAdult) {
            $status = 'INELIGIBLE';
            $label = 'Not Eligible (Age Rule)';
            $advisory = 'Age below voting threshold in record. Officer must verify official documents.';
        } elseif ($risk['score'] === 0) {
            $status = 'LIKELY_ELIGIBLE';
            $label = 'Likely Eligible';
            $advisory = 'Record appears valid with low risk. Officer can proceed after final identity check.';
        }

        $safeVoter = $voter;
        $safeVoter['masked_id'] = maskIdentifier((string) $voter['full_id']);
        unset($safeVoter['full_id']);

        respondJson([
            'ok' => true,
            'uid' => $uid,
            'voter' => $safeVoter,
            'risk' => $risk,
            'eligibility' => [
                'status' => $status,
                'label' => $label,
                'advisory' => $advisory,
            ],
            'already_voted' => $voteRecord !== null,
            'vote_record' => $voteRecord,
            'decision_note' => 'Decision support only. Final approval must be human-based.',
        ]);
    }

    if ($method === 'GET' && $action === 'vote_candidates') {
        respondJson([
            'ok' => true,
            'records' => getCandidates($pdo),
        ]);
    }

    if ($method === 'POST' && $action === 'cast_vote') {
        $input = parseJsonInput();
        $uid = strtoupper(cleanString($input['uid'] ?? ''));
        $candidateId = (int) ($input['candidate_id'] ?? 0);

        if (!isValidUid($uid)) {
            respondJson([
                'ok' => false,
                'message' => 'Invalid UID format',
            ], 422);
        }

        if ($candidateId <= 0) {
            respondJson([
                'ok' => false,
                'message' => 'Invalid candidate_id',
            ], 422);
        }

        $voter = findVoterByUid($pdo, $uid);
        if ($voter === null) {
            respondJson([
                'ok' => false,
                'message' => 'Voter not found for UID',
            ], 404);
        }

        $risk = calculateRisk($pdo, $voter);
        if ((int) $voter['age'] < 18) {
            respondJson([
                'ok' => false,
                'message' => 'Voter is not eligible by age rule',
            ], 403);
        }

        if ($risk['score'] > 0) {
            respondJson([
                'ok' => false,
                'message' => 'Voter requires manual review before casting',
            ], 403);
        }

        try {
            $vote = castVote($pdo, (int) $voter['voter_id'], $candidateId);
            respondJson([
                'ok' => true,
                'message' => 'Vote cast successfully',
                'uid' => $uid,
                'voter_id' => (int) $voter['voter_id'],
                'vote' => $vote,
            ]);
        } catch (RuntimeException $e) {
            if ($e->getMessage() === 'ALREADY_VOTED') {
                $existing = getVoteRecordByVoterId($pdo, (int) $voter['voter_id']);
                respondJson([
                    'ok' => false,
                    'already_voted' => true,
                    'message' => 'Already voted',
                    'uid' => $uid,
                    'voter_id' => (int) $voter['voter_id'],
                    'vote' => $existing,
                ], 409);
            }
            throw $e;
        }
    }

    if ($method === 'GET' && $action === 'voters') {
        $filters = [
            'city' => cleanString($_GET['city'] ?? ''),
            'state' => cleanString($_GET['state'] ?? ''),
            'gender' => cleanString($_GET['gender'] ?? ''),
            'search' => cleanString($_GET['search'] ?? ''),
        ];

        respondJson([
            'ok' => true,
            'records' => getVoters($pdo, $filters),
        ]);
    }

    if ($method === 'GET' && $action === 'voter') {
        $voterId = (int) ($_GET['voter_id'] ?? 0);
        if ($voterId <= 0) {
            respondJson([
                'ok' => false,
                'message' => 'Invalid voter_id',
            ], 422);
        }

        $record = getVoterById($pdo, $voterId);
        if ($record === null) {
            respondJson([
                'ok' => false,
                'message' => 'Voter not found',
            ], 404);
        }

        respondJson([
            'ok' => true,
            'record' => $record,
        ]);
    }

    if ($method === 'GET' && $action === 'flagged') {
        $filters = [
            'city' => cleanString($_GET['city'] ?? ''),
            'state' => cleanString($_GET['state'] ?? ''),
            'gender' => cleanString($_GET['gender'] ?? ''),
            'search' => cleanString($_GET['search'] ?? ''),
        ];

        respondJson([
            'ok' => true,
            'records' => getFlaggedRecords($pdo, $filters),
        ]);
    }

    if ($method === 'GET' && $action === 'logs') {
        respondJson([
            'ok' => true,
            'records' => getRecentScans($pdo, 100),
        ]);
    }

    if ($method === 'GET' && $action === 'stats') {
        $total = (int) $pdo->query('SELECT COUNT(*) FROM voter_records')->fetchColumn();
        $verified = (int) $pdo->query('SELECT COUNT(*) FROM voter_records WHERE is_verified = 1')->fetchColumn();
        $flagged = (int) $pdo->query('SELECT COUNT(*) FROM scan_logs WHERE risk_score > 0')->fetchColumn();

        respondJson([
            'ok' => true,
            'stats' => [
                'total_voters' => $total,
                'verified_count' => $verified,
                'flagged_scans' => $flagged,
            ],
        ]);
    }

    if ($method === 'POST' && $action === 'upsert_voter') {
        $input = parseJsonInput();

        $required = ['name', 'age', 'address', 'city', 'state', 'gender', 'full_id', 'last_updated', 'rfid_uid'];
        foreach ($required as $field) {
            if (cleanString($input[$field] ?? '') === '') {
                respondJson([
                    'ok' => false,
                    'message' => 'Missing field: ' . $field,
                ], 422);
            }
        }

        if (!isValidUid(cleanString($input['rfid_uid'] ?? ''))) {
            respondJson([
                'ok' => false,
                'message' => 'Invalid RFID UID format',
            ], 422);
        }

        $payload = [
            'name' => cleanString($input['name']),
            'age' => (int) $input['age'],
            'address' => cleanString($input['address']),
            'city' => cleanString($input['city']),
            'state' => cleanString($input['state']),
            'gender' => cleanString($input['gender']),
            'full_id' => cleanString($input['full_id']),
            'last_updated' => cleanString($input['last_updated']),
            'rfid_uid' => strtoupper(cleanString($input['rfid_uid'])),
            'photo_url' => cleanString($input['photo_url'] ?? ''),
            'is_verified' => (int) ($input['is_verified'] ?? 0),
        ];

        $id = saveVoter($pdo, $payload);

        respondJson([
            'ok' => true,
            'message' => 'Voter added',
            'voter_id' => $id,
        ], 201);
    }

    if ($method === 'POST' && $action === 'map_voter_uid') {
        $input = parseJsonInput();
        $voterId = (int) ($input['voter_id'] ?? 0);
        $uid = strtoupper(cleanString($input['uid'] ?? ''));

        if ($voterId <= 0) {
            respondJson([
                'ok' => false,
                'message' => 'Invalid voter_id',
            ], 422);
        }

        if (!isValidUid($uid)) {
            respondJson([
                'ok' => false,
                'message' => 'Invalid UID format',
            ], 422);
        }

        mapUidToVoter($pdo, $voterId, $uid);

        respondJson([
            'ok' => true,
            'message' => 'UID mapped to voter successfully',
            'voter_id' => $voterId,
            'uid' => $uid,
        ]);
    }

    if ($method === 'POST' && $action === 'update_voter') {
        $input = parseJsonInput();
        $voterId = (int) ($input['voter_id'] ?? 0);

        if ($voterId <= 0) {
            respondJson([
                'ok' => false,
                'message' => 'Invalid voter_id',
            ], 422);
        }

        $required = ['name', 'age', 'address', 'city', 'state', 'gender', 'last_updated', 'rfid_uid'];
        foreach ($required as $field) {
            if (cleanString($input[$field] ?? '') === '') {
                respondJson([
                    'ok' => false,
                    'message' => 'Missing field: ' . $field,
                ], 422);
            }
        }

        $uid = strtoupper(cleanString($input['rfid_uid'] ?? ''));
        if (!isValidUid($uid)) {
            respondJson([
                'ok' => false,
                'message' => 'Invalid RFID UID format',
            ], 422);
        }

        $payload = [
            'name' => cleanString($input['name']),
            'age' => (int) $input['age'],
            'address' => cleanString($input['address']),
            'city' => cleanString($input['city']),
            'state' => cleanString($input['state']),
            'gender' => cleanString($input['gender']),
            'last_updated' => cleanString($input['last_updated']),
            'rfid_uid' => $uid,
            'photo_url' => cleanString($input['photo_url'] ?? ''),
            'is_verified' => (int) ($input['is_verified'] ?? 0),
            'full_id' => cleanString($input['full_id'] ?? ''),
        ];

        updateVoter($pdo, $voterId, $payload);

        respondJson([
            'ok' => true,
            'message' => 'Voter updated successfully',
            'voter_id' => $voterId,
        ]);
    }

    if ($method === 'POST' && $action === 'delete_voter') {
        $input = parseJsonInput();
        $voterId = (int) ($input['voter_id'] ?? 0);

        if ($voterId <= 0) {
            respondJson([
                'ok' => false,
                'message' => 'Invalid voter_id',
            ], 422);
        }

        deleteVoterById($pdo, $voterId);

        respondJson([
            'ok' => true,
            'message' => 'Voter deleted successfully',
            'voter_id' => $voterId,
        ]);
    }

    if ($method === 'GET' && $action === 'export_csv') {
        $filters = [
            'city' => cleanString($_GET['city'] ?? ''),
            'state' => cleanString($_GET['state'] ?? ''),
            'gender' => cleanString($_GET['gender'] ?? ''),
            'search' => cleanString($_GET['search'] ?? ''),
        ];

        $rows = getFlaggedRecords($pdo, $filters);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=flagged_records.csv');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['VoterID', 'Name', 'Age', 'City', 'State', 'Gender', 'MaskedID', 'RiskScore', 'RiskLevel', 'Reasons']);

        foreach ($rows as $row) {
            fputcsv($out, [
                $row['voter_id'],
                $row['name'],
                $row['age'],
                $row['city'],
                $row['state'],
                $row['gender'],
                $row['masked_id'] ?? '',
                $row['risk_score'],
                $row['risk_level'],
                implode(' | ', $row['risk_issues']),
            ]);
        }

        fclose($out);
        exit;
    }

    if ($method === 'GET' && $action === 'health') {
        respondJson([
            'ok' => true,
            'service' => 'VoteGuard API',
            'timestamp' => date('c'),
        ]);
    }

    respondJson([
        'ok' => false,
        'message' => 'Route not found',
    ], 404);
} catch (Throwable $e) {
    respondJson([
        'ok' => false,
        'message' => 'Server error',
        'detail' => $e->getMessage(),
    ], 500);
}
