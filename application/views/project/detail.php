<div class="container py-4"
     x-data='projectDetail(<?= json_encode($project, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP) ?>, <?= json_encode($exports, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP) ?>)'
     x-init="init()">

  <!-- Breadcrumb -->
  <nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb mb-0" style="--bs-breadcrumb-divider-color:#4b5563;">
      <li class="breadcrumb-item">
        <a href="<?= base_url('dashboard') ?>" class="text-decoration-none" style="color:var(--hs-purple-l)">
          <i class="bi bi-house me-1"></i>Dashboard
        </a>
      </li>
      <li class="breadcrumb-item active text-white" aria-current="page" x-text="project.title"></li>
    </ol>
  </nav>

  <!-- Project header -->
  <div class="d-flex align-items-start justify-content-between gap-3 mb-4 flex-wrap">
    <div>
      <div class="d-flex align-items-center gap-3 flex-wrap">
        <h4 class="fw-bold text-white mb-0" x-text="project.title"></h4>
        <span class="badge rounded-2 px-2 py-1"
              :class="'badge-' + project.status"
              x-text="statusLabel(project.status)"
              style="font-size:.8rem;"></span>
      </div>
      <p class="text-muted small mt-1 mb-0">
        <i class="bi bi-calendar3 me-1"></i>
        สร้างเมื่อ <span x-text="fmtDate(project.created_at)"></span>
      </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <a href="<?= base_url('upload') ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-plus me-1"></i>คลิปใหม่
      </a>
      <button class="btn btn-sm btn-outline-danger"
              @click="confirmDelete()">
        <i class="bi bi-trash me-1"></i>ลบโปรเจกต์
      </button>
    </div>
  </div>

  <div class="row g-4">

    <!-- ═══════════════════════════════════════════════════════
         Left Column — Video Player + Info
    ══════════════════════════════════════════════════════════ -->
    <div class="col-lg-5">

      <!-- Video card -->
      <div class="card hs-card mb-3">
        <div class="card-body p-0">

          <!-- Video player -->
          <div class="rounded-top overflow-hidden" style="background:#000;min-height:200px;">
            <template x-if="project.merged_url">
              <video :src="project.merged_url" controls class="w-100" style="display:block;max-height:360px;"></video>
            </template>
            <template x-if="!project.merged_url && project.video_url">
              <video :src="project.video_url" controls class="w-100" style="display:block;max-height:360px;"></video>
            </template>
            <template x-if="!project.merged_url && !project.video_url">
              <div class="d-flex align-items-center justify-content-center" style="height:200px;background:#0d0d1a;">
                <i class="bi bi-film" style="font-size:3rem;color:#2a2a45;"></i>
              </div>
            </template>
          </div>

          <!-- Version indicator -->
          <div class="d-flex p-2 gap-1" style="border-bottom:1px solid #1e1e35;">
            <button class="btn btn-sm flex-fill"
                    :class="videoMode==='merged' ? 'btn-hs-primary' : ''"
                    :style="videoMode!=='merged' ? 'background:#0d0d1a;color:#6b7280;' : ''"
                    x-show="project.merged_url"
                    @click="videoMode='merged'">
              <i class="bi bi-intersect me-1"></i>พร้อมเสียง
            </button>
            <button class="btn btn-sm flex-fill"
                    :class="videoMode==='original' ? 'btn-hs-primary' : ''"
                    :style="videoMode!=='original' ? 'background:#0d0d1a;color:#6b7280;' : ''"
                    @click="videoMode='original'">
              <i class="bi bi-film me-1"></i>ต้นฉบับ
            </button>
          </div>

          <!-- Project info -->
          <div class="p-3">
            <table class="w-100" style="font-size:.875rem;">
              <tr style="border-bottom:1px solid #1a1a2e;">
                <td class="text-muted py-2 pe-3">ชื่อไฟล์</td>
                <td class="text-white py-2 text-end text-truncate" style="max-width:140px;" x-text="project.original_name || '–'"></td>
              </tr>
              <tr style="border-bottom:1px solid #1a1a2e;">
                <td class="text-muted py-2 pe-3">ความยาว</td>
                <td class="text-white py-2 text-end" x-text="fmtDur(project.video_duration)"></td>
              </tr>
              <tr style="border-bottom:1px solid #1a1a2e;">
                <td class="text-muted py-2 pe-3">ความละเอียด</td>
                <td class="text-white py-2 text-end" x-text="(project.video_width || '?') + ' × ' + (project.video_height || '?')"></td>
              </tr>
              <tr style="border-bottom:1px solid #1a1a2e;">
                <td class="text-muted py-2 pe-3">เสียงพากย์</td>
                <td class="text-white py-2 text-end" x-text="voices[project.voice_id] || project.voice_id || '–'"></td>
              </tr>
              <tr>
                <td class="text-muted py-2 pe-3">ความเร็วเสียง</td>
                <td class="text-white py-2 text-end" x-text="project.voice_rate || '+0%'"></td>
              </tr>
            </table>
          </div>

          <!-- Audio player -->
          <div class="px-3 pb-3" x-show="project.audio_url">
            <p class="text-muted small mb-2"><i class="bi bi-music-note-beamed me-1"></i>เสียงพากย์</p>
            <audio :src="project.audio_url" controls class="w-100" style="border-radius:8px;"></audio>
          </div>

        </div>
      </div>

      <!-- Script card -->
      <div class="card hs-card">
        <div class="card-body p-3">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <h6 class="fw-bold text-white mb-0">
              <i class="bi bi-file-text me-2" style="color:var(--hs-purple-l)"></i>สคริปต์พากย์เสียง
            </h6>
            <button class="btn btn-sm"
                    style="background:#1e1e35;color:#a78bfa;"
                    @click="editingScript = !editingScript">
              <i :class="editingScript ? 'bi-x' : 'bi-pencil'" class="bi me-1"></i>
              <span x-text="editingScript ? 'ยกเลิก' : 'แก้ไข'"></span>
            </button>
          </div>

          <!-- Display mode -->
          <div x-show="!editingScript">
            <p class="text-white mb-0"
               style="font-size:.9rem;line-height:1.7;white-space:pre-wrap;"
               x-text="project.script || 'ยังไม่มีสคริปต์'"></p>
          </div>

          <!-- Edit mode -->
          <div x-show="editingScript">
            <textarea class="form-control hs-textarea mb-3"
                      x-model="editScript"
                      rows="6"
                      style="font-size:.875rem;line-height:1.7;"></textarea>
            <div class="d-flex gap-2">
              <button class="btn btn-sm btn-hs-primary"
                      @click="saveScript()"
                      :disabled="savingScript">
                <span x-show="!savingScript"><i class="bi bi-check-lg me-1"></i>บันทึก</span>
                <span x-show="savingScript"><span class="spinner-border spinner-border-sm me-1"></span>บันทึก...</span>
              </button>
              <button class="btn btn-sm btn-outline-secondary"
                      @click="editingScript = false">ยกเลิก</button>
            </div>
          </div>
        </div>
      </div>

    </div>

    <!-- ═══════════════════════════════════════════════════════
         Right Column — Export Panel + Downloads
    ══════════════════════════════════════════════════════════ -->
    <div class="col-lg-7">

      <!-- Export card -->
      <div class="card hs-card mb-4">
        <div class="card-body p-4">
          <h5 class="fw-bold text-white mb-1">
            <i class="bi bi-share me-2" style="color:var(--hs-purple-l)"></i>Export สำหรับโซเชียลมีเดีย
          </h5>
          <p class="text-muted small mb-4">เลือกแพลตฟอร์มที่ต้องการ export</p>

          <!-- Platform grid -->
          <div class="row g-2 mb-3" x-show="!exporting">
            <template x-for="p in platformDefs" :key="p.id">
              <div class="col-6 col-sm-4">
                <div class="hs-platform-card"
                     :class="{ 'selected': selectedPlatforms.includes(p.id) }"
                     @click="togglePlatform(p.id)">
                  <div class="d-flex align-items-center gap-2">
                    <span style="font-size:1.2rem;" x-text="p.icon"></span>
                    <div class="flex-grow-1 overflow-hidden">
                      <p class="text-white fw-semibold mb-0 text-truncate" style="font-size:.8rem;" x-text="p.label"></p>
                      <p class="text-muted mb-0" style="font-size:.65rem;" x-text="p.res"></p>
                    </div>
                    <i x-show="selectedPlatforms.includes(p.id)"
                       class="bi bi-check-circle-fill flex-shrink-0"
                       style="color:var(--hs-purple-l);font-size:.9rem;"></i>
                  </div>
                </div>
              </div>
            </template>
          </div>

          <!-- Select all / clear -->
          <div class="d-flex gap-2 mb-4" x-show="!exporting">
            <button class="btn btn-sm"
                    style="background:#1e1e35;color:#a78bfa;"
                    @click="selectedPlatforms = platformDefs.map(p=>p.id)">
              เลือกทั้งหมด
            </button>
            <button class="btn btn-sm"
                    style="background:#1e1e35;color:#6b7280;"
                    @click="selectedPlatforms = []">
              ล้าง
            </button>
          </div>

          <!-- Exporting indicator -->
          <div x-show="exporting" class="text-center py-3 mb-3">
            <div class="spinner-border mb-2" style="color:var(--hs-purple-l);"></div>
            <p class="text-muted small mb-0">กำลัง Export กรุณารอสักครู่...</p>
          </div>

          <!-- Export button -->
          <button class="btn btn-hs-yellow w-100 py-2 fw-semibold"
                  @click="doExport()"
                  :disabled="exporting || selectedPlatforms.length === 0">
            <span x-show="!exporting">
              <i class="bi bi-cloud-upload me-2"></i>
              Export <span x-text="selectedPlatforms.length"></span> แพลตฟอร์ม
            </span>
            <span x-show="exporting">
              <span class="spinner-border spinner-border-sm me-2"></span>กำลัง Export...
            </span>
          </button>

        </div>
      </div>

      <!-- Downloads card -->
      <div class="card hs-card mb-4" x-show="allExports.length > 0">
        <div class="card-body p-4">
          <h6 class="fw-bold text-white mb-3">
            <i class="bi bi-download me-2" style="color:#22c55e"></i>ไฟล์ที่ Export แล้ว
          </h6>
          <div class="d-flex flex-column gap-2">
            <template x-for="exp in allExports" :key="exp.id">
              <div class="d-flex align-items-center justify-content-between p-3 rounded-3"
                   :style="exp.status === 'done'
                     ? 'background:#064e3b22;border:1px solid #04785744'
                     : 'background:#1e1e35;border:1px solid #2a2a45'">
                <div class="d-flex align-items-center gap-3">
                  <span style="font-size:1.3rem;" x-text="platformIcon(exp.platform)"></span>
                  <div>
                    <p class="text-white fw-semibold mb-0 small" x-text="platformLabel(exp.platform)"></p>
                    <p class="text-muted mb-0" style="font-size:.7rem;">
                      <span x-text="exp.width + '×' + exp.height"></span>
                      <span x-show="exp.file_size > 0"> · <span x-text="fmtBytes(exp.file_size)"></span></span>
                    </p>
                  </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                  <span class="badge"
                        :style="exp.status === 'done'
                          ? 'background:#064e3b;color:#34d399'
                          : exp.status === 'failed'
                            ? 'background:#7f1d1d;color:#fca5a5'
                            : 'background:#1e3a5f;color:#93c5fd'"
                        x-text="exp.status === 'done' ? 'พร้อม' : exp.status === 'failed' ? 'ล้มเหลว' : 'รอ'"
                        style="font-size:.7rem;"></span>
                  <a x-show="exp.status === 'done' && exp.download_url"
                     :href="exp.download_url"
                     download
                     class="btn btn-sm"
                     style="background:#065f46;color:#34d399;border:1px solid #047857;">
                    <i class="bi bi-download"></i>
                  </a>
                </div>
              </div>
            </template>
          </div>
        </div>
      </div>

      <!-- ═══════════════════════════════════════════════════════
           Subtitle Card
      ══════════════════════════════════════════════════════════ -->
      <div class="card hs-card mb-4">
        <div class="card-body p-4">

          <!-- Header -->
          <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
              <h5 class="fw-bold text-white mb-0">
                <i class="bi bi-chat-quote me-2" style="color:#a78bfa"></i>ตั้งค่า Subtitle
              </h5>
              <p class="text-muted small mb-0 mt-1">คำบรรยายใต้ภาพสำหรับ TikTok / Reels</p>
            </div>

            <!-- Toggle switch -->
            <div class="d-flex align-items-center gap-2">
              <span class="text-muted small" x-text="sub.enabled ? 'เปิด' : 'ปิด'"></span>
              <div class="form-check form-switch mb-0" style="transform:scale(1.3);transform-origin:right center;">
                <input class="form-check-input" type="checkbox"
                       x-model="sub.enabled"
                       @change="saveSubSettings()"
                       style="cursor:pointer;">
              </div>
            </div>
          </div>

          <!-- Body (only when enabled) -->
          <div x-show="sub.enabled" x-transition>

            <!-- Style presets -->
            <div class="mb-3">
              <p class="text-muted small mb-2">สไตล์ subtitle</p>
              <div class="d-flex gap-2 flex-wrap">
                <template x-for="p in subPresets" :key="p.id">
                  <button class="btn btn-sm"
                          :style="sub.style.preset === p.id
                            ? 'background:#4c1d95;color:#fff;border:1px solid #7c3aed;'
                            : 'background:#1e1e35;color:#9ca3af;border:1px solid #2a2a45;'"
                          @click="sub.style.preset = p.id; applyPreset(p.id); saveSubSettings()">
                    <span x-text="p.icon + ' ' + p.label"></span>
                  </button>
                </template>
              </div>
            </div>

            <!-- Preview strip -->
            <div class="rounded-2 mb-3 p-3 d-flex align-items-center justify-content-center"
                 style="min-height:80px;background:#000;position:relative;overflow:hidden;">
              <!-- Fake video bg -->
              <div style="position:absolute;inset:0;background:linear-gradient(135deg,#1a1a2e,#0d0d1a);opacity:.9;"></div>
              <!-- Subtitle preview -->
              <div :style="subPreviewStyle()" style="position:relative;z-index:1;text-align:center;max-width:90%;word-break:break-word;">
                ตัวอย่างข้อความ Subtitle
              </div>
            </div>

            <!-- Position -->
            <div class="mb-3">
              <p class="text-muted small mb-2">ตำแหน่ง</p>
              <div class="d-flex gap-2">
                <template x-for="pos in [{id:'top',label:'บน'},{id:'center',label:'กลาง'},{id:'bottom',label:'ล่าง'}]" :key="pos.id">
                  <button class="btn btn-sm flex-fill"
                          :style="sub.style.position === pos.id
                            ? 'background:#4c1d95;color:#fff;border:1px solid #7c3aed;'
                            : 'background:#1e1e35;color:#9ca3af;border:1px solid #2a2a45;'"
                          @click="sub.style.position = pos.id; saveSubSettings()">
                    <span x-text="pos.label"></span>
                  </button>
                </template>
              </div>
            </div>

            <!-- Font size -->
            <div class="mb-3">
              <div class="d-flex align-items-center justify-content-between mb-1">
                <p class="text-muted small mb-0">ขนาดตัวอักษร</p>
                <span class="badge" style="background:#1e1e35;color:#a78bfa;" x-text="sub.style.font_size + 'px'"></span>
              </div>
              <input type="range" class="form-range" min="28" max="72" step="4"
                     x-model.number="sub.style.font_size"
                     @change="saveSubSettings()"
                     style="accent-color:#7c3aed;">
              <div class="d-flex justify-content-between">
                <span class="text-muted" style="font-size:.7rem;">เล็ก</span>
                <span class="text-muted" style="font-size:.7rem;">ใหญ่</span>
              </div>
            </div>

            <!-- Colors row -->
            <div class="row g-3 mb-3">
              <div class="col-6">
                <p class="text-muted small mb-1">สีตัวอักษร</p>
                <div class="d-flex align-items-center gap-2">
                  <input type="color" x-model="sub.style.font_color"
                         @change="saveSubSettings()"
                         style="width:36px;height:36px;border:none;border-radius:6px;background:transparent;cursor:pointer;padding:2px;">
                  <code class="small" style="color:#9ca3af;" x-text="sub.style.font_color"></code>
                </div>
              </div>
              <div class="col-6">
                <p class="text-muted small mb-1">สีเส้นขอบ</p>
                <div class="d-flex align-items-center gap-2">
                  <input type="color" x-model="sub.style.stroke_color"
                         @change="saveSubSettings()"
                         style="width:36px;height:36px;border:none;border-radius:6px;background:transparent;cursor:pointer;padding:2px;">
                  <code class="small" style="color:#9ca3af;" x-text="sub.style.stroke_color"></code>
                </div>
              </div>
            </div>

            <!-- Background box toggle -->
            <div class="d-flex align-items-center justify-content-between mb-4 p-2 rounded-2"
                 style="background:#1e1e35;">
              <div>
                <p class="text-white small mb-0 fw-semibold">พื้นหลัง</p>
                <p class="text-muted mb-0" style="font-size:.75rem;">เพิ่มกล่องสีดำใต้ข้อความ</p>
              </div>
              <div class="d-flex align-items-center gap-2">
                <span class="text-muted small" x-text="sub.style.bg_enabled ? 'เปิด' : 'ปิด'"></span>
                <div class="form-check form-switch mb-0">
                  <input class="form-check-input" type="checkbox"
                         x-model="sub.style.bg_enabled"
                         @change="saveSubSettings()"
                         style="cursor:pointer;">
                </div>
              </div>
            </div>

            <!-- Generate + Download buttons -->
            <div class="d-flex gap-2 mb-2">
              <button class="btn btn-sm flex-fill btn-hs-primary"
                      @click="generateSRT()"
                      :disabled="subGenerating || !project.audio_path">
                <span x-show="!subGenerating"><i class="bi bi-magic me-1"></i>สร้าง Subtitle</span>
                <span x-show="subGenerating"><span class="spinner-border spinner-border-sm me-1"></span>กำลังสร้าง...</span>
              </button>
            </div>

            <!-- Download chips -->
            <div class="d-flex gap-2 flex-wrap" x-show="project.srt_url || project.ass_url">
              <a x-show="project.srt_url"
                 :href="project.srt_url"
                 download
                 class="btn btn-sm"
                 style="background:#064e3b;color:#34d399;border:1px solid #047857;font-size:.8rem;">
                <i class="bi bi-download me-1"></i>.srt
                <span class="text-muted ms-1" style="font-size:.7rem;">CapCut / Premiere</span>
              </a>
              <a x-show="project.ass_url"
                 :href="project.ass_url"
                 download
                 class="btn btn-sm"
                 style="background:#1e3a5f;color:#93c5fd;border:1px solid #1e40af;font-size:.8rem;">
                <i class="bi bi-download me-1"></i>.ass
                <span class="text-muted ms-1" style="font-size:.7rem;">DaVinci / AegiSub</span>
              </a>
            </div>

            <!-- Status note -->
            <p class="text-muted mt-2 mb-0" style="font-size:.75rem;" x-show="project.srt_url || project.ass_url">
              <i class="bi bi-check-circle text-success me-1"></i>
              Subtitle พร้อมแล้ว ·
              <span x-text="subPresets.find(p=>p.id===sub.style.preset)?.icon + ' ' + subPresets.find(p=>p.id===sub.style.preset)?.label || sub.style.preset"></span>
              style · เปลี่ยน style แล้วกด สร้างใหม่
            </p>
            <p class="text-muted mt-1 mb-0" style="font-size:.75rem;" x-show="!project.srt_url && !project.ass_url">
              <i class="bi bi-info-circle me-1"></i>เลือก style แล้วกด "สร้าง Subtitle" เพื่อ export ไฟล์
            </p>

          </div><!-- /enabled body -->

          <!-- When disabled -->
          <div x-show="!sub.enabled" class="text-center py-2">
            <p class="text-muted small mb-0">
              <i class="bi bi-toggle-off me-1"></i>เปิดใช้งานเพื่อเพิ่มคำบรรยายใต้วิดีโอ
            </p>
          </div>

        </div>
      </div>

      <!-- Continue wizard card (if project not finished) -->
      <div class="card hs-card" x-show="['uploaded','analyzed','tts_done'].includes(project.status)">
        <div class="card-body p-4">
          <h6 class="fw-bold text-white mb-2">
            <i class="bi bi-arrow-right-circle me-2" style="color:#fbbf24"></i>ยังดำเนินการไม่เสร็จ
          </h6>
          <p class="text-muted small mb-3">
            โปรเจกต์นี้อยู่ในสถานะ "<span x-text="statusLabel(project.status)" style="color:var(--hs-purple-l)"></span>"
            กลับไปดำเนินการต่อที่ Wizard
          </p>
          <a href="<?= base_url('upload') ?>" class="btn btn-hs-primary btn-sm">
            <i class="bi bi-magic me-2"></i>ดำเนินการต่อ
          </a>
        </div>
      </div>

    </div>

  </div><!-- /row -->

</div><!-- /container -->

<script>
function projectDetail(initialProject, initialExports) {

  // ── Subtitle default style (matches tiktok_bold ASS preset) ────────────
  const DEFAULT_STYLE = {
    preset:       'tiktok_bold',
    position:     'bottom',
    font_size:    64,
    font_color:   '#ffffff',
    stroke_color: '#000000',
    stroke_width: 4,
    bg_enabled:   false,
    bg_color:     '#000000',
    bg_opacity:   0,
  };

  return {
    project:    initialProject,
    allExports: initialExports || [],

    videoMode:     'merged',
    editingScript: false,
    editScript:    '',
    savingScript:  false,

    selectedPlatforms: ['tiktok', 'ytshorts', 'reels'],
    exporting:    false,

    // ── Subtitle state ────────────────────────────────────────────────────
    sub: {
      enabled: !!initialProject.subtitle_enabled,
      style:   Object.assign({}, DEFAULT_STYLE, initialProject.subtitle_style || {}),
    },
    subGenerating: false,
    subPresets: [
      { id:'hormozi',     icon:'🏆', label:'Hormozi',     desc:'ขาว Bold stroke ดำหนา — viral ที่สุด' },
      { id:'tiktok_bold', icon:'🔥', label:'TikTok Bold', desc:'ขาว Bold standard Thai seller' },
      { id:'yellow_pop',  icon:'💛', label:'Yellow Pop',  desc:'เหลืองสด stroke ดำ Gen Z hype' },
      { id:'box',         icon:'⬛', label:'Box',         desc:'ขาวบนกล่องดำ readable ทุก BG' },
      { id:'karaoke',     icon:'🎵', label:'Karaoke',     desc:'highlight เหลือง ใน .ass file' },
    ],

    platformDefs: [
      { id: 'tiktok',   label: 'TikTok',          icon: '🎵', res: '9:16 · 1080×1920' },
      { id: 'ytshorts', label: 'YT Shorts',        icon: '▶️', res: '9:16 · 1080×1920' },
      { id: 'reels',    label: 'Instagram Reels',  icon: '📷', res: '9:16 · 1080×1920' },
      { id: 'fbreels',  label: 'Facebook Reels',   icon: '📘', res: '9:16 · 1080×1920' },
      { id: 'fbfeed',   label: 'Facebook Feed',    icon: '👍', res: '4:5 · 1080×1350' },
      { id: 'youtube',  label: 'YouTube',          icon: '📺', res: '16:9 · 1920×1080' },
      { id: 'square',   label: 'Square',           icon: '⬜', res: '1:1 · 1080×1080' },
    ],

    voices: {
      'th-TH-PremwadeeNeural':    'อาชรา (หญิง)',
      'th-TH-NiwatNeural':     'นิวัตน์ (ชาย)',
      'th-TH-PremwadeeNeural': 'เปรมวดี (หญิง)',
    },

    init() {
      this.editScript = this.project.script || '';
    },

    // ── Subtitle helpers ──────────────────────────────────────────────────

    applyPreset(id) {
      // Specs derived from Thai TikTok viral research — match ASS_PRESETS in tts.py
      const presets = {
        hormozi:     { font_size:72, font_color:'#ffffff', stroke_color:'#000000', stroke_width:5, bg_enabled:false, bg_opacity:0,  position:'bottom' },
        tiktok_bold: { font_size:64, font_color:'#ffffff', stroke_color:'#000000', stroke_width:4, bg_enabled:false, bg_opacity:0,  position:'bottom' },
        yellow_pop:  { font_size:68, font_color:'#ffe500', stroke_color:'#000000', stroke_width:4, bg_enabled:false, bg_opacity:0,  position:'bottom' },
        box:         { font_size:56, font_color:'#ffffff', stroke_color:'#000000', stroke_width:1, bg_enabled:true,  bg_opacity:80, position:'bottom' },
        karaoke:     { font_size:64, font_color:'#ffe500', stroke_color:'#000000', stroke_width:4, bg_enabled:false, bg_opacity:0,  position:'bottom' },
      };
      if (presets[id]) Object.assign(this.sub.style, presets[id], { preset: id });
    },

    subPreviewStyle() {
      const s = this.sub.style;
      const shadow = `${s.stroke_color} ${s.stroke_width}px ${s.stroke_width}px 0,`
                   + `${s.stroke_color} -${s.stroke_width}px -${s.stroke_width}px 0,`
                   + `${s.stroke_color} ${s.stroke_width}px -${s.stroke_width}px 0,`
                   + `${s.stroke_color} -${s.stroke_width}px ${s.stroke_width}px 0`;
      const bg = s.bg_enabled
        ? `rgba(0,0,0,${s.bg_opacity/100}) 0px 2px 8px 8px`
        : 'none';
      return {
        color:      s.font_color,
        fontSize:   s.font_size + 'px',
        fontWeight: 'bold',
        lineHeight: '1.3',
        textShadow: shadow,
        background: s.bg_enabled
          ? `rgba(0,0,0,${s.bg_opacity/100})`
          : 'transparent',
        padding:     s.bg_enabled ? '4px 12px' : '0',
        borderRadius: s.bg_enabled ? '4px' : '0',
      };
    },

    async saveSubSettings() {
      try {
        await axios.post('/ai-voice/api/subtitle/settings', {
          project_id:       this.project.id,
          subtitle_enabled: this.sub.enabled,
          subtitle_style:   this.sub.style,
        });
      } catch (e) {
        // silent — settings save failure is non-critical
      }
    },

    async generateSRT() {
      this.subGenerating = true;
      try {
        const r = await axios.post('/ai-voice/api/subtitle/generate', {
          project_id: this.project.id,
        });
        if (r.data.success) {
          this.project.srt_url = r.data.data.srt_url || null;
          this.project.ass_url = r.data.data.ass_url || null;
          const preset = this.subPresets.find(p => p.id === r.data.data.sub_preset);
          showToast('success', 'สร้าง Subtitle สำเร็จ',
            (preset ? preset.icon + ' ' + preset.label + ' — ' : '') + 'ดาวน์โหลดไฟล์ได้แล้ว');
        } else {
          showToast('error', 'สร้าง Subtitle ล้มเหลว', r.data.message || '');
        }
      } catch (e) {
        showToast('error', 'เกิดข้อผิดพลาด', e.response?.data?.message || e.message);
      }
      this.subGenerating = false;
    },

    platformIcon(id) {
      return this.platformDefs.find(p => p.id === id)?.icon || '📁';
    },
    platformLabel(id) {
      return this.platformDefs.find(p => p.id === id)?.label || id;
    },

    togglePlatform(id) {
      const idx = this.selectedPlatforms.indexOf(id);
      if (idx >= 0) this.selectedPlatforms.splice(idx, 1);
      else           this.selectedPlatforms.push(id);
    },

    async saveScript() {
      this.savingScript = true;
      try {
        const r = await axios.post('/ai-voice/api/projects/update', {
          project_id: this.project.id,
          script:     this.editScript,
        });
        if (r.data.success) {
          this.project.script = this.editScript;
          this.editingScript  = false;
          showToast('success', 'บันทึกสคริปต์แล้ว');
        } else {
          showToast('error', 'บันทึกล้มเหลว', r.data.message);
        }
      } catch (e) {
        showToast('error', 'เกิดข้อผิดพลาด', e.message);
      }
      this.savingScript = false;
    },

    async doExport() {
      if (!this.selectedPlatforms.length) return;
      this.exporting = true;
      try {
        const r = await axios.post('/ai-voice/api/export', {
          project_id: this.project.id,
          platforms:  this.selectedPlatforms,
        });
        if (r.data.success) {
          // Merge into allExports
          for (const exp of r.data.data.exports) {
            const existing = this.allExports.findIndex(e => e.platform === exp.platform);
            const mapped = {
              platform:     exp.platform,
              status:       exp.status,
              width:        exp.width,
              height:       exp.height,
              file_size:    exp.file_size,
              download_url: exp.download_url,
            };
            if (existing >= 0) this.allExports.splice(existing, 1, { ...this.allExports[existing], ...mapped });
            else                this.allExports.push(mapped);
          }
          const doneCount = r.data.data.exports.filter(e => e.status === 'done').length;
          showToast('success', `Export สำเร็จ ${doneCount}/${r.data.data.exports.length} แพลตฟอร์ม`);
          if (doneCount > 0) this.project.status = 'exported';
        } else {
          showToast('error', 'Export ล้มเหลว', r.data.message);
        }
      } catch (e) {
        showToast('error', 'เกิดข้อผิดพลาด', e.message);
      }
      this.exporting = false;
    },

    async confirmDelete() {
      // Ask for confirmation — use SweetAlert2 if available, native confirm as fallback
      let confirmed = false;
      try {
        const result = await Swal.fire({
          title:               'ลบโปรเจกต์?',
          html:                `<p style="color:#94a3b8">คลิป "<strong style="color:#e2e8f0">${this.project.title}</strong>" และไฟล์ทั้งหมดจะถูกลบถาวร</p>`,
          icon:                'warning',
          background:          '#13131f',
          color:               '#e2e8f0',
          showCancelButton:    true,
          confirmButtonText:   'ลบถาวร',
          cancelButtonText:    'ยกเลิก',
          confirmButtonColor:  '#ef4444',
          cancelButtonColor:   '#374151',
        });
        confirmed = result.isConfirmed;
      } catch (_) {
        // SweetAlert2 not available — fall back to native dialog
        confirmed = window.confirm(`ลบโปรเจกต์ "${this.project.title}" และไฟล์ทั้งหมดถาวร?\n\nกด OK เพื่อยืนยัน`);
      }

      if (!confirmed) return;

      try {
        const r = await axios.post('/ai-voice/api/projects/delete', {
          project_id: this.project.id,
        });
        if (r.data.success) {
          showToast('success', 'ลบเรียบร้อยแล้ว');
          setTimeout(() => { window.location.href = '/ai-voice/dashboard'; }, 1000);
        } else {
          showToast('error', 'ลบล้มเหลว', r.data.message || 'กรุณาลองอีกครั้ง');
        }
      } catch (e) {
        const msg = e.response?.data?.message || e.message || 'เกิดข้อผิดพลาดที่ไม่ทราบสาเหตุ';
        showToast('error', 'ลบโปรเจกต์ล้มเหลว', msg);
      }
    },
  };
}
</script>
