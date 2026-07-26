<?php
require_once '../config/db.php';
requireAdmin();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="laptops_import_template_' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
fputcsv($out, ['Asset Tag', 'Serial Number', 'Brand', 'Model', 'Processor', 'RAM', 'Storage', 'Storage Type', 'Operating System', 'Status', 'Department', 'Assigned To', 'Location', 'Purchase Date', 'Warranty Expiry', 'Notes']);
fputcsv($out, ['LPT-001', 'SN-DELL-001', 'Dell', 'Latitude 5520', 'Intel Core i5', '8GB', '256GB', 'SSD', 'Windows 11', 'In Stock', 'IT', 'John Doe', 'Office Floor 2', '2024-01-15', '2027-01-15', 'Sample laptop']);
fputcsv($out, ['LPT-002', 'SN-HP-002', 'HP', 'EliteBook 840', 'Intel Core i7', '16GB', '512GB', 'SSD', 'Windows 11', 'Assigned', 'Finance', 'Jane Smith', 'Office Floor 3', '2024-03-10', '2027-03-10', '']);
fputcsv($out, ['LPT-003', 'SN-LEN-003', 'Lenovo', 'ThinkPad T14', 'AMD Ryzen 5', '8GB', '256GB', 'SSD', 'Windows 10', 'Maintenance', 'HR', '', 'Service Center', '2023-06-20', '2026-06-20', 'Screen replacement']);

fclose($out);
exit;
