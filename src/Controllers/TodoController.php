<?php
namespace App\Controllers;

use App\Models\TodoModel;
use PDOException;

/**
 * TODO操作のコントローラークラス
 */
class TodoController {
    private TodoModel $model;
    
    /**
     * コンストラクタ
     */
    public function __construct() {
        $this->model = new TodoModel();
    }
    
    /**
     * TODO一覧を取得
     * 
     * @return array
     */
    public function index(): array {
        return $this->model->getAll();
    }
    
    /**
     * TODOを登録
     * 
     * @param string $title
     * @param int|null $priority 優先度（0:低、1:中、2:高）
     * @param string|null $dueDate 期限日（Y-m-d形式）
     * @param string|null $category カテゴリ
     * @return array ['success' => bool, 'message' => string, 'id' => int|null]
     */
    public function create(string $title, ?int $priority = null, ?string $dueDate = null, ?string $category = null): array {
        $errors = [];
        
        // バリデーション
        if (empty(trim($title))) {
            $errors[] = 'タイトルは必須です';
        } elseif (mb_strlen($title) > 255) {
            $errors[] = 'タイトルは255文字以内で入力してください';
        }
        
        // 優先度のバリデーション
        if ($priority !== null && !in_array($priority, [0, 1, 2], true)) {
            $errors[] = '優先度の値が不正です';
        }
        
        // 期限日のバリデーション
        if ($dueDate !== null && $dueDate !== '') {
            $date = \DateTime::createFromFormat('Y-m-d', $dueDate);
            if (!$date || $date->format('Y-m-d') !== $dueDate) {
                $errors[] = '期限日の形式が不正です（YYYY-MM-DD形式で入力してください）';
            }
        }
        
        // カテゴリのバリデーション
        if ($category !== null && mb_strlen($category) > 50) {
            $errors[] = 'カテゴリは50文字以内で入力してください';
        }
        
        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => implode('<br>', $errors),
                'id' => null
            ];
        }
        
        try {
            $id = $this->model->create($title, $priority, $dueDate, $category);
            return [
                'success' => true,
                'message' => 'TODOを登録しました',
                'id' => $id
            ];
        } catch (PDOException $e) {
            error_log("TODO登録エラー: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'TODO登録に失敗しました',
                'id' => null
            ];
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
     * @return array ['success' => bool, 'message' => string]
     */
    public function update(int $id, string $title, int $status, ?int $priority = null, ?string $dueDate = null, ?string $category = null): array {
        $errors = [];
        
        // バリデーション
        if (empty(trim($title))) {
            $errors[] = 'タイトルは必須です';
        } elseif (mb_strlen($title) > 255) {
            $errors[] = 'タイトルは255文字以内で入力してください';
        }
        
        if (!in_array($status, [0, 1], true)) {
            $errors[] = 'ステータスの値が不正です';
        }
        
        // 優先度のバリデーション
        if ($priority !== null && !in_array($priority, [0, 1, 2], true)) {
            $errors[] = '優先度の値が不正です';
        }
        
        // 期限日のバリデーション
        if ($dueDate !== null && $dueDate !== '') {
            $date = \DateTime::createFromFormat('Y-m-d', $dueDate);
            if (!$date || $date->format('Y-m-d') !== $dueDate) {
                $errors[] = '期限日の形式が不正です（YYYY-MM-DD形式で入力してください）';
            }
        }
        
        // カテゴリのバリデーション
        if ($category !== null && mb_strlen($category) > 50) {
            $errors[] = 'カテゴリは50文字以内で入力してください';
        }
        
        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => implode('<br>', $errors)
            ];
        }
        
        try {
            $result = $this->model->update($id, $title, $status, $priority, $dueDate, $category);
            if ($result) {
                return [
                    'success' => true,
                    'message' => 'TODOを更新しました'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'TODOが見つかりませんでした'
                ];
            }
        } catch (PDOException $e) {
            error_log("TODO更新エラー: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'TODO更新に失敗しました'
            ];
        }
    }
    
    /**
     * TODOを削除
     * 
     * @param int $id
     * @return array ['success' => bool, 'message' => string]
     */
    public function delete(int $id): array {
        try {
            $result = $this->model->delete($id);
            if ($result) {
                return [
                    'success' => true,
                    'message' => 'TODOを削除しました'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'TODOが見つかりませんでした'
                ];
            }
        } catch (PDOException $e) {
            error_log("TODO削除エラー: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'TODO削除に失敗しました'
            ];
        }
    }
    
    /**
     * IDでTODOを取得
     * 
     * @param int $id
     * @return array|null
     */
    public function getById(int $id): ?array {
        return $this->model->getById($id);
    }
    
    /**
     * 検索・フィルタ条件に基づいてTODOを取得（ソート・ページネーション対応）
     * 
     * @param array $filters 検索条件
     * @param string $sortColumn ソートカラム
     * @param string $sortOrder ソート順
     * @param int $page ページ番号
     * @param int $perPage 1ページあたりの件数
     * @return array ['todos' => array, 'total' => int, 'totalPages' => int, 'currentPage' => int]
     */
    public function search(array $filters = [], string $sortColumn = 'created_at', string $sortOrder = 'DESC', int $page = 1, int $perPage = 10): array {
        try {
            return $this->model->searchWithPagination($filters, $sortColumn, $sortOrder, $page, $perPage);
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
     * @return array ['success' => bool, 'message' => string, 'count' => int]
     */
    public function bulkDelete(array $ids): array {
        if (empty($ids)) {
            return [
                'success' => false,
                'message' => '削除するTODOが選択されていません',
                'count' => 0
            ];
        }
        
        try {
            $count = $this->model->bulkDelete($ids);
            if ($count > 0) {
                return [
                    'success' => true,
                    'message' => "{$count}件のTODOを削除しました",
                    'count' => $count
                ];
            } else {
                return [
                    'success' => false,
                    'message' => '削除できるTODOが見つかりませんでした',
                    'count' => 0
                ];
            }
        } catch (PDOException $e) {
            error_log("TODO一括削除エラー: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'TODO一括削除に失敗しました',
                'count' => 0
            ];
        }
    }
    
    /**
     * 一括ステータス変更
     * 
     * @param array $ids 更新するTODOのID配列
     * @param int $status 新しいステータス（0:未完了、1:完了）
     * @return array ['success' => bool, 'message' => string, 'count' => int]
     */
    public function bulkUpdateStatus(array $ids, int $status): array {
        if (empty($ids)) {
            return [
                'success' => false,
                'message' => '更新するTODOが選択されていません',
                'count' => 0
            ];
        }
        
        if (!in_array($status, [0, 1], true)) {
            return [
                'success' => false,
                'message' => 'ステータスの値が不正です',
                'count' => 0
            ];
        }
        
        try {
            $count = $this->model->bulkUpdateStatus($ids, $status);
            if ($count > 0) {
                $statusText = $status === 1 ? '完了' : '未完了';
                return [
                    'success' => true,
                    'message' => "{$count}件のTODOを{$statusText}に変更しました",
                    'count' => $count
                ];
            } else {
                return [
                    'success' => false,
                    'message' => '更新できるTODOが見つかりませんでした',
                    'count' => 0
                ];
            }
        } catch (PDOException $e) {
            error_log("TODO一括ステータス更新エラー: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'TODO一括ステータス更新に失敗しました',
                'count' => 0
            ];
        }
    }
    
    /**
     * カテゴリ一覧を取得
     * 
     * @return array カテゴリ名の配列
     */
    public function getCategories(): array {
        return $this->model->getCategories();
    }
}

