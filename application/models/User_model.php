<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * User Model
 */
class User_model extends CI_Model
{
    protected $table = 'users';

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Get user by email address.
     *
     * @param string $email
     * @return array|null
     */
    public function get_by_email(string $email): ?array
    {
        $row = $this->db
            ->where('email', $email)
            ->get($this->table)
            ->row_array();

        return $row ?: null;
    }

    /**
     * Get user by ID.
     *
     * @param int $id
     * @return array|null
     */
    public function get_by_id(int $id): ?array
    {
        $row = $this->db
            ->where('id', $id)
            ->get($this->table)
            ->row_array();

        return $row ?: null;
    }

    /**
     * Create a new user.
     *
     * @param array $data  Must include: email, password_hash, name
     * @return int         Inserted row ID, or 0 on failure
     */
    public function create(array $data): int
    {
        $insert = [
            'email'         => $data['email'],
            'password_hash' => $data['password_hash'],
            'name'          => $data['name'],
            'shop_name'     => $data['shop_name'] ?? '',
            'plan'          => $data['plan'] ?? 'free',
            'quota_used'    => 0,
            'quota_limit'   => 10,
        ];

        $this->db->insert($this->table, $insert);
        return (int)$this->db->insert_id();
    }

    /**
     * Update user fields.
     *
     * @param int   $id
     * @param array $data
     * @return bool
     */
    public function update(int $id, array $data): bool
    {
        return $this->db
            ->where('id', $id)
            ->update($this->table, $data);
    }

    /**
     * Increment quota_used by 1.
     *
     * @param int $id
     */
    public function increment_quota(int $id): void
    {
        $this->db->query(
            'UPDATE `' . $this->table . '` SET `quota_used` = `quota_used` + 1 WHERE `id` = ?',
            [(int)$id]
        );
    }

    /**
     * Decrement quota_used by 1 (min 0).
     *
     * @param int $id
     */
    public function decrement_quota(int $id): void
    {
        $this->db->query(
            'UPDATE `' . $this->table . '` SET `quota_used` = GREATEST(`quota_used` - 1, 0) WHERE `id` = ?',
            [(int)$id]
        );
    }

    /**
     * Check if email already exists.
     *
     * @param string $email
     * @return bool
     */
    public function email_exists(string $email): bool
    {
        return $this->db
            ->where('email', $email)
            ->count_all_results($this->table) > 0;
    }

    /**
     * Get public-safe user data (removes password_hash).
     *
     * @param int $id
     * @return array|null
     */
    public function get_public(int $id): ?array
    {
        $user = $this->get_by_id($id);
        if (!$user) return null;

        unset($user['password_hash']);
        return $user;
    }
}
