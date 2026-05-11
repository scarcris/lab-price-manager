<?php
// index.php - Main controller

// 1. Include configuration and functions
require_once 'config.php';
require_once 'functions.php';

// 2. Initialize variables
$message = "";
$created = 0;
$updated = 0;
$errors = [];

// 3. Process form actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Action: Import CSV
    if (isset($_POST['action']) && $_POST['action'] === 'import_csv') {
        if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
            $result = importFromCSV($pdo, $_FILES['file']['tmp_name']);
            $created = $result['created'];
            $updated = $result['updated'];
            $errors = $result['errors'];
            $message = empty($errors) ? "✅ Import completed" : "⚠️ Import completed with errors";
        } else {
            $message = "❌ Error uploading file";
        }
    }
    
    // Action: Create manually
    if (isset($_POST['action']) && $_POST['action'] === 'create_manual') {
        $result = createPriceManual(
            $pdo,
            $_POST['test_name'] ?? '',
            $_POST['hosp_group_id'] ?? '',
            $_POST['cost'] ?? ''
        );
        $message = $result['message'];
    }
    
    // Action: Update price
    if (isset($_POST['action']) && $_POST['action'] === 'update_price') {
        $result = updatePrice(
            $pdo,
            $_POST['price_id'] ?? '',
            $_POST['new_cost'] ?? ''
        );
        $message = $result['message'];
    }
}

// 4. Get data for view
$records = getRecords($pdo);
$groups = getGroups($pdo);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lab Price Manager</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <h2>📊 Laboratory Price Management</h2>
    
    <?php if ($message): ?>
        <div class="message <?= strpos($message, '✅') !== false ? 'success' : (strpos($message, '⚠️') !== false ? 'warning' : 'error') ?>">
            <?= htmlspecialchars($message) ?>
            <?php if (!empty($errors)): ?>
                <ul style="margin-top:10px; font-size:13px;">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- SECTION 1: IMPORT CSV -->
    <div class="section">
        <h3>📁 Import from CSV</h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="import_csv">
            <div class="upload-box">
                <input type="file" name="file" id="file" accept=".csv" required>
                <label for="file">📄 Select CSV file</label>
                <div class="filename" id="filename">No file selected</div>
            </div>
            <p style="font-size:12px; color:#666; margin-bottom:15px;">
                Format: <code>labTestId, hospGroupId, cost</code>
            </p>
            <button type="submit">🚀 Import CSV</button>
        </form>
        
        <?php if ($created > 0 || $updated > 0): ?>
            <div class="stats">
                <div class="stat-card created">
                    <div class="stat-number"><?= $created ?></div>
                    <div class="stat-label">✅ Created</div>
                </div>
                <div class="stat-card updated" style="border-color: #667eea; background: #e0e4ff;">
                    <div class="stat-number"><?= $updated ?></div>
                    <div class="stat-label">🔄 Updated</div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- SECTION 2: CREATE MANUALLY -->
    <div class="section">
        <h3>➕ Create Price Manually</h3>
        <form method="POST">
            <input type="hidden" name="action" value="create_manual">
            <div class="form-row">
                <div class="form-group">
                    <label>Test Name *</label>
                    <input type="text" name="test_name" placeholder="Ex: COMPLETE BLOOD COUNT" required>
                </div>
                <div class="form-group">
                    <label>Hospital Group *</label>
                    <select name="hosp_group_id" required>
                        <option value="">Select...</option>
                        <?php foreach ($groups as $group): ?>
                            <option value="<?= $group['hospGroupId'] ?>">
                                <?= htmlspecialchars($group['hospGroupName']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Cost *</label>
                    <input type="number" name="cost" step="0.01" placeholder="0.00" required>
                </div>
            </div>
            <button type="submit">💾 Save Price</button>
        </form>
    </div>

    <!-- SECTION 3: DATA TABLE -->
    <div class="section">
        <h3>📋 Registered Prices (<?= count($records) ?>)</h3>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Test</th>
                        <th>Hospital Group</th>
                        <th>Cost</th>
                        <th style="text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($records) > 0): ?>
                        <?php foreach ($records as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['labTestsName']) ?></td>
                                <td><?= htmlspecialchars($row['hospGroupName']) ?></td>
                                <td class="cost">$<?= number_format($row['cost'], 2) ?></td>
                                <td style="text-align: center;">
                                    <button type="button" 
                                            class="btn-edit" 
                                            data-id="<?= $row['testCostByHospGId'] ?>" 
                                            data-cost="<?= $row['cost'] ?>"
                                            data-test="<?= htmlspecialchars($row['labTestsName']) ?>"
                                            data-group="<?= htmlspecialchars($row['hospGroupName']) ?>">
                                        ✏️ Edit
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align:center; color:#999; padding:20px;">
                                No records yet
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- EDIT MODAL -->
<div id="editModal">
    <div class="modal-content">
        <h3>✏️ Edit Price</h3>
        
        <form method="POST" id="editForm">
            <input type="hidden" name="action" value="update_price">
            <input type="hidden" name="price_id" id="edit_id">
            
            <div style="margin-bottom: 15px;">
                <label style="font-size: 13px; color: #555; display: block; margin-bottom: 5px;">Test:</label>
                <input type="text" id="edit_test" disabled style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; background: #f5f5f5;">
            </div>
            
            <div style="margin-bottom: 15px;">
                <label style="font-size: 13px; color: #555; display: block; margin-bottom: 5px;">Group:</label>
                <input type="text" id="edit_group" disabled style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; background: #f5f5f5;">
            </div>
            
            <div style="margin-bottom: 20px;">
                <label style="font-size: 13px; color: #555; display: block; margin-bottom: 5px;">New Cost *</label>
                <input type="number" name="new_cost" id="edit_cost" step="0.01" placeholder="0.00" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 16px;">
            </div>
            
            <div class="modal-actions">
                <button type="submit" class="btn-save">💾 Save</button>
                <button type="button" id="btnCancel" class="btn-cancel">❌ Cancel</button>
            </div>
        </form>
    </div>
</div>

<script src="script.js"></script>
</body>
</html>