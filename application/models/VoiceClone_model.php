<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * VoiceClone Model
 * Per-user ElevenLabs voice clone management.
 */
class VoiceClone_model extends CI_Model
{
    protected $table = 'voice_clones';

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Create a new voice clone record (pending state).
     *
     * @param array $data
     * @return int  Inserted ID
     */
    public function create(array $data): int
    {
        $insert = [
            'user_id'     => (int)$data['user_id'],
            'name'        => $data['name'],
            'description' => $data['description'] ?? '',
            'sample_path' => $data['sample_path'] ?? null,
            'provider'    => $data['provider'] ?? 'elevenlabs',
            'status'      => 'pending',
        ];
        $this->db->insert($this->table, $insert);
        return (int)$this->db->insert_id();
    }

    /**
     * Update a voice clone record.
     *
     * @param int   $id
     * @param array $data
     * @return bool
     */
    public function update(int $id, array $data): bool
    {
        return (bool)$this->db->where('id', $id)->update($this->table, $data);
    }

    /**
     * Get all clones for a user (newest first).
     *
     * @param int $user_id
     * @return array
     */
    public function get_by_user(int $user_id): array
    {
        return $this->db
            ->where('user_id', $user_id)
            ->order_by('created_at', 'DESC')
            ->get($this->table)
            ->result_array();
    }

    /**
     * Get a single clone by ID, verifying it belongs to the user.
     *
     * @param int $id
     * @param int $user_id
     * @return array|null
     */
    public function get_by_id(int $id, int $user_id): ?array
    {
        $row = $this->db
            ->where('id', $id)
            ->where('user_id', $user_id)
            ->get($this->table)
            ->row_array();
        return $row ?: null;
    }

    /**
     * Delete a voice clone record.
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        return (bool)$this->db->where('id', $id)->delete($this->table);
    }

    /**
     * Count ready clones for a user.
     *
     * @param int $user_id
     * @return int
     */
    public function count_ready(int $user_id): int
    {
        return (int)$this->db
            ->where('user_id', $user_id)
            ->where('status', 'ready')
            ->count_all_results($this->table);
    }
}
