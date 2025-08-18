<?php

class User {
    private $id;
    private $username;
    private $email;
    private $password;
    private $createdAt;
    private $database;

    public function __construct($database, $data = []) {
        $this->database = $database;

        if (!empty($data)) {
            $this->id = $data['id'] ?? null;
            $this->username = $data['username'] ?? null;
            $this->email = $data['email'] ?? null;
            $this->password = $data['password'] ?? null;
            $this->createdAt = $data['created_at'] ?? date('Y-m-d H:i:s');
        }
    }

    public function register() {
        $hashedPassword = password_hash($this->password, PASSWORD_BCRYPT);
        $query = "INSERT INTO users (username, email, password, created_at) VALUES (:username, :email, :password, :created_at)";
        $stmt = $this->database->prepare($query);
        $stmt->bindParam(':username', $this->username);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':password', $hashedPassword);
        $stmt->bindParam(':created_at', $this->createdAt);
        $stmt->execute();
        $this->id = $this->database->lastInsertId();
    }

    public function login($usernameOrEmail, $password) {
        $query = "SELECT * FROM users WHERE username = :usernameOrEmail OR email = :usernameOrEmail LIMIT 1";
        $stmt = $this->database->prepare($query);
        $stmt->bindParam(':usernameOrEmail', $usernameOrEmail);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            // User authenticated, start session
            session_start();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            return true;
        }

        return false;
    }

    public function logout() {
        session_start();
        session_unset();
        session_destroy();
        header('Location: '.($_SERVER['HTTP_REFERER'] ?? '/index.php'));
        exit;
    }

    public function get($field) {
        return $this->$field;
    }

    public function set($field, $value) {
        $this->$field = $value;
    }

    public static function isLoggedIn() {
        session_start();
        return isset($_SESSION['user_id']);
    }
}