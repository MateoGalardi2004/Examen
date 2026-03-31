<?php
include 'config.php';
$u = auth();
if ($u['role'] === 'visitor' || $u['role'] === 'user') die("Accès refusé.");

$type = $_GET['type'] ?? 'records';
$filename = "export_" . $type . "_" . date('Y-m-d') . ".csv";

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

if ($type == 'users' && is_role('admin')) {
    // Export des Utilisateurs (Admin seulement)
    fputcsv($output, ['ID', 'Username', 'Email', 'Role']);
    $rows = $pdo->query("SELECT id, username, email, role FROM users")->fetchAll();
    foreach ($rows as $row) fputcsv($output, $row);
} else {
    // Export des Absences (Admin & Manager)
    fputcsv($output, ['ID', 'Titre', 'Date', 'Duree', 'Statut', 'Priorite', 'Utilisateur']);
    $query = "SELECT r.id, r.title, r.date_absence, r.duration_days, r.status, r.priority, u.username 
              FROM records r LEFT JOIN users u ON r.user_id = u.id";
    $rows = $pdo->query($query)->fetchAll();
    foreach ($rows as $row) fputcsv($output, $row);
}

fclose($output);
exit;