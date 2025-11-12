-- 接続時の文字コードを設定
SET NAMES utf8mb4;

-- データベースが存在しない場合は作成（文字コードを確実に指定）
CREATE DATABASE IF NOT EXISTS mydb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- データベースの文字コードを確実に設定
ALTER DATABASE mydb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- データベースを選択
USE mydb;

-- TODOテーブルの作成（カラムレベルでも文字コードを明示）
CREATE TABLE IF NOT EXISTS todos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    status TINYINT DEFAULT 0 COMMENT '0:未完了 1:完了',
    priority TINYINT DEFAULT 1 COMMENT '0:低 1:中 2:高',
    due_date DATE NULL COMMENT '期限日',
    category VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL COMMENT 'カテゴリ',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 初期データの投入
INSERT INTO todos (title, status) VALUES
    ('PHP公式ドキュメントを読む', 1),
    ('PDOの基本を理解する', 1),
    ('SQLインジェクション対策を学ぶ', 0),
    ('TODOアプリを作る', 0),
    ('生成AIにコードレビューを依頼する', 0);

