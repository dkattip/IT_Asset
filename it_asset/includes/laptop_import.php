<?php
function importLaptopsFromCSV($file, $db, $user_id) {
    $errors = [];
    $successful = 0;
    $failed = 0;
    
    // Check if file is uploaded
    if ($file['error'] != UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload failed'];
    }
    
    // Check file type
    $fileType = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($fileType != 'csv') {
        return ['success' => false, 'message' => 'Only CSV files are allowed'];
    }
    
    // Validate tmp_name is a real temp file
    $realTmp = realpath($file['tmp_name']);
    $uploadTmp = ini_get('upload_tmp_dir') ?: sys_get_temp_dir();
    if ($realTmp === false || (strpos($realTmp, $uploadTmp) !== 0 && strpos($realTmp, sys_get_temp_dir()) !== 0)) {
        return ['success' => false, 'message' => 'Invalid upload file'];
    }
    
    // Open CSV file
    if (($handle = fopen($realTmp, "r")) !== FALSE) {
        // Read headers
        $headers = fgetcsv($handle, 1000, ",");
        
        $rowCount = 0;
        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            $rowCount++;
            $rowData = array_combine($headers, $data);
            
            // Prepare laptop data
            $laptopData = [
                'asset_tag' => $rowData['Asset Tag'] ?? '',
                'serial_number' => $rowData['Serial Number'] ?? '',
                'brand' => $rowData['Brand'] ?? '',
                'model' => $rowData['Model'] ?? '',
                'processor' => $rowData['Processor'] ?? '',
                'ram' => $rowData['RAM'] ?? '',
                'storage' => $rowData['Storage'] ?? '',
                'storage_type' => $rowData['Storage Type'] ?? 'SSD',
                'operating_system' => $rowData['Operating System'] ?? '',
                'status' => $rowData['Status'] ?? 'In Stock',
                'department' => $rowData['Department'] ?? '',
                'assigned_to' => $rowData['Assigned To'] ?? '',
                'location' => $rowData['Location'] ?? '',
                'purchase_date' => $rowData['Purchase Date'] ?? null,
                'warranty_expiry' => $rowData['Warranty Expiry'] ?? null,
                'notes' => $rowData['Notes'] ?? ''
            ];
            
            // Check required fields
            if (empty($laptopData['asset_tag']) || empty($laptopData['serial_number']) || 
                empty($laptopData['brand']) || empty($laptopData['model'])) {
                $failed++;
                $errors[] = "Row $rowCount: Missing required fields (Asset Tag, Serial Number, Brand, Model)";
                continue;
            }
            
            // Insert into database
            try {
                $query = "INSERT INTO laptops (asset_tag, serial_number, brand, model, processor, ram, storage, 
                          storage_type, operating_system, status, department, assigned_to, location, 
                          purchase_date, warranty_expiry, notes) 
                          VALUES (:asset_tag, :serial_number, :brand, :model, :processor, :ram, :storage, 
                          :storage_type, :operating_system, :status, :department, :assigned_to, :location, 
                          :purchase_date, :warranty_expiry, :notes)";
                
                $stmt = $db->prepare($query);
                $stmt->execute($laptopData);
                $successful++;
            } catch(PDOException $e) {
                $failed++;
                $errors[] = "Row $rowCount: " . $e->getMessage();
            }
        }
        fclose($handle);
        
        return [
            'success' => true,
            'message' => "Import completed!<br>? Successful: $successful<br>? Failed: $failed",
            'successful' => $successful,
            'failed' => $failed,
            'errors' => $errors
        ];
    }
    
    return ['success' => false, 'message' => 'Could not open file'];
}

function exportLaptopsToCSV($db) {
    $query = "SELECT * FROM laptops ORDER BY created_at DESC";
    $stmt = $db->query($query);
    $laptops = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($laptops)) {
        return false;
    }
    
    $filename = "laptops_export_" . date('Y-m-d') . ".csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Add headers
    fputcsv($output, [
        'Asset Tag', 'Serial Number', 'Brand', 'Model', 'Processor', 'RAM', 
        'Storage', 'Storage Type', 'Operating System', 'Status', 'Department', 
        'Assigned To', 'Location', 'Purchase Date', 'Warranty Expiry', 'Notes'
    ]);
    
    // Add data
    foreach ($laptops as $laptop) {
        fputcsv($output, [
            $laptop['asset_tag'],
            $laptop['serial_number'],
            $laptop['brand'],
            $laptop['model'],
            $laptop['processor'],
            $laptop['ram'],
            $laptop['storage'],
            $laptop['storage_type'],
            $laptop['operating_system'],
            $laptop['status'],
            $laptop['department'],
            $laptop['assigned_to'],
            $laptop['location'],
            $laptop['purchase_date'],
            $laptop['warranty_expiry'],
            $laptop['notes']
        ]);
    }
    
    fclose($output);
    return true;
}
?>