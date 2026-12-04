<?php

require_once __DIR__ . '/../core/BaseModel.php';

// Reads and writes notices owned by one student profile.
class NoticeModel extends BaseModel
{
    // Names the table used by this model.
    public function tableName(): string
    {
        return 'notices';
    }

    // Lists notices belonging to the profile.
    public function allForProfile(int $profileId): array
    {
        return $this->fetchAll('SELECT * FROM "notices" WHERE profile_id = ? ORDER BY created_sim_date DESC, id DESC', [$profileId]);
    }

    // Lists open notices for the dashboard.
    public function openForProfile(int $profileId): array
    {
        return $this->fetchAll('SELECT * FROM "notices" WHERE profile_id = ? AND status IN (?, ?) ORDER BY due_date, id', [$profileId, 'unread', 'read']);
    }

    // Deletes notices attached to this profile's tax returns.
    public function deleteForTaxPractice(int $profileId): void
    {
        $sql = 'DELETE FROM "notices" WHERE profile_id = ? AND tax_return_id IN (
                    SELECT id FROM "tax_returns" WHERE profile_id = ? AND tax_type IN (?, ?)
                )';
        $this->execute($sql, [$profileId, $profileId, 'income', 'percentage']);
    }

    // Finds one notice for its related return while enforcing profile ownership.
    public function findForReturn(int $profileId, int $returnId): ?array
    {
        return $this->fetchOne('SELECT * FROM "notices" WHERE profile_id = ? AND tax_return_id = ? AND status <> ? ORDER BY id DESC LIMIT 1', [$profileId, $returnId, 'resolved']);
    }

    // Finds a notice only when it belongs to the profile.
    public function findOwnedNotice(int $noticeId, int $profileId): ?array
    {
        return $this->fetchOne('SELECT * FROM "notices" WHERE id = ? AND profile_id = ? LIMIT 1', [$noticeId, $profileId]);
    }

    // Creates a notice for an overdue return.
    public function createForReturn(int $profileId, int $returnId, string $title, string $message, string $dueDate, string $simDate): int
    {
        return $this->insert(['profile_id' => $profileId, 'notice_type' => 'overdue_tax', 'title' => $title, 'message' => $message, 'status' => 'unread', 'due_date' => $dueDate, 'tax_return_id' => $returnId, 'created_sim_date' => $simDate]);
    }

    // Marks an owned unread notice as read.
    public function markReadOwned(int $noticeId, int $profileId): bool
    {
        return $this->execute('UPDATE "notices" SET status = ? WHERE id = ? AND profile_id = ? AND status = ?', ['read', $noticeId, $profileId, 'unread']) > 0;
    }

    // Resolves an open notice after its return is fully paid.
    public function resolveForReturn(int $profileId, int $returnId, string $simDate): void
    {
        $this->execute('UPDATE "notices" SET status = ?, resolved_sim_date = ? WHERE profile_id = ? AND tax_return_id = ? AND status IN (?, ?)', ['resolved', $simDate, $profileId, $returnId, 'unread', 'read']);
    }
}
