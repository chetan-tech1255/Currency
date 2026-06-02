<?php
session_start();

include 'db.php';
require_once __DIR__ . '/auth_helpers.php';

app_auth_ensure_tables($conn);
app_auth_bootstrap_remembered_session($conn);

if (empty($_SESSION['user'])) {
	header('Location: login.php');
	exit();
}

if (!app_auth_is_admin_session($conn)) {
	http_response_code(403);
	exit('Admin access required.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Admin Dashboard</title>
	<link rel="stylesheet" href="../CSS/dashboard.css">
</head>
<body>
	<main class="dash-layout">
		<aside class="side card">
			<div class="brand">Numismatic Admin</div>
			<nav class="menu">
				<a class="item active" href="dashboard.php">Dashboard</a>
				<a class="item" href="admin_coins.php">Coins Management</a>
				<a class="item" href="setup_coins_data.php">Data Setup</a>
				<a class="item" href="coins_all.php">Public Coin View</a>
				<a class="item" href="home.php">Home</a>
			</nav>
			<div class="side-foot">
				<a href="home.php" class="btn ghost full">Back To Home</a>
			</div>
		</aside>

		<section class="main-area">
			<header class="topbar card">
				<div>
					<p class="eyebrow">Dashboard Overview</p>
					<h1>Coin Operations</h1>
					<p class="sub">Live, dynamic and project-focused admin insights.</p>
				</div>
				<div class="top-actions">
					<div id="live-status" class="live-status">Live sync: waiting...</div>
					<input class="search" type="text" value="Search disabled for now" readonly>
					<div class="who">
						<span>Access</span>
						<strong>Open Mode</strong>
					</div>
					<button id="refresh-dashboard" class="btn">Refresh</button>
				</div>
			</header>

			<section class="kpi-grid">
				<article class="kpi card">
					<p>Total Coins</p>
					<h3 id="kpi-total-coins">0</h3>
					<small id="kpi-active-coins">Active: 0</small>
				</article>
				<article class="kpi card">
					<p>Total Categories</p>
					<h3 id="kpi-total-categories">0</h3>
					<small>Collection Groups</small>
				</article>
				<article class="kpi card">
					<p>Total Users</p>
					<h3 id="kpi-total-users">0</h3>
					<small id="kpi-total-admins">Admins: 0</small>
				</article>
			</section>

			<section class="content-grid">
				<article class="panel card wide">
					<div class="panel-head">
						<h2>Top Categories</h2>
					</div>
					<div id="top-categories-chart" class="bar-chart"></div>
				</article>

				<article class="panel card">
					<div class="panel-head">
						<h2>Material Mix</h2>
					</div>
					<div class="donut-wrap">
						<div id="material-donut" class="donut-chart"></div>
						<div id="material-list" class="mini-list compact"></div>
					</div>
				</article>

				<article class="panel card stat-column">
					<div class="panel-head">
						<h2>Contact & Users</h2>
					</div>
					<div id="inbox-gauge" class="metric-gauge"></div>
					<div id="users-gauge" class="metric-gauge"></div>
				</article>

				<article class="panel card wide">
					<div class="panel-head">
						<h2>Latest Coin Entries</h2>
						<a href="admin_coins.php" class="btn mini ghost">Manage</a>
					</div>
					<div id="entries-area-chart" class="area-chart"></div>
				</article>

				<article class="panel card wide">
					<div class="panel-head">
						<h2>Registered Users</h2>
						<small id="users-total-note">Total: 0</small>
					</div>
					<div class="table-wrap">
						<table>
							<thead>
								<tr>
									<th>ID</th>
									<th>Name</th>
									<th>Email</th>
									<th>Role</th>
									<th>Registered At</th>
								</tr>
							</thead>
							<tbody id="users-table"></tbody>
						</table>
					</div>
				</article>
			</section>
		</section>
	</main>

	<script src="../JS/dashboard.js"></script>
</body>
</html>
