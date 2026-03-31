<?php 
include 'config.php';

// --- SÉCURITÉ : Accès réservé Admin OR Manager ---
if (!is_role('admin') && !is_role('manager')) {
    header("Location: index.php");
    die("Access Denied.");
}

$view = $_GET['view'] ?? 'records';
$u_session = auth();

// --- ACTIONS : UTILISATEURS (Admin Only) ---
if (isset($_POST['upd_role']) && is_role('admin')) {
    $pdo->prepare("UPDATE users SET role=? WHERE id=?")->execute([$_POST['role'], $_POST['uid']]);
    header("Location: admin.php?view=users"); exit;
}

if (isset($_GET['del_user']) && is_role('admin')) {
    $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$_GET['del_user']]);
    header("Location: admin.php?view=users"); exit;
}

// --- ACTIONS : ABSENCES (Admin & Manager) ---
if (isset($_POST['upd_all'])) {
    $rid = $_POST['rid'];
    $status = $_POST['status'];
    $priority = $_POST['priority'];
    
    // 1. Mise à jour de l'enregistrement
    $pdo->prepare("UPDATE records SET status=?, priority=? WHERE id=?")
        ->execute([$status, $priority, $rid]);
    
    // 2. NOTIFICATION AUTOMATIQUE POUR LE USER
    $stmt = $pdo->prepare("SELECT user_id, title FROM records WHERE id = ?");
    $stmt->execute([$rid]);
    $rec_info = $stmt->fetch();
    
    if ($rec_info) {
        $status_label = ($status == 'published') ? 'APPROUVÉE ✅' : 'MISE EN ATTENTE ⏳';
        $msg = "Votre demande '{$rec_info['title']}' est désormais : $status_label (Priorité: $priority)";
        notify($rec_info['user_id'], $msg);
    }

    header("Location: admin.php?view=$view"); exit;
}

if (isset($_GET['del_record'])) {
    $pdo->prepare("DELETE FROM records WHERE id=?")->execute([$_GET['del_record']]);
    header("Location: admin.php?view=$view"); exit;
}

if (isset($_GET['resolve'])) {
    $pdo->prepare("UPDATE records SET is_reported = 0 WHERE id = ?")->execute([$_GET['resolve']]);
    header("Location: admin.php?view=reported"); exit;
}

// --- ACTIONS : CONFIGURATION (Admin Only) ---
if (isset($_POST['add_cat']) && is_role('admin')) {
    $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$_POST['cat_name']]);
    header("Location: admin.php"); exit;
}

if (isset($_GET['del_cat']) && is_role('admin')) {
    $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$_GET['del_cat']]);
    header("Location: admin.php"); exit;
}

// --- STATS ---
$countUsers = is_role('admin') ? $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() : 0;
$countRecords = $pdo->query("SELECT COUNT(*) FROM records")->fetchColumn();
$countReported = $pdo->query("SELECT COUNT(*) FROM records WHERE is_reported = 1")->fetchColumn();

// --- FETCH DATA ---
if ($view == 'users' && is_role('admin')) {
    $data = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll();
} elseif ($view == 'reported') {
    $data = $pdo->query("SELECT r.*, u.username FROM records r LEFT JOIN users u ON r.user_id = u.id WHERE is_reported = 1 ORDER BY r.id DESC")->fetchAll();
} else {
    $data = $pdo->query("SELECT r.*, u.username FROM records r LEFT JOIN users u ON r.user_id = u.id ORDER BY r.id DESC")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?= is_role('admin') ? 'Admin' : 'Manager' ?> Console - WorkflowHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav>
    <a href="index.php" class="nav-logo">WorkflowHub.</a>
    <div class="nav-links">
        <a href="index.php">Home</a>
        <a href="admin.php" style="border-bottom: 2px solid black;">Console</a>
        <a href="login.php?logout=1" style="color:red;">Logout</a>
    </div>
</nav>

<main>
    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 30px;">
        <h1>CONSOLE: <?= strtoupper($u_session['role']) ?></h1>
        <div style="display: flex; gap: 10px;">
            <a href="export.php?type=records" class="btn btn-secondary" style="font-size: 0.7rem; border: 1px solid #000;">📥 EXPORT ABSENCES (CSV)</a>
            <?php if(is_role('admin')): ?>
                <a href="export.php?type=users" class="btn btn-secondary" style="font-size: 0.7rem; border: 1px solid #000;">📥 EXPORT USERS (CSV)</a>
            <?php endif; ?>
        </div>
    </div>
    
    <div style="display: grid; grid-template-columns: <?= is_role('admin') ? '1fr 1fr 1fr' : '1fr 1fr' ?>; gap: 20px; margin-bottom: 30px;">
        <?php if(is_role('admin')): ?>
        <a href="admin.php?view=users" style="text-decoration:none; color:inherit;">
            <div class="card" style="text-align: center; border: <?= $view=='users'?'2px solid black':'1px solid #eee' ?>;">
                <div style="font-size: 2.2rem; font-weight: 800; color: black;"><?= $countUsers ?></div>
                <div style="font-size: 0.75rem; font-weight: 700; color: #6b7280; letter-spacing: 1px;">UTILISATEURS</div>
            </div>
        </a>
        <?php endif; ?>

        <a href="admin.php?view=records" style="text-decoration:none; color:inherit;">
            <div class="card" style="text-align: center; border: <?= $view=='records'?'2px solid black':'1px solid #eee' ?>;">
                <div style="font-size: 2.2rem; font-weight: 800; color: black;"><?= $countRecords ?></div>
                <div style="font-size: 0.75rem; font-weight: 700; color: #6b7280; letter-spacing: 1px;">TOTAL ABSENCES</div>
            </div>
        </a>

        <a href="admin.php?view=reported" style="text-decoration:none; color:inherit;">
            <div class="card" style="text-align: center; border: 2px solid <?= $countReported > 0 ? '#ef4444' : '#e5e7eb' ?>;">
                <div style="font-size: 2.2rem; font-weight: 800; color: #ef4444;"><?= $countReported ?></div>
                <div style="font-size: 0.75rem; font-weight: 700; color: #ef4444; letter-spacing: 1px;">SIGNALEMENTS</div>
            </div>
        </a>
    </div>

    <?php if(is_role('admin')): ?>
    <div style="display: grid; grid-template-columns: 1fr 1.5fr; gap: 20px; margin-bottom: 30px;">
        <div class="card">
            <h3>Project Settings</h3>
            <form>
                <label>System Email</label>
                <input type="email" value="admin@workflowhub.com" style="margin-bottom: 10px;">
                <button type="button" class="btn btn-primary" style="width: 100%;" onclick="alert('Configuration saved!')">Save Config</button>
            </form>
        </div>
        <div class="card">
            <h3>Categories Management</h3>
            <form method="POST" style="display: flex; gap: 10px; margin-bottom: 15px;">
                <input type="text" name="cat_name" placeholder="New Category..." required style="margin:0;">
                <button name="add_cat" class="btn btn-primary">Add</button>
            </form>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <?php foreach($pdo->query("SELECT * FROM categories") as $c): ?>
                    <span class="badge" style="display: flex; align-items: center; gap: 8px; padding: 6px 12px; background: #eee;">
                        <?= htmlspecialchars($c['name'] ?? '') ?>
                        <a href="admin.php?del_cat=<?= $c['id'] ?>" style="color: #ef4444; text-decoration: none; font-weight: 800;">×</a>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <h3 style="margin-bottom: 15px;">Viewing: <span style="color: black;"><?= ucfirst($view) ?></span></h3>
    <div class="card" style="padding: 0; overflow: hidden;">
        <table>
            <?php if ($view == 'users' && is_role('admin')): ?>
                <thead><tr><th>Username</th><th>Email</th><th>Set Role</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach($data as $u): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($u['username'] ?? '') ?></strong></td>
                        <td><?= htmlspecialchars($u['email'] ?? '') ?></td>
                        <td>
                            <form method="POST" style="display: flex; gap: 5px; margin:0;">
                                <input type="hidden" name="uid" value="<?= $u['id'] ?>">
                                <select name="role" style="width: auto; padding: 5px; margin:0;">
                                    <option value="user" <?= $u['role']=='user'?'selected':'' ?>>User</option>
                                    <option value="manager" <?= $u['role']=='manager'?'selected':'' ?>>Manager</option>
                                    <option value="admin" <?= $u['role']=='admin'?'selected':'' ?>>Admin</option>
                                </select>
                                <button name="upd_role" class="btn btn-primary" style="padding: 5px 10px;">OK</button>
                            </form>
                        </td>
                        <td><a href="admin.php?del_user=<?= $u['id'] ?>" class="btn btn-danger" style="padding: 5px 10px;" onclick="return confirm('Supprimer cet utilisateur ?')">Delete</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            <?php else: ?>
                <thead><tr><th>Title</th><th>Validation Statut</th><th>Author</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach($data as $r): ?>
                    <tr style="<?= isset($r['is_reported']) && $r['is_reported'] ? 'background: #fff5f5;' : '' ?>">
                        <td>
                            <strong><?= htmlspecialchars($r['title'] ?? '') ?></strong>
                            <?php if(isset($r['is_reported']) && $r['is_reported']): ?>
                                <span style="color:red; font-size:0.6rem; font-weight:900;">[SIGNALÉ]</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" style="display: flex; gap: 5px; margin:0;">
                                <input type="hidden" name="rid" value="<?= $r['id'] ?>">
                                <select name="status" style="width: auto; padding: 5px; font-size: 0.7rem; margin:0;">
                                    <option value="draft" <?= $r['status']=='draft'?'selected':'' ?>>Pending</option>
                                    <option value="published" <?= $r['status']=='published'?'selected':'' ?>>Approved</option>
                                </select>
                                <select name="priority" style="width: auto; padding: 5px; font-size: 0.7rem; margin:0;">
                                    <option value="Low" <?= $r['priority']=='Low'?'selected':'' ?>>Low</option>
                                    <option value="Medium" <?= $r['priority']=='Medium'?'selected':'' ?>>Medium</option>
                                    <option value="High" <?= $r['priority']=='High'?'selected':'' ?>>High</option>
                                </select>
                                <button name="upd_all" class="btn btn-primary" style="padding: 5px 10px; font-size: 0.7rem;">SAVE</button>
                            </form>
                        </td>
                        <td style="font-size: 0.8rem;"><?= htmlspecialchars($r['username'] ?? 'System') ?></td>
                        <td>
                            <div style="display: flex; gap: 5px;">
                                <a href="record.php?id=<?= $r['id'] ?>" class="btn btn-secondary" style="padding: 5px;">View</a>
                                <?php if($view == 'reported'): ?>
                                    <a href="admin.php?resolve=<?= $r['id'] ?>" class="btn btn-primary" style="padding: 5px; background: green;">Clear Flag</a>
                                <?php endif; ?>
                                <a href="admin.php?del_record=<?= $r['id'] ?>" class="btn btn-danger" style="padding: 5px;" onclick="return confirm('Supprimer définitivement ?')">🗑</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            <?php endif; ?>
        </table>
    </div>
</main>
</body>
</html>