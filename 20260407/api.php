<?php
header('Content-Type: application/json; charset=utf-8');

$host = 'localhost';
$db = 'smart_ledger';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get_meta':
        $users = $pdo->query("SELECT user_id, user_name FROM user1")->fetchAll();
        $categories = $pdo->query("SELECT cat_id, cat_name FROM categories")->fetchAll();
        $currencies = $pdo->query("SELECT curr_id, code, exchange_rate FROM currencies")->fetchAll();
        echo json_encode(['users' => $users, 'categories' => $categories, 'currencies' => $currencies]);
        break;

    case 'get_user_detail':
        $user_id = $_GET['user_id'];

        // --- 實作二：查詢帳戶資料 ---
        $sql_acc = "SELECT a.acc_id, a.acc_name, a.balance 
                        FROM accounts a 
                        WHERE a.user_id = ?";
        $stmt_acc = $pdo->prepare($sql_acc);
        $stmt_acc->execute([$user_id]);
        $accounts = $stmt_acc->fetchAll();

        // --- 實作二 & 實作四：查詢交易紀錄 (包含 JOIN 邏輯) ---
        // 我們需要從 transactions (t) 聯結 categories (cat) 取得名稱
        // 並聯結 currencies (c) 取得幣別代碼 (如 TWD, USD)
        $sql_trans = "SELECT t.created_at, cat.cat_name, t.description, t.amount, t.curr_id, c.code as curr_code
                        FROM transactions t
                        JOIN categories cat ON t.cat_id = cat.cat_id
                        JOIN currencies c ON t.curr_id = c.curr_id
                        WHERE t.user_id = ?
                        ORDER BY t.created_at DESC";

        $stmt_trans = $pdo->prepare($sql_trans);
        $stmt_trans->execute([$user_id]);
        $transactions = $stmt_trans->fetchAll();

        echo json_encode(['accounts' => $accounts, 'transactions' => $transactions]);
        break;

    case 'add_user_with_account':
        try {
            $pdo->beginTransaction();

            $stmt_u = $pdo->prepare("INSERT INTO user1 (user_name, user_password) VALUES (?, '123456')");
            $stmt_u->execute([$_REQUEST['user_name']]);
            $new_user_id = $pdo->lastInsertId();

            $stmt_a = $pdo->prepare("INSERT INTO accounts (user_id, acc_name, balance) VALUES (?, ?, ?)");
            $stmt_a->execute([
                $new_user_id,
                $_REQUEST['acc_name'],
                $_REQUEST['balance']
            ]);

            $pdo->commit();
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;

    case 'add_transaction':
        try {
            $pdo->beginTransaction();
            // TODO: 實作三
            $pdo->commit();
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;
}