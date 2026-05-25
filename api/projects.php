<?php
/**
 * HyperShorts — Projects CRUD API
 *
 * GET              → list all projects for user
 * GET ?id=X        → single project with exports
 * POST action=update  { project_id, script?, voice_id?, voice_rate? }
 * POST action=delete  { project_id }
 */
require_once __DIR__ . '/config.php';

$user   = authUser();
$method = $_SERVER['REQUEST_METHOD'];

// ── GET ────────────────────────────────────────────────────────────────────
if ($method === 'GET') {
    $id = (int)($_GET['id'] ?? 0);

    if ($id) {
        // Single project
        $stmt = db()->prepare(
            'SELECT p.*,
                    (SELECT COUNT(*) FROM exports e WHERE e.project_id = p.id) AS export_count
               FROM projects p
              WHERE p.id = ? AND p.user_id = ?'
        );
        $stmt->execute([$id, $user['id']]);
        $project = $stmt->fetch();
        if (!$project) {
            resp(false, 'Project not found', null, 404);
        }
        $project = addProjectUrls($project);

        // Load exports
        $stmt2 = db()->prepare(
            'SELECT * FROM exports WHERE project_id = ? ORDER BY created_at DESC'
        );
        $stmt2->execute([$id]);
        $exports = $stmt2->fetchAll();
        foreach ($exports as &$exp) {
            if ($exp['output_path']) {
                $exp['download_url'] = storageUrl('exports', $exp['output_path']);
            }
        }
        unset($exp);
        $project['exports'] = $exports;

        resp(true, '', $project);
    }

    // Project list
    $page  = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(50, max(1, (int)($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;

    $countStmt = db()->prepare('SELECT COUNT(*) FROM projects WHERE user_id = ?');
    $countStmt->execute([$user['id']]);
    $total = (int)$countStmt->fetchColumn();

    $stmt = db()->prepare(
        'SELECT p.*,
                (SELECT COUNT(*) FROM exports e WHERE e.project_id = p.id) AS export_count
           FROM projects p
          WHERE p.user_id = ?
          ORDER BY p.created_at DESC
          LIMIT ? OFFSET ?'
    );
    $stmt->execute([$user['id'], $limit, $offset]);
    $projects = $stmt->fetchAll();

    foreach ($projects as &$p) {
        $p = addProjectUrls($p);
    }
    unset($p);

    resp(true, '', [
        'projects'   => $projects,
        'total'      => $total,
        'page'       => $page,
        'limit'      => $limit,
        'pages'      => ceil($total / $limit),
    ]);
}

// ── POST ───────────────────────────────────────────────────────────────────
if ($method === 'POST') {
    $body   = json_decode(file_get_contents('php://input'), true) ?? [];
    $input  = array_merge($_POST, $body);
    $action = trim($input['action'] ?? '');

    // ── update ──────────────────────────────────────────────────────────
    if ($action === 'update') {
        $projectId = (int)($input['project_id'] ?? 0);
        if (!$projectId) {
            resp(false, 'project_id required', null, 400);
        }

        $stmt = db()->prepare('SELECT id FROM projects WHERE id = ? AND user_id = ?');
        $stmt->execute([$projectId, $user['id']]);
        if (!$stmt->fetch()) {
            resp(false, 'Project not found', null, 404);
        }

        $fields = [];
        $vals   = [];

        if (isset($input['script'])) {
            $fields[] = 'script = ?';
            $vals[]   = $input['script'];
        }
        if (isset($input['title'])) {
            $fields[] = 'title = ?';
            $vals[]   = trim($input['title']);
        }
        if (isset($input['voice_id'])) {
            $validVoices = ['th-TH-PremwadeeNeural', 'th-TH-NiwatNeural', 'th-TH-PremwadeeNeural'];
            $v = $input['voice_id'];
            if (!in_array($v, $validVoices, true)) {
                resp(false, 'Invalid voice_id', null, 400);
            }
            $fields[] = 'voice_id = ?';
            $vals[]   = $v;
            $fields[] = "status = 'analyzed'"; // reset to pre-TTS
        }
        if (isset($input['voice_rate'])) {
            $r = $input['voice_rate'];
            if (!preg_match('/^[+-]\d{1,3}%$/', $r)) {
                resp(false, 'Invalid voice_rate format (e.g. +10%, -5%)', null, 400);
            }
            $fields[] = 'voice_rate = ?';
            $vals[]   = $r;
        }

        if (empty($fields)) {
            resp(false, 'Nothing to update', null, 400);
        }

        $fields[] = 'updated_at = NOW()';
        $vals[]   = $projectId;

        db()->prepare(
            'UPDATE projects SET ' . implode(', ', $fields) . ' WHERE id = ?'
        )->execute($vals);

        resp(true, 'Project updated');
    }

    // ── delete ───────────────────────────────────────────────────────────
    if ($action === 'delete') {
        $projectId = (int)($input['project_id'] ?? 0);
        if (!$projectId) {
            resp(false, 'project_id required', null, 400);
        }

        $stmt = db()->prepare('SELECT * FROM projects WHERE id = ? AND user_id = ?');
        $stmt->execute([$projectId, $user['id']]);
        $project = $stmt->fetch();
        if (!$project) {
            resp(false, 'Project not found', null, 404);
        }

        // Delete physical files
        $filesToDelete = [];
        if ($project['original_video']) {
            $filesToDelete[] = STORAGE_PATH . 'uploads'    . DIRECTORY_SEPARATOR . $project['original_video'];
        }
        if ($project['audio_path']) {
            $filesToDelete[] = STORAGE_PATH . 'audio'      . DIRECTORY_SEPARATOR . $project['audio_path'];
        }
        if ($project['merged_path']) {
            $filesToDelete[] = STORAGE_PATH . 'merged'     . DIRECTORY_SEPARATOR . $project['merged_path'];
        }
        if ($project['thumbnail']) {
            $filesToDelete[] = STORAGE_PATH . 'thumbnails' . DIRECTORY_SEPARATOR . $project['thumbnail'];
        }

        // Delete export files
        $exportStmt = db()->prepare('SELECT output_path FROM exports WHERE project_id = ?');
        $exportStmt->execute([$projectId]);
        foreach ($exportStmt->fetchAll() as $exp) {
            if ($exp['output_path']) {
                $filesToDelete[] = STORAGE_PATH . 'exports' . DIRECTORY_SEPARATOR . $exp['output_path'];
            }
        }

        foreach ($filesToDelete as $f) {
            if (file_exists($f)) {
                @unlink($f);
            }
        }

        // Cascade delete via FK (exports are auto-deleted)
        db()->prepare('DELETE FROM projects WHERE id = ?')->execute([$projectId]);

        // Decrement quota
        db()->prepare('UPDATE users SET quota_used = GREATEST(0, quota_used - 1) WHERE id = ?')
            ->execute([$user['id']]);

        resp(true, 'Project deleted');
    }

    resp(false, 'Invalid action', null, 400);
}

resp(false, 'Method not allowed', null, 405);

// ── Helpers ────────────────────────────────────────────────────────────────
function addProjectUrls(array $p): array {
    if ($p['original_video']) {
        $p['video_url']     = storageUrl('uploads',    $p['original_video']);
    }
    if ($p['audio_path']) {
        $p['audio_url']     = storageUrl('audio',      $p['audio_path']);
    }
    if ($p['merged_path']) {
        $p['merged_url']    = storageUrl('merged',     $p['merged_path']);
    }
    if ($p['thumbnail']) {
        $p['thumbnail_url'] = storageUrl('thumbnails', $p['thumbnail']);
    }
    return $p;
}
