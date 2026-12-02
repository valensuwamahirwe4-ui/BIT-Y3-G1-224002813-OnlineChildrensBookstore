<?php
namespace App\Models;

class Book extends BaseModel
{
    public const AGE_GROUPS = ['10-14', '15-19', '20-24', '25+'];
    public const AGE_GROUP_COLORS = [
        '10-14' => 'coral',
        '15-19' => 'blue',
        '20-24' => 'green',
        '25+' => 'purple',
    ];

    public function search(string $q = '', string $age = '', int $limit = 60, string $color = ''): array
    {
        $sql    = 'SELECT book_id, title, author, age_group, price, stock FROM books WHERE 1=1';
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (title LIKE :q1 OR author LIKE :q2)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
        }
        if ($age !== '') {
            $sql .= ' AND age_group = :age';
            $params[':age'] = $age;
        }
        if ($color !== '') {
            $colorAge = array_search($color, self::AGE_GROUP_COLORS, true);
            if ($colorAge !== false) {
                $sql .= ' AND age_group = :color_age';
                $params[':color_age'] = $colorAge;
            }
        }
        $sql .= ' ORDER BY title ASC LIMIT ' . (int)$limit;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM books WHERE book_id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $d): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO books (title, author, age_group, price, stock) VALUES (:t, :a, :g, :p, :s)'
        );
        $stmt->execute([':t' => $d['title'], ':a' => $d['author'], ':g' => $d['age_group'], ':p' => $d['price'], ':s' => $d['stock']]);
        return (int)$this->db->lastInsertId();
    }

    /** Returns affected rows (0 can mean "missing" or "unchanged"). */
    public function update(int $id, array $d): int
    {
        $stmt = $this->db->prepare(
            'UPDATE books SET title = :t, author = :a, age_group = :g, price = :p, stock = :s WHERE book_id = :id'
        );
        $stmt->execute([':t' => $d['title'], ':a' => $d['author'], ':g' => $d['age_group'], ':p' => $d['price'], ':s' => $d['stock'], ':id' => $id]);
        return $stmt->rowCount();
    }

    public function updateFields(array $books): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE books SET title = :title, price = :price, stock = :stock WHERE book_id = :id'
            );
            $count = 0;
            foreach ($books as $id => $data) {
                $stmt->execute([
                    ':title' => $data['title'],
                    ':price' => $data['price'],
                    ':stock' => $data['stock'],
                    ':id' => $id,
                ]);
                $count += $stmt->rowCount();
            }
            $this->db->commit();
            return $count;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Throws PDOException if the book is referenced by order_items (FK RESTRICT). */
    public function delete(int $id): int
    {
        $stmt = $this->db->prepare('DELETE FROM books WHERE book_id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount();
    }
}
