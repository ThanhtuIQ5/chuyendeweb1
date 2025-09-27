<?php
require_once __DIR__ . '/../configs/database.php';

abstract class BaseModel {
    // Database connection
    protected static $_connection;

    public function __construct() {
        if (!isset(self::$_connection)) {
            self::$_connection = mysqli_connect(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME, DB_PORT);
            if (self::$_connection->connect_errno) {
                printf("Connect failed: %s", self::$_connection->connect_error);
                exit();
            }
            // ensure utf8mb4
            self::$_connection->set_charset('utf8mb4');
        }
    }

    /**
     * Universal query: if $types provided, use prepared statement, else run raw query.
     * @param string $sql  SQL string. If using prepared, place ? placeholders.
     * @param string $types  (optional) mysqli bind types, e.g. 'is' or 'i'
     * @param array $params  (optional) array of parameters to bind
     * @return mysqli_result|bool
     */
    protected function query($sql, $types = '', $params = []) {
        // If types provided -> prepared statement
        if ($types !== '' && is_array($params)) {
            $stmt = self::$_connection->prepare($sql);
            if ($stmt === false) {
                // prepare failed
                throw new Exception("Prepare failed: " . self::$_connection->error);
            }
            // dynamic bind (unpack params)
            $bindNames = [];
            // mysqli_stmt::bind_param requires variables by reference in older PHP versions,
            // but using argument unpacking works on modern PHP. We'll use a safe approach:
            $refs = [];
            foreach ($params as $k => $v) {
                $refs[$k] = $params[$k];
            }
            // bind_param requires types string + param list
            $bindResult = $stmt->bind_param($types, ...$refs);
            if ($bindResult === false) {
                throw new Exception("bind_param failed: " . $stmt->error);
            }
            $execOk = $stmt->execute();
            if ($execOk === false) {
                throw new Exception("Execute failed: " . $stmt->error);
            }
            // Try to get result (SELECT) - requires mysqlnd for get_result()
            $result = $stmt->get_result();
            // For non-SELECT queries, get_result returns null. For INSERT/UPDATE/DELETE use affected_rows.
            if ($result !== null) {
                // return mysqli_result
                // NOTE: caller (select) will fetch rows
                return $result;
            } else {
                // For non-select, return boolean true/false
                $affected = $stmt->affected_rows;
                $stmt->close();
                return $affected; // number of affected rows
            }
        }

        // fallback: raw query (backwards compatible)
        $res = self::$_connection->query($sql);
        if ($res === false) {
            // Throw exception in dev, but in production you may want to log error instead
            throw new Exception("Query error: " . self::$_connection->error . " SQL: " . $sql);
        }
        return $res;
    }

    /**
     * Select statement: returns array of rows.
     * If $types provided, will use prepared with params.
     * @param string $sql
     * @param string $types
     * @param array $params
     * @return array
     */
    protected function select($sql, $types = '', $params = []) {
        $result = $this->query($sql, $types, $params);
        $rows = [];
        if ($result instanceof mysqli_result) {
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
            $result->free();
        }
        return $rows;
    }

    /**
     * Select one row
     */
    protected function selectOne($sql, $types = '', $params = []) {
        $rows = $this->select($sql, $types, $params);
        return count($rows) ? $rows[0] : null;
    }

    /**
     * Delete statement (use prepared by passing types/params)
     * returns number of affected rows (int)
     */
    protected function delete($sql, $types = '', $params = []) {
        $res = $this->query($sql, $types, $params);
        // if prepared non-select returns affected rows
        if (is_int($res)) return $res;
        // if raw query returned mysqli_result -> we return affected_rows
        return self::$_connection->affected_rows;
    }

    /**
     * Update statement
     */
    protected function update($sql, $types = '', $params = []) {
        return $this->delete($sql, $types, $params);
    }

    /**
     * Insert statement: returns inserted id (if any) or affected rows
     */
    protected function insert($sql, $types = '', $params = []) {
        $res = $this->query($sql, $types, $params);
        if (is_int($res)) {
            return self::$_connection->insert_id;
        }
        return self::$_connection->insert_id;
    }
}
