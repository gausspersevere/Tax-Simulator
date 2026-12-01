<?php

require_once __DIR__ . '/Database.php';

// Shared database behavior for every model.
abstract class BaseModel
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    abstract public function tableName(): string;

    public function find(int $id): ?array
    {
        $sql = 'SELECT * FROM ' . $this->quoteIdentifier($this->tableName()) . ' WHERE id = ? LIMIT 1';
        return $this->fetchOne($sql, [$id]);
    }

    public function all(): array
    {
        $sql = 'SELECT * FROM ' . $this->quoteIdentifier($this->tableName()) . ' ORDER BY id ASC';
        return $this->fetchAll($sql);
    }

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

    public function delete(int $id): bool
    {
        $sql = 'DELETE FROM ' . $this->quoteIdentifier($this->tableName()) . ' WHERE id = ?';
        $statement = $this->db->prepare($sql);
        $statement->execute([$id]);

        return $statement->rowCount() > 0;
    }

    public function findOwned(int $id, int $profileId): ?array
    {
        $sql = 'SELECT * FROM ' . $this->quoteIdentifier($this->tableName())
            . ' WHERE id = ? AND profile_id = ? LIMIT 1';
        return $this->fetchOne($sql, [$id, $profileId]);
    }

    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    protected function fetchAll(string $sql, array $params = []): array
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll();
    }

    protected function execute(string $sql, array $params = []): int
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement->rowCount();
    }

    private function quoteIdentifier(string $name): string
    {
        return '"' . str_replace('"', '""', $name) . '"';
    }
}
