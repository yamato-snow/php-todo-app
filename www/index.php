<?php
require __DIR__ . '/../project/vendor/autoload.php';

use App\Controllers\TodoController;

// セッション開始
session_start();

$controller = new TodoController();
$todos = $controller->index();

// CSRFトークン生成（フォーム用）
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TODO一覧</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        h1 {
            color: #333;
            border-bottom: 3px solid #4CAF50;
            padding-bottom: 10px;
        }
        .header-actions {
            margin: 20px 0;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s;
        }
        .btn:hover {
            background-color: #45a049;
        }
        .btn-danger {
            background-color: #f44336;
        }
        .btn-danger:hover {
            background-color: #da190b;
        }
        .btn-edit {
            background-color: #2196F3;
        }
        .btn-edit:hover {
            background-color: #0b7dda;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background-color: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-radius: 5px;
            overflow: hidden;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #4CAF50;
            color: white;
        }
        tr:hover {
            background-color: #f5f5f5;
        }
        .status-completed {
            color: #4CAF50;
            font-weight: bold;
        }
        .status-incomplete {
            color: #f44336;
        }
        .empty-message {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        .actions {
            display: flex;
            gap: 10px;
        }
    </style>
</head>
<body>
    <h1>TODO一覧</h1>
    
    <div class="header-actions">
        <a href="create.php" class="btn">新規登録</a>
    </div>
    
    <?php if (empty($todos)): ?>
        <div class="empty-message">
            <p>TODOがありません</p>
        </div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>タイトル</th>
                    <th>ステータス</th>
                    <th>作成日時</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($todos as $todo): ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string)$todo['id'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($todo['title'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <?php if ($todo['status'] == 1): ?>
                                <span class="status-completed">完了</span>
                            <?php else: ?>
                                <span class="status-incomplete">未完了</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($todo['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <div class="actions">
                                <a href="edit.php?id=<?php echo htmlspecialchars((string)$todo['id'], ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-edit">編集</a>
                                <a href="delete.php?id=<?php echo htmlspecialchars((string)$todo['id'], ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-danger" onclick="return confirm('削除しますか？')">削除</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>

