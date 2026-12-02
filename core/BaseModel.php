<?php

require_once __DIR__ . '/Database.php';

// Shared database behavior for every model.
abstract class BaseModel
{
    protected PDO $db;

    // Connects this model to the shared database connection.
    public function __construct()
    {
        $this->db = Database::connection();
    }

    // Returns the table used by this model.
    abstract public function tableName(): string;

    // Finds one row by its primary key.
    public function find(int $id): ?array
    {
        $sql = 'SELECT * FROM ' . $this->quoteIdentifier($this->tableName()) . ' WHERE id = ? LIMIT 1';
        return $this->fetchOne($sql, [$id]);
    }

    // Returns every row ordered by primary key.
    public function all(): array
    {
        $sql = 'SELECT * FROM ' . $this->quoteIdentifier($this->tableName()) . ' ORDER BY id ASC';
        return $this->fetchAll($sql);
    }

    // Inserts a row and returns its new primary key.
    public function insert(array $data): int
    {
        if (count($data) === 0) {
            throw new InvalidArgumentException('No data was given to insert.');
        }

        $columns = [];
        foreach (array_keys($data) as $column) {
            $columns[] = $this->quoteIdentifier($column);
        }

        $placeholders = array_fill(0, count($data), '?');
        $sql = 'INSERT INTO ' . $this->quoteIdentifier($this->tableName())
            . ' (' . implode(', ', $columns) . ')'
            . ' VALUES (' . implode(', ', $placeholders) . ')'
            . ' RETURNING id';

        $statement = $this->db->prepare($sql);
        $statement->execute(array_values($data));
        $row = $statement->fetch();

        return (int) $row['id'];
    }

    // Updates a row by its primary key.
    public function update(int $id, array $data): bool
    {
        if (count($data) === 0) {
            throw new InvalidArgumentException('No data was given to update.');
        }

        $sets = [];
        foreach (array_keys($data) as $column) {
            $sets[] = $this->quoteIdentifier($column) . ' = ?';
        }

        $params = array_values($data);
        $params[] = $id;

        $sql = 'UPDATE ' . $this->quoteIdentifier($this->tableName())
            . ' SET ' . implode(', ', $sets)
            . ' WHERE id = ?';

        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        return $statement->rowCount() > 0;
    }

    // Deletes a row by its primary key.
    public function delete(int $id): bool
    {
        $sql = 'DELETE FROM ' . $this->quoteIdentifier($this->tableName()) . ' WHERE id = ?';
        $statement = $this->db->prepare($sql);
        $statement->execute([$id]);

        return $statement->rowCount() > 0;
    }

    // Finds a row only when it belongs to the given profile.
    public function findOwned(int $id, int $profileId): ?array
    {
        $sql = 'SELECT * FROM ' . $this->quoteIdentifier($this->tableName())
            . ' WHERE id = ? AND profile_id = ? LIMIT 1';
        return $this->fetchOne($sql, [$id, $profileId]);
    }

    // Runs a prepared query and returns one row or null.
    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    // Runs a prepared query and returns all matching rows.
    protected function fetchAll(string $sql, array $params = []): array
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll();
    }

    // Runs a prepared write query and returns the affected row count.
    protected function execute(string $sql, array $params = []): int
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement->rowCount();
    }

    // Quotes a table or column identifier used by this model.
    private function quoteIdentifier(string $name): string
    {
        return '"' . str_replace('"', '""', $name) . '"';
    }
}
