<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Project Model
 */
class Project_model extends CI_Model
{
    protected $table = 'projects';

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Get paginated projects for a user, newest first.
     *
     * @param int $user_id
     * @param int $page
     * @param int $limit
     * @return array  ['projects' => [...], 'total' => int, 'page' => int, 'limit' => int]
     */
    public function get_by_user(int $user_id, int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;

        $total = $this->db
            ->where('user_id', $user_id)
            ->count_all_results($this->table);

        $projects = $this->db
            ->where('user_id', $user_id)
            ->order_by('created_at', 'DESC')
            ->limit($limit, $offset)
            ->get($this->table)
            ->result_array();

        foreach ($projects as &$p) {
            $p = $this->add_urls($p);
        }

        return [
            'projects' => $projects,
            'total'    => $total,
            'page'     => $page,
            'limit'    => $limit,
        ];
    }

    /**
     * Get a single project by ID (ensuring it belongs to the user).
     *
     * @param int $id
     * @param int $user_id  Pass 0 to skip user check (admin use only)
     * @return array|null
     */
    public function get_by_id(int $id, int $user_id = 0): ?array
    {
        $this->db->where('id', $id);
        if ($user_id > 0) {
            $this->db->where('user_id', $user_id);
        }

        $row = $this->db->get($this->table)->row_array();
        return $row ?: null;
    }

    /**
     * Create a new project.
     *
     * @param array $data
     * @return int  Inserted project ID
     */
    public function create(array $data): int
    {
        $insert = [
            'user_id'        => (int)$data['user_id'],
            'title'          => $data['title'],
            'status'         => $data['status'] ?? 'uploaded',
            'original_video' => $data['original_video'] ?? null,
            'original_name'  => $data['original_name'] ?? null,
            'video_duration' => (float)($data['video_duration'] ?? 0),
            'video_width'    => (int)($data['video_width'] ?? 0),
            'video_height'   => (int)($data['video_height'] ?? 0),
            'script'         => $data['script'] ?? null,
            'product_info'   => $data['product_info'] ?? null,
            'voice_id'       => $data['voice_id'] ?? 'th-TH-PremwadeeNeural',
            'voice_rate'     => $data['voice_rate'] ?? '+0%',
            'voice_pitch'    => $data['voice_pitch'] ?? '+0Hz',
            'audio_path'     => $data['audio_path'] ?? null,
            'merged_path'    => $data['merged_path'] ?? null,
            'thumbnail'      => $data['thumbnail'] ?? null,
        ];

        $this->db->insert($this->table, $insert);
        return (int)$this->db->insert_id();
    }

    /**
     * Update project fields.
     *
     * @param int   $id
     * @param array $data
     * @return bool
     */
    public function update(int $id, array $data): bool
    {
        return (bool)$this->db
            ->where('id', $id)
            ->update($this->table, $data);
    }

    /**
     * Delete project by ID.
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        return (bool)$this->db
            ->where('id', $id)
            ->delete($this->table);
    }

    /**
     * Add computed URL fields to a project array.
     * Resolves original_video, audio_path, merged_path, thumbnail to public URLs.
     *
     * @param array $p
     * @return array
     */
    public function add_urls(array $p): array
    {
        // Video URL
        if (!empty($p['original_video'])) {
            $p['video_url'] = base_url('storage/uploads/' . rawurlencode(basename($p['original_video'])));
        } else {
            $p['video_url'] = null;
        }

        // Audio URL
        if (!empty($p['audio_path'])) {
            $p['audio_url'] = base_url('storage/audio/' . rawurlencode(basename($p['audio_path'])));
        } else {
            $p['audio_url'] = null;
        }

        // Merged URL
        if (!empty($p['merged_path'])) {
            $p['merged_url'] = base_url('storage/merged/' . rawurlencode(basename($p['merged_path'])));
        } else {
            $p['merged_url'] = null;
        }

        // Thumbnail URL
        if (!empty($p['thumbnail'])) {
            $p['thumbnail_url'] = base_url('storage/thumbnails/' . rawurlencode(basename($p['thumbnail'])));
        } else {
            $p['thumbnail_url'] = null;
        }

        // SRT subtitle URL
        if (!empty($p['srt_path'])) {
            $p['srt_url'] = base_url('storage/subtitles/' . rawurlencode(basename($p['srt_path'])));
        } else {
            $p['srt_url'] = null;
        }

        // ASS styled subtitle URL
        if (!empty($p['ass_path'])) {
            $p['ass_url'] = base_url('storage/subtitles/' . rawurlencode(basename($p['ass_path'])));
        } else {
            $p['ass_url'] = null;
        }

        // Subtitle style (decode JSON if stored as string)
        if (!empty($p['subtitle_style']) && is_string($p['subtitle_style'])) {
            $decoded = json_decode($p['subtitle_style'], true);
            $p['subtitle_style'] = is_array($decoded) ? $decoded : null;
        }

        return $p;
    }

    /**
     * Count total projects for a user.
     *
     * @param int $user_id
     * @return int
     */
    public function count_by_user(int $user_id): int
    {
        return (int)$this->db
            ->where('user_id', $user_id)
            ->count_all_results($this->table);
    }

    /**
     * Count projects by status for a user.
     *
     * @param int    $user_id
     * @param string $status
     * @return int
     */
    public function count_by_status(int $user_id, string $status): int
    {
        return (int)$this->db
            ->where('user_id', $user_id)
            ->where('status', $status)
            ->count_all_results($this->table);
    }
}
