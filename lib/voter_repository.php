<?php

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function findVoterByUid(PDO $pdo, string $uid): ?array
{
    $sql = 'SELECT voter_id, name, age, address, city, state, gender, full_id, partial_id, last_updated, rfid_uid, photo_url, is_verified
            FROM voter_records
            WHERE rfid_uid = :uid
            LIMIT 1';

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['uid' => strtoupper($uid)]);
    $row = $stmt->fetch();

    return $row ?: null;
}

function getVoters(PDO $pdo, array $filters): array
{
    $where = [];
    $params = [];

    if ($filters['city'] !== '') {
        $where[] = 'city = :city';
        $params['city'] = $filters['city'];
    }

    if ($filters['state'] !== '') {
        $where[] = 'state = :state';
        $params['state'] = $filters['state'];
    }

    if ($filters['gender'] !== '') {
        $where[] = 'gender = :gender';
        $params['gender'] = $filters['gender'];
    }

    if ($filters['search'] !== '') {
        $where[] = '(name LIKE :search OR rfid_uid LIKE :search OR partial_id LIKE :search)';
        $params['search'] = '%' . $filters['search'] . '%';
    }

    $sql = 'SELECT voter_id, name, age, address, city, state, gender, partial_id, full_id, last_updated, rfid_uid, photo_url, is_verified
            FROM voter_records';

    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sql .= ' ORDER BY voter_id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $records = $stmt->fetchAll();
    foreach ($records as &$record) {
        $record['masked_id'] = maskIdentifier((string) $record['full_id']);
        unset($record['full_id']);
    }

    return $records;
}

function getFlaggedRecords(PDO $pdo, array $filters): array
{
    $where = [];
    $params = [];

    if ($filters['city'] !== '') {
        $where[] = 'city = :city';
        $params['city'] = $filters['city'];
    }

    if ($filters['state'] !== '') {
        $where[] = 'state = :state';
        $params['state'] = $filters['state'];
    }

    if ($filters['gender'] !== '') {
        $where[] = 'gender = :gender';
        $params['gender'] = $filters['gender'];
    }

    if ($filters['search'] !== '') {
        $where[] = '(name LIKE :search OR rfid_uid LIKE :search OR full_id LIKE :search)';
        $params['search'] = '%' . $filters['search'] . '%';
    }

    $sql = 'SELECT voter_id, name, age, address, city, state, gender, full_id, partial_id, last_updated, rfid_uid, photo_url, is_verified
            FROM voter_records';

    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sql .= ' ORDER BY voter_id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $records = $stmt->fetchAll();

    $flagged = [];
    require_once __DIR__ . '/risk_engine.php';

    foreach ($records as $record) {
        $risk = calculateRisk($pdo, $record);
        if ($risk['score'] > 0) {
            $record['masked_id'] = maskIdentifier((string) $record['full_id']);
            unset($record['full_id']);
            $record['risk_score'] = $risk['score'];
            $record['risk_level'] = $risk['level'];
            $record['risk_issues'] = $risk['issues'];
            $flagged[] = $record;
        }
    }

    return $flagged;
}

function logScan(PDO $pdo, ?int $voterId, string $uid, array $risk, bool $alreadyVerified): int
{
    $sql = 'INSERT INTO scan_logs (voter_id, rfid_uid, risk_score, risk_level, risk_issues_json, already_verified)
            VALUES (:voter_id, :rfid_uid, :risk_score, :risk_level, :risk_issues_json, :already_verified)';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'voter_id' => $voterId,
        'rfid_uid' => strtoupper($uid),
        'risk_score' => $risk['score'],
        'risk_level' => $risk['level'],
        'risk_issues_json' => json_encode($risk['issues']),
        'already_verified' => $alreadyVerified ? 1 : 0,
    ]);

    return (int) $pdo->lastInsertId();
}

function hasBeenScannedBefore(PDO $pdo, string $uid): bool
{
    $sql = 'SELECT COUNT(*) FROM scan_logs WHERE rfid_uid = :uid';
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['uid' => strtoupper($uid)]);
    return (int) $stmt->fetchColumn() > 0;
}

function getRecentScans(PDO $pdo, int $limit = 30): array
{
    $sql = 'SELECT l.scan_id, l.scanned_at, l.rfid_uid, l.risk_score, l.risk_level, l.risk_issues_json, l.already_verified,
                   v.voter_id, v.name, v.city, v.state, v.gender, v.photo_url, v.partial_id
            FROM scan_logs l
            LEFT JOIN voter_records v ON v.voter_id = l.voter_id
            ORDER BY l.scan_id DESC
            LIMIT :lim';

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    foreach ($rows as &$row) {
        $row['risk_issues'] = json_decode((string) $row['risk_issues_json'], true) ?: [];
        unset($row['risk_issues_json']);
    }

    return $rows;
}

function saveVoter(PDO $pdo, array $input): int
{
    $fullId = preg_replace('/\D+/', '', (string) $input['full_id']);
    $partialId = maskIdentifier((string) $fullId);

    $sql = 'INSERT INTO voter_records
            (name, age, address, city, state, gender, full_id, partial_id, last_updated, rfid_uid, photo_url, is_verified)
            VALUES
            (:name, :age, :address, :city, :state, :gender, :full_id, :partial_id, :last_updated, :rfid_uid, :photo_url, :is_verified)';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'name' => $input['name'],
        'age' => (int) $input['age'],
        'address' => $input['address'],
        'city' => $input['city'],
        'state' => $input['state'],
        'gender' => $input['gender'],
        'full_id' => $fullId,
        'partial_id' => $partialId,
        'last_updated' => $input['last_updated'],
        'rfid_uid' => strtoupper($input['rfid_uid']),
        'photo_url' => $input['photo_url'],
        'is_verified' => (int) $input['is_verified'],
    ]);

    return (int) $pdo->lastInsertId();
}

function mapUidToVoter(PDO $pdo, int $voterId, string $uid): void
{
    $uid = strtoupper($uid);

    $checkVoter = $pdo->prepare('SELECT COUNT(*) FROM voter_records WHERE voter_id = :voter_id');
    $checkVoter->execute(['voter_id' => $voterId]);
    if ((int) $checkVoter->fetchColumn() === 0) {
        throw new RuntimeException('Voter not found');
    }

    $checkUid = $pdo->prepare('SELECT voter_id FROM voter_records WHERE rfid_uid = :uid LIMIT 1');
    $checkUid->execute(['uid' => $uid]);
    $uidOwner = $checkUid->fetchColumn();

    if ($uidOwner !== false && (int) $uidOwner !== $voterId) {
        throw new RuntimeException('UID is already mapped to another voter');
    }

    $stmt = $pdo->prepare('UPDATE voter_records SET rfid_uid = :uid WHERE voter_id = :voter_id');
    $stmt->execute([
        'uid' => $uid,
        'voter_id' => $voterId,
    ]);
}

function getVoterById(PDO $pdo, int $voterId): ?array
{
    $stmt = $pdo->prepare('SELECT voter_id, name, age, address, city, state, gender, full_id, partial_id, last_updated, rfid_uid, photo_url, is_verified
                           FROM voter_records
                           WHERE voter_id = :voter_id
                           LIMIT 1');
    $stmt->execute(['voter_id' => $voterId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function updateVoter(PDO $pdo, int $voterId, array $input): void
{
    $check = $pdo->prepare('SELECT COUNT(*) FROM voter_records WHERE voter_id = :voter_id');
    $check->execute(['voter_id' => $voterId]);
    if ((int) $check->fetchColumn() === 0) {
        throw new RuntimeException('Voter not found');
    }

    $set = [
        'name = :name',
        'age = :age',
        'address = :address',
        'city = :city',
        'state = :state',
        'gender = :gender',
        'last_updated = :last_updated',
        'rfid_uid = :rfid_uid',
        'photo_url = :photo_url',
        'is_verified = :is_verified',
    ];

    $params = [
        'name' => $input['name'],
        'age' => (int) $input['age'],
        'address' => $input['address'],
        'city' => $input['city'],
        'state' => $input['state'],
        'gender' => $input['gender'],
        'last_updated' => $input['last_updated'],
        'rfid_uid' => strtoupper($input['rfid_uid']),
        'photo_url' => $input['photo_url'],
        'is_verified' => (int) $input['is_verified'],
        'voter_id' => $voterId,
    ];

    $newFullId = trim((string) ($input['full_id'] ?? ''));
    if ($newFullId !== '') {
        $digits = preg_replace('/\D+/', '', $newFullId);
        $set[] = 'full_id = :full_id';
        $set[] = 'partial_id = :partial_id';
        $params['full_id'] = $digits;
        $params['partial_id'] = maskIdentifier((string) $digits);
    }

    $sql = 'UPDATE voter_records SET ' . implode(', ', $set) . ' WHERE voter_id = :voter_id';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
}

function deleteVoterById(PDO $pdo, int $voterId): void
{
    $stmt = $pdo->prepare('DELETE FROM voter_records WHERE voter_id = :voter_id');
    $stmt->execute(['voter_id' => $voterId]);

    if ($stmt->rowCount() === 0) {
        throw new RuntimeException('Voter not found');
    }
}

function ensureVotingTables(PDO $pdo): void
{
    $pdo->exec('CREATE TABLE IF NOT EXISTS candidates (
        candidate_id INT AUTO_INCREMENT PRIMARY KEY,
        candidate_name VARCHAR(120) NOT NULL,
        party_name VARCHAR(120) NOT NULL,
        symbol_name VARCHAR(80) NOT NULL,
        symbol_icon VARCHAR(80) DEFAULT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )');

    $pdo->exec('CREATE TABLE IF NOT EXISTS votes (
        vote_id BIGINT AUTO_INCREMENT PRIMARY KEY,
        voter_id INT NOT NULL,
        candidate_id INT NOT NULL,
        voted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT uq_vote_voter UNIQUE (voter_id),
        CONSTRAINT fk_vote_voter FOREIGN KEY (voter_id) REFERENCES voter_records(voter_id) ON DELETE CASCADE,
        CONSTRAINT fk_vote_candidate FOREIGN KEY (candidate_id) REFERENCES candidates(candidate_id) ON DELETE RESTRICT
    )');

    $count = (int) $pdo->query('SELECT COUNT(*) FROM candidates')->fetchColumn();
    if ($count === 0) {
        $pdo->exec("INSERT INTO candidates (candidate_name, party_name, symbol_name, symbol_icon) VALUES
            ('Arun Prakash', 'National Progress Party', 'Lotus', 'bi-flower1'),
            ('Meena Krishnan', 'People Unity Front', 'Hand', 'bi-hand-index-thumb'),
            ('Ravi Kumar', 'Democratic Reform League', 'Bicycle', 'bi-bicycle'),
            ('Sahana Devi', 'Green India Movement', 'Leaf', 'bi-tree')");
    }
}

function getCandidates(PDO $pdo): array
{
    ensureVotingTables($pdo);
    $stmt = $pdo->query('SELECT candidate_id, candidate_name, party_name, symbol_name, symbol_icon
                         FROM candidates
                         WHERE is_active = 1
                         ORDER BY candidate_id ASC');
    return $stmt->fetchAll();
}

function getVoteRecordByVoterId(PDO $pdo, int $voterId): ?array
{
    ensureVotingTables($pdo);
    $stmt = $pdo->prepare('SELECT v.vote_id, v.voted_at, c.candidate_id, c.candidate_name, c.party_name, c.symbol_name, c.symbol_icon
                           FROM votes v
                           INNER JOIN candidates c ON c.candidate_id = v.candidate_id
                           WHERE v.voter_id = :voter_id
                           LIMIT 1');
    $stmt->execute(['voter_id' => $voterId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function castVote(PDO $pdo, int $voterId, int $candidateId): array
{
    ensureVotingTables($pdo);

    $existing = getVoteRecordByVoterId($pdo, $voterId);
    if ($existing !== null) {
        throw new RuntimeException('ALREADY_VOTED');
    }

    $candidateStmt = $pdo->prepare('SELECT candidate_id, candidate_name, party_name, symbol_name, symbol_icon
                                    FROM candidates
                                    WHERE candidate_id = :candidate_id AND is_active = 1
                                    LIMIT 1');
    $candidateStmt->execute(['candidate_id' => $candidateId]);
    $candidate = $candidateStmt->fetch();

    if ($candidate === false) {
        throw new RuntimeException('Candidate not found');
    }

    $insert = $pdo->prepare('INSERT INTO votes (voter_id, candidate_id) VALUES (:voter_id, :candidate_id)');
    $insert->execute([
        'voter_id' => $voterId,
        'candidate_id' => $candidateId,
    ]);

    $voteId = (int) $pdo->lastInsertId();
    $voteRow = $pdo->query('SELECT voted_at FROM votes WHERE vote_id = ' . $voteId)->fetch();

    return [
        'vote_id' => $voteId,
        'voted_at' => $voteRow['voted_at'] ?? date('Y-m-d H:i:s'),
        'candidate_id' => (int) $candidate['candidate_id'],
        'candidate_name' => (string) $candidate['candidate_name'],
        'party_name' => (string) $candidate['party_name'],
        'symbol_name' => (string) $candidate['symbol_name'],
        'symbol_icon' => (string) ($candidate['symbol_icon'] ?? ''),
    ];
}
