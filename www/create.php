<?php
require __DIR__ . '/../project/vendor/autoload.php';

use App\Controllers\TodoController;

// セッション開始
session_start();

$controller = new TodoController();
$errors = [];
$success = false;
$title = '';
$priority = null;
$dueDate = '';
$category = '';

// POST送信時のみ処理
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRFトークン検証
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('CSRF攻撃の可能性があります');
    }
    
    $title = $_POST['title'] ?? '';
    // 優先度の取得（空文字列の場合はnull、それ以外は整数に変換）
    $priority = null;
    if (isset($_POST['priority']) && $_POST['priority'] !== '') {
        $priority = (int)$_POST['priority'];
        // 0, 1, 2以外の値は無効
        if (!in_array($priority, [0, 1, 2], true)) {
            $priority = null;
        }
    }
    $dueDate = isset($_POST['due_date']) && trim($_POST['due_date']) !== '' ? trim($_POST['due_date']) : null;
    $category = isset($_POST['category']) && trim($_POST['category']) !== '' ? trim($_POST['category']) : null;
    
    // バリデーションと登録処理
    $result = $controller->create($title, $priority, $dueDate, $category);
    
    if ($result['success']) {
        $success = true;
        // トークン使用後は削除（ワンタイムトークン）
        unset($_SESSION['csrf_token']);
    } else {
        $errors[] = $result['message'];
        // エラー時は入力値を保持
        $title = $_POST['title'] ?? '';
        $priority = null;
        if (isset($_POST['priority']) && $_POST['priority'] !== '') {
            $priority = (int)$_POST['priority'];
            if (!in_array($priority, [0, 1, 2], true)) {
                $priority = null;
            }
        }
        $dueDate = $_POST['due_date'] ?? '';
        $category = $_POST['category'] ?? '';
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
    <title>TODO登録</title>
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
            border-bottom: 3px solid #4CAF50;
            padding-bottom: 10px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            color: #333;
            font-weight: bold;
        }
        input[type="text"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            box-sizing: border-box;
        }
        .btn {
            padding: 10px 20px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
        }
        .btn:hover {
            background-color: #45a049;
        }
        .btn-secondary {
            background-color: #6c757d;
        }
        .btn-secondary:hover {
            background-color: #5a6268;
        }
        .error {
            color: #f44336;
            background-color: #ffebee;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .success {
            color: #4CAF50;
            background-color: #e8f5e9;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .actions {
            display: flex;
            gap: 10px;
        }
    </style>
</head>
<body>
    <h1>TODO登録</h1>
    
    <?php if ($success): ?>
        <div class="success">
            ✅ TODOを登録しました！
        </div>
        <p><a href="index.php" class="btn btn-secondary">一覧に戻る</a></p>
    <?php else: ?>
        <?php if (!empty($errors)): ?>
            <div class="error">
                <ul style="margin: 0; padding-left: 20px;">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
            
            <div class="form-group">
                <label for="title">タイトル：</label>
                <input 
                    type="text" 
                    id="title" 
                    name="title" 
                    value="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>" 
                    maxlength="255" 
                    required
                    autofocus
                >
            </div>
            
            <div class="form-group">
                <label for="priority">優先度：</label>
                <select id="priority" name="priority">
                    <option value="">選択してください</option>
                    <option value="2" <?php echo $priority === 2 ? 'selected' : ''; ?>>高</option>
                    <option value="1" <?php echo $priority === 1 ? 'selected' : ''; ?>>中</option>
                    <option value="0" <?php echo $priority === 0 ? 'selected' : ''; ?>>低</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="due_date">期限日：</label>
                <input 
                    type="date" 
                    id="due_date" 
                    name="due_date" 
                    value="<?php echo htmlspecialchars($dueDate, ENT_QUOTES, 'UTF-8'); ?>"
                >
            </div>
            
            <div class="form-group">
                <label for="category">カテゴリ：</label>
                <input 
                    type="text" 
                    id="category" 
                    name="category" 
                    value="<?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>" 
                    maxlength="50"
                    placeholder="カテゴリ名を入力（任意）"
                >
            </div>
            
            <div class="actions">
                <button type="submit" class="btn">登録</button>
                <a href="index.php" class="btn btn-secondary">キャンセル</a>
            </div>
        </form>
    <?php endif; ?>
</body>
</html>

