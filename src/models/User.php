<?php
class User {
    private $conn;
    private $table = 'users';

    public $id;
    public $username;
    public $password;
    public $role;
    public $email;
    public $full_name;
    public $must_change_password;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }
    public function read() {
    $query = "SELECT * FROM " . $this->table . " WHERE id = ? LIMIT 1";
    
    $stmt = $this->conn->prepare($query);
    $stmt->bindParam(1, $this->id);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Populate all properties
        $this->username = $row['username'];
        $this->password = $row['password'];
        $this->role = $row['role'];
        $this->email = $row['email'];
        $this->full_name = $row['full_name'];
        $this->must_change_password = $row['must_change_password'];
        $this->created_at = $row['created_at'];
        $this->updated_at = $row['updated_at'];
        
        return true;
    }
    
    return false;
}

    public function authenticate($password) {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE username = :username LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $this->username);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Verify password
            if (password_verify($password, $row['password'])) {
                // Populate user properties
                $this->id = $row['id'];
                $this->username = $row['username'];
                $this->password = $row['password'];
                $this->role = $row['role'];
                $this->email = $row['email'];
                $this->full_name = $row['full_name'];
                $this->must_change_password = $row['must_change_password'];
                $this->created_at = $row['created_at'];
                $this->updated_at = $row['updated_at'];
                
                return true;
            }
        }
        return false;
    }

    public function changePassword($new_password) {
        $query = "UPDATE " . $this->table . " 
                  SET password = :password, 
                      must_change_password = FALSE,
                      updated_at = NOW()
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        
        // Hash new password
        $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
        
        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':id', $this->id);
        
        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Other CRUD methods...
}
?>