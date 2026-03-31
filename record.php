<?php 
include 'config.php'; 
$u = auth();
if ($u['id'] == 0) header("Location: login.php");

$id = $_GET['id'] ?? 0;
$rec = ['title'=>'', 'status'=>'draft', 'user_id'=>0, 'justification'=>'', 'date_absence'=>'', 'duration_days'=>1];

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM records WHERE id = ?");
    $stmt->execute([$id]);
    $fetched = $stmt->fetch();
    if ($fetched) $rec = $fetched;
}

// --- SÉCURITÉ SERVEUR ---
$can_edit = ($id == 0) ? true : can_manage_record($rec['user_id']);

if (isset($_POST['save'])) {
    if (!$can_edit) die("Access Denied: You cannot modify this record.");
    
    $title = $_POST['title']; 
    $justif = $_POST['justification'];
    $date_abs = $_POST['date_absence']; 
    $duration = $_POST['duration_days'];
    $status = $_POST['status'] ?? $rec['status'];

    if ($id) {
        $pdo->prepare("UPDATE records SET title=?, status=?, justification=?, date_absence=?, duration_days=? WHERE id=?")
            ->execute([$title, $status, $justif, $date_abs, $duration, $id]);
    } else {
        $pdo->prepare("INSERT INTO records (title, status, justification, date_absence, duration_days, user_id) VALUES (?,?,?,?,?,?)")
            ->execute([$title, $status, $justif, $date_abs, $duration, $u['id']]);
    }
    header("Location: index.php"); exit;
}

if (isset($_POST['post_comment']) && $u['id'] != 0) {
    $pdo->prepare("INSERT INTO comments (record_id, user_id, content) VALUES (?,?,?)")->execute([$id, $u['id'], $_POST['comment_content']]);
    if ($rec['user_id'] != 0 && $rec['user_id'] != $u['id']) {
        notify($rec['user_id'], "💬 {$u['username']} a commenté votre demande.");
    }
    header("Location: record.php?id=$id"); exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Manage - WorkflowHub</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .split { display: grid; grid-template-columns: 1.5fr 1fr; gap: 30px; max-width: 1200px; margin: 40px auto; padding: 20px; }
        .card-box { background: #fff; padding: 40px; border-radius: 8px; border: 1px solid #eee; }
        input, select, textarea { width: 100%; padding: 12px; margin-bottom: 20px; border: 1px solid #ddd; border-radius: 4px; }
    </style>
</head>
<body>
<nav>
    <a href="index.php" style="font-weight:900; text-decoration:none; color:#000;">WORKFLOWHUB.</a>
</nav>

<div class="split">
    <div class="card-box">
        <h2 style="font-weight:900; margin-bottom:30px;"><?= $can_edit ? 'EDIT REQUEST' : 'VIEW ONLY' ?></h2>
        <form method="POST">
            <label>Title</label>
            <input type="text" name="title" value="<?= htmlspecialchars($rec['title']) ?>" <?= !$can_edit ? 'readonly' : 'required' ?>>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div><label>Date</label><input type="date" name="date_absence" value="<?= $rec['date_absence'] ?>" <?= !$can_edit ? 'readonly' : 'required' ?>></div>
                <div><label>Duration</label><input type="number" name="duration_days" value="<?= $rec['duration_days'] ?>" <?= !$can_edit ? 'readonly' : 'required' ?>></div>
            </div>

            <label>Justification</label>
            <textarea name="justification" rows="4" <?= !$can_edit ? 'readonly' : 'required' ?>><?= htmlspecialchars($rec['justification']) ?></textarea>

            <?php if ($can_edit): ?>
                <label><b>Set Visibility</b></label>
                <select name="status">
                    <option value="draft" <?= $rec['status']=='draft'?'selected':'' ?>>Draft (Private)</option>
                    <option value="published" <?= $rec['status']=='published'?'selected':'' ?>>Publish (Send to Staff)</option>
                </select>
                <button name="save" style="width:100%; padding:15px; background:#000; color:#fff; border:none; font-weight:900; cursor:pointer;">SAVE & RETURN</button>
            <?php else: ?>
                <p style="text-align:center; color:#bbb; font-weight:800; text-transform:uppercase; letter-spacing:1px;">Read Only Mode</p>
            <?php endif; ?>
        </form>
    </div>

    <div class="card-box">
        <h3>Discussion</h3>
        <form method="POST">
            <textarea name="comment_content" placeholder="Add a comment..." required></textarea>
            <button name="post_comment" style="width:100%; padding:10px; cursor:pointer;">POST</button>
        </form>
        <div style="margin-top: 20px;">
            <?php 
            $stmt_c = $pdo->prepare("SELECT c.*, u.username FROM comments c JOIN users u ON c.user_id = u.id WHERE record_id = ? ORDER BY c.id DESC");
            $stmt_c->execute([$id]);
            foreach ($stmt_c->fetchAll() as $com): ?>
                <p style="font-size:0.9rem; margin-bottom:10px; border-bottom:1px solid #f9f9f9;"><b><?= htmlspecialchars($com['username']) ?></b>: <?= htmlspecialchars($com['content']) ?></p>
            <?php endforeach; ?>
        </div>
    </div>
</div>
</body>
</html>