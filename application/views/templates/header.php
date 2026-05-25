<!DOCTYPE html>
<html lang="th" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= isset($page_title) ? esc($page_title) . ' — HyperShorts' : 'HyperShorts' ?></title>

  <!-- Bootstrap 5.3 -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <!-- SweetAlert2 -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
  <!-- Custom -->
  <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
</head>
<body>

<?php if (isset($user)): ?>
<!-- Navbar — shown only when logged in -->
<nav class="navbar navbar-expand-lg hs-navbar sticky-top">
  <div class="container-fluid px-4">

    <!-- Brand -->
    <a class="navbar-brand d-flex align-items-center gap-2 text-decoration-none" href="<?= base_url('dashboard') ?>">
      <div class="hs-logo-icon">▶</div>
      <span class="fw-black fs-5 text-white">HyperShorts</span>
    </a>

    <!-- Right side -->
    <div class="d-flex align-items-center gap-2 ms-auto">
      <a href="<?= base_url('upload') ?>" class="btn btn-hs-primary btn-sm d-none d-md-inline-flex align-items-center gap-1">
        <i class="bi bi-plus-lg"></i>
        <span>อัปโหลดคลิปใหม่</span>
      </a>
      <a href="<?= base_url('upload') ?>" class="btn btn-hs-primary btn-sm d-md-none">
        <i class="bi bi-plus-lg"></i>
      </a>

      <!-- User dropdown -->
      <div class="dropdown">
        <button class="btn hs-avatar rounded-circle p-0 border-0"
                data-bs-toggle="dropdown"
                aria-expanded="false"
                style="width:36px;height:36px;font-weight:800;font-size:14px;">
          <?= strtoupper(mb_substr($user['name'], 0, 1, 'UTF-8')) ?>
        </button>
        <ul class="dropdown-menu dropdown-menu-end" style="background:#1a1a2e;border:1px solid #1e1e35;min-width:200px;">
          <li>
            <span class="dropdown-item-text text-white fw-semibold"><?= esc($user['name']) ?></span>
          </li>
          <li>
            <span class="dropdown-item-text text-muted small"><?= esc($user['email']) ?></span>
          </li>
          <?php if (!empty($user['shop_name'])): ?>
          <li>
            <span class="dropdown-item-text text-muted small">
              <i class="bi bi-shop me-1"></i><?= esc($user['shop_name']) ?>
            </span>
          </li>
          <?php endif; ?>
          <li><hr class="dropdown-divider" style="border-color:#1e1e35;"></li>
          <li>
            <span class="dropdown-item-text text-muted small">
              <i class="bi bi-film me-1"></i>
              โควต้า: <?= (int)$user['quota_used'] ?>/<?= (int)$user['quota_limit'] ?>
            </span>
          </li>
          <li><hr class="dropdown-divider" style="border-color:#1e1e35;"></li>
          <li>
            <a class="dropdown-item text-danger" href="<?= base_url('logout') ?>">
              <i class="bi bi-box-arrow-right me-2"></i>ออกจากระบบ
            </a>
          </li>
        </ul>
      </div>
    </div>

  </div>
</nav>
<?php endif; ?>
