<?php
session_start();

include 'db.php';
require_once __DIR__ . '/auth_helpers.php';

app_auth_ensure_tables($conn);
app_auth_bootstrap_remembered_session($conn);

if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

if (!app_auth_is_admin_session($conn)) {
    http_response_code(403);
    exit('Admin access required.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Admin - Manage Comments</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-light">
<div class="container py-4">
    <h2 class="mb-3">Comments Management</h2>
    <div id="status" class="mb-3"></div>
    <table class="table table-dark table-striped" id="comments-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Coin</th>
                <th>Parent</th>
                <th>User</th>
                <th>Comment</th>
                <th>Rating</th>
                <th>Deleted</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
</div>

<script>
async function loadAll() {
    const res = await fetch('coin_comments_api.php?action=get_all');
    const data = await res.json();
    const tbody = document.querySelector('#comments-table tbody');
    tbody.innerHTML = '';
    if (!data.success) {
        document.getElementById('status').textContent = data.message || 'Failed to load';
        return;
    }
    data.comments.forEach(c => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${c.id}</td>
            <td>${c.coin_name}</td>
            <td>${c.parent_id || ''}</td>
            <td>${c.user_name}</td>
            <td><div style="max-width:360px;white-space:pre-wrap;">${c.comment_text}</div></td>
            <td>${c.rating}</td>
            <td>${c.is_deleted}</td>
            <td>${c.created_at}</td>
            <td>
                <button class="btn btn-sm btn-warning edit-btn" data-id="${c.id}">Edit</button>
                <button class="btn btn-sm btn-danger delete-btn" data-id="${c.id}">Delete</button>
            </td>
        `;
        tbody.appendChild(tr);
    });

    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
            if (!confirm('Delete this comment (soft delete)?')) return;
            const id = btn.dataset.id;
            const res = await fetch('coin_comments_api.php?action=delete&id=' + encodeURIComponent(id));
            const data = await res.json();
            if (data.success) loadAll(); else alert(data.message || 'Error');
        });
    });

    document.querySelectorAll('.edit-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
            const id = btn.dataset.id;
            const row = btn.closest('tr');
            const commentCell = row.children[4];
            const ratingCell = row.children[5];
            const currentText = commentCell.textContent.trim();
            const currentRating = ratingCell.textContent.trim();
            const newText = prompt('Edit comment text:', currentText);
            if (newText === null) return;
            let newRating = prompt('Edit rating (0-5):', currentRating);
            if (newRating === null) return;
            newRating = parseInt(newRating) || 0;
            const payload = { id: parseInt(id,10), comment: newText, rating: newRating };
            const res = await fetch('coin_comments_api.php?action=edit', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload)});
            const data = await res.json();
            if (data.success) loadAll(); else alert(data.message || 'Error');
        });
    });
}

loadAll();
</script>
</body>
</html>
