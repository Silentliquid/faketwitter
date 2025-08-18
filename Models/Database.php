<?php

class Database
{
    private string $data_source_name;
    private string $username;
    private string $password;
    private ?PDO $pdo = null;

    public function __construct(string $database_name)
    {
        $this->data_source_name = "mysql:host=localhost;dbname=" . $database_name;
        $this->username = "root";
        $this->password = "";

        try {
            $this->pdo = new PDO($this->data_source_name, $this->username, $this->password);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }


    public function add(string $table, array $values): bool
    {
        if ($this->pdo) {
            $columns = implode(", ", array_keys($values));
            $placeholders = implode(", ", array_map(fn($value) => ":$value", array_keys($values)));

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


    public function delete(string $table, array $values): bool
    {
        if ($this->pdo) {
            $whereClause = implode(' AND ', array_map(fn($key) => "$key = :$key", array_keys($values)));

            $query = "DELETE FROM $table WHERE $whereClause";
            $statement = $this->pdo->prepare($query);

            foreach ($values as $key => $value) {
                $statement->bindValue(":$key", $value);
            }

            try {
                return $statement->execute();
            } catch (PDOException $e) {
                return false;
            }
        }
        return false;
    }


    public function set(string $table, array $values): bool
    {
        if ($this->pdo && isset($values['id'])) {
            $id = $values['id'];
            unset($values['id']);
            $set_clause = implode(", ", array_map(fn($key) => "$key = :$key", array_keys($values)));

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


    public function get(string $table, ?string $where = null, ?array $params = null): array|false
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


    public function find(string $table, int $id): array|false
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


    public function count(string $table, ?string $where = null, ?array $params = null): int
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


    public function exists(string $table, ?string $where = null, ?array $params = null): bool
    {
        return $this->count($table, $where, $params) > 0;
    }


    public function getPDO(): ?PDO
    {
        return $this->pdo;
    }
}
