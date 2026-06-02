(() => {
	const refs = {
		totalCoins: document.getElementById('kpi-total-coins'),
		activeCoins: document.getElementById('kpi-active-coins'),
		totalCategories: document.getElementById('kpi-total-categories'),
		totalUsers: document.getElementById('kpi-total-users'),
		totalAdmins: document.getElementById('kpi-total-admins'),
		topCategoriesChart: document.getElementById('top-categories-chart'),
		materialDonut: document.getElementById('material-donut'),
		materialList: document.getElementById('material-list'),
		entriesAreaChart: document.getElementById('entries-area-chart'),
		usersTable: document.getElementById('users-table'),
		usersTotalNote: document.getElementById('users-total-note'),
		inboxGauge: document.getElementById('inbox-gauge'),
		usersGauge: document.getElementById('users-gauge'),
		liveStatus: document.getElementById('live-status'),
		refreshBtn: document.getElementById('refresh-dashboard'),
	};

	const chartPalette = ['#7562d8', '#8170de', '#8f80e4', '#9d91ea', '#aca3ef', '#bbb6f4', '#cbc9f8'];
	const AUTO_REFRESH_MS = 10000;
	let isLoading = false;
	let nextRefreshAt = Date.now() + AUTO_REFRESH_MS;

	function escapeHtml(value) {
		return String(value ?? '')
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');
	};

	function formatStamp(isoDate) {
		if (!isoDate) return 'just now';
		const dt = new Date(isoDate);
		if (Number.isNaN(dt.getTime())) return 'just now';
		return dt.toLocaleString();
	}

	function formatShortDay(dateText) {
		const dt = new Date(dateText);
		if (Number.isNaN(dt.getTime())) {
			return String(dateText || '').slice(5);
		}
		return dt.toLocaleDateString(undefined, { weekday: 'short' });
	}

	function formatNumber(value) {
		return Number(value || 0).toLocaleString();
	}

	function formatUserCreatedAt(dateText) {
		if (!dateText) return 'Not available';
		const dt = new Date(dateText);
		if (Number.isNaN(dt.getTime())) return 'Not available';
		return dt.toLocaleString();
	}

	function setLiveStatus(message, stateClass) {
		if (!refs.liveStatus) return;
		refs.liveStatus.classList.remove('ok', 'warn', 'syncing');
		if (stateClass) {
			refs.liveStatus.classList.add(stateClass);
		}
		refs.liveStatus.textContent = message;
	}

	function updateLiveCountdown() {
		if (!refs.liveStatus || isLoading) return;
		const remainingMs = Math.max(0, nextRefreshAt - Date.now());
		const remainingSec = Math.ceil(remainingMs / 1000);
		setLiveStatus(`Live sync: next refresh in ${remainingSec}s`, 'ok');
	}

	function renderCategoryChart(items) {
		if (!items.length) {
			refs.topCategoriesChart.innerHTML = '<p class="empty-state">No category data found.</p>';
			return;
		}

		const total = items.reduce((sum, item) => sum + Number(item.count || 0), 0);
		const max = Math.max(...items.map((item) => Number(item.count || 0)), 1);
		const width = 760;
		const height = 240;
		const pad = 28;
		const step = items.length > 1 ? (width - pad * 2) / (items.length - 1) : 0;

		const points = items.map((item, index) => {
			const count = Number(item.count || 0);
			const x = pad + step * index;
			const y = height - pad - (count / max) * (height - pad * 2);
			const share = total > 0 ? Math.round((count / total) * 100) : 0;
			const name = escapeHtml(item.name || 'Unknown');
			const url = `coins_all.php?category=${encodeURIComponent(item.name || '')}`;
			return { x, y, count, share, name, url };
		});
		const yTicks = [0, 0.25, 0.5, 0.75, 1].map((ratio) => {
			const value = Math.round(max * ratio);
			const y = height - pad - ratio * (height - pad * 2);
			return { value, y };
		});

		const polyline = points.map((p) => `${p.x.toFixed(2)},${p.y.toFixed(2)}`).join(' ');
		const area = `${pad},${height - pad} ${polyline} ${pad + (points.length - 1) * step},${height - pad}`;

		refs.topCategoriesChart.innerHTML = `<div class="line-chart-wrap">
			<svg class="line-chart-svg" viewBox="0 0 ${width} ${height}" preserveAspectRatio="none" role="img" aria-label="Top categories line graph">
				${yTicks.map((tick) => `<line x1="${pad}" y1="${tick.y.toFixed(2)}" x2="${width - pad}" y2="${tick.y.toFixed(2)}" class="line-grid"></line>`).join('')}
				${yTicks.map((tick) => `<text x="${(pad - 8).toFixed(2)}" y="${(tick.y + 4).toFixed(2)}" class="line-y-label">${tick.value}</text>`).join('')}
				<line x1="${pad}" y1="${height - pad}" x2="${width - pad}" y2="${height - pad}" class="line-axis"></line>
				<line x1="${pad}" y1="${pad}" x2="${pad}" y2="${height - pad}" class="line-axis"></line>
				<polygon points="${area}" class="line-area-soft"></polygon>
				<polyline points="${polyline}" class="line-path"></polyline>
				${points.map((p) => `<text x="${p.x.toFixed(2)}" y="${(p.y - 10).toFixed(2)}" text-anchor="middle" class="line-point-value">${formatNumber(p.count)}</text>`).join('')}
				${points.map((p) => `<a href="${p.url}" aria-label="Open ${p.name} category"><circle cx="${p.x.toFixed(2)}" cy="${p.y.toFixed(2)}" r="5" class="line-point"><title>${p.name}: ${formatNumber(p.count)} coins (${p.share}%)</title></circle></a>`).join('')}
			</svg>
			<div class="line-x-labels">
				${points.map((p) => `<a href="${p.url}" title="${p.name}: ${formatNumber(p.count)} coins (${p.share}%)">${p.name}<small>${formatNumber(p.count)} (${p.share}%)</small></a>`).join('')}
			</div>
		</div>`;
	}

	function renderMaterialMix(items) {
		if (!items.length) {
			refs.materialDonut.innerHTML = '<p class="empty-state">No material data found.</p>';
			refs.materialList.innerHTML = '<p class="empty-state">No material data found.</p>';
			return;
		}

		const total = items.reduce((sum, item) => sum + Number(item.count || 0), 0);
		let progress = 0;
		const slices = items.map((item, index) => {
			const part = total > 0 ? (Number(item.count || 0) / total) * 100 : 0;
			const start = progress;
			const end = progress + part;
			progress = end;
			return `${chartPalette[index % chartPalette.length]} ${start.toFixed(2)}% ${end.toFixed(2)}%`;
		});

		const donutBg = `conic-gradient(${slices.join(', ')})`;
		refs.materialDonut.innerHTML = `<div class="donut-ring" style="background:${donutBg};">
			<div class="donut-core">
				<small>Total</small>
				<strong>${formatNumber(total)}</strong>
			</div>
		</div>`;

		refs.materialList.innerHTML = items.map((item, index) => {
			const name = item.material || 'Unknown';
			const count = Number(item.count || 0);
			const pct = total > 0 ? Math.round((count / total) * 100) : 0;
			const color = chartPalette[index % chartPalette.length];
			return `<div class="mini-item">
				<span><i class="dot" style="background:${color};"></i>${escapeHtml(name)}</span>
				<strong>${count} (${pct}%)</strong>
			</div>`;
		}).join('');
	}

	function renderLatestEntriesTrend(points) {
		if (!points.length) {
			refs.entriesAreaChart.innerHTML = '<p class="empty-state">No latest entries found.</p>';
			return;
		}

		const width = 760;
		const height = 220;
		const pad = 26;
		const max = Math.max(...points.map((point) => Number(point.count || 0)), 1);
		const step = points.length > 1 ? (width - pad * 2) / (points.length - 1) : 0;

		const coords = points.map((point, index) => {
			const x = pad + index * step;
			const y = height - pad - (Number(point.count || 0) / max) * (height - pad * 2);
			return { x, y, count: Number(point.count || 0), label: formatShortDay(point.date) };
		});

		const linePoints = coords.map((pt) => `${pt.x.toFixed(2)},${pt.y.toFixed(2)}`).join(' ');
		const areaPoints = `${pad},${height - pad} ${linePoints} ${pad + (coords.length - 1) * step},${height - pad}`;
		const labels = coords.map((pt) => `<span>${pt.label}</span>`).join('');

		refs.entriesAreaChart.innerHTML = `<svg viewBox="0 0 ${width} ${height}" preserveAspectRatio="none" role="img" aria-label="Latest coin entries trend">
			<line x1="${pad}" y1="${height - pad}" x2="${width - pad}" y2="${height - pad}" class="axis-line"></line>
			<line x1="${pad}" y1="${pad}" x2="${pad}" y2="${height - pad}" class="axis-line"></line>
			<polygon points="${areaPoints}" class="trend-area"></polygon>
			<polyline points="${linePoints}" class="trend-line"></polyline>
			${coords.map((pt) => `<circle cx="${pt.x.toFixed(2)}" cy="${pt.y.toFixed(2)}" r="4" class="trend-dot"><title>${pt.label}: ${pt.count}</title></circle>`).join('')}
		</svg>
		<div class="x-axis-labels">${labels}</div>`;
	}

	function renderRegisteredUsers(users, totalUsers) {
		if (!refs.usersTable) return;
		const totalValue = Number(totalUsers || 0);

		if (!Array.isArray(users) || users.length === 0) {
			refs.usersTable.innerHTML = '<tr><td colspan="5">No users found.</td></tr>';
			if (refs.usersTotalNote) refs.usersTotalNote.textContent = `Total: ${formatNumber(totalValue)}`;
			return;
		}

		refs.usersTable.innerHTML = users.map((user) => {
			const id = Number(user.id || 0);
			const name = escapeHtml(user.name || '-');
			const email = escapeHtml(user.email || '-');
			const role = escapeHtml(user.role || 'user');
			const createdAt = formatUserCreatedAt(user.createdAt);
			return `<tr>
				<td>${id}</td>
				<td>${name}</td>
				<td>${email}</td>
				<td>${role}</td>
				<td>${createdAt}</td>
			</tr>`;
		}).join('');

		if (refs.usersTotalNote) refs.usersTotalNote.textContent = `Total: ${formatNumber(totalValue)}`;
	}

	function metricTemplate(title, value, detail, pct, color) {
		const safePct = Math.max(0, Math.min(100, Number(pct || 0)));
		return `<div class="metric-card">
			<p>${escapeHtml(title)}</p>
			<div class="metric-row">
				<h3>${formatNumber(value)}</h3>
				<div class="ring" style="--p:${safePct}; --ring-color:${color};">
					<span>${safePct}%</span>
				</div>
			</div>
			<small>${escapeHtml(detail)}</small>
		</div>`;
	}

	function renderContactAndUserGauges(contactSummary, userSummary) {
		const inbox = Number(contactSummary.inbox || 0);
		const totalMessages = Number(contactSummary.total || 0);
		const inboxPct = totalMessages > 0 ? Math.round((inbox / totalMessages) * 100) : 0;

		const registeredUsers = Number(userSummary.registeredUsers || 0);
		const totalUsers = Number(userSummary.totalUsers || 0);
		const usersPct = totalUsers > 0 ? Math.round((registeredUsers / totalUsers) * 100) : 0;

		refs.inboxGauge.innerHTML = metricTemplate(
			'Inbox Messages',
			inbox,
			`Total contact messages: ${formatNumber(totalMessages)}`,
			inboxPct,
			'#8170de'
		);

		refs.usersGauge.innerHTML = metricTemplate(
			'Registered Users',
			registeredUsers,
			`Admins: ${formatNumber(userSummary.admins || 0)}`,
			usersPct,
			'#7562d8'
		);
	}

	async function loadDashboard(isAutoSync = false) {
		if (isLoading) return;
		isLoading = true;

		refs.refreshBtn.disabled = true;
		refs.refreshBtn.textContent = isAutoSync ? 'Auto Sync...' : 'Refreshing...';
		setLiveStatus('Live sync: syncing data...', 'syncing');

		try {
			const response = await fetch('dashboard_api.php', { cache: 'no-store' });
			const payload = await response.json();

			if (!response.ok || !payload.ok) {
				throw new Error(payload.message || 'Failed to load dashboard data');
			}

			const overview = payload.overview || {};
			refs.totalCoins.textContent = Number(overview.totalCoins || 0).toLocaleString();
			refs.totalCategories.textContent = Number(overview.totalCategories || 0).toLocaleString();
			refs.totalUsers.textContent = Number(overview.totalUsers || 0).toLocaleString();

			refs.activeCoins.textContent = `Active: ${Number(overview.activeCoins || 0).toLocaleString()} | Verified: ${Number(overview.verifiedCoins || 0).toLocaleString()}`;
			refs.totalAdmins.textContent = `Admins: ${Number(overview.totalAdmins || 0).toLocaleString()}`;

			renderCategoryChart(payload.topCategories || []);
			renderMaterialMix(payload.materialMix || []);
			renderLatestEntriesTrend(payload.latestEntriesTrend || []);
			renderRegisteredUsers(payload.recentUsers || [], overview.totalUsers || 0);
			renderContactAndUserGauges(payload.contactSummary || {}, payload.userSummary || {});
			nextRefreshAt = Date.now() + AUTO_REFRESH_MS;
			const importSync = payload.importSync || {};
			const importStamp = importSync.lastImportedAt ? ` | Import: ${formatStamp(importSync.lastImportedAt)}` : '';
			setLiveStatus(`Live sync: updated at ${formatStamp(payload.generatedAt)}${importStamp}`, 'ok');
		} catch (error) {
			const msg = escapeHtml(error.message || 'Unable to load dashboard');
			refs.topCategoriesChart.innerHTML = `<p class="empty-state">${msg}</p>`;
			refs.materialDonut.innerHTML = `<p class="empty-state">${msg}</p>`;
			refs.materialList.innerHTML = `<p class="empty-state">${msg}</p>`;
			refs.entriesAreaChart.innerHTML = `<p class="empty-state">${msg}</p>`;
			if (refs.usersTable) refs.usersTable.innerHTML = `<tr><td colspan="5">${msg}</td></tr>`;
			if (refs.usersTotalNote) refs.usersTotalNote.textContent = 'Total: 0';
			refs.inboxGauge.innerHTML = `<p class="empty-state">${msg}</p>`;
			refs.usersGauge.innerHTML = `<p class="empty-state">${msg}</p>`;
			nextRefreshAt = Date.now() + AUTO_REFRESH_MS;
			setLiveStatus('Live sync: failed to update', 'warn');
		} finally {
			refs.refreshBtn.disabled = false;
			refs.refreshBtn.textContent = 'Refresh';
			isLoading = false;
		}
	}

	refs.refreshBtn.addEventListener('click', () => loadDashboard(false));
	setInterval(updateLiveCountdown, 1000);
	setInterval(() => {
		if (document.hidden) return;
		nextRefreshAt = Date.now() + AUTO_REFRESH_MS;
		loadDashboard(true);
	}, AUTO_REFRESH_MS);
	loadDashboard(false);
})();
