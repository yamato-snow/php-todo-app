<?php
require __DIR__ . '/../project/vendor/autoload.php';

use App\Controllers\TodoController;

// セッション開始
session_start();

$controller = new TodoController();
$id = null;
$todo = null;

// IDの取得と検証
if (isset($_GET['id'])) {
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if ($id === false || $id <= 0) {
        header('Location: index.php');
        exit;
    }
    $todo = $controller->getById($id);
    if ($todo === null) {
        header('Location: index.php');
        exit;
    }
} else {
    header('Location: index.php');
    exit;
}

// POST送信時のみ削除
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRFトークン検証
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('CSRF攻撃の可能性があります');
    }
    
    $result = $controller->delete($id);
    
    if ($result['success']) {
        // トークン使用後は削除（ワンタイムトークン）
        unset($_SESSION['csrf_token']);
        header('Location: index.php');
        exit;
    } else {
        // エラー時は一覧に戻る
        header('Location: index.php');
        exit;
    }
}

// CSRFトークン生成
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TODO削除</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        h1 {
            color: #333;
            border-bottom: 3px solid #f44336;
            padding-bottom: 10px;
        }
        .warning {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .todo-info {
            background-color: white;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .btn {
            padding: 10px 20px;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        .btn-danger {
            background-color: #f44336;
        }
        .btn-danger:hover {
            background-color: #da190b;
        }
        .btn-secondary {
            background-color: #6c757d;
        }
        .btn-secondary:hover {
            background-color: #5a6268;
        }
        .actions {
            display: flex;
            gap: 10px;
        }
    </style>
</head>
<body>
    <h1>TODO削除</h1>
    
    <div class="warning">
        ⚠️ 以下のTODOを削除しますか？この操作は取り消せません。
    </div>
    
    <div class="todo-info">
        <p><strong>ID:</strong> <?php echo htmlspecialchars((string)$todo['id'], ENT_QUOTES, 'UTF-8'); ?></p>
        <p><strong>タイトル:</strong> <?php echo htmlspecialchars($todo['title'], ENT_QUOTES, 'UTF-8'); ?></p>
        <p><strong>ステータス:</strong> <?php echo $todo['status'] == 1 ? '完了' : '未完了'; ?></p>
        <p><strong>作成日時:</strong> <?php echo htmlspecialchars($todo['created_at'], ENT_QUOTES, 'UTF-8'); ?></p>
    </div>
    
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
        
        <div class="actions">
            <button type="submit" class="btn btn-danger">削除</button>
            <a href="index.php" class="btn btn-secondary">キャンセル</a>
        </div>
    </form>
</body>
</html>

