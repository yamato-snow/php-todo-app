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
     * @return int 登録されたID
     * @throws PDOException
     */
    public function create(string $title): int {
        try {
            $stmt = $this->pdo->prepare('INSERT INTO todos (title, status) VALUES (:title, 0)');
            $stmt->bindValue(':title', $title, PDO::PARAM_STR);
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
     * @return bool
     * @throws PDOException
     */
    public function update(int $id, string $title, int $status): bool {
        try {
            $stmt = $this->pdo->prepare('UPDATE todos SET title = :title, status = :status WHERE id = :id');
            $stmt->bindValue(':title', $title, PDO::PARAM_STR);
            $stmt->bindValue(':status', $status, PDO::PARAM_INT);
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
}

