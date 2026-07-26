<?php

$ALLOWED_TABLES = ['laptops', 'printers', 'desktops', 'networks', 'av_systems', 'users', 'activity_logs', 'toner_management', 'import_logs', 'asset_assignments', 'asset_acceptances', 'asset_tracking', 'notifications', 'import_logs'];

function validateTableName($table) {
    global $ALLOWED_TABLES;
    if (!in_array($table, $ALLOWED_TABLES)) {
        throw new InvalidArgumentException("Invalid table name: $table");
    }
    return $table;
}

function validateColumns($columns, $table) {
    $colStmt = (new Database())->getConnection()->query("SHOW COLUMNS FROM `$table`");
    $validCols = [];
    while ($col = $colStmt->fetch(PDO::FETCH_ASSOC)) {
        $validCols[] = $col['Field'];
    }
    return array_values(array_intersect($columns, $validCols));
}

function exportToCSV($db, $table, $filename, $columns = null, $where = '1=1', $params = []) {
    validateTableName($table);

    if (!$columns) {
        $colStmt = $db->query("SHOW COLUMNS FROM `$table`");
        $columns = [];
        while ($col = $colStmt->fetch(PDO::FETCH_ASSOC)) {
            $columns[] = $col['Field'];
        }
    } else {
        $columns = validateColumns($columns, $table);
    }

    $cols = implode(', ', array_map(function($c) { return "`$c`"; }, $columns));
    $query = "SELECT $cols FROM `$table` WHERE $where ORDER BY created_at DESC";
    $stmt = $db->prepare($query);
    foreach ($params as $k => $v) { $stmt->bindValue($k, $v); }
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-zA-Z0-9_-]/', '', $filename) . '_' . date('Y-m-d_His') . '.csv"');

    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    $header = array_map(function($c) { return ucwords(str_replace('_', ' ', $c)); }, $columns);
    fputcsv($output, $header);

    foreach ($rows as $row) {
        $line = [];
        foreach ($columns as $col) {
            $line[] = $row[$col] ?? '';
        }
        fputcsv($output, $line);
    }

    fclose($output);
    exit;
}

function getExportData($db, $table, $columns = null, $where = '1=1', $params = []) {
    validateTableName($table);

    if (!$columns) {
        $colStmt = $db->query("SHOW COLUMNS FROM `$table`");
        $columns = [];
        while ($col = $colStmt->fetch(PDO::FETCH_ASSOC)) {
            $columns[] = $col['Field'];
        }
    } else {
        $columns = validateColumns($columns, $table);
    }

    $cols = implode(', ', array_map(function($c) { return "`$c`"; }, $columns));
    $query = "SELECT $cols FROM `$table` WHERE $where ORDER BY created_at DESC";
    $stmt = $db->prepare($query);
    foreach ($params as $k => $v) { $stmt->bindValue($k, $v); }
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
