<?php
class Tweets {
    private $database;
    private $id;
    private $userId;
    private $content;
    private $imagePath;
    private $likes;

    public function __construct($database, $data = []) {
        $this->database = $database;
        if (!empty($data)) {
            $this->id = $data['id'] ?? null;
            $this->userId = $data['user_id'] ?? null;
            $this->content = $data['content'] ?? null;
            $this->imagePath = $data['image_path'] ?? null;
            $this->likes = $data['likes'] ?? 0;
        }
    }

    public function create($data) {
        $this->userId = $data['user_id'];
        $this->content = $data['content'];
        $this->imagePath = $data['image_path'] ?? null;
        $this->likes = 0;

        $query = "INSERT INTO tweets (user_id, content, image_path, likes) VALUES (?, ?, ?, ?)";
        $stmt = $this->database->prepare($query);
        $stmt->bind_param('issi', $this->userId, $this->content, $this->imagePath, $this->likes);
        $stmt->execute();
        $this->id = $stmt->insert_id;
    }

    public function like() {
        $this->likes += 1;
        $query = "UPDATE tweets SET likes = ? WHERE id = ?";
        $stmt = $this->database->prepare($query);
        $stmt->bind_param('ii', $this->likes, $this->id);
        $stmt->execute();
    }

    public function get($field) {
        return $this->$field;
    }

    public function set($field, $value) {
        $this->$field = $value;
        $query = "UPDATE tweets SET $field = ? WHERE id = ?";
        $stmt = $this->database->prepare($query);
        $stmt->bind_param('si', $value, $this->id);
        $stmt->execute();
    }

    public function delete() {
        $query = "DELETE FROM tweets WHERE id = ?";
        $stmt = $this->database->prepare($query);
        $stmt->bind_param('i', $this->id);
        $stmt->execute();
    }
}
?>
