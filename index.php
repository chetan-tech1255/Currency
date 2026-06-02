
<?php
// Root launcher page to manually open project files during local development.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$links = [
	'PHP/home.php' => 'Home Page',
	'PHP/login.php' => 'Login',
	'PHP/register.php' => 'Register',
	'PHP/contact.php' => 'Contact',
	'PHP/gallery.php' => 'Gallery',
	'PHP/coins_all.php' => 'All Coins',
	'PHP/research.php' => 'Research',
	'PHP/dashboard.php' => 'Dashboard',
	'PHP/admin_coins.php' => 'Admin Coins',
	'PHP/admin_contact_messages.php' => 'Admin Contact Messages',
];
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>myProject Launcher</title>
	<style>
		:root {
			--bg: #f5f7fb;
			--card: #ffffff;
			--text: #1f2937;
			--muted: #6b7280;
			--line: #e5e7eb;
			--accent: #0f766e;
			--accent-hover: #115e59;
		}
		* { box-sizing: border-box; }
		body {
			margin: 0;
			font-family: "Segoe UI", Tahoma, sans-serif;
			background: linear-gradient(135deg, #eef2ff, #f8fafc 50%, #ecfeff);
			color: var(--text);
			min-height: 100vh;
			display: grid;
			place-items: center;
			padding: 24px;
		}
		.card {
			width: min(900px, 100%);
			background: var(--card);
			border: 1px solid var(--line);
			border-radius: 16px;
			box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08);
			padding: 24px;
		}
		h1 {
			margin: 0 0 6px;
			font-size: 28px;
		}
		p {
			margin: 0 0 20px;
			color: var(--muted);
		}
		.grid {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
			gap: 12px;
		}
		a {
			text-decoration: none;
			padding: 12px 14px;
			border: 1px solid var(--line);
			border-radius: 10px;
			color: var(--text);
			background: #fff;
			transition: all 0.15s ease;
			display: block;
		}
		a:hover {
			border-color: var(--accent);
			color: var(--accent-hover);
			transform: translateY(-1px);
			box-shadow: 0 6px 14px rgba(2, 132, 199, 0.12);
		}
		code {
			font-family: Consolas, "Courier New", monospace;
			color: #0f172a;
			font-size: 13px;
			word-break: break-all;
		}
	</style>
</head>
<body>
	<main class="card">
		<h1>myProject File Launcher</h1>
		<p>Select any page to open directly.</p>
		<section class="grid">
			<?php foreach ($links as $path => $label): ?>
				<a href="<?= htmlspecialchars($path, ENT_QUOTES, 'UTF-8') ?>">
					<strong><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></strong><br>
					<code><?= htmlspecialchars($path, ENT_QUOTES, 'UTF-8') ?></code>
				</a>
			<?php endforeach; ?>
		</section>
	</main>
</body>
</html>
