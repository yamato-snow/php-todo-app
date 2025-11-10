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
     * @return array ['success' => bool, 'message' => string, 'id' => int|null]
     */
    public function create(string $title): array {
        $errors = [];
        
        // バリデーション
        if (empty(trim($title))) {
            $errors[] = 'タイトルは必須です';
        } elseif (mb_strlen($title) > 255) {
            $errors[] = 'タイトルは255文字以内で入力してください';
        }
        
        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => implode('<br>', $errors),
                'id' => null
            ];
        }
        
        try {
            $id = $this->model->create($title);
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
     * @return array ['success' => bool, 'message' => string]
     */
    public function update(int $id, string $title, int $status): array {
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
        
        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => implode('<br>', $errors)
            ];
        }
        
        try {
            $result = $this->model->update($id, $title, $status);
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
}

