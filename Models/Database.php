<?php

class Database
{
    private $data_source_name;
    private $username;
    private $password;
    private $pdo;

    public function __construct($database_name)
    {
        // ✅ Uses TCP connection & correct DB name
        $this->data_source_name = "mysql:host=127.0.0.1;port=3306;dbname=" . $database_name;
        $this->username = "root";        // Update if different
        $this->password = "rootpass";    // Update if different

        try {
            $this->pdo = new PDO($this->data_source_name, $this->username, $this->password);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }

    public function add($table, array $values)
    {
        if ($this->pdo) {
            $columns = implode(", ", array_keys($values));
            $placeholders = implode(", ", array_map(fn($v) => ":$v", array_keys($values)));

            $query = "INSERT INTO $table ($columns) VALUES ($placeholders)";
            $statement = $this->pdo->prepare($query);

            try {
                return $statement->execute($values);
            } catch (PDOException $e) {
                return false;
            }
        }
        return false;
    }

    public function delete($table, array $values)
    {
        if ($this->pdo) {
            $whereClause = implode(' AND ', array_map(fn($k) => "$k = :$k", array_keys($values)));
            $query = "DELETE FROM $table WHERE $whereClause";
            $statement = $this->pdo->prepare($query);

            foreach ($values as $k => $v) {
                $statement->bindValue(":$k", $v);
            }

            try {
                return $statement->execute();
            } catch (PDOException $e) {
                return false;
            }
        }
        return false;
    }

    public function set($table, array $values)
    {
        if ($this->pdo && isset($values['id'])) {
            $id = $values['id'];
            unset($values['id']);
            $set_clause = implode(", ", array_map(fn($k) => "$k = :$k", array_keys($values)));

            $query = "UPDATE $table SET $set_clause WHERE id = :id";
            $statement = $this->pdo->prepare($query);
            $values['id'] = $id;

            try {
                return $statement->execute($values);
            } catch (PDOException $e) {
                return false;
            }
        }
        return false;
    }

    public function get($table, $where = null, $params = null)
    {
        if ($this->pdo) {
            $query = 'SELECT * FROM ' . $table . ($where ? ' WHERE ' . $where : '');
            $statement = $this->pdo->prepare($query);

            try {
                $statement->execute($params);
                $result = $statement->fetchAll(PDO::FETCH_ASSOC);
                $statement->closeCursor();
                return $result;
            } catch (PDOException $e) {
                return false;
            }
        }
        return false;
    }

    public function find($table, $id)
    {
        if ($this->pdo) {
            $query = 'SELECT * FROM ' . $table . ' WHERE id = :id';
            $statement = $this->pdo->prepare($query);
            $statement->bindValue(':id', $id, PDO::PARAM_INT);

            try {
                $statement->execute();
                $result = $statement->fetch(PDO::FETCH_ASSOC);
                $statement->closeCursor();
                return $result ?: false;
            } catch (PDOException $e) {
                return false;
            }
        }
        return false;
    }

    public function count($table, $where = null, $params = null)
    {
        if ($this->pdo) {
            $query = 'SELECT COUNT(*) FROM ' . $table . ($where ? ' WHERE ' . $where : '');
            $statement = $this->pdo->prepare($query);

            try {
                $statement->execute($params);
                return (int)$statement->fetchColumn();
            } catch (PDOException $e) {
                return 0;
            }
        }
        return 0;
    }

    public function exists($table, $where = null, $params = null)
    {
        return $this->count($table, $where, $params) > 0;
    }

    public function getPDO()
    {
        return $this->pdo;
    }
}