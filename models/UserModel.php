<?php

require_once 'BaseModel.php';

class UserModel extends BaseModel {

    /**
     * Trả về 1 user (assoc) hoặc null nếu không có
     */
    public function findUserById($id) {
        $sql = 'SELECT * FROM users WHERE id = ? LIMIT 1';
        return $this->selectOne($sql, 'i', [ (int)$id ]);
    }

    /**
     * Tìm theo keyword (tên hoặc email) - secure
     * Trả về mảng các user (có thể rỗng)
     */
    public function findUser($keyword) {
        $sql = 'SELECT * FROM users WHERE user_name LIKE ? OR user_email LIKE ?';
        $like = '%' . $keyword . '%';
        return $this->select($sql, 'ss', [ $like, $like ]);
    }

    /**
     * Authentication user
     * - Nếu DB lưu password bằng password_hash(): dùng password_verify()
     * - Nếu DB dùng md5 (hiện tại): fallback so sánh md5 (tuy nhiên khuyến nghị migrate)
     * Trả về user assoc nếu thành công, null nếu thất bại
     */
    public function auth($userName, $password) {
        // Lấy user theo username (secure)
        $sql = 'SELECT * FROM users WHERE name = ? LIMIT 1';
        $user = $this->selectOne($sql, 's', [ $userName ]);
        if (!$user) return null;

        // Nếu DB đã lưu password hash (bcrypt/argon2), cột tên giả sử là password_hash
        if (!empty($user['password_hash'])) {
            if (password_verify($password, $user['password_hash'])) {
                return $user;
            } else {
                return null;
            }
        }

        // Fallback: nếu cột là 'password' lưu MD5 (hiện tại dự án dùng md5)
        if (!empty($user['password'])) {
            if (md5($password) === $user['password']) {
                return $user;
            } else {
                return null;
            }
        }

        // Không có cột password hợp lệ
        return null;
    }

    /**
     * Delete user by id (secure)
     * Trả về true nếu có affected rows
     */
    public function deleteUserById($id) {
        $sql = 'DELETE FROM users WHERE id = ?';
        $affected = $this->delete($sql, 'i', [ (int)$id ]);
        // delete() theo BaseModel trả về affected rows (int)
        return ($affected > 0);
    }

    /**
     * Update user (secure)
     * $input: associative array phải có id, name, password (password plain)
     * Trả về số dòng affected (hoặc boolean tuỳ BaseModel)
     */
    public function updateUser($input) {
        $id = (int)($input['id'] ?? 0);
        $name = $input['name'] ?? '';
        $password = $input['password'] ?? '';

        // Tốt nhất: lưu password bằng password_hash
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $sql = 'UPDATE users SET name = ?, password_hash = ? WHERE id = ?';
        $affected = $this->update($sql, 'ssi', [ $name, $password_hash, $id ]);

        // update() gọi delete() trong BaseModel, trả affected rows
        return ($affected > 0);
    }

    /**
     * Insert user (secure)
     * $input: name, password
     * Trả về inserted id
     */
    public function insertUser($input) {
        $name = $input['name'] ?? '';
        $password = $input['password'] ?? '';
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO users (name, password_hash) VALUES (?, ?)";
        $insertId = $this->insert($sql, 'ss', [ $name, $password_hash ]);

        return $insertId;
    }

    /**
     * Search users (với params['keyword'])
     * Trả về mảng users
     */
    public function getUsers($params = []) {
        if (!empty($params['keyword'])) {
            $keyword = $params['keyword'];
            $like = '%' . $keyword . '%';
            $sql = 'SELECT * FROM users WHERE name LIKE ?';
            return $this->select($sql, 's', [ $like ]);
        } else {
            $sql = 'SELECT * FROM users';
            return $this->select($sql);
        }
    }
}
