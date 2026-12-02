<?php
namespace App\Models;

use App\Support\Database;
use PDO;

/** Data tier: models own SQL and return plain arrays. They never output HTML. */
abstract class BaseModel
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::pdo();
    }
}
