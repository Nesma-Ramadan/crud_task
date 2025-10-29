<?php
require 'db_connect.php';

header('Content-Type: application/json');

// منع الوصول المباشر بدون POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$action = isset($_POST['action']) ? trim((string)$_POST['action']) : '';
$id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : null;
$name = isset($_POST['name']) ? trim((string)$_POST['name']) : null;
$mobile = isset($_POST['mobile']) ? trim((string)$_POST['mobile']) : null;

try {
    if ($action === 'insert') {
        if (!$name || !$mobile) {
            throw new Exception("Name and mobile are required");
        }
        $stmt = $pdo->prepare("INSERT INTO contacts (Name, Mobile) VALUES(?, ?)");
        $stmt->execute([$name, $mobile]);
        echo json_encode(['status' => 'success', 'message' => 'Contact added']);
    }
    elseif ($action === 'update' && $id) {
        if (!$name || !$mobile) {
            throw new Exception("Name and mobile are required");
        }
        $stmt = $pdo->prepare("UPDATE contacts SET Name = ?, Mobile = ? WHERE ID = ?");
        $stmt->execute([$name, $mobile, $id]);
        echo json_encode(['status' => 'success', 'message' => 'Contact updated']);
    }
    elseif ($action === 'delete' && $id) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("DELETE FROM contacts WHERE ID = ?");
            $stmt->execute([$id]);

            // Resequence IDs and reset AUTO_INCREMENT
            $pdo->exec("SET @i := 0");
            $pdo->exec("UPDATE contacts SET ID = (@i := @i + 1) ORDER BY ID ASC");
            $pdo->exec("ALTER TABLE contacts AUTO_INCREMENT = 1");

            $pdo->commit();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        echo json_encode(['status' => 'success', 'message' => 'Contact deleted and IDs resequenced']);
    }
    else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid action or data']);
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>