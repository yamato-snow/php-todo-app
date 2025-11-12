<?php
require __DIR__ . '/../project/vendor/autoload.php';

use App\Controllers\TodoController;

// セッション開始
session_start();

$controller = new TodoController();

// 一括操作の処理（POST送信時）
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRFトークン検証
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('CSRF攻撃の可能性があります');
    }
    
    // 一括削除
    if (isset($_POST['bulk_delete']) && !empty($_POST['selected_ids'])) {
        $ids = is_array($_POST['selected_ids']) ? $_POST['selected_ids'] : [];
        $result = $controller->bulkDelete($ids);
        $_SESSION['message'] = $result['message'];
        $_SESSION['message_type'] = $result['success'] ? 'success' : 'error';
        // トークン使用後は削除（ワンタイムトークン）
        unset($_SESSION['csrf_token']);
        header('Location: index.php?' . http_build_query($_GET));
        exit;
    }
    
    // 一括ステータス変更
    if (isset($_POST['bulk_update_status']) && !empty($_POST['selected_ids'])) {
        $ids = is_array($_POST['selected_ids']) ? $_POST['selected_ids'] : [];
        $status = isset($_POST['bulk_status']) ? (int)$_POST['bulk_status'] : 0;
        $result = $controller->bulkUpdateStatus($ids, $status);
        $_SESSION['message'] = $result['message'];
        $_SESSION['message_type'] = $result['success'] ? 'success' : 'error';
        // トークン使用後は削除（ワンタイムトークン）
        unset($_SESSION['csrf_token']);
        header('Location: index.php?' . http_build_query($_GET));
        exit;
    }
}

// 検索・フィルタ条件の取得
$filters = [
    'title' => $_GET['title'] ?? '',
    'status' => $_GET['status'] ?? '',
    'priority' => $_GET['priority'] ?? '',
    'category' => $_GET['category'] ?? '',
    'due_date_filter' => $_GET['due_date_filter'] ?? ''
];

// ソート条件の取得
$sortColumn = $_GET['sort'] ?? 'created_at';
$sortOrder = $_GET['order'] ?? 'DESC';

// ページネーション
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 10;

// 検索実行
$result = $controller->search($filters, $sortColumn, $sortOrder, $page, $perPage);
$todos = $result['todos'];
$total = $result['total'];
$totalPages = $result['totalPages'];
$currentPage = $result['currentPage'];

// カテゴリ一覧の取得
$categories = $controller->getCategories();

// CSRFトークン生成（フォーム用）
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// メッセージの表示（セッションから取得）
$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? '';
unset($_SESSION['message'], $_SESSION['message_type']);

// 期限切れチェック用の今日の日付
$today = date('Y-m-d');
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
            max-width: 1200px;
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
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: #4CAF50;
            color: white;
            text-decoration: none;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
            font-size: 14px;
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
        .btn-secondary {
            background-color: #6c757d;
        }
        .btn-secondary:hover {
            background-color: #5a6268;
        }
        .search-form {
            background-color: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .search-form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        .form-group {
            display: flex;
            flex-direction: column;
        }
        .form-group label {
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
            font-size: 14px;
        }
        .form-group input,
        .form-group select {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        .form-actions {
            display: flex;
            gap: 10px;
        }
        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .message.success {
            background-color: #e8f5e9;
            color: #4CAF50;
            border: 1px solid #4CAF50;
        }
        .message.error {
            background-color: #ffebee;
            color: #f44336;
            border: 1px solid #f44336;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background-color: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-radius: 5px;
            overflow: hidden;
            margin-bottom: 20px;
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
        .priority-high {
            color: #f44336;
            font-weight: bold;
        }
        .priority-medium {
            color: #ff9800;
        }
        .priority-low {
            color: #2196F3;
        }
        .overdue {
            background-color: #ffebee !important;
            color: #f44336;
            font-weight: bold;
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
        .bulk-actions {
            background-color: white;
            padding: 15px;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .bulk-actions select {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 20px;
        }
        .pagination a,
        .pagination span {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-decoration: none;
            color: #333;
            background-color: white;
        }
        .pagination a:hover {
            background-color: #f5f5f5;
        }
        .pagination .current {
            background-color: #4CAF50;
            color: white;
            border-color: #4CAF50;
        }
        .sort-link {
            color: white;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .sort-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <h1>TODO一覧</h1>
    
    <div class="header-actions">
        <a href="create.php" class="btn">新規登録</a>
        <div>
            <span>全<?php echo htmlspecialchars((string)$total, ENT_QUOTES, 'UTF-8'); ?>件</span>
        </div>
    </div>
    
    <?php if ($message): ?>
        <div class="message <?php echo htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8'); ?>">
            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>
    
    <!-- 検索・フィルタフォーム -->
    <form method="GET" action="index.php" class="search-form">
        <div class="search-form-row">
            <div class="form-group">
                <label for="title">タイトル検索</label>
                <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($filters['title'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="タイトルで検索">
            </div>
            <div class="form-group">
                <label for="status">ステータス</label>
                <select id="status" name="status">
                    <option value="">すべて</option>
                    <option value="0" <?php echo $filters['status'] === '0' ? 'selected' : ''; ?>>未完了</option>
                    <option value="1" <?php echo $filters['status'] === '1' ? 'selected' : ''; ?>>完了</option>
                </select>
            </div>
            <div class="form-group">
                <label for="priority">優先度</label>
                <select id="priority" name="priority">
                    <option value="">すべて</option>
                    <option value="2" <?php echo $filters['priority'] === '2' ? 'selected' : ''; ?>>高</option>
                    <option value="1" <?php echo $filters['priority'] === '1' ? 'selected' : ''; ?>>中</option>
                    <option value="0" <?php echo $filters['priority'] === '0' ? 'selected' : ''; ?>>低</option>
                </select>
            </div>
            <div class="form-group">
                <label for="category">カテゴリ</label>
                <select id="category" name="category">
                    <option value="">すべて</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $filters['category'] === $cat ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="due_date_filter">期限</label>
                <select id="due_date_filter" name="due_date_filter">
                    <option value="">すべて</option>
                    <option value="overdue" <?php echo $filters['due_date_filter'] === 'overdue' ? 'selected' : ''; ?>>期限切れ</option>
                    <option value="today" <?php echo $filters['due_date_filter'] === 'today' ? 'selected' : ''; ?>>今日が期限</option>
                    <option value="upcoming" <?php echo $filters['due_date_filter'] === 'upcoming' ? 'selected' : ''; ?>>期限内</option>
                    <option value="no_due_date" <?php echo $filters['due_date_filter'] === 'no_due_date' ? 'selected' : ''; ?>>期限未設定</option>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn">検索</button>
            <a href="index.php" class="btn btn-secondary">リセット</a>
        </div>
        <!-- ソート条件とページ番号を保持 -->
        <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sortColumn, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="order" value="<?php echo htmlspecialchars($sortOrder, ENT_QUOTES, 'UTF-8'); ?>">
    </form>
    
    <!-- 一括操作フォーム -->
    <?php if (!empty($todos)): ?>
        <form method="POST" action="index.php" class="bulk-actions" id="bulkForm">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <!-- GETパラメータを保持 -->
            <?php foreach ($_GET as $key => $value): ?>
                <input type="hidden" name="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>" value="<?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>">
            <?php endforeach; ?>
            <div>
                <select name="bulk_status" id="bulkStatus" style="display: none;">
                    <option value="0">未完了</option>
                    <option value="1">完了</option>
                </select>
                <button type="button" class="btn btn-secondary" onclick="bulkUpdateStatus(0)">選択を未完了に</button>
                <button type="button" class="btn btn-secondary" onclick="bulkUpdateStatus(1)">選択を完了に</button>
                <button type="submit" name="bulk_delete" class="btn btn-danger" onclick="return confirm('選択したTODOを削除しますか？')">選択を削除</button>
            </div>
        </form>
    <?php endif; ?>
    
    <?php if (empty($todos)): ?>
        <div class="empty-message">
            <p>TODOがありません</p>
        </div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th><input type="checkbox" id="selectAll" onchange="toggleSelectAll()"></th>
                    <th>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'id', 'order' => $sortColumn === 'id' && $sortOrder === 'ASC' ? 'DESC' : 'ASC'])); ?>" class="sort-link">
                            ID
                            <?php if ($sortColumn === 'id'): ?>
                                <?php echo $sortOrder === 'ASC' ? '↑' : '↓'; ?>
                            <?php endif; ?>
                        </a>
                    </th>
                    <th>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'title', 'order' => $sortColumn === 'title' && $sortOrder === 'ASC' ? 'DESC' : 'ASC'])); ?>" class="sort-link">
                            タイトル
                            <?php if ($sortColumn === 'title'): ?>
                                <?php echo $sortOrder === 'ASC' ? '↑' : '↓'; ?>
                            <?php endif; ?>
                        </a>
                    </th>
                    <th>ステータス</th>
                    <th>優先度</th>
                    <th>カテゴリ</th>
                    <th>期限日</th>
                    <th>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'created_at', 'order' => $sortColumn === 'created_at' && $sortOrder === 'ASC' ? 'DESC' : 'ASC'])); ?>" class="sort-link">
                            作成日時
                            <?php if ($sortColumn === 'created_at'): ?>
                                <?php echo $sortOrder === 'ASC' ? '↑' : '↓'; ?>
                            <?php endif; ?>
                        </a>
                    </th>
                    <th>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'updated_at', 'order' => $sortColumn === 'updated_at' && $sortOrder === 'ASC' ? 'DESC' : 'ASC'])); ?>" class="sort-link">
                            更新日時
                            <?php if ($sortColumn === 'updated_at'): ?>
                                <?php echo $sortOrder === 'ASC' ? '↑' : '↓'; ?>
                            <?php endif; ?>
                        </a>
                    </th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($todos as $todo): ?>
                    <?php
                    // 期限切れチェック
                    $isOverdue = false;
                    if (!empty($todo['due_date']) && $todo['status'] == 0) {
                        $isOverdue = $todo['due_date'] < $today;
                    }
                    ?>
                    <tr class="<?php echo $isOverdue ? 'overdue' : ''; ?>">
                        <td>
                            <input type="checkbox" name="selected_ids[]" value="<?php echo htmlspecialchars((string)$todo['id'], ENT_QUOTES, 'UTF-8'); ?>" form="bulkForm">
                        </td>
                        <td><?php echo htmlspecialchars((string)$todo['id'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($todo['title'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <?php if ($todo['status'] == 1): ?>
                                <span class="status-completed">完了</span>
                            <?php else: ?>
                                <span class="status-incomplete">未完了</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $priority = (int)($todo['priority'] ?? 1);
                            $priorityText = ['低', '中', '高'][$priority];
                            $priorityClass = ['priority-low', 'priority-medium', 'priority-high'][$priority];
                            ?>
                            <span class="<?php echo $priorityClass; ?>"><?php echo htmlspecialchars($priorityText, ENT_QUOTES, 'UTF-8'); ?></span>
                        </td>
                        <td><?php echo htmlspecialchars($todo['category'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <?php if (!empty($todo['due_date'])): ?>
                                <?php echo htmlspecialchars($todo['due_date'], ENT_QUOTES, 'UTF-8'); ?>
                                <?php if ($isOverdue): ?>
                                    <span style="color: #f44336; font-weight: bold;">⚠️ 期限切れ</span>
                                <?php elseif ($todo['due_date'] === $today): ?>
                                    <span style="color: #ff9800; font-weight: bold;">⚠️ 今日が期限</span>
                                <?php endif; ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($todo['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($todo['updated_at'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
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
        
        <!-- ページネーション -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php if ($currentPage > 1): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $currentPage - 1])); ?>">前へ</a>
                <?php endif; ?>
                
                <?php
                $startPage = max(1, $currentPage - 2);
                $endPage = min($totalPages, $currentPage + 2);
                for ($i = $startPage; $i <= $endPage; $i++):
                ?>
                    <?php if ($i == $currentPage): ?>
                        <span class="current"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($currentPage < $totalPages): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $currentPage + 1])); ?>">次へ</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
    
    <script>
        // 全選択/全解除
        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('input[name="selected_ids[]"]');
            checkboxes.forEach(cb => cb.checked = selectAll.checked);
        }
        
        // 一括ステータス変更
        function bulkUpdateStatus(status) {
            const form = document.getElementById('bulkForm');
            const selectedIds = Array.from(document.querySelectorAll('input[name="selected_ids[]"]:checked')).map(cb => cb.value);
            
            if (selectedIds.length === 0) {
                alert('TODOを選択してください');
                return;
            }
            
            document.getElementById('bulkStatus').value = status;
            const statusText = status === 1 ? '完了' : '未完了';
            if (confirm(`選択した${selectedIds.length}件のTODOを${statusText}に変更しますか？`)) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'bulk_update_status';
                input.value = '1';
                form.appendChild(input);
                form.submit();
            }
        }
    </script>
</body>
</html>
