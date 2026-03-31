<?php 
include 'config.php'; 

// --- 0. RÉCUPÉRATION DES PARAMÈTRES ---
$q = $_GET['q'] ?? '';
$f_user = $_GET['f_user'] ?? '';
$f_date = $_GET['f_date'] ?? '';
$u = auth(); 

// --- 1. LOGIQUE DE NOTIFICATION & REPORT ---
if ($u['id'] != 0) {
    if (isset($_GET['clear_all_notifs'])) {
        $pdo->prepare("DELETE FROM notifications WHERE user_id = ?")->execute([$u['id']]);
        header('Location: index.php'); exit;
    }
    if (isset($_GET['del_notif'])) {
        $pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?")->execute([(int)$_GET['del_notif'], $u['id']]);
        header('Location: index.php'); exit;
    }
}

// --- 2. RÉCUPÉRATION DES NOTIFICATIONS ---
$notifs = [];
if ($u['id'] != 0) {
    $stmt_n = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
    $stmt_n->execute([$u['id']]);
    $notifs = $stmt_n->fetchAll();
}
$notif_count = count($notifs);

// --- 3. FETCH RECORDS ---
$sql = "SELECT r.*, u.username as owner_name FROM records r LEFT JOIN users u ON r.user_id = u.id WHERE r.title LIKE ?";
$params = ["%$q%"];
if ($f_user) { $sql .= " AND r.user_id = ?"; $params[] = $f_user; }
if ($f_date) { $sql .= " AND r.date_absence = ?"; $params[] = $f_date; }
$sql .= " ORDER BY r.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

$all_authors = $pdo->query("SELECT id, username FROM users ORDER BY username ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>WorkflowHub | Just Do It.</title>
    <link rel="stylesheet" href="style.css">
    <style>
        nav { background: #fff; padding: 12px 6%; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eaeaea; position: sticky; top: 0; z-index: 2000; box-shadow: 0 2px 10px rgba(0,0,0,0.03); }
        .nav-logo { font-size: 1.4rem; font-weight: 900; text-decoration: none; color: #000; text-transform: uppercase; letter-spacing: -1.5px; }
        
        /* DROPDOWN NOTIF CORRIGÉ */
        #notif-dropdown { 
            display: none; 
            position: absolute; 
            width: 320px; 
            background: white; 
            border: 1px solid #eee; 
            border-radius: 8px; 
            box-shadow: 0 15px 35px rgba(0,0,0,0.1); 
            z-index: 9999; /* Très élevé pour passer devant tout */
            padding: 20px; 
            top: 50px; 
            right: 0; 
            text-align: left; 
        }
        .notif-badge { background: #000; color: #fff; border-radius: 50%; width: 18px; height: 18px; display: flex; align-items: center; justify-content: center; font-size: 0.6rem; font-weight: 900; position: absolute; top: -5px; right: -5px; border: 2px solid #fff; }

        .hero { height: 45vh; background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.3)), url('https://images.unsplash.com/photo-1497215728101-856f4ea42174?auto=format&fit=crop&w=1600&q=80'); background-size: cover; background-position: center; display: flex; flex-direction: column; justify-content: center; align-items: center; color: white; text-align: center; }
        .hero h1 { font-size: 5rem; font-weight: 900; letter-spacing: -4px; margin: 0; color: white; }
        
        .filter-bar { display: flex; justify-content: center; gap: 15px; margin: -25px 0 60px 0; position: relative; z-index: 100; }
        .filter-card { background: white; padding: 10px 20px; border-radius: 4px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border: 1px solid #eee; display: flex; align-items: center; gap: 10px; }
        .filter-card label { font-size: 0.65rem; font-weight: 900; text-transform: uppercase; color: #bbb; letter-spacing: 1px; }

        .progress-bar { width: 100%; height: 4px; background: #eee; border-radius: 10px; margin: 15px 0; overflow: hidden; }
        .progress-fill { height: 100%; transition: 0.5s; }
        
        .btn-black { background: #000; color: #fff !important; padding: 12px 22px; border-radius: 4px; font-weight: 800; font-size: 0.75rem !important; text-decoration: none; text-align: center; border: 1px solid #000; cursor:pointer; }
        .btn-white { background: #fff; color: #000 !important; padding: 12px 22px; border-radius: 4px; font-weight: 800; font-size: 0.75rem !important; text-decoration: none; text-align: center; border: 1px solid #000; cursor:pointer; }
    </style>
</head>
<body>

<nav>
    <a href="index.php" class="nav-logo">WorkflowHub.</a>
    <div style="display:flex; gap:25px; align-items:center;">
        <a href="index.php" style="text-decoration:none; color:#000; font-weight:700; font-size:0.8rem;">CATALOG</a>
        
        <?php if($u['id'] != 0): ?>
            <div style="position: relative; cursor: pointer; display: flex; align-items: center;" id="notif-trigger">
                <span style="font-size: 1.2rem;">🔔</span>
                <?php if($notif_count > 0): ?><span class="notif-badge"><?= $notif_count ?></span><?php endif; ?>
                
                <div id="notif-dropdown">
                    <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #f0f0f0; padding-bottom: 10px; margin-bottom: 10px;">
                        <b style="font-size: 0.7rem; text-transform: uppercase; color:#000;">Alerts</b>
                        <a href="index.php?clear_all_notifs=1" style="font-size: 0.6rem; color: #ef4444; text-decoration: none; font-weight: 900;">Clear All</a>
                    </div>
                    <?php if($notif_count > 0): foreach($notifs as $n): ?>
                        <div style="font-size: 0.75rem; padding: 8px 0; border-bottom: 1px solid #f9f9f9; display: flex; justify-content: space-between; color:#000;">
                            <span style="flex:1; padding-right:10px;"><?= htmlspecialchars($n['message']) ?></span>
                            <a href="index.php?del_notif=<?= $n['id'] ?>" style="color: #ccc; text-decoration: none; font-weight:bold;">&times;</a>
                        </div>
                    <?php endforeach; else: ?>
                        <p style="font-size:0.7rem; color:#bbb; text-align:center;">No new alerts.</p>
                    <?php endif; ?>
                </div>
            </div>

            <a href="record.php" class="btn-black" style="color:#fff !important;">+ NEW ABSENCE</a>
            
            <?php if (is_role('admin') || is_role('manager')): ?>
                <a href="admin.php" style="text-decoration:none; color:#000; font-weight:900; font-size:0.8rem; border-bottom: 2px solid #000;">ADMIN PANEL</a>
            <?php endif; ?>

            <a href="login.php?logout=1" style="color:red; font-weight:800; font-size:0.8rem; text-decoration:none;">LOGOUT</a>
        <?php else: ?>
            <a href="login.php" class="btn-black">SIGN IN</a>
        <?php endif; ?>
    </div>
</nav>

<header class="hero">
    <h1>JUST DO IT.</h1>
    <form method="GET" style="width:100%; max-width:550px; background:#fff; padding:6px; border-radius:4px; display:flex; margin-top:20px;">
        <input type="text" name="q" placeholder="SEARCH..." value="<?= htmlspecialchars($q) ?>" style="flex:1; border:none; padding:0 20px; outline:none; font-weight:600; color:#000;">
        <button type="submit" style="background:#000; color:#fff; border:none; padding:12px 25px; border-radius:2px; font-weight:800; cursor:pointer;">SEARCH</button>
    </form>
</header>

<form method="GET" class="filter-bar">
    <div class="filter-card">
        <label>Author</label>
        <select name="f_user" onchange="this.form.submit()" style="border:none; font-weight:800; font-size:0.75rem; outline:none; background:transparent; font-family:inherit;">
            <option value="">All Users</option>
            <?php foreach($all_authors as $author): ?>
                <option value="<?= $author['id'] ?>" <?= $f_user == $author['id'] ? 'selected' : '' ?>><?= htmlspecialchars($author['username']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-card">
        <label>Date</label>
        <input type="date" name="f_date" value="<?= $f_date ?>" onchange="this.form.submit()" style="border:none; font-weight:800; font-size:0.75rem; outline:none; background:transparent; font-family:inherit;">
    </div>
</form>

<main style="padding: 0 6% 100px;">
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(360px, 1fr)); gap: 40px;">
        <?php foreach($records as $r): 
            $st = strtolower($r['status']);
            if($st == 'approved' || $st == 'published') { 
                $label = 'APPROVED'; $progress = '100%'; $bg = "#dcfce7"; $cl = "#22c55e"; 
            } else { 
                $label = 'PENDING'; $progress = '40%'; $bg = "#fee2e2"; $cl = "#ef4444"; 
            }
            $is_owner = ($u['id'] != 0 && $u['id'] == $r['user_id']);
            $is_staff = is_role('admin') || is_role('manager');
        ?>
        <div class="card" style="padding: 30px; border: 1px solid #eee; background: #fff; display: flex; flex-direction: column; justify-content: space-between; border-radius: 4px;">
            <div>
                <div style="margin-bottom: 25px; display: flex; justify-content: space-between; align-items: flex-start;">
                    <span class="badge" style="background: <?= $bg ?>; color: <?= $cl ?>; font-size: 0.65rem; font-weight: 900; padding: 6px 12px; border-radius: 2px;">
                        <?= $label ?>
                    </span>
                    <?php if($is_owner || is_role('admin')): ?>
                        <a href="admin.php?del_record=<?= $r['id'] ?>" style="text-decoration:none; color:#dc2626; font-size: 1.4rem; line-height:1;" onclick="return confirm('Delete record?')">🗑</a>
                    <?php endif; ?>
                </div>
                
                <h3 style="font-size: 1.8rem; font-weight: 900; letter-spacing: -1.5px; margin: 0; text-transform: uppercase;"><?= htmlspecialchars($r['title']) ?></h3>
                
                <div class="progress-bar"><div class="progress-fill" style="width: <?= $progress ?>; background: <?= $cl ?>;"></div></div>
                <p style="font-size: 0.6rem; font-weight: 800; color: #bbb; text-transform: uppercase;">Workflow: <?= $progress ?></p>

                <p style="color: #444; font-size: 0.95rem; line-height: 1.6; margin-top: 20px;">
                    <b>Start Date:</b> <?= htmlspecialchars($r['date_absence']) ?><br>
                    <b>Duration:</b> <?= htmlspecialchars($r['duration_days']) ?> day(s)
                </p>
            </div>

            <div style="border-top: 1px solid #f9f9f9; padding-top: 25px; margin-top: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <span style="font-size: 0.65rem; font-weight: 900; color: #ccc; text-transform: uppercase;">By <?= htmlspecialchars($r['owner_name'] ?? 'System') ?></span>
                </div>
                
                <?php if($is_owner || $is_staff): ?>
                    <a href="record.php?id=<?= $r['id'] ?>" class="btn-white" style="display: block; width: 100%;">MANAGE ABSENCE</a>
                <?php else: ?>
                    <a href="record.php?id=<?= $r['id'] ?>" class="btn-white" style="display: block; width: 100%; opacity: 0.4;">VIEW DETAILS</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</main>

<script>
    // GESTION DU CLIC SUR LA CLOCHE
    const trigger = document.getElementById('notif-trigger');
    const dropdown = document.getElementById('notif-dropdown');

    if (trigger) {
        trigger.addEventListener('click', function(e) {
            e.stopPropagation(); // Empêche la fermeture immédiate
            const isVisible = dropdown.style.display === 'block';
            dropdown.style.display = isVisible ? 'none' : 'block';
        });
    }

    // FERMER LE DROPDOWN SI ON CLIQUE AILLEURS
    document.addEventListener('click', function(e) {
        if (dropdown && !trigger.contains(e.target)) {
            dropdown.style.display = 'none';
        }
    });
</script>

</body>
</html>