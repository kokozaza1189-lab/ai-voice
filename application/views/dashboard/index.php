<div class="container-fluid px-4 py-4" x-data="dashboard()" x-init="loadProjects()">

  <!-- Page Header -->
  <div class="d-flex align-items-center justify-content-between mb-4">
    <div>
      <h4 class="fw-bold text-white mb-1">
        สวัสดี, <span style="color:var(--hs-purple-l)"><?= esc($user['name']) ?></span> 👋
      </h4>
      <p class="text-muted small mb-0">จัดการคลิปสินค้าและเสียงพากย์ AI ของคุณ</p>
    </div>
    <a href="<?= base_url('upload') ?>" class="btn btn-hs-primary d-none d-md-inline-flex align-items-center gap-2">
      <i class="bi bi-plus-circle-fill"></i>อัปโหลดคลิปใหม่
    </a>
  </div>

  <!-- Stats Row -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
      <div class="hs-stat-card h-100">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <span class="text-muted small">คลิปทั้งหมด</span>
          <div class="rounded-2 p-2" style="background:rgba(124,58,237,.15)">
            <i class="bi bi-film" style="color:var(--hs-purple-l)"></i>
          </div>
        </div>
        <div class="fs-3 fw-black text-white" x-text="stats.total">–</div>
        <div class="text-muted small mt-1">คลิปสินค้า</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="hs-stat-card h-100">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <span class="text-muted small">Export แล้ว</span>
          <div class="rounded-2 p-2" style="background:rgba(34,197,94,.12)">
            <i class="bi bi-check-circle" style="color:#22c55e"></i>
          </div>
        </div>
        <div class="fs-3 fw-black text-white" x-text="stats.exported">–</div>
        <div class="text-muted small mt-1">พร้อมโพสต์</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="hs-stat-card h-100">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <span class="text-muted small">กำลังดำเนินการ</span>
          <div class="rounded-2 p-2" style="background:rgba(251,191,36,.12)">
            <i class="bi bi-hourglass-split" style="color:#fbbf24"></i>
          </div>
        </div>
        <div class="fs-3 fw-black text-white" x-text="stats.processing">–</div>
        <div class="text-muted small mt-1">รอ Export</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="hs-stat-card h-100">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <span class="text-muted small">โควต้าคงเหลือ</span>
          <div class="rounded-2 p-2" style="background:rgba(96,165,250,.12)">
            <i class="bi bi-lightning-charge" style="color:#60a5fa"></i>
          </div>
        </div>
        <div class="fs-3 fw-black text-white"><?= max(0, (int)$user['quota_limit'] - (int)$user['quota_used']) ?></div>
        <div class="text-muted small mt-1">จาก <?= (int)$user['quota_limit'] ?> คลิป</div>
      </div>
    </div>
  </div>

  <!-- Toolbar -->
  <div class="d-flex align-items-center justify-content-between mb-3 gap-2 flex-wrap">
    <div class="d-flex align-items-center gap-2">
      <h5 class="fw-bold text-white mb-0">
        <i class="bi bi-camera-video me-2" style="color:var(--hs-purple-l)"></i>คลิปสินค้าของคุณ
      </h5>
      <span class="badge rounded-pill px-2" style="background:#1e1e35;color:#a78bfa;font-size:.75rem;" x-text="projects.length + ' คลิป'"></span>
    </div>
    <div class="d-flex align-items-center gap-2">
      <!-- Search -->
      <div class="input-group input-group-sm" style="max-width:200px;">
        <span class="input-group-text" style="background:#13131f;border-color:#1e1e35;color:#6b7280;">
          <i class="bi bi-search"></i>
        </span>
        <input type="text" class="form-control hs-input" placeholder="ค้นหา..." x-model="searchQuery"
               style="border-left:none;">
      </div>
      <!-- View toggle -->
      <div class="btn-group btn-group-sm">
        <button @click="viewMode='grid'"
                :class="viewMode==='grid' ? 'btn-hs-primary' : 'btn-outline-secondary'"
                class="btn">
          <i class="bi bi-grid-3x3-gap"></i>
        </button>
        <button @click="viewMode='list'"
                :class="viewMode==='list' ? 'btn-hs-primary' : 'btn-outline-secondary'"
                class="btn">
          <i class="bi bi-list-ul"></i>
        </button>
      </div>
    </div>
  </div>

  <!-- Loading skeleton -->
  <div x-show="loading" class="row g-3">
    <template x-for="i in 8" :key="i">
      <div class="col-md-4 col-lg-3">
        <div class="card hs-card" style="height:220px;">
          <div class="card-body p-3">
            <div class="hs-skeleton" style="height:120px;border-radius:8px;margin-bottom:12px;"></div>
            <div class="hs-skeleton" style="height:14px;width:70%;border-radius:4px;margin-bottom:8px;"></div>
            <div class="hs-skeleton" style="height:12px;width:50%;border-radius:4px;"></div>
          </div>
        </div>
      </div>
    </template>
  </div>

  <!-- Empty state -->
  <div x-show="!loading && filteredProjects.length === 0 && projects.length === 0"
       class="text-center py-5 my-4">
    <div class="mb-3" style="font-size:4rem;">🎬</div>
    <h5 class="text-white fw-bold mb-2">ยังไม่มีคลิปสินค้า</h5>
    <p class="text-muted mb-4">เริ่มต้นด้วยการอัปโหลดวิดีโอสินค้าแรกของคุณ</p>
    <a href="<?= base_url('upload') ?>" class="btn btn-hs-primary btn-lg">
      <i class="bi bi-plus-circle me-2"></i>อัปโหลดคลิปแรก
    </a>
  </div>

  <!-- No search results -->
  <div x-show="!loading && filteredProjects.length === 0 && projects.length > 0 && searchQuery"
       class="text-center py-4">
    <i class="bi bi-search text-muted" style="font-size:2rem;"></i>
    <p class="text-muted mt-2 mb-0">ไม่พบคลิปที่ตรงกับ "<span x-text="searchQuery" style="color:var(--hs-purple-l)"></span>"</p>
  </div>

  <!-- GRID VIEW -->
  <div x-show="!loading && viewMode === 'grid'" class="row g-3">
    <template x-for="p in filteredProjects" :key="p.id">
      <div class="col-md-4 col-lg-3">
        <div class="card hs-project-card h-100" style="cursor:pointer;" @click="goToProject(p.id)">

          <!-- Thumbnail -->
          <div class="position-relative" style="height:150px;overflow:hidden;border-radius:12px 12px 0 0;">
            <template x-if="p.thumbnail_url">
              <img :src="p.thumbnail_url" class="w-100 h-100" style="object-fit:cover;"
                   :alt="p.title" loading="lazy">
            </template>
            <template x-if="!p.thumbnail_url">
              <div class="w-100 h-100 d-flex align-items-center justify-content-center"
                   style="background:linear-gradient(135deg,#1a1a2e,#16213e);">
                <i class="bi bi-play-circle" style="font-size:2.5rem;color:#2a2a45;"></i>
              </div>
            </template>

            <!-- Duration badge -->
            <div class="position-absolute bottom-0 end-0 m-2">
              <span class="badge rounded-2 px-2"
                    style="background:rgba(0,0,0,.75);font-size:.7rem;"
                    x-text="fmtDur(p.video_duration)"></span>
            </div>

            <!-- Status badge -->
            <div class="position-absolute top-0 start-0 m-2">
              <span class="badge rounded-2 px-2"
                    :class="'badge-' + p.status"
                    style="font-size:.7rem;"
                    x-text="statusLabel(p.status)"></span>
            </div>
          </div>

          <div class="card-body p-3">
            <!-- Title -->
            <p class="text-white fw-semibold mb-1 text-truncate" x-text="p.title" style="font-size:.9rem;"></p>
            <!-- Date -->
            <p class="text-muted mb-2" style="font-size:.75rem;">
              <i class="bi bi-calendar3 me-1"></i>
              <span x-text="fmtDate(p.created_at)"></span>
            </p>

            <!-- Actions -->
            <div class="d-flex gap-1 mt-auto">
              <a :href="'/ai-voice/project/' + p.id"
                 class="btn btn-sm flex-fill"
                 style="background:#1e1e35;color:#a78bfa;font-size:.75rem;"
                 @click.stop>
                <i class="bi bi-pencil me-1"></i>แก้ไข
              </a>
              <button class="btn btn-sm"
                      style="background:#1e1e35;color:#f87171;font-size:.75rem;"
                      @click.stop="deleteProject(p.id, p.title)">
                <i class="bi bi-trash"></i>
              </button>
            </div>
          </div>

        </div>
      </div>
    </template>
  </div><!-- /grid -->

  <!-- LIST VIEW -->
  <div x-show="!loading && viewMode === 'list'" class="card hs-card">
    <div class="table-responsive">
      <table class="table table-dark mb-0" style="--bs-table-bg:transparent;">
        <thead>
          <tr style="border-bottom:1px solid #1e1e35;">
            <th style="color:#6b7280;font-weight:600;font-size:.8rem;padding:12px 16px;">คลิปสินค้า</th>
            <th style="color:#6b7280;font-weight:600;font-size:.8rem;padding:12px 16px;">สถานะ</th>
            <th style="color:#6b7280;font-weight:600;font-size:.8rem;padding:12px 16px;">ความยาว</th>
            <th style="color:#6b7280;font-weight:600;font-size:.8rem;padding:12px 16px;">วันที่</th>
            <th style="color:#6b7280;font-weight:600;font-size:.8rem;padding:12px 16px;text-align:right;">จัดการ</th>
          </tr>
        </thead>
        <tbody>
          <template x-for="p in filteredProjects" :key="p.id">
            <tr style="border-bottom:1px solid #1a1a2e;cursor:pointer;transition:background .15s;"
                @mouseenter="$el.style.background='#1a1a2e'"
                @mouseleave="$el.style.background='transparent'"
                @click="goToProject(p.id)">
              <td style="padding:12px 16px;">
                <div class="d-flex align-items-center gap-3">
                  <!-- Mini thumb -->
                  <div style="width:52px;height:36px;border-radius:6px;overflow:hidden;flex-shrink:0;background:#1e1e35;">
                    <template x-if="p.thumbnail_url">
                      <img :src="p.thumbnail_url" style="width:100%;height:100%;object-fit:cover;" :alt="p.title" loading="lazy">
                    </template>
                    <template x-if="!p.thumbnail_url">
                      <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-play-circle text-muted" style="font-size:.9rem;"></i>
                      </div>
                    </template>
                  </div>
                  <span class="text-white fw-semibold" x-text="p.title" style="font-size:.875rem;"></span>
                </div>
              </td>
              <td style="padding:12px 16px;">
                <span class="badge rounded-2 px-2"
                      :class="'badge-' + p.status"
                      x-text="statusLabel(p.status)"
                      style="font-size:.75rem;"></span>
              </td>
              <td style="padding:12px 16px;color:#94a3b8;font-size:.875rem;" x-text="fmtDur(p.video_duration)"></td>
              <td style="padding:12px 16px;color:#94a3b8;font-size:.875rem;" x-text="fmtDate(p.created_at)"></td>
              <td style="padding:12px 16px;text-align:right;">
                <div class="d-flex gap-1 justify-content-end">
                  <a :href="'/ai-voice/project/' + p.id"
                     class="btn btn-sm"
                     style="background:#1e1e35;color:#a78bfa;"
                     @click.stop>
                    <i class="bi bi-pencil"></i>
                  </a>
                  <button class="btn btn-sm"
                          style="background:#1e1e35;color:#f87171;"
                          @click.stop="deleteProject(p.id, p.title)">
                    <i class="bi bi-trash"></i>
                  </button>
                </div>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>
  </div><!-- /list -->

  <!-- Upload FAB (mobile) -->
  <a href="<?= base_url('upload') ?>"
     class="btn btn-hs-primary d-md-none position-fixed rounded-circle p-0 d-flex align-items-center justify-content-center"
     style="bottom:24px;right:24px;width:56px;height:56px;font-size:1.4rem;box-shadow:0 4px 20px rgba(124,58,237,.4);z-index:1000;">
    <i class="bi bi-plus-lg"></i>
  </a>

</div><!-- /container -->

<script>
function dashboard() {
  return {
    projects:    [],
    loading:     true,
    viewMode:    'grid',
    searchQuery: '',

    get filteredProjects() {
      if (!this.searchQuery) return this.projects;
      const q = this.searchQuery.toLowerCase();
      return this.projects.filter(p =>
        (p.title || '').toLowerCase().includes(q) ||
        (p.status || '').toLowerCase().includes(q)
      );
    },

    get stats() {
      const total      = this.projects.length;
      const exported   = this.projects.filter(p => p.status === 'exported').length;
      const processing = this.projects.filter(p => !['exported', 'failed'].includes(p.status)).length;
      return { total, exported, processing };
    },

    async loadProjects() {
      this.loading = true;
      try {
        const r = await axios.get('/ai-voice/api/projects');
        if (r.data.success) {
          this.projects = r.data.data.projects || [];
        } else {
          showToast('error', 'โหลดโปรเจกต์ล้มเหลว', r.data.message);
        }
      } catch (e) {
        if (e.response?.status !== 401) {
          showToast('error', 'เกิดข้อผิดพลาด', e.message);
        }
      }
      this.loading = false;
    },

    goToProject(id) {
      window.location.href = '/ai-voice/project/' + id;
    },

    async deleteProject(id, title) {
      const result = await Swal.fire({
        title: 'ลบโปรเจกต์?',
        html:  `<p class="text-muted mb-0">คลิป "<strong>${title}</strong>" จะถูกลบถาวร<br>ไฟล์ทั้งหมดจะหายไป</p>`,
        icon:  'warning',
        background:          '#13131f',
        color:               '#e2e8f0',
        showCancelButton:    true,
        confirmButtonText:   'ลบถาวร',
        cancelButtonText:    'ยกเลิก',
        confirmButtonColor:  '#ef4444',
        cancelButtonColor:   '#374151',
      });

      if (!result.isConfirmed) return;

      try {
        const r = await axios.post('/ai-voice/api/projects/delete', { project_id: id });
        if (r.data.success) {
          this.projects = this.projects.filter(p => p.id !== id);
          showToast('success', 'ลบเรียบร้อยแล้ว');
        } else {
          showToast('error', 'ลบล้มเหลว', r.data.message);
        }
      } catch (e) {
        showToast('error', 'เกิดข้อผิดพลาด', e.message);
      }
    },
  };
}
</script>
