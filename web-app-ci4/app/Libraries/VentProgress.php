<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;

final class VentProgress
{
    public const OUTCOMES = ['Solved', 'Unsolved'];

    public function __construct(private BaseConnection $db)
    {
    }

    public function available(): bool
    {
        return $this->db->tableExists('vent_logs') && $this->db->fieldExists('student_update_read_at', 'vent_logs');
    }

    public function close(int $id, string $outcome, string $update): bool
    {
        $update = trim($update);
        if (!in_array($outcome, self::OUTCOMES, true) || $update === '' || mb_strlen($update) > 1000) {
            throw new \InvalidArgumentException('Choose a resolution and enter a student update of 1–1,000 characters.');
        }

        $saved = $this->db->table('vent_logs')
            ->where('id', $id)
            ->where('deleted_at', null)
            ->where('resolution_status', null)
            ->update([
                'status' => 'Reviewed',
                'resolution_status' => $outcome,
                'student_update' => bin2hex(\Config\Services::encrypter()->encrypt($update)),
                'student_update_read_at' => null,
                'updated_at' => ManilaTime::now(),
            ]);

        return $saved && $this->db->affectedRows() === 1;
    }

    private function studentEntries(int $studentId): BaseBuilder
    {
        return $this->db->table('vent_logs')->where('user_id', $studentId);
    }

    public function entries(int $studentId, int $before = 0): array
    {
        ManilaTime::syncDatabaseSession($this->db);
        $query = $this->studentEntries($studentId);
        if ($before > 0) {
            $query->where('id <', $before);
        }
        $rows = $query->select('id, created_at, status, resolution_status, student_update, student_update_read_at')
            ->orderBy('id', 'DESC')->limit(51)->get()->getResultArray();
        foreach ($rows as &$row) {
            if ($row['student_update'] === null) {
                continue;
            }
            try {
                $row['student_update'] = \Config\Services::encrypter()->decrypt(hex2bin($row['student_update']));
            } catch (\Throwable $e) {
                $row['student_update'] = null;
                log_message('error', 'Unable to decrypt student-facing vent update for entry {id}', ['id' => $row['id']]);
            }
        }
        unset($row);
        return $rows;
    }

    public function unreadCount(int $studentId): int
    {
        return $this->studentEntries($studentId)
            ->where('resolution_status !=', null)->where('student_update_read_at', null)->countAllResults();
    }

    public function markRead(int $studentId, int $id): void
    {
        $this->studentEntries($studentId)->where('id', $id)
            ->where('resolution_status !=', null)->where('student_update_read_at', null)
            ->update(['student_update_read_at' => ManilaTime::now()]);
    }
}
