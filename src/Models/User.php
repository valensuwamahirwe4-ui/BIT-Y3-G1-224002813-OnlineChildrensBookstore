<?php
namespace App\Models;

class User extends BaseModel
{
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT user_id, username, email, role, created_at FROM users WHERE user_id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :email');
        $stmt->execute([':email' => strtolower(trim($email))]);
        return $stmt->fetch() ?: null;
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
        $stmt->execute([':email' => strtolower(trim($email))]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function usernameExists(string $username): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE username = :u');
        $stmt->execute([':u' => $username]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /** Role is fixed to "customer": registration can never create an admin. */
    public function create(string $username, string $email, string $passwordHash): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO users (username, email, password_hash, role) VALUES (:u, :e, :p, 'customer')"
        );
        $stmt->execute([':u' => $username, ':e' => strtolower(trim($email)), ':p' => $passwordHash]);
        return (int)$this->db->lastInsertId();
    }
}
