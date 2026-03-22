<?php

declare(strict_types=1);

if (!isset($pageTitle)) {
    $pageTitle = 'VoteGuard';
}
if (!isset($pageKey)) {
    $pageKey = 'dashboard';
}

function navActive(string $key, string $current): string
{
    return $key === $current ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($pageTitle); ?> | VoteGuard</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;700;800&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body data-page="<?php echo htmlspecialchars($pageKey); ?>">
  <div id="notifyStack" class="notify-stack" aria-live="polite" aria-atomic="true"></div>
  <div class="app-shell">
    <aside class="sidebar" id="sidebar">
      <div class="sidebar-brand">
        <h5 class="mb-0">VoteGuard AI</h5>
        <small>RFID + Risk Analytics</small>
      </div>
      <nav class="sidebar-nav">
        <a class="<?php echo navActive('dashboard', $pageKey); ?>" href="dashboard.php">Dashboard</a>
        <a class="<?php echo navActive('vote', $pageKey); ?>" href="vote.php">Vote</a>
        <a class="<?php echo navActive('voters', $pageKey); ?>" href="voters.php">Voters</a>
        <a class="<?php echo navActive('flagged', $pageKey); ?>" href="flagged.php">Flagged</a>
        <a class="<?php echo navActive('logs', $pageKey); ?>" href="logs.php">Scan Logs</a>
        <a class="<?php echo navActive('admin', $pageKey); ?>" href="admin.php">Admin</a>
      </nav>
      <div class="sidebar-note">
        Decision support only.<br>
        Human officer remains final authority.
      </div>
    </aside>

    <div class="content-area">
      <header class="topbar">
        <button class="btn btn-outline-secondary d-lg-none" id="sidebarToggle" type="button">Menu</button>
        <div>
          <h6 class="mb-0"><?php echo htmlspecialchars($pageTitle); ?></h6>
          <small class="text-muted">Smart Voter Verification System</small>
        </div>
      </header>

      <main class="content-main">
