<?php
namespace App\Models;

use App\Utils\Database;
use PDO;
use PDOException;

/**
 * TODOデータのCRUD操作を担当するModelクラス
 */
class TodoModel {
    private PDO $pdo;
    
    /**
     * コンストラクタ
     */
    public function __construct() {
        $this->pdo = Database::getInstance();
    }
    
    /**
     * 全件取得
     * 
     * @return array
     */
    public function getAll(): array {
        try {
            $stmt = $this->pdo->query('SELECT * FROM todos ORDER BY created_at DESC');
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("TODO取得エラー: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * IDで1件取得
     * 
     * @param int $id
     * @return array|null
     */
    public function getById(int $id): ?array {
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM todos WHERE id = :id');
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            
            $result = $stmt->fetch();
            return $result ?: null;
        } catch (PDOException $e) {
            error_log("TODO取得エラー: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * TODOを登録
     * 
     * @param string $title
     * @param int|null $priority 優先度（0:低、1:中、2:高）
     * @param string|null $dueDate 期限日（Y-m-d形式）
     * @param string|null $category カテゴリ
     * @return int 登録されたID
     * @throws PDOException
     */
    public function create(string $title, ?int $priority = null, ?string $dueDate = null, ?string $category = null): int {
        try {
            // 空文字列をnullに変換
            $dueDate = ($dueDate !== null && trim($dueDate) !== '') ? trim($dueDate) : null;
            $category = ($category !== null && trim($category) !== '') ? trim($category) : null;
            
            $stmt = $this->pdo->prepare('INSERT INTO todos (title, status, priority, due_date, category) VALUES (:title, 0, :priority, :due_date, :category)');
            $stmt->bindValue(':title', $title, PDO::PARAM_STR);
            $stmt->bindValue(':priority', $priority ?? 1, PDO::PARAM_INT);
            $stmt->bindValue(':due_date', $dueDate, $dueDate !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindValue(':category', $category, $category !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->execute();
            
            return (int)$this->pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log("TODO登録エラー: " . $e->getMessage());
            throw new PDOException("TODO登録に失敗しました");
        }
    }
    
    /**
     * TODOを更新
     * 
     * @param int $id
     * @param string $title
     * @param int $status
     * @param int|null $priority 優先度（0:低、1:中、2:高）
     * @param string|null $dueDate 期限日（Y-m-d形式）
     * @param string|null $category カテゴリ
     * @return bool
     * @throws PDOException
     */
    public function update(int $id, string $title, int $status, ?int $priority = null, ?string $dueDate = null, ?string $category = null): bool {
        try {
            // 空文字列をnullに変換
            $dueDate = ($dueDate !== null && trim($dueDate) !== '') ? trim($dueDate) : null;
            $category = ($category !== null && trim($category) !== '') ? trim($category) : null;
            
            $stmt = $this->pdo->prepare('UPDATE todos SET title = :title, status = :status, priority = :priority, due_date = :due_date, category = :category WHERE id = :id');
            $stmt->bindValue(':title', $title, PDO::PARAM_STR);
            $stmt->bindValue(':status', $status, PDO::PARAM_INT);
            $stmt->bindValue(':priority', $priority ?? 1, PDO::PARAM_INT);
            $stmt->bindValue(':due_date', $dueDate, $dueDate !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindValue(':category', $category, $category !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("TODO更新エラー: " . $e->getMessage());
            throw new PDOException("TODO更新に失敗しました");
        }
    }
    
    /**
     * TODOを削除
     * 
     * @param int $id
     * @return bool
     * @throws PDOException
     */
    public function delete(int $id): bool {
        try {
            $stmt = $this->pdo->prepare('DELETE FROM todos WHERE id = :id');
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("TODO削除エラー: " . $e->getMessage());
            throw new PDOException("TODO削除に失敗しました");
        }
    }
    
    /**
     * 検索・フィルタ条件に基づいてTODOを取得（ソート・ページネーション対応）
     * 
     * @param array $filters 検索条件 ['title' => string, 'status' => int, 'priority' => int, 'category' => string, 'due_date_filter' => string]
     * @param string $sortColumn ソートカラム（created_at, updated_at, title, priority）
     * @param string $sortOrder ソート順（ASC, DESC）
     * @param int $page ページ番号（1から開始）
     * @param int $perPage 1ページあたりの件数
     * @return array ['todos' => array, 'total' => int, 'totalPages' => int]
     */
    public function searchWithPagination(array $filters = [], string $sortColumn = 'created_at', string $sortOrder = 'DESC', int $page = 1, int $perPage = 10): array {
        try {
            // WHERE句の構築
            $whereConditions = [];
            $params = [];
            
            // タイトル検索（部分一致）
            if (!empty($filters['title'])) {
                $whereConditions[] = 'title LIKE :title';
                $params[':title'] = '%' . $filters['title'] . '%';
            }
            
            // ステータスフィルタ
            if (isset($filters['status']) && $filters['status'] !== '') {
                $whereConditions[] = 'status = :status';
                $params[':status'] = (int)$filters['status'];
            }
            
            // 優先度フィルタ
            if (isset($filters['priority']) && $filters['priority'] !== '') {
                $whereConditions[] = 'priority = :priority';
                $params[':priority'] = (int)$filters['priority'];
            }
            
            // カテゴリフィルタ
            if (!empty($filters['category'])) {
                $whereConditions[] = 'category = :category';
                $params[':category'] = $filters['category'];
            }
            
            // 期限日フィルタ
            if (!empty($filters['due_date_filter'])) {
                $today = date('Y-m-d');
                switch ($filters['due_date_filter']) {
                    case 'overdue':
                        // 期限切れ（期限日が今日より前で、未完了）
                        $whereConditions[] = 'due_date < :today AND status = 0';
                        $params[':today'] = $today;
                        break;
                    case 'today':
                        // 今日が期限
                        $whereConditions[] = 'due_date = :today';
                        $params[':today'] = $today;
                        break;
                    case 'upcoming':
                        // 期限内（期限日が今日以降）
                        $whereConditions[] = 'due_date >= :today';
                        $params[':today'] = $today;
                        break;
                    case 'no_due_date':
                        // 期限未設定
                        $whereConditions[] = 'due_date IS NULL';
                        break;
                }
            }
            
            $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
            
            // ソートカラムの検証（SQLインジェクション対策）
            $allowedSortColumns = ['created_at', 'updated_at', 'title', 'priority'];
            $sortColumn = in_array($sortColumn, $allowedSortColumns) ? $sortColumn : 'created_at';
            $sortOrder = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';
            
            // 総件数の取得
            $countSql = "SELECT COUNT(*) as total FROM todos {$whereClause}";
            $countStmt = $this->pdo->prepare($countSql);
            foreach ($params as $key => $value) {
                $countStmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $countStmt->execute();
            $total = (int)$countStmt->fetch()['total'];
            $totalPages = (int)ceil($total / $perPage);
            
            // ページ番号の検証
            $page = max(1, min($page, $totalPages > 0 ? $totalPages : 1));
            $offset = ($page - 1) * $perPage;
            
            // データ取得
            $sql = "SELECT * FROM todos {$whereClause} ORDER BY {$sortColumn} {$sortOrder} LIMIT :limit OFFSET :offset";
            $stmt = $this->pdo->prepare($sql);
            
            // パラメータのバインド
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return [
                'todos' => $stmt->fetchAll(),
                'total' => $total,
                'totalPages' => $totalPages,
                'currentPage' => $page
            ];
        } catch (PDOException $e) {
            error_log("TODO検索エラー: " . $e->getMessage());
            return [
                'todos' => [],
                'total' => 0,
                'totalPages' => 0,
                'currentPage' => 1
            ];
        }
    }
    
    /**
     * 一括削除
     * 
     * @param array $ids 削除するTODOのID配列
     * @return int 削除された件数
     * @throws PDOException
     */
    public function bulkDelete(array $ids): int {
        if (empty($ids)) {
            return 0;
        }
        
        try {
            // IDの検証（整数のみ許可）
            $validIds = array_filter(array_map('intval', $ids), function($id) {
                return $id > 0;
            });
            
            if (empty($validIds)) {
                return 0;
            }
            
            // プレースホルダーの生成
            $placeholders = implode(',', array_fill(0, count($validIds), '?'));
            $sql = "DELETE FROM todos WHERE id IN ({$placeholders})";
            $stmt = $this->pdo->prepare($sql);
            
            // パラメータのバインド
            foreach ($validIds as $index => $id) {
                $stmt->bindValue($index + 1, $id, PDO::PARAM_INT);
            }
            
            $stmt->execute();
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log("TODO一括削除エラー: " . $e->getMessage());
            throw new PDOException("TODO一括削除に失敗しました");
        }
    }
    
    /**
     * 一括ステータス変更
     * 
     * @param array $ids 更新するTODOのID配列
     * @param int $status 新しいステータス（0:未完了、1:完了）
     * @return int 更新された件数
     * @throws PDOException
     */
    public function bulkUpdateStatus(array $ids, int $status): int {
        if (empty($ids)) {
            return 0;
        }
        
        // ステータスの検証
        if (!in_array($status, [0, 1], true)) {
            return 0;
        }
        
        try {
            // IDの検証（整数のみ許可）
            $validIds = array_filter(array_map('intval', $ids), function($id) {
                return $id > 0;
            });
            
            if (empty($validIds)) {
                return 0;
            }
            
            // プレースホルダーの生成
            $placeholders = implode(',', array_fill(0, count($validIds), '?'));
            $sql = "UPDATE todos SET status = ? WHERE id IN ({$placeholders})";
            $stmt = $this->pdo->prepare($sql);
            
            // パラメータのバインド
            $stmt->bindValue(1, $status, PDO::PARAM_INT);
            foreach ($validIds as $index => $id) {
                $stmt->bindValue($index + 2, $id, PDO::PARAM_INT);
            }
            
            $stmt->execute();
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log("TODO一括ステータス更新エラー: " . $e->getMessage());
            throw new PDOException("TODO一括ステータス更新に失敗しました");
        }
    }
    
    /**
     * カテゴリ一覧を取得（重複を除く）
     * 
     * @return array カテゴリ名の配列
     */
    public function getCategories(): array {
        try {
            $stmt = $this->pdo->query('SELECT DISTINCT category FROM todos WHERE category IS NOT NULL AND category != "" ORDER BY category ASC');
            $results = $stmt->fetchAll();
            return array_column($results, 'category');
        } catch (PDOException $e) {
            error_log("カテゴリ取得エラー: " . $e->getMessage());
            return [];
        }
    }
}

