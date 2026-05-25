<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Export Model
 */
class Export_model extends CI_Model
{
    protected $table = 'exports';

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Get all exports for a project.
     *
     * @param int $project_id
     * @return array
     */
    public function get_by_project(int $project_id): array
    {
        $rows = $this->db
            ->where('project_id', $project_id)
            ->order_by('created_at', 'ASC')
            ->get($this->table)
            ->result_array();

        foreach ($rows as &$row) {
            $row = $this->add_url($row);
        }

        return $rows;
    }

    /**
     * Get a single export by ID.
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

        return $row ? $this->add_url($row) : null;
    }

    /**
     * Get a specific export by project and platform.
     *
     * @param int    $project_id
     * @param string $platform
     * @return array|null
     */
    public function get_by_platform(int $project_id, string $platform): ?array
    {
        $row = $this->db
            ->where('project_id', $project_id)
            ->where('platform', $platform)
            ->get($this->table)
            ->row_array();

        return $row ? $this->add_url($row) : null;
    }

    /**
     * Insert or update an export record for a project+platform.
     *
     * @param int    $project_id
     * @param string $platform
     * @param array  $data
     * @return int   Export ID
     */
    public function upsert(int $project_id, string $platform, array $data): int
    {
        $existing = $this->get_by_platform($project_id, $platform);

        $payload = array_merge([
            'project_id'  => $project_id,
            'platform'    => $platform,
            'output_path' => null,
            'width'       => 1080,
            'height'      => 1920,
            'status'      => 'queued',
            'file_size'   => 0,
        ], $data);

        if ($existing) {
            $this->db
                ->where('id', $existing['id'])
                ->update($this->table, $payload);
            return (int)$existing['id'];
        }

        $this->db->insert($this->table, $payload);
        return (int)$this->db->insert_id();
    }

    /**
     * Update status and optional extra fields.
     *
     * @param int    $id
     * @param string $status   'queued'|'processing'|'done'|'failed'
     * @param array  $extra    Additional fields to update
     */
    public function update_status(int $id, string $status, array $extra = []): void
    {
        $data = array_merge(['status' => $status], $extra);
        $this->db
            ->where('id', $id)
            ->update($this->table, $data);
    }

    /**
     * Delete all exports for a project.
     *
     * @param int $project_id
     */
    public function delete_by_project(int $project_id): void
    {
        $this->db
            ->where('project_id', $project_id)
            ->delete($this->table);
    }

    /**
     * Add computed download_url field to an export row.
     *
     * @param array $row
     * @return array
     */
    protected function add_url(array $row): array
    {
        if (!empty($row['output_path']) && $row['status'] === 'done') {
            $row['download_url'] = base_url(
                'storage/exports/' . rawurlencode(basename($row['output_path']))
            );
        } else {
            $row['download_url'] = null;
        }
        return $row;
    }
}
