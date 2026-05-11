<?php
// functions.php - Business logic functions

/**
 * Import prices from CSV file (CREATE or UPDATE)
 * @param PDO $pdo Database connection
 * @param string $filePath Path to CSV file
 * @return array Results: created, updated, errors
 */
function importFromCSV($pdo, $filePath) {
    $created = 0;
    $updated = 0;
    $errors = [];
    
    $handle = fopen($filePath, "r");
    $firstLine = fgets($handle);
    $delimiter = (strpos($firstLine, ";") !== false) ? ";" : ",";
    rewind($handle);
    fgetcsv($handle, 1000, $delimiter); // Skip header
    
    while (($data = fgetcsv($handle, 1000, $delimiter)) !== FALSE) {
        if (count($data) < 3) continue;
        
        $labTestId   = trim($data[0]);
        $hospGroupId = trim($data[1]);
        $cost        = trim($data[2]);
        
        if ($labTestId == "" || $hospGroupId == "" || $cost == "") continue;
        
        try {
            // Check if record already exists
            $stmt = $pdo->prepare("SELECT testCostByHospGId FROM lab_test_cost_by_hosp_group WHERE labTestId = ? AND hospGroupId = ?");
            $stmt->execute([$labTestId, $hospGroupId]);
            
            if ($stmt->fetch()) {
                // ✅ UPDATE existing price
                $update = $pdo->prepare("UPDATE lab_test_cost_by_hosp_group SET cost = ? WHERE labTestId = ? AND hospGroupId = ?");
                $update->execute([$cost, $labTestId, $hospGroupId]);
                $updated++;
            } else {
                // ❌ INSERT new record
                $insert = $pdo->prepare("INSERT INTO lab_test_cost_by_hosp_group (labTestId, hospGroupId, cost) VALUES (?, ?, ?)");
                $insert->execute([$labTestId, $hospGroupId, $cost]);
                $created++;
            }
        } catch (PDOException $e) {
            $errors[] = "Error with labTestId=$labTestId: " . $e->getMessage();
        }
    }
    fclose($handle);
    
    return [
        'created' => $created, 
        'updated' => $updated,
        'errors' => $errors
    ];
}

/**
 * Create price manually
 * @param PDO $pdo Database connection
 * @param string $testName Test name
 * @param int $hospGroupId Hospital group ID
 * @param float $cost Price value
 * @return array Result: success, message
 */
function createPriceManual($pdo, $testName, $hospGroupId, $cost) {
    if (!$testName || !$hospGroupId || !$cost) {
        return ['success' => false, 'message' => '❌ All fields are required'];
    }
    
    try {
        // Check if test exists by name
        $stmt = $pdo->prepare("SELECT labTestsId FROM labTests WHERE labTestsName = ?");
        $stmt->execute([$testName]);
        $exists = $stmt->fetch();
        
        if ($exists) {
            $labTestId = $exists['labTestsId'];
        } else {
            // Create new test
            $insertTest = $pdo->prepare("INSERT INTO labTests (labTestsName, test_type) VALUES (?, ?)");
            $insertTest->execute([$testName, 'General']);
            $labTestId = $pdo->lastInsertId();
        }
        
        // Check if price already exists
        $stmtPrice = $pdo->prepare("SELECT testCostByHospGId FROM lab_test_cost_by_hosp_group WHERE labTestId = ? AND hospGroupId = ?");
        $stmtPrice->execute([$labTestId, $hospGroupId]);
        
        if ($stmtPrice->fetch()) {
            return ['success' => true, 'message' => '🔄 Price already exists for this test and group'];
        } else {
            // Insert new price
            $insertPrice = $pdo->prepare("INSERT INTO lab_test_cost_by_hosp_group (labTestId, hospGroupId, cost) VALUES (?, ?, ?)");
            $insertPrice->execute([$labTestId, $hospGroupId, $cost]);
            return ['success' => true, 'message' => '✅ Price created successfully'];
        }
    } catch (PDOException $e) {
        return ['success' => false, 'message' => '❌ Error: ' . $e->getMessage()];
    }
}

/**
 * Update existing price
 * @param PDO $pdo Database connection
 * @param int $priceId Price record ID
 * @param float $newCost New price value
 * @return array Result: success, message
 */
function updatePrice($pdo, $priceId, $newCost) {
    if (!$priceId || !$newCost || !is_numeric($newCost)) {
        return ['success' => false, 'message' => '❌ Cost is required and must be numeric'];
    }
    
    try {
        $stmt = $pdo->prepare("SELECT testCostByHospGId FROM lab_test_cost_by_hosp_group WHERE testCostByHospGId = ?");
        $stmt->execute([$priceId]);
        
        if (!$stmt->fetch()) {
            return ['success' => false, 'message' => '❌ Record does not exist'];
        }
        
        $update = $pdo->prepare("UPDATE lab_test_cost_by_hosp_group SET cost = ? WHERE testCostByHospGId = ?");
        $update->execute([$newCost, $priceId]);
        
        return ['success' => true, 'message' => '✅ Price updated successfully'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => '❌ Update error: ' . $e->getMessage()];
    }
}

/**
 * Get all records for the table view
 * @param PDO $pdo Database connection
 * @return array Records with test name, group name, and cost
 */
function getRecords($pdo) {
    $query = "
        SELECT 
            lt.labTestsName,
            hg.hospGroupName,
            ltc.cost,
            ltc.testCostByHospGId,
            lt.labTestsId,
            hg.hospGroupId
        FROM lab_test_cost_by_hosp_group ltc
        JOIN labTests lt ON ltc.labTestId = lt.labTestsId
        JOIN hospitalGroup hg ON ltc.hospGroupId = hg.hospGroupId
        ORDER BY lt.labTestsName, hg.hospGroupName
    ";
    return $pdo->query($query)->fetchAll();
}

/**
 * Get hospital groups for dropdown select
 * @param PDO $pdo Database connection
 * @return array Hospital groups
 */
function getGroups($pdo) {
    return $pdo->query("SELECT hospGroupId, hospGroupName FROM hospitalGroup ORDER BY hospGroupId")->fetchAll();
}
?>