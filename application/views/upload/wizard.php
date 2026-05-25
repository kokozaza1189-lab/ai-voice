<div class="container py-4" x-data="wizard()" x-init="init()">

  <!-- Page header -->
  <div class="d-flex align-items-center gap-3 mb-4">
    <a href="<?= base_url('dashboard') ?>" class="btn btn-sm btn-outline-secondary">
      <i class="bi bi-arrow-left me-1"></i>กลับ
    </a>
    <div>
      <h4 class="fw-bold text-white mb-0">อัปโหลดคลิปใหม่</h4>
      <p class="text-muted small mb-0">สร้างเสียงพากย์ AI สำหรับวิดีโอสินค้าของคุณ</p>
    </div>
  </div>

  <!-- Step Indicator -->
  <div class="card hs-card p-3 mb-4">
    <div class="d-flex align-items-center overflow-auto pb-1" id="step-indicator">
      <template x-for="(s, i) in steps" :key="i">
        <div class="d-flex align-items-center flex-shrink-0">
          <div class="hs-step" :class="{ 'active': currentStep === i, 'done': currentStep > i }">
            <span x-show="currentStep <= i" x-text="i + 1"></span>
            <i x-show="currentStep > i" class="bi bi-check-lg" style="font-size:.8rem;"></i>
          </div>
          <span class="small ms-1 me-2 d-none d-sm-inline text-nowrap"
                :style="currentStep >= i ? 'color:#e2e8f0' : 'color:#4b5563'"
                x-text="s.label"></span>
          <div x-show="i < steps.length - 1"
               class="hs-step-line"
               :style="currentStep > i ? 'background:linear-gradient(90deg,#7c3aed,#a855f7)' : ''"
               style="min-width:24px;max-width:60px;flex:1;"></div>
        </div>
      </template>
    </div>
  </div>

  <!-- Step Content Card -->
  <div class="card hs-card p-4">

    <!-- ══════════════════════════════════════════════════════════
         STEP 0 — Upload Video
    ═══════════════════════════════════════════════════════════ -->
    <div x-show="currentStep === 0">
      <h5 class="fw-bold text-white mb-1">
        <i class="bi bi-cloud-upload me-2" style="color:var(--hs-purple-l)"></i>อัปโหลดวิดีโอสินค้า
      </h5>
      <p class="text-muted small mb-4">รองรับ MP4, MOV, AVI, WEBM, MKV • สูงสุด 2GB</p>

      <!-- Drop zone -->
      <div class="hs-drop-zone p-5 text-center mb-4"
           :class="{ 'dragover': isDragging }"
           @dragover.prevent="isDragging = true"
           @dragleave.prevent="isDragging = false"
           @drop.prevent="handleDrop($event)"
           x-show="!uploadDone && !uploading"
           @click="$refs.fileInput.click()"
           style="cursor:pointer;">
        <div class="mb-3">
          <i class="bi bi-film" style="font-size:3.5rem;color:#2a2a45;"></i>
        </div>
        <p class="text-white fw-semibold mb-1">ลากวิดีโอมาวางที่นี่</p>
        <p class="text-muted small mb-3">หรือคลิกเพื่อเลือกไฟล์</p>
        <span class="badge px-3 py-2" style="background:#1e1e35;color:#a78bfa;font-size:.8rem;">
          MP4 · MOV · AVI · WEBM · MKV
        </span>
        <input type="file" x-ref="fileInput" class="d-none"
               accept="video/*"
               @change="handleFileInput($event)">
      </div>

      <!-- Upload progress -->
      <div x-show="uploading" class="mb-4">
        <div class="d-flex align-items-center gap-3 mb-3">
          <div class="spinner-border spinner-border-sm text-purple" style="color:var(--hs-purple-l)"></div>
          <span class="text-white fw-semibold">กำลังอัปโหลด...</span>
          <span class="text-muted small ms-auto" x-text="uploadProgress + '%'"></span>
        </div>
        <div class="progress" style="height:8px;background:#1e1e35;border-radius:4px;">
          <div class="progress-bar"
               :style="'width:' + uploadProgress + '%;background:linear-gradient(90deg,#7c3aed,#a855f7)'"
               style="transition:width .3s ease;border-radius:4px;"></div>
        </div>
        <p class="text-muted small mt-2" x-text="'อัปโหลดแล้ว ' + fmtBytes(uploadedBytes) + ' / ' + fmtBytes(totalBytes)"></p>
      </div>

      <!-- Upload success + video preview -->
      <div x-show="uploadDone && videoInfo" class="mb-4">
        <div class="d-flex align-items-start gap-3 p-3 rounded-3 mb-3"
             style="background:#064e3b33;border:1px solid #047857;">
          <i class="bi bi-check-circle-fill text-success mt-1"></i>
          <div>
            <p class="text-white fw-semibold mb-1">อัปโหลดสำเร็จ! ✅</p>
            <p class="text-muted small mb-0" x-text="videoInfo?.original_name"></p>
          </div>
        </div>

        <div class="row g-3">
          <!-- Video preview -->
          <div class="col-md-6">
            <div class="rounded-3 overflow-hidden" style="background:#000;">
              <video x-show="videoInfo?.video_url"
                     :src="videoInfo?.video_url"
                     controls
                     class="w-100"
                     style="max-height:300px;display:block;">
              </video>
            </div>
          </div>
          <!-- Video info -->
          <div class="col-md-6">
            <div class="p-3 rounded-3 h-100" style="background:#0d0d1a;border:1px solid #1e1e35;">
              <h6 class="text-white fw-bold mb-3">ข้อมูลวิดีโอ</h6>
              <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #1e1e35;">
                <span class="text-muted small">ชื่อไฟล์</span>
                <span class="text-white small text-truncate ms-2" style="max-width:150px;" x-text="videoInfo?.original_name"></span>
              </div>
              <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #1e1e35;">
                <span class="text-muted small">ความยาว</span>
                <span class="text-white small" x-text="fmtDur(videoInfo?.duration)"></span>
              </div>
              <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #1e1e35;">
                <span class="text-muted small">ความละเอียด</span>
                <span class="text-white small" x-text="(videoInfo?.width || '?') + ' × ' + (videoInfo?.height || '?')"></span>
              </div>
              <div class="d-flex justify-content-between py-2">
                <span class="text-muted small">ขนาดไฟล์</span>
                <span class="text-white small" x-text="fmtBytes(videoInfo?.file_size)"></span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Error -->
      <div x-show="uploadError" class="alert mb-4 py-2 px-3" style="background:#7f1d1d33;border:1px solid #ef444466;border-radius:10px;">
        <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>
        <span class="small text-danger" x-text="uploadError"></span>
      </div>

      <!-- Nav -->
      <div class="d-flex justify-content-end">
        <button class="btn btn-hs-primary px-4"
                @click="nextStep()"
                :disabled="!uploadDone || uploading">
          ถัดไป <i class="bi bi-arrow-right ms-2"></i>
        </button>
      </div>
    </div>

    <!-- ══════════════════════════════════════════════════════════
         STEP 1 — Product Details + Script
    ═══════════════════════════════════════════════════════════ -->
    <div x-show="currentStep === 1">
      <h5 class="fw-bold text-white mb-1">
        <i class="bi bi-cpu me-2" style="color:var(--hs-purple-l)"></i>AI เขียนสคริปต์
      </h5>
      <p class="text-muted small mb-4">กรอกรายละเอียดสินค้า แล้วให้ AI สร้างสคริปต์ TikTok ให้</p>

      <!-- ── Product Details Form ── -->
      <div x-show="!analyzing" class="mb-4">
        <div class="p-3 rounded-3 mb-4" style="background:#0d0d1a;border:1px solid #1e1e35;">
          <p class="text-white fw-semibold mb-3" style="font-size:.9rem;">
            <i class="bi bi-bag-heart me-2" style="color:#f59e0b;"></i>รายละเอียดสินค้า
            <span class="badge ms-2" style="background:#1e3a2b;color:#6ee7b7;font-size:.65rem;">ยิ่งกรอกมาก สคริปต์ยิ่งดี</span>
          </p>
          <div class="row g-3">
            <!-- ชื่อสินค้า -->
            <div class="col-md-6">
              <label class="form-label text-muted small mb-1">ชื่อสินค้า <span style="color:#f87171;">*</span></label>
              <input type="text" class="form-control hs-input"
                     x-model="productInfo.name"
                     placeholder="เช่น ครีมกันแดด SPF50 กันน้ำ">
            </div>
            <!-- ราคา -->
            <div class="col-md-6">
              <label class="form-label text-muted small mb-1">ราคา (บาท)</label>
              <div class="input-group">
                <span class="input-group-text" style="background:#0d0d1a;border-color:#2a2a45;color:#6b7280;">฿</span>
                <input type="text" class="form-control hs-input"
                       x-model="productInfo.price"
                       placeholder="เช่น 299, 499-599">
              </div>
            </div>
            <!-- จุดเด่น -->
            <div class="col-12">
              <label class="form-label text-muted small mb-1">จุดเด่น / คุณสมบัติหลัก</label>
              <input type="text" class="form-control hs-input"
                     x-model="productInfo.features"
                     placeholder="เช่น กันน้ำ 24 ชม. ไม่อุดตันรูขุมขน เหมาะกับผิวแพ้ง่าย">
            </div>
            <!-- กลุ่มเป้าหมาย + โปรโมชัน -->
            <div class="col-md-6">
              <label class="form-label text-muted small mb-1">กลุ่มเป้าหมาย</label>
              <input type="text" class="form-control hs-input"
                     x-model="productInfo.audience"
                     placeholder="เช่น สาวออฟฟิศ, คนทำงานกลางแจ้ง">
            </div>
            <div class="col-md-6">
              <label class="form-label text-muted small mb-1">โปรโมชัน / ออฟเฟอร์พิเศษ</label>
              <input type="text" class="form-control hs-input"
                     x-model="productInfo.promotion"
                     placeholder="เช่น ซื้อ 2 แถม 1, ส่งฟรีทั่วไทย">
            </div>
            <!-- ช่องทางซื้อ -->
            <div class="col-12">
              <label class="form-label text-muted small mb-1">ช่องทางสั่งซื้อ</label>
              <div class="d-flex flex-wrap gap-2">
                <template x-for="ch in ['Shopee','Lazada','TikTok Shop','LINE','Website','ลิงก์ในไบโอ']" :key="ch">
                  <span class="badge px-3 py-2"
                        style="cursor:pointer;font-size:.75rem;transition:all .15s;"
                        :style="productInfo.channel === ch
                          ? 'background:linear-gradient(135deg,#7c3aed,#a855f7);color:#fff;'
                          : 'background:#1e1e35;color:#9ca3af;border:1px solid #2a2a45;'"
                        @click="productInfo.channel = (productInfo.channel === ch ? '' : ch)"
                        x-text="ch"></span>
                </template>
                <input type="text" class="form-control hs-input"
                       x-model="productInfo.channel"
                       placeholder="หรือพิมพ์เอง..."
                       style="max-width:180px;font-size:.8rem;">
              </div>
            </div>
          </div>
        </div>

        <!-- Style Picker -->
        <p class="text-white fw-semibold mb-2" style="font-size:.9rem;">
          <i class="bi bi-magic me-2" style="color:var(--hs-purple-l)"></i>เลือกสไตล์สคริปต์
        </p>
        <div class="row g-2 mb-3">
          <template x-for="s in scriptStyles" :key="s.id">
            <div class="col-6 col-md-3">
              <div class="p-2 rounded-3 text-center"
                   style="cursor:pointer;transition:all .2s;"
                   :style="scriptStyle === s.id
                     ? 'background:linear-gradient(135deg,#4c1d95,#7c3aed);border:1.5px solid #a855f7;'
                     : 'background:#0d0d1a;border:1.5px solid #1e1e35;'"
                   @click="scriptStyle = s.id">
                <p class="mb-0 fw-semibold"
                   style="font-size:.78rem;line-height:1.4;"
                   :style="scriptStyle === s.id ? 'color:#e9d5ff' : 'color:#9ca3af'"
                   x-text="s.label"></p>
                <p class="mb-0 mt-1"
                   style="font-size:.68rem;"
                   :style="scriptStyle === s.id ? 'color:#c4b5fd' : 'color:#4b5563'"
                   x-text="s.desc"></p>
              </div>
            </div>
          </template>
          <!-- สุ่ม -->
          <div class="col-6 col-md-3">
            <div class="p-2 rounded-3 text-center"
                 style="cursor:pointer;transition:all .2s;"
                 :style="scriptStyle === ''
                   ? 'background:linear-gradient(135deg,#064e3b,#065f46);border:1.5px solid #059669;'
                   : 'background:#0d0d1a;border:1.5px solid #1e1e35;'"
                 @click="scriptStyle = ''">
              <p class="mb-0 fw-semibold" style="font-size:.78rem;line-height:1.4;"
                 :style="scriptStyle === '' ? 'color:#6ee7b7' : 'color:#9ca3af'">🎲 สุ่มให้เลย</p>
              <p class="mb-0 mt-1" style="font-size:.68rem;"
                 :style="scriptStyle === '' ? 'color:#a7f3d0' : 'color:#4b5563'">AI เลือกสไตล์เอง</p>
            </div>
          </div>
        </div>

        <!-- Generate button -->
        <div class="text-center">
          <button class="btn btn-hs-primary px-5"
                  @click="doAnalyze()"
                  :disabled="analyzing || !productInfo.name.trim()">
            <i class="bi bi-stars me-2"></i>
            <span x-text="script !== null ? 'สร้างสคริปต์ใหม่' : 'สร้างสคริปต์'"></span>
          </button>
          <p class="text-muted small mt-2 mb-0" x-show="!productInfo.name.trim()" style="color:#f87171!important;">
            <i class="bi bi-exclamation-circle me-1"></i>กรุณากรอกชื่อสินค้าก่อน
          </p>
          <p class="text-muted small mt-2 mb-0" x-show="productInfo.name.trim() && script === null">
            สคริปต์ขั้นต่ำ 30 วินาที (ประมาณ 75 คำ)
          </p>
        </div>
      </div>

      <!-- Analyzing spinner -->
      <div x-show="analyzing" class="text-center py-5">
        <div class="hs-analyzing-ring mb-4">
          <div class="spinner-border" style="width:4rem;height:4rem;color:var(--hs-purple-l);border-width:3px;"></div>
        </div>
        <h6 class="text-white fw-bold mb-2">กำลังสร้างสคริปต์...</h6>
        <p class="text-muted small" x-text="scriptStyle
          ? 'สไตล์: ' + (scriptStyles.find(s=>s.id===scriptStyle)?.label || scriptStyle)
          : 'AI กำลังเลือกสไตล์ที่เหมาะสม'"></p>
      </div>

      <!-- Result -->
      <div x-show="!analyzing && script !== null">
        <!-- Stats -->
        <div class="row g-2 mb-3">
          <div class="col-4">
            <div class="text-center p-3 rounded-3" style="background:#0d0d1a;border:1px solid #1e1e35;">
              <i class="bi bi-clock" style="color:var(--hs-purple-l);font-size:1.3rem;"></i>
              <p class="text-white fw-bold mt-1 mb-0" x-text="fmtDur(videoInfo?.duration)"></p>
              <p class="text-muted" style="font-size:.7rem;">วิดีโอ</p>
            </div>
          </div>
          <div class="col-4">
            <div class="text-center p-3 rounded-3" style="background:#0d0d1a;border:1px solid #1e1e35;">
              <i class="bi bi-chat-text" style="color:#22c55e;font-size:1.3rem;"></i>
              <p class="text-white fw-bold mt-1 mb-0" x-text="script ? script.split(' ').length : 0"></p>
              <p class="text-muted" style="font-size:.7rem;">จำนวนคำ</p>
            </div>
          </div>
          <div class="col-4">
            <div class="text-center p-3 rounded-3" style="background:#0d0d1a;border:1px solid #1e1e35;">
              <i class="bi bi-stopwatch" style="color:#f59e0b;font-size:1.3rem;"></i>
              <p class="text-white fw-bold mt-1 mb-0"
                 x-text="script ? Math.round(script.split(' ').length / 2.5) + 'วิ' : '0'"></p>
              <p class="text-muted" style="font-size:.7rem;">เสียงประมาณ</p>
            </div>
          </div>
        </div>

        <!-- Script editor -->
        <div class="mb-4">
          <label class="form-label text-white fw-semibold mb-2">
            <i class="bi bi-file-text me-2" style="color:var(--hs-purple-l)"></i>สคริปต์พากย์เสียง
            <span class="badge ms-2"
                  style="background:#1e1e35;color:#a78bfa;font-size:.65rem;"
                  x-text="scriptStyle ? (scriptStyles.find(s=>s.id===scriptStyle)?.label || '') : '🎲 สุ่ม'"></span>
          </label>
          <textarea class="form-control hs-textarea"
                    x-model="script"
                    rows="7"
                    placeholder="สคริปต์จะปรากฏที่นี่..."
                    style="font-size:.9rem;line-height:1.9;"></textarea>
          <p class="text-muted small mt-1">
            <i class="bi bi-pencil me-1"></i>แก้ไขได้ตามต้องการ • เปลี่ยน style แล้วกด "สร้างใหม่" ได้เสมอ
          </p>
        </div>
      </div>

      <!-- Nav -->
      <div class="d-flex justify-content-between">
        <button class="btn btn-outline-secondary px-4" @click="prevStep()">
          <i class="bi bi-arrow-left me-2"></i>ย้อนกลับ
        </button>
        <button class="btn btn-hs-primary px-4"
                @click="nextStep()"
                :disabled="analyzing || !script">
          ถัดไป <i class="bi bi-arrow-right ms-2"></i>
        </button>
      </div>
    </div>

    <!-- ══════════════════════════════════════════════════════════
         STEP 2 — Voice Character Selection
    ═══════════════════════════════════════════════════════════ -->
    <div x-show="currentStep === 2">
      <div class="d-flex align-items-center justify-content-between mb-1">
        <h5 class="fw-bold text-white mb-0">
          <i class="bi bi-mic me-2" style="color:var(--hs-purple-l)"></i>เลือกตัวละครเสียง
        </h5>
        <!-- Engine indicator -->
        <span class="badge px-2 py-1"
              style="font-size:.7rem;background:#1e1e35;color:#6b7280;border:1px solid #2a2a45;">
          <i class="bi bi-soundwave me-1"></i>edge-tts · ฟรี
          <span class="ms-1" style="color:#4ade80;font-size:.65rem;">
            · เพิ่มประสิทธิภาพด้วย <a href="https://platform.openai.com/api-keys"
              target="_blank" style="color:#a855f7;text-decoration:none;">OpenAI key</a>
          </span>
        </span>
      </div>
      <p class="text-muted small mb-4">เลือกเสียงที่เหมาะกับสินค้าและกลุ่มเป้าหมายของคุณ</p>

      <!-- Group: หญิง -->
      <p class="text-muted small fw-semibold mb-2" style="letter-spacing:.06em;">👩 เสียงหญิง</p>
      <div class="row g-2 mb-3">
        <template x-for="v in voices.filter(v => v.gender === 'หญิง')" :key="v.char_id || v.id">
          <div class="col-md-4">
            <div class="p-3 rounded-3 h-100"
                 style="cursor:pointer;transition:all .2s;"
                 :style="selectedCharKey === (v.char_id || v.id)
                   ? 'background:linear-gradient(135deg,#4c1d9588,#7c3aed55);border:2px solid #a855f7;'
                   : 'background:#0d0d1a;border:2px solid #1e1e35;'"
                 @click="selectVoice(v)">
              <div class="d-flex align-items-start gap-2">
                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                     style="width:40px;height:40px;font-size:1.2rem;background:#1e1e35;">
                  <span>👩</span>
                </div>
                <div class="flex-grow-1 min-w-0">
                  <div class="d-flex align-items-center gap-1 flex-wrap mb-1">
                    <span class="text-white fw-bold" style="font-size:.9rem;" x-text="v.name"></span>
                    <span class="badge rounded-pill px-2" style="font-size:.6rem;background:#7c3aed33;color:#a78bfa;"
                          x-text="v.age + ' ปี'"></span>
                    <span x-show="v.badge" class="badge rounded-pill px-2" style="font-size:.6rem;background:#1e3a2b;color:#6ee7b7;"
                          x-text="v.badge"></span>
                    <span x-show="v.openai_voice" class="badge rounded-pill px-2" style="font-size:.55rem;background:#1a1f2e;color:#60a5fa;border:1px solid #1e3a5f;"
                          x-text="'🔊 ' + (v.openai_voice || '')"></span>
                  </div>
                  <p class="text-muted mb-0" style="font-size:.75rem;" x-text="v.role"></p>
                  <p class="mb-0" style="font-size:.7rem;color:#6b7280;" x-text="v.tone"></p>
                </div>
                <div x-show="selectedCharKey === (v.char_id || v.id)" class="flex-shrink-0">
                  <i class="bi bi-check-circle-fill" style="color:#a855f7;"></i>
                </div>
              </div>
            </div>
          </div>
        </template>
      </div>

      <!-- Group: ชาย -->
      <p class="text-muted small fw-semibold mb-2" style="letter-spacing:.06em;">👨 เสียงชาย</p>
      <div class="row g-2 mb-4">
        <template x-for="v in voices.filter(v => v.gender === 'ชาย')" :key="v.char_id || v.id">
          <div class="col-md-4">
            <div class="p-3 rounded-3 h-100"
                 style="cursor:pointer;transition:all .2s;"
                 :style="selectedCharKey === (v.char_id || v.id)
                   ? 'background:linear-gradient(135deg,#1e3a5f88,#1d4ed855);border:2px solid #3b82f6;'
                   : 'background:#0d0d1a;border:2px solid #1e1e35;'"
                 @click="selectVoice(v)">
              <div class="d-flex align-items-start gap-2">
                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                     style="width:40px;height:40px;font-size:1.2rem;background:#1e1e35;">
                  <span>👨</span>
                </div>
                <div class="flex-grow-1 min-w-0">
                  <div class="d-flex align-items-center gap-1 flex-wrap mb-1">
                    <span class="text-white fw-bold" style="font-size:.9rem;" x-text="v.name"></span>
                    <span class="badge rounded-pill px-2" style="font-size:.6rem;background:#1e3a5f;color:#93c5fd;"
                          x-text="v.age + ' ปี'"></span>
                    <span x-show="v.badge" class="badge rounded-pill px-2" style="font-size:.6rem;background:#1c3452;color:#7dd3fc;"
                          x-text="v.badge"></span>
                  </div>
                  <p class="text-muted mb-0" style="font-size:.75rem;" x-text="v.role"></p>
                  <p class="mb-0" style="font-size:.7rem;color:#6b7280;" x-text="v.tone"></p>
                </div>
                <div x-show="selectedCharKey === (v.char_id || v.id)" class="flex-shrink-0">
                  <i class="bi bi-check-circle-fill" style="color:#3b82f6;"></i>
                </div>
              </div>
            </div>
          </div>
        </template>
      </div>

      <!-- ══ เสียงของฉัน (Voice Clone) ════════════════════════════════════════ -->
      <div class="mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
          <p class="text-muted small fw-semibold mb-0" style="letter-spacing:.06em;">
            🎙️ เสียงของฉัน
            <span class="badge rounded-pill ms-2 px-2 py-1"
                  style="background:#2d1b4e;color:#c084fc;font-size:.6rem;font-weight:500;">
              ElevenLabs Clone
            </span>
          </p>
          <button class="btn btn-sm"
                  style="background:#4c1d95;color:#e9d5ff;border:1px solid #6d28d9;font-size:.75rem;"
                  onclick="openVoiceCloneModal()">
            <i class="bi bi-plus-lg me-1"></i>เพิ่มเสียงของฉัน
          </button>
        </div>

        <!-- No clones yet -->
        <div x-show="myClones.length === 0 && !loadingClones"
             class="p-3 rounded-3 text-center"
             style="background:#0d0d1a;border:2px dashed #2a2a45;">
          <i class="bi bi-mic" style="font-size:1.8rem;color:#374151;"></i>
          <p class="text-muted small mt-2 mb-1">ยังไม่มีเสียง Clone</p>
          <p class="text-muted mb-0" style="font-size:.75rem;">
            อัปโหลดตัวอย่างเสียง 1-5 นาที → AI จะจำเสียงของคุณ
          </p>
        </div>

        <!-- Clone list -->
        <div class="row g-2" x-show="myClones.length > 0">
          <template x-for="c in myClones" :key="c.id">
            <div class="col-md-4">
              <div class="p-3 rounded-3 h-100"
                   style="cursor:pointer;transition:all .2s;"
                   :style="selectedCharKey === 'clone:'+c.id
                     ? 'background:linear-gradient(135deg,#1b3a2288,#15803d55);border:2px solid #22c55e;'
                     : 'background:#0d0d1a;border:2px solid #1e1e35;'"
                   @click="c.status==='ready' && selectClone(c)">

                <div class="d-flex align-items-start gap-2">
                  <!-- Avatar -->
                  <div class="flex-shrink-0 rounded-circle d-flex align-items-center justify-content-center"
                       style="width:40px;height:40px;background:linear-gradient(135deg,#064e3b,#065f46);font-size:1.2rem;">
                    🎙️
                  </div>
                  <div class="flex-grow-1 overflow-hidden">
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                      <p class="text-white fw-semibold mb-0" style="font-size:.9rem;" x-text="c.name"></p>
                      <span class="badge rounded-pill px-2" style="font-size:.6rem;"
                            :style="c.status==='ready'
                              ? 'background:#064e3b;color:#34d399'
                              : c.status==='processing'
                              ? 'background:#1e3a5f;color:#93c5fd'
                              : 'background:#7f1d1d;color:#fca5a5'"
                            x-text="c.status==='ready' ? '✅ พร้อม' : c.status==='processing' ? '⏳ กำลังสร้าง' : '❌ ล้มเหลว'">
                      </span>
                    </div>
                    <p class="text-muted mb-0" style="font-size:.7rem;" x-text="c.description || 'เสียง Clone ส่วนตัว'"></p>
                  </div>
                  <!-- Checkmark -->
                  <div x-show="selectedCharKey === 'clone:'+c.id" class="flex-shrink-0">
                    <i class="bi bi-check-circle-fill" style="color:#22c55e;"></i>
                  </div>
                  <!-- Delete -->
                  <button class="btn btn-sm flex-shrink-0 p-1"
                          style="background:transparent;color:#4b5563;border:none;"
                          @click.stop="deleteClone(c)"
                          title="ลบ">
                    <i class="bi bi-trash3" style="font-size:.8rem;"></i>
                  </button>
                </div>
              </div>
            </div>
          </template>
        </div>
      </div>

      <!-- ════════════════════════════════════════════════════════════════════ -->

      <!-- Speed control -->
      <div class="p-3 rounded-3 mb-3" style="background:#0d0d1a;border:1px solid #1e1e35;">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <label class="text-white fw-semibold small">
            <i class="bi bi-speedometer2 me-2" style="color:var(--hs-purple-l)"></i>ปรับความเร็วเพิ่มเติม
          </label>
          <span class="badge px-3 py-1"
                style="background:#1e1e35;color:#a78bfa;font-family:monospace;font-size:.8rem;"
                x-text="voiceRate"></span>
        </div>
        <input type="range" class="form-range" min="-30" max="30" step="5"
               x-model="voiceRateNum" @input="updateRate()"
               style="accent-color:var(--hs-purple)">
        <div class="d-flex justify-content-between text-muted" style="font-size:.7rem;">
          <span>ช้า (-30%)</span><span>ปกติ (0%)</span><span>เร็ว (+30%)</span>
        </div>
        <p class="text-muted small mt-1 mb-0">
          <i class="bi bi-info-circle me-1"></i>แต่ละตัวละครมีความเร็วพื้นฐานในตัวแล้ว การปรับนี้จะบวกเพิ่มเข้าไป
        </p>
      </div>

      <!-- Preview buttons -->
      <div class="mb-4">

        <!-- Non-clone voice: single preview button -->
        <div x-show="!selectedVoice || !selectedVoice.startsWith('clone:')">
          <button class="btn"
                  style="background:#1e1e35;color:#a78bfa;border:1px solid #2a2a45;"
                  @click="previewVoice(false)"
                  :disabled="previewing || clonePreviewLoading">
            <span x-show="!previewing"><i class="bi bi-play-circle me-2"></i>ฟังตัวอย่างเสียง</span>
            <span x-show="previewing"><span class="spinner-border spinner-border-sm me-2"></span>กำลังสร้างเสียง...</span>
          </button>
        </div>

        <!-- Clone voice: 2 buttons -->
        <div x-show="selectedVoice && selectedVoice.startsWith('clone:')" class="d-flex flex-wrap gap-2">
          <!-- Quick preview (edge-tts) -->
          <button class="btn"
                  style="background:#1e1e35;color:#a78bfa;border:1px solid #2a2a45;"
                  @click="previewVoice(true)"
                  :disabled="previewing || clonePreviewLoading"
                  title="ฟังจังหวะ/ความเร็ว — ใช้ TTS มาตรฐาน">
            <span x-show="!previewing"><i class="bi bi-play-circle me-1"></i> เร็ว (TTS)</span>
            <span x-show="previewing"><span class="spinner-border spinner-border-sm me-1"></span>สร้าง...</span>
          </button>
          <!-- Full clone preview (OpenVoice) -->
          <button class="btn"
                  style="background:#2a1a40;color:#c4b5fd;border:1px solid #6d28d9;"
                  @click="previewCloneFull()"
                  :disabled="previewing || clonePreviewLoading"
                  title="ฟังเสียง Clone จริง — ใช้เวลา ~1-2 นาที">
            <span x-show="!clonePreviewLoading">
              <i class="bi bi-mic-fill me-1"></i> ฟัง Clone จริง
              <span class="badge rounded-pill ms-1" style="background:#6d28d922;color:#c4b5fd;font-size:.65rem;">~1-2 นาที</span>
            </span>
            <span x-show="clonePreviewLoading" class="d-flex align-items-center gap-2">
              <span class="spinner-border spinner-border-sm"></span>
              <span>กำลัง Clone <span x-text="clonePreviewElapsed > 0 ? '(' + clonePreviewElapsed + 'วิ)' : ''"></span></span>
            </span>
          </button>
        </div>

        <!-- Audio player — quick preview (TTS) -->
        <div x-show="previewUrl" x-transition class="mt-3 p-3 rounded-3"
             style="background:#0d0d1a;border:1px solid #2a2a45;">
          <p class="text-muted small mb-2">
            <i class="bi bi-soundwave me-1" style="color:#a78bfa;"></i>
            <span x-show="!selectedVoice || !selectedVoice.startsWith('clone:')">ตัวอย่างเสียง</span>
            <span x-show="selectedVoice && selectedVoice.startsWith('clone:')" style="color:#fbbf24;">⚡ ตัวอย่างเร็ว (TTS ทั่วไป)</span>
            — <span x-text="voices.find(v=>(v.char_id||v.id)===selectedCharKey)?.name || '—'"></span>
          </p>
          <audio :src="previewUrl" controls style="width:100%;height:36px;"></audio>
        </div>

        <!-- Audio player — full clone preview (OpenVoice) -->
        <div x-show="clonePreviewUrl" x-transition class="mt-3 p-3 rounded-3"
             style="background:#100820;border:1px solid #6d28d9;">
          <p class="mb-2" style="font-size:.8rem;color:#c4b5fd;">
            <i class="bi bi-mic-fill me-1" style="color:#a78bfa;"></i>
            <strong>เสียง Clone จริง</strong>
            — <span x-text="voices.find(v=>(v.char_id||v.id)===selectedCharKey)?.name || myClones.find(c=>'clone:'+c.id===selectedVoice)?.name || '—'"></span>
          </p>
          <audio :src="clonePreviewUrl" controls style="width:100%;height:36px;" autoplay></audio>
        </div>

      </div>

      <!-- Nav -->
      <div class="d-flex justify-content-between">
        <button class="btn btn-outline-secondary px-4" @click="prevStep()">
          <i class="bi bi-arrow-left me-2"></i>ย้อนกลับ
        </button>
        <button class="btn btn-hs-primary px-4" @click="nextStep()">
          สร้างเสียงพากย์ <i class="bi bi-arrow-right ms-2"></i>
        </button>
      </div>
    </div>

    <!-- ══════════════════════════════════════════════════════════
         STEP 3 — Generate TTS
    ═══════════════════════════════════════════════════════════ -->
    <div x-show="currentStep === 3">
      <h5 class="fw-bold text-white mb-1">
        <i class="bi bi-soundwave me-2" style="color:var(--hs-purple-l)"></i>สร้างเสียงพากย์
      </h5>
      <p class="text-muted small mb-4">AI กำลังสร้างเสียงพากย์ภาษาไทยคุณภาพสูง</p>

      <!-- Progress bar -->
      <div class="mb-4">
        <div class="d-flex justify-content-between mb-1">
          <span class="text-muted small">ความคืบหน้า</span>
          <span class="text-white small fw-semibold" x-text="Math.round(genProgress) + '%'"></span>
        </div>
        <div class="progress" style="height:10px;background:#1e1e35;border-radius:6px;">
          <div class="progress-bar"
               :style="'width:' + genProgress + '%;background:linear-gradient(90deg,#7c3aed,#a855f7)'"
               style="transition:width .5s ease;border-radius:6px;"></div>
        </div>
      </div>

      <!-- Task list -->
      <div class="mb-4">
        <template x-for="(task, i) in genTasks" :key="i">
          <div class="d-flex align-items-center gap-3 py-2"
               :style="i < genTasks.length - 1 ? 'border-bottom:1px solid #1a1a2e' : ''">
            <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                 style="width:28px;height:28px;"
                 :style="task.done
                   ? 'background:#064e3b;'
                   : (generating && !task.done && genTasks.slice(0,i).every(t=>t.done)
                     ? 'background:rgba(124,58,237,.2);'
                     : 'background:#1e1e35;')">
              <template x-if="task.done">
                <i class="bi bi-check-lg" style="color:#34d399;font-size:.75rem;"></i>
              </template>
              <template x-if="!task.done && generating && genTasks.slice(0,i).every(t=>t.done)">
                <span class="spinner-border spinner-border-sm" style="width:12px;height:12px;border-width:2px;color:var(--hs-purple-l);"></span>
              </template>
              <template x-if="!task.done && !(generating && genTasks.slice(0,i).every(t=>t.done))">
                <span x-text="i+1" style="color:#4b5563;font-size:.7rem;font-weight:700;"></span>
              </template>
            </div>
            <span :class="task.done ? 'text-white' : 'text-muted'" class="small" x-text="task.label"></span>
          </div>
        </template>
      </div>

      <!-- Audio player (shown when done) -->
      <div x-show="audioUrl && !generating" class="mb-4">
        <div class="p-4 rounded-3" style="background:#064e3b22;border:1px solid #047857;">
          <div class="d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill text-success"></i>
            <span class="text-white fw-semibold">สร้างเสียงสำเร็จ! 🎉</span>
          </div>
          <audio :src="audioUrl" controls class="w-100" style="border-radius:8px;"></audio>
        </div>
      </div>

      <!-- Error -->
      <div x-show="ttsError" class="alert mb-4 py-2 px-3" style="background:#7f1d1d33;border:1px solid #ef444466;border-radius:10px;">
        <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>
        <span class="small text-danger" x-text="ttsError"></span>
      </div>

      <!-- Nav -->
      <div class="d-flex justify-content-between">
        <button class="btn btn-outline-secondary px-4" @click="prevStep()" :disabled="generating">
          <i class="bi bi-arrow-left me-2"></i>ย้อนกลับ
        </button>
        <button class="btn btn-hs-primary px-4"
                @click="nextStep()"
                :disabled="generating || !audioUrl">
          ถัดไป <i class="bi bi-arrow-right ms-2"></i>
        </button>
      </div>
    </div>

    <!-- ══════════════════════════════════════════════════════════
         STEP 4 — Subtitle Settings
    ═══════════════════════════════════════════════════════════ -->
    <div x-show="currentStep === 4">
      <h5 class="fw-bold text-white mb-1">
        <i class="bi bi-chat-text-fill me-2" style="color:var(--hs-purple-l)"></i>Subtitle (คำบรรยาย)
      </h5>
      <p class="text-muted small mb-4">เลือกสไตล์ subtitle ที่จะ burn ลงวิดีโอ</p>

      <!-- On/Off toggle -->
      <div class="p-3 rounded-3 mb-4 d-flex align-items-center justify-content-between"
           style="background:#0d0d1a;border:1px solid #1e1e35;">
        <div class="d-flex align-items-center gap-2">
          <i class="bi bi-badge-cc-fill" style="color:#a78bfa;font-size:1.2rem;"></i>
          <div>
            <p class="text-white fw-semibold small mb-0">ใส่ Subtitle ลงวิดีโอ</p>
            <p class="text-muted mb-0" style="font-size:.72rem;">burn คำพากย์เข้าวิดีโอโดยตรง</p>
          </div>
        </div>
        <div class="form-check form-switch mb-0">
          <input class="form-check-input" type="checkbox" role="switch"
                 x-model="subtitleEnabled"
                 style="width:2.5rem;height:1.25rem;cursor:pointer;">
        </div>
      </div>

      <!-- Preset picker + preview (shown when enabled) -->
      <div x-show="subtitleEnabled">
        <p class="text-white fw-semibold small mb-3">เลือก Style Subtitle:</p>

        <!-- Preset grid -->
        <div class="row g-2 mb-4">
          <template x-for="p in subPresets" :key="p.id">
            <div class="col-6 col-md-4">
              <button type="button" class="w-100 p-3 rounded-3 text-start"
                      @click="subPreset = p.id"
                      :style="subPreset === p.id
                        ? 'background:#1e1035;border:2px solid #a78bfa;cursor:pointer;'
                        : 'background:#0d0d1a;border:2px solid #1e1e35;cursor:pointer;'">
                <div class="d-flex align-items-center gap-2 mb-1">
                  <span x-text="p.icon" style="font-size:1.1rem;"></span>
                  <span class="text-white fw-semibold" style="font-size:.82rem;" x-text="p.label"></span>
                  <i x-show="subPreset === p.id" class="bi bi-check-circle-fill ms-auto" style="color:#a78bfa;font-size:.85rem;"></i>
                </div>
                <p class="text-muted mb-0" style="font-size:.68rem;" x-text="p.desc"></p>
              </button>
            </div>
          </template>
        </div>

        <!-- Style preview strip -->
        <div class="rounded-3 overflow-hidden mb-3"
             style="background:#111;height:88px;display:flex;align-items:center;justify-content:center;position:relative;">
          <span :style="subPreviewStyleWizard()"
                style="font-family:'Noto Sans Thai',Sarabun,sans-serif;text-align:center;padding:0 20px;line-height:1.4;max-width:100%;">
            ตัวอย่าง Subtitle ภาษาไทย 🎬
          </span>
          <span class="position-absolute bottom-0 end-0 pe-2 pb-1 badge rounded-pill"
                style="background:#a78bfa22;color:#a78bfa;font-size:.65rem;" x-text="subPresets.find(p=>p.id===subPreset)?.label"></span>
        </div>

        <!-- Info note -->
        <div class="p-2 rounded-2 mb-3" style="background:#0a1628;border:1px solid #1e3a5f;font-size:.75rem;">
          <i class="bi bi-info-circle me-1" style="color:#60a5fa;"></i>
          <span class="text-muted">ระบบจะสร้าง subtitle ใหม่ด้วย style ที่เลือกก่อนดำเนินการต่อ (~5 วินาที)</span>
        </div>
      </div>

      <!-- Error -->
      <div x-show="subSaveError" class="alert mb-3 py-2 px-3"
           style="background:#7f1d1d33;border:1px solid #ef444466;border-radius:10px;">
        <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>
        <span class="small text-danger" x-text="subSaveError"></span>
      </div>

      <!-- Nav -->
      <div class="d-flex justify-content-between">
        <button class="btn btn-outline-secondary px-4" @click="prevStep()" :disabled="subSaving">
          <i class="bi bi-arrow-left me-2"></i>ย้อนกลับ
        </button>
        <button class="btn btn-hs-primary px-4" @click="saveSubAndNext()" :disabled="subSaving || !audioUrl">
          <template x-if="subSaving">
            <span><span class="spinner-border spinner-border-sm me-2"></span>กำลังสร้าง Subtitle...</span>
          </template>
          <template x-if="!subSaving">
            <span>บันทึกและถัดไป <i class="bi bi-arrow-right ms-2"></i></span>
          </template>
        </button>
      </div>
    </div>

    <!-- ══════════════════════════════════════════════════════════
         STEP 5 — Merge Audio + Video
    ═══════════════════════════════════════════════════════════ -->
    <div x-show="currentStep === 5">
      <h5 class="fw-bold text-white mb-1">
        <i class="bi bi-intersect me-2" style="color:var(--hs-purple-l)"></i>ใส่เสียงเข้าวิดีโอ
      </h5>
      <p class="text-muted small mb-4">รวมวิดีโอต้นฉบับกับเสียงพากย์ AI ด้วย FFmpeg</p>

      <!-- Source files info -->
      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <div class="p-3 rounded-3" style="background:#0d0d1a;border:1px solid #1e1e35;">
            <div class="d-flex align-items-center gap-2 mb-2">
              <i class="bi bi-film" style="color:var(--hs-purple-l)"></i>
              <span class="text-white fw-semibold small">วิดีโอต้นฉบับ</span>
            </div>
            <p class="text-muted small mb-1" x-text="videoInfo?.original_name || '–'"></p>
            <p class="text-muted mb-0" style="font-size:.75rem;">
              <span x-text="fmtDur(videoInfo?.duration)"></span>
              · <span x-text="(videoInfo?.width || 0) + '×' + (videoInfo?.height || 0)"></span>
            </p>
          </div>
        </div>
        <div class="col-md-6">
          <div class="p-3 rounded-3" style="background:#0d0d1a;border:1px solid #1e1e35;">
            <div class="d-flex align-items-center gap-2 mb-2">
              <i class="bi bi-music-note-beamed" style="color:#22c55e"></i>
              <span class="text-white fw-semibold small">เสียงพากย์ AI</span>
            </div>
            <p class="text-muted small mb-1">
              เสียง: <span x-text="voices.find(v=>(v.char_id||v.id)===selectedCharKey)?.name || selectedVoice"></span>
            </p>
            <p class="text-muted mb-0" style="font-size:.75rem;">
              ความเร็ว: <span x-text="voiceRate"></span>
            </p>
          </div>
        </div>
      </div>

      <!-- Subtitle status badge (read-only summary from step 4) -->
      <div x-show="assUrl" class="mb-4 p-2 rounded-2 d-flex align-items-center gap-2"
           style="background:#0a2218;border:1px solid #065f46;font-size:.8rem;">
        <i class="bi bi-text-left" style="color:#34d399;"></i>
        <span class="text-white">Subtitle:
          <strong x-text="subtitleEnabled ? 'เปิดใช้งาน' : 'ปิดใช้งาน'"></strong>
          <span x-show="subtitleEnabled" class="ms-2 badge rounded-pill px-2"
                style="background:#a78bfa22;color:#a78bfa;font-size:.7rem;" x-text="subPreset"></span>
        </span>
        <span class="text-muted ms-auto" style="font-size:.72rem;">(ตั้งค่าในขั้นตอน Subtitle)</span>
      </div>

      <!-- Merge button / status -->
      <div x-show="!mergeDone" class="text-center mb-4">
        <button class="btn btn-hs-primary btn-lg px-5"
                @click="doMerge()"
                :disabled="merging">
          <span x-show="!merging">
            <i class="bi bi-intersect me-2"></i>รวมวิดีโอ + เสียง
            <span x-show="subtitleEnabled && assUrl" class="ms-1 badge rounded-pill"
                  style="background:#a78bfa33;color:#a78bfa;font-size:.7rem;">+ Sub</span>
          </span>
          <span x-show="merging">
            <span class="spinner-border spinner-border-sm me-2"></span>กำลังประมวลผล...
          </span>
        </button>
        <p class="text-muted small mt-2">อาจใช้เวลาสักครู่ขึ้นอยู่กับขนาดวิดีโอ</p>
      </div>

      <!-- Success: merged video preview -->
      <div x-show="mergeDone && mergedUrl" class="mb-4">
        <div class="d-flex align-items-center gap-2 mb-3">
          <i class="bi bi-check-circle-fill text-success"></i>
          <span class="text-white fw-semibold" x-text="subtitleBurned ? 'รวมวิดีโอ + subtitle สำเร็จ! 🎬' : 'รวมวิดีโอสำเร็จ! 🎬'"></span>
          <span x-show="subtitleBurned" class="badge rounded-pill"
                style="background:#a78bfa22;color:#a78bfa;font-size:.72rem;">Sub ✓</span>
        </div>
        <div class="rounded-3 overflow-hidden" style="background:#000;">
          <video :src="mergedUrl" controls class="w-100" style="max-height:320px;display:block;"></video>
        </div>
        <!-- Re-merge option -->
        <div class="mt-2 text-end">
          <button class="btn btn-sm btn-outline-secondary"
                  @click="mergeDone=false; mergedUrl=null;"
                  :disabled="merging">
            <i class="bi bi-arrow-repeat me-1"></i>Merge ใหม่
          </button>
        </div>
      </div>

      <!-- Error -->
      <div x-show="mergeError" class="alert mb-4 py-2 px-3" style="background:#7f1d1d33;border:1px solid #ef444466;border-radius:10px;">
        <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>
        <span class="small text-danger" x-text="mergeError"></span>
      </div>

      <!-- Nav -->
      <div class="d-flex justify-content-between">
        <button class="btn btn-outline-secondary px-4" @click="prevStep()" :disabled="merging">
          <i class="bi bi-arrow-left me-2"></i>ย้อนกลับ
        </button>
        <button class="btn btn-hs-primary px-4"
                @click="nextStep()"
                :disabled="!mergeDone">
          ไป Export <i class="bi bi-arrow-right ms-2"></i>
        </button>
      </div>
    </div>

    <!-- ══════════════════════════════════════════════════════════
         STEP 6 — Export
    ═══════════════════════════════════════════════════════════ -->
    <div x-show="currentStep === 6">
      <h5 class="fw-bold text-white mb-1">
        <i class="bi bi-share me-2" style="color:var(--hs-purple-l)"></i>Export สำหรับโซเชียลมีเดีย
      </h5>
      <p class="text-muted small mb-4">เลือกแพลตฟอร์มที่ต้องการ ระบบจะปรับขนาดให้อัตโนมัติ</p>

      <!-- Platform grid -->
      <div class="row g-2 mb-4" x-show="!exporting && exportResults.length === 0">
        <template x-for="p in platformDefs" :key="p.id">
          <div class="col-6 col-md-4">
            <div class="hs-platform-card"
                 :class="{ 'selected': selectedPlatforms.includes(p.id) }"
                 @click="togglePlatform(p.id)">
              <div class="fs-2 mb-2" x-text="p.icon"></div>
              <p class="text-white fw-semibold mb-1 small" x-text="p.label"></p>
              <p class="text-muted mb-0" style="font-size:.7rem;" x-text="p.res"></p>
              <div x-show="selectedPlatforms.includes(p.id)"
                   class="mt-2">
                <i class="bi bi-check-circle-fill" style="color:var(--hs-purple-l);font-size:.9rem;"></i>
              </div>
            </div>
          </div>
        </template>
      </div>

      <!-- Select all / clear -->
      <div class="d-flex gap-2 mb-4" x-show="!exporting && exportResults.length === 0">
        <button class="btn btn-sm"
                style="background:#1e1e35;color:#a78bfa;"
                @click="selectedPlatforms = platformDefs.map(p=>p.id)">
          <i class="bi bi-check2-all me-1"></i>เลือกทั้งหมด
        </button>
        <button class="btn btn-sm"
                style="background:#1e1e35;color:#6b7280;"
                @click="selectedPlatforms = []">
          ล้างทั้งหมด
        </button>
        <span class="text-muted small d-flex align-items-center ms-2">
          เลือก <span class="text-white fw-semibold mx-1" x-text="selectedPlatforms.length"></span> แพลตฟอร์ม
        </span>
      </div>

      <!-- Exporting progress -->
      <div x-show="exporting" class="text-center py-4 mb-4">
        <div class="spinner-border mb-3" style="color:var(--hs-purple-l);width:3rem;height:3rem;border-width:3px;"></div>
        <h6 class="text-white fw-bold mb-1">กำลัง Export...</h6>
        <p class="text-muted small">กำลังปรับขนาดและบีบอัดวิดีโอ อาจใช้เวลาสักครู่</p>
      </div>

      <!-- Export results -->
      <div x-show="exportResults.length > 0" class="mb-4">
        <div class="d-flex align-items-center gap-2 mb-3">
          <i class="bi bi-check-circle-fill text-success"></i>
          <span class="text-white fw-semibold">Export สำเร็จ! 🎉</span>
        </div>
        <div class="row g-2">
          <template x-for="e in exportResults" :key="e.platform">
            <div class="col-md-6">
              <div class="p-3 rounded-3 d-flex align-items-center justify-content-between"
                   :style="e.status === 'done'
                     ? 'background:#064e3b22;border:1px solid #047857'
                     : 'background:#7f1d1d22;border:1px solid #ef444466'">
                <div>
                  <span class="text-white fw-semibold small" x-text="e.label"></span>
                  <p class="text-muted mb-0" style="font-size:.7rem;">
                    <span x-text="e.width + '×' + e.height"></span>
                    <span x-show="e.file_size"> · <span x-text="fmtBytes(e.file_size)"></span></span>
                  </p>
                </div>
                <template x-if="e.status === 'done' && e.download_url">
                  <a :href="e.download_url"
                     download
                     class="btn btn-sm"
                     style="background:#065f46;color:#34d399;border:1px solid #047857;">
                    <i class="bi bi-download me-1"></i>ดาวน์โหลด
                  </a>
                </template>
                <template x-if="e.status !== 'done'">
                  <span class="badge" style="background:#7f1d1d;color:#fca5a5;">ล้มเหลว</span>
                </template>
              </div>
            </div>
          </template>
        </div>
      </div>

      <!-- Export button -->
      <div class="mb-4" x-show="!exporting && exportResults.length === 0">
        <button class="btn btn-hs-yellow btn-lg px-5"
                @click="doExport()"
                :disabled="selectedPlatforms.length === 0">
          <i class="bi bi-cloud-upload me-2"></i>
          Export <span x-text="selectedPlatforms.length"></span> แพลตฟอร์ม
        </button>
      </div>

      <!-- Nav -->
      <div class="d-flex justify-content-between mt-2">
        <button class="btn btn-outline-secondary px-4" @click="prevStep()" :disabled="exporting">
          <i class="bi bi-arrow-left me-2"></i>ย้อนกลับ
        </button>
        <div class="d-flex gap-2">
          <template x-if="projectId">
            <a :href="'/ai-voice/project/' + projectId"
               class="btn btn-outline-secondary px-4">
              <i class="bi bi-eye me-2"></i>ดูโปรเจกต์
            </a>
          </template>
          <a href="<?= base_url('dashboard') ?>" class="btn btn-hs-primary px-4">
            <i class="bi bi-house me-2"></i>กลับ Dashboard
          </a>
        </div>
      </div>
    </div>

  </div><!-- /card -->

</div><!-- /container -->

<script>
function wizard() {
  return {
    currentStep: 0,
    steps: [
      { label: 'อัปโหลด'   },
      { label: 'AI วิเคราะห์' },
      { label: 'เสียงพากย์'  },
      { label: 'สร้างเสียง' },
      { label: 'Subtitle'  },
      { label: 'ใส่เสียง'   },
      { label: 'Export'    },
    ],

    // Upload state
    isDragging:    false,
    uploading:     false,
    uploadDone:    false,
    uploadProgress:0,
    uploadedBytes: 0,
    totalBytes:    0,
    videoInfo:     null,
    uploadError:   '',
    projectId:     null,

    // Analyze state
    analyzing:    false,
    script:       null,
    scriptStyle:  '',       // '' = random, or viral|trust|urgency|story|question|review|problem|exclusive
    scriptStyles: [],       // loaded from /api/script_styles

    // Product info (used to enrich the script)
    productInfo: {
      name:       '',
      price:      '',
      features:   '',
      audience:   '',
      promotion:  '',
      channel:    '',
    },

    // Voice state
    voices:          [],
    selectedVoice:   'th-TH-PremwadeeNeural',  // actual edge-tts voice id
    selectedCharKey: 'th-TH-PremwadeeNeural',   // preset key (char_id or id for default char)
    selectedPitch:   '+0Hz',                     // from character preset
    voiceRate:       '+0%',
    voiceRateNum:    0,
    previewUrl:          null,    // quick preview (edge-tts)
    previewing:          false,
    clonePreviewUrl:     null,    // full clone preview (OpenVoice)
    clonePreviewLoading: false,
    clonePreviewElapsed: 0,
    _clonePreviewTimer:  null,

    // TTS state
    generating: false,
    genProgress: 0,
    genTasks: [
      { label: 'สร้างเสียงจากสคริปต์',          done: false },
      { label: 'ปรับโทนเสียงและความเร็ว',       done: false },
      { label: 'ประมวลผลเสียงธรรมชาติ AI',      done: false },
      { label: 'เตรียมเสียงพร้อมซิงค์กับคลิป', done: false },
    ],
    audioUrl:  null,
    ttsError:  '',

    // Subtitle state
    subtitleEnabled: false,
    srtUrl:  null,
    assUrl:  null,
    subtitleBurned: false,
    subPreset:    'tiktok_bold',
    subSaving:    false,
    subSaveError: '',
    subPresets: [
      { id:'hormozi',     icon:'🏆', label:'Hormozi',     desc:'ขาว Bold stroke ดำหนา — viral ที่สุด' },
      { id:'tiktok_bold', icon:'🔥', label:'TikTok Bold', desc:'ขาว Bold standard Thai seller' },
      { id:'yellow_pop',  icon:'💛', label:'Yellow Pop',  desc:'เหลืองสด stroke ดำ Gen Z hype' },
      { id:'box',         icon:'⬛', label:'Box',         desc:'ขาวบนกล่องดำ readable ทุก BG' },
      { id:'karaoke',     icon:'🎵', label:'Karaoke',     desc:'highlight เหลือง — .ass file' },
      { id:'minimal',     icon:'✨', label:'Minimal',     desc:'สะอาด เล็ก มืออาชีพ' },
    ],

    // Merge state
    merging:   false,
    mergeDone: false,
    mergedUrl: null,
    mergeError:'',

    // Export state
    selectedPlatforms: ['tiktok', 'ytshorts', 'reels'],
    platformDefs: [
      { id: 'tiktok',   label: 'TikTok',          icon: '🎵', res: '9:16 · 1080×1920' },
      { id: 'ytshorts', label: 'YT Shorts',        icon: '▶️', res: '9:16 · 1080×1920' },
      { id: 'reels',    label: 'Instagram Reels',  icon: '📷', res: '9:16 · 1080×1920' },
      { id: 'fbreels',  label: 'Facebook Reels',   icon: '📘', res: '9:16 · 1080×1920' },
      { id: 'fbfeed',   label: 'Facebook Feed',    icon: '👍', res: '4:5 · 1080×1350' },
      { id: 'youtube',  label: 'YouTube',          icon: '📺', res: '16:9 · 1920×1080' },
      { id: 'square',   label: 'Square',           icon: '⬜', res: '1:1 · 1080×1080' },
    ],
    exporting:     false,
    exportResults: [],

    // Voice clone state
    myClones:       [],
    loadingClones:  false,
    showCloneModal: false,
    cloneForm:      { name: '', description: '', file: null },
    cloneUploading: false,
    cloneProgress:  'กำลังอัปโหลด...',
    cloneProgressPct: 0,

    // ─── Init ─────────────────────────────────────────────────
    async init() {
      try {
        const [rv, rs] = await Promise.all([
          axios.get('/ai-voice/api/voices'),
          axios.get('/ai-voice/api/script_styles'),
        ]);
        if (rv.data.success) this.voices = rv.data.data;
        if (rs.data.success) this.scriptStyles = rs.data.data;
      } catch (e) {
        console.error('Failed to load init data', e);
      }
      await this.loadClones();
    },

    // ─── Navigation ───────────────────────────────────────────
    nextStep() {
      if (this.currentStep >= this.steps.length - 1) return;
      this.currentStep++;
      // Entering Step 3 (สร้างเสียง): auto-start TTS generation
      if (this.currentStep === 3) this.doTTS();
    },

    prevStep() {
      if (this.currentStep > 0) this.currentStep--;
    },

    // ─── Upload ───────────────────────────────────────────────
    handleDrop(e) {
      this.isDragging = false;
      const file = e.dataTransfer?.files?.[0];
      if (file) this.uploadFile(file);
    },

    handleFileInput(e) {
      const file = e.target?.files?.[0];
      if (file) this.uploadFile(file);
    },

    async uploadFile(file) {
      this.uploadError  = '';
      this.uploading    = true;
      this.uploadProgress = 0;
      this.totalBytes   = file.size;

      const fd = new FormData();
      fd.append('video', file);

      try {
        const r = await axios.post('/ai-voice/api/upload', fd, {
          headers: { 'Content-Type': 'multipart/form-data' },
          onUploadProgress: (e) => {
            this.uploadedBytes  = e.loaded;
            this.uploadProgress = e.total ? Math.round(e.loaded / e.total * 100) : 0;
          },
        });

        if (r.data.success) {
          this.projectId   = r.data.data.project_id;
          this.videoInfo   = r.data.data;
          this.uploadDone  = true;
          showToast('success', 'อัปโหลดสำเร็จ');
        } else {
          this.uploadError = r.data.message || 'อัปโหลดล้มเหลว';
          showToast('error', 'อัปโหลดล้มเหลว', r.data.message);
        }
      } catch (e) {
        this.uploadError = e.response?.data?.message || e.message || 'เกิดข้อผิดพลาด';
        showToast('error', 'อัปโหลดล้มเหลว', this.uploadError);
      }
      this.uploading = false;
    },

    // ─── Voice character selection ────────────────────────────
    selectVoice(v) {
      this.selectedVoice   = v.id;
      this.selectedCharKey = v.char_id || v.id;
      this.selectedPitch   = v.pitch || '+0Hz';
      this.previewUrl      = null;   // reset players when switching character
      this.clonePreviewUrl = null;
      // Apply the character's rate hint as base rate
      const baseRate = parseInt(v.rate_hint || '0');
      this.voiceRateNum = baseRate;
      this.voiceRate = (baseRate >= 0 ? '+' : '') + baseRate + '%';
    },

    // ─── Analyze ──────────────────────────────────────────────
    async doAnalyze() {
      this.analyzing = true;
      this.script    = null;
      try {
        const r = await axios.post('/ai-voice/api/analyze', {
          project_id:   this.projectId,
          style:        this.scriptStyle,
          product_info: this.productInfo,
          char_id:      this.selectedCharKey !== this.selectedVoice ? this.selectedCharKey : '',
        });
        if (r.data.success) {
          this.script    = r.data.data.script;
          this.videoInfo = { ...this.videoInfo, ...r.data.data.video_info };
          const styleName = this.scriptStyles.find(s => s.id === this.scriptStyle)?.label || '🎲 สุ่ม';
          const wordCount = this.script ? this.script.split(' ').length : 0;
          showToast('success', 'สร้างสคริปต์สำเร็จ', styleName + ' • ' + wordCount + ' คำ');
        } else {
          showToast('error', 'สร้างสคริปต์ล้มเหลว', r.data.message);
          this.script = '';
        }
      } catch (e) {
        showToast('error', 'เกิดข้อผิดพลาด', e.message);
        this.script = '';
      }
      this.analyzing = false;
    },

    // ─── Voice rate ───────────────────────────────────────────
    updateRate() {
      const n = parseInt(this.voiceRateNum);
      this.voiceRate = (n >= 0 ? '+' : '') + n + '%';
    },

    // ─── Preview voice (quick — edge-tts only) ────────────────
    async previewVoice(quickMode = false) {
      this.previewing = true;
      this.previewUrl = null;

      const isClone = this.selectedVoice && this.selectedVoice.startsWith('clone:');

      // Find sample text — clones use a generic Thai sentence
      let sample = 'สวัสดีครับ นี่คือตัวอย่างเสียงพากย์จาก HyperShorts';
      if (!isClone) {
        const preset = this.voices.find(v => (v.char_id || v.id) === this.selectedCharKey);
        if (preset?.sample) sample = preset.sample;
      }

      try {
        const payload = {
          project_id:    this.projectId,
          preview:       true,
          quick_preview: isClone && quickMode,   // clone+quick → edge-tts only
          voice_id:      this.selectedVoice,
          rate:          this.voiceRate,
          pitch:         this.selectedPitch,
          script:        sample,
        };
        if (!isClone) {
          payload.char_id = this.selectedCharKey !== this.selectedVoice ? this.selectedCharKey : '';
        }

        const r = await axios.post('/ai-voice/api/tts', payload);

        if (r.data.success) {
          this.previewUrl = r.data.data.audio_url;
        } else {
          showToast('warning', 'สร้างเสียงตัวอย่างล้มเหลว', r.data.message || 'ลองอีกครั้ง');
        }
      } catch (e) {
        const msg = e.response?.data?.message || e.message || 'ไม่ทราบสาเหตุ';
        showToast('error', 'ไม่สามารถสร้างตัวอย่างเสียงได้', msg);
      }

      this.previewing = false;
    },

    // ─── Preview clone voice FULL (OpenVoice tone transfer) ───
    async previewCloneFull() {
      this.clonePreviewLoading = true;
      this.clonePreviewUrl     = null;
      this.clonePreviewElapsed = 0;

      // Start elapsed timer
      this._clonePreviewTimer = setInterval(() => { this.clonePreviewElapsed++; }, 1000);

      const sample = 'สวัสดีครับ นี่คือตัวอย่างเสียงพากย์จาก HyperShorts ฟังดูเป็นยังไงบ้างครับ';

      try {
        const r = await axios.post('/ai-voice/api/tts', {
          project_id:    this.projectId,
          preview:       true,       // don't save to project
          quick_preview: false,      // run full OpenVoice
          voice_id:      this.selectedVoice,
          rate:          this.voiceRate,
          pitch:         this.selectedPitch,
          script:        sample,
        }, { timeout: 180000 });     // 3 min axios timeout

        if (r.data.success) {
          this.clonePreviewUrl = r.data.data.audio_url;
          showToast('success', 'เสียง Clone สำเร็จ', 'ฟังได้เลยครับ 🎙');
        } else {
          showToast('error', 'Clone Preview ล้มเหลว', r.data.message || 'ลองอีกครั้ง');
        }
      } catch (e) {
        const msg = e.response?.data?.message || e.message || 'timeout หรือ server error';
        showToast('error', 'ไม่สามารถสร้างเสียง Clone ได้', msg);
      }

      clearInterval(this._clonePreviewTimer);
      this.clonePreviewLoading = false;
    },

    // ─── TTS ──────────────────────────────────────────────────
    async doTTS() {
      this.generating = true;
      this.ttsError   = '';
      this.audioUrl   = null;
      this.genProgress= 0;
      this.genTasks.forEach(t => t.done = false);

      // Save project settings first (includes pitch)
      try {
        await axios.post('/ai-voice/api/projects/update', {
          project_id:  this.projectId,
          script:      this.script,
          voice_id:    this.selectedVoice,
          voice_rate:  this.voiceRate,
          voice_pitch: this.selectedPitch,
        });
      } catch(e) { /* non-fatal */ }

      // Animate task progress while TTS runs
      const animateTasks = async () => {
        for (let i = 0; i < this.genTasks.length - 1; i++) {
          await new Promise(r => setTimeout(r, 700));
          this.genTasks[i].done = true;
          this.genProgress = (i + 1) / this.genTasks.length * 75;
        }
      };

      try {
        const [, ttsResult] = await Promise.all([
          animateTasks(),
          axios.post('/ai-voice/api/tts', {
            project_id: this.projectId,
            voice_id:   this.selectedVoice,
            char_id:    this.selectedCharKey !== this.selectedVoice ? this.selectedCharKey : '',
            rate:       this.voiceRate,
            pitch:      this.selectedPitch,
          }),
        ]);

        if (ttsResult.data.success) {
          // Complete the last task
          this.genTasks[this.genTasks.length - 1].done = true;
          this.genProgress = 100;
          this.audioUrl    = ttsResult.data.data.audio_url;
          // Capture subtitle files if generated
          this.srtUrl      = ttsResult.data.data.srt_url  || null;
          this.assUrl      = ttsResult.data.data.ass_url  || null;
          if (this.assUrl) this.subtitleEnabled = true;
          showToast('success', 'สร้างเสียงสำเร็จ');
        } else {
          this.ttsError = ttsResult.data.message || 'สร้างเสียงล้มเหลว';
          showToast('error', 'สร้างเสียงล้มเหลว', ttsResult.data.message);
        }
      } catch (e) {
        this.ttsError = e.response?.data?.message || e.message;
        showToast('error', 'เกิดข้อผิดพลาด', this.ttsError);
      }

      this.generating = false;
    },

    // ─── Subtitle step ────────────────────────────────────────
    subPreviewStyleWizard() {
      const specs = {
        hormozi:     { color:'#fff',    textShadow:'#000 3px 3px 0,#000 -3px -3px 0,#000 3px -3px 0,#000 -3px 3px 0', fontSize:'1.25rem', fontWeight:'900', background:'transparent', padding:'0' },
        tiktok_bold: { color:'#fff',    textShadow:'#000 2px 2px 0,#000 -2px -2px 0,#000 2px -2px 0,#000 -2px 2px 0', fontSize:'1.1rem',  fontWeight:'900', background:'transparent', padding:'0' },
        yellow_pop:  { color:'#ffe500', textShadow:'#000 2px 2px 0,#000 -2px -2px 0,#000 2px -2px 0,#000 -2px 2px 0', fontSize:'1.1rem',  fontWeight:'900', background:'transparent', padding:'0' },
        box:         { color:'#fff',    textShadow:'none',                                                              fontSize:'1rem',    fontWeight:'900', background:'rgba(0,0,0,0.82)', padding:'5px 16px', borderRadius:'4px' },
        karaoke:     { color:'#ffe500', textShadow:'#000 2px 2px 0,#000 -2px -2px 0,#000 2px -2px 0,#000 -2px 2px 0', fontSize:'1.1rem',  fontWeight:'900', background:'transparent', padding:'0' },
        minimal:     { color:'#fff',    textShadow:'#000 1px 1px 0,#000 -1px -1px 0',                                  fontSize:'.9rem',   fontWeight:'400', background:'rgba(0,0,0,0.28)', padding:'3px 10px', borderRadius:'3px' },
      };
      return specs[this.subPreset] || specs['tiktok_bold'];
    },

    async saveSubAndNext() {
      this.subSaving    = true;
      this.subSaveError = '';
      try {
        // 1. Save settings (enabled + preset)
        await axios.post('/ai-voice/api/subtitle/settings', {
          project_id:       this.projectId,
          subtitle_enabled: this.subtitleEnabled,
          subtitle_style:   { preset: this.subPreset },
        });

        // 2. If enabled, regenerate ASS with selected preset
        if (this.subtitleEnabled) {
          const r = await axios.post('/ai-voice/api/subtitle/generate', {
            project_id: this.projectId,
          }, { timeout: 60000 });
          if (r.data.success) {
            this.assUrl = r.data.data.ass_url || this.assUrl;
            this.srtUrl = r.data.data.srt_url || this.srtUrl;
          } else {
            this.subSaveError = r.data.message || 'สร้าง subtitle ล้มเหลว';
            this.subSaving = false;
            return;
          }
        }

        this.nextStep();
      } catch(e) {
        this.subSaveError = e.response?.data?.message || e.message || 'เกิดข้อผิดพลาด';
      }
      this.subSaving = false;
    },

    // ─── Merge ────────────────────────────────────────────────
    async doMerge() {
      this.merging       = true;
      this.mergeError    = '';
      this.subtitleBurned = false;
      try {
        const r = await axios.post('/ai-voice/api/merge', {
          project_id:       this.projectId,
          subtitle_enabled: this.subtitleEnabled && !!this.assUrl,
        });
        if (r.data.success) {
          this.mergedUrl      = r.data.data.merged_url;
          this.subtitleBurned = r.data.data.subtitle_burned || false;
          this.mergeDone      = true;
          const msg = this.subtitleBurned ? 'รวมวิดีโอ + subtitle สำเร็จ 🎬' : 'รวมวิดีโอสำเร็จ 🎬';
          showToast('success', msg);
        } else {
          this.mergeError = r.data.message;
          showToast('error', 'รวมวิดีโอล้มเหลว', r.data.message);
        }
      } catch (e) {
        this.mergeError = e.response?.data?.message || e.message;
        showToast('error', 'เกิดข้อผิดพลาด', this.mergeError);
      }
      this.merging = false;
    },

    // ─── Voice Clone ──────────────────────────────────────────
    openCloneModal() {
      // Always reset state before opening
      this.cloneUploading   = false;
      this.cloneProgressPct = 0;
      this.cloneProgress    = 'กำลังอัปโหลด...';
      this.cloneForm        = { name: '', description: '', file: null };
      if (this.$refs.cloneFileInput) this.$refs.cloneFileInput.value = '';
      this.showCloneModal   = true;
    },

    closeCloneModal() {
      this.showCloneModal   = false;
      this.cloneUploading   = false;
      this.cloneProgressPct = 0;
      this.cloneProgress    = 'กำลังอัปโหลด...';
      this.cloneForm        = { name: '', description: '', file: null };
      if (this.$refs.cloneFileInput) this.$refs.cloneFileInput.value = '';
    },

    async loadClones() {
      this.loadingClones = true;
      try {
        const r = await axios.get('/ai-voice/api/voice_clone/list');
        if (r.data.success) this.myClones = r.data.data?.clones || [];
      } catch (e) {
        console.error('loadClones failed', e);
      }
      this.loadingClones = false;
    },

    selectClone(c) {
      if (c.status !== 'ready') return;
      this.selectedVoice   = 'clone:' + c.id;
      this.selectedCharKey = 'clone:' + c.id;
      this.selectedPitch   = '+0Hz';
      this.previewUrl      = null;
      this.clonePreviewUrl = null;
    },

    async deleteClone(c) {
      if (!confirm('ลบ Voice Clone "' + c.name + '" หรือไม่?')) return;
      try {
        const r = await axios.post('/ai-voice/api/voice_clone/delete', { clone_id: c.id });
        if (r.data.success) {
          // Deselect if current selection is this clone
          if (this.selectedCharKey === 'clone:' + c.id) {
            const def = this.voices[0];
            this.selectedVoice   = def?.id   || 'th-TH-PremwadeeNeural';
            this.selectedCharKey = def?.char_id || def?.id || 'th-TH-PremwadeeNeural';
            this.selectedPitch   = def?.pitch   || '+0Hz';
          }
          this.myClones = this.myClones.filter(x => x.id !== c.id);
          showToast('success', 'ลบ Voice Clone สำเร็จ');
        } else {
          showToast('error', 'ลบล้มเหลว', r.data.message);
        }
      } catch (e) {
        showToast('error', 'เกิดข้อผิดพลาด', e.message);
      }
    },

    async uploadClone() {
      if (!this.cloneForm.name.trim() || !this.cloneForm.file) return;

      this.cloneUploading   = true;
      this.cloneProgressPct = 0;
      this.cloneProgress    = 'กำลังอัปโหลดไฟล์เสียง...';

      const fd = new FormData();
      fd.append('name',        this.cloneForm.name.trim());
      fd.append('description', this.cloneForm.description.trim());
      fd.append('sample',      this.cloneForm.file);

      // Simulate staged progress messages while the real request runs
      const stages = [
        [15,  'กำลังอัปโหลดไฟล์เสียง...'],
        [40,  'กำลังวิเคราะห์เสียง...'],
        [65,  'กำลังสร้าง Voice Clone บน ElevenLabs...'],
        [85,  'รอการยืนยัน...'],
      ];
      let stageIdx = 0;
      const timer = setInterval(() => {
        if (stageIdx < stages.length) {
          this.cloneProgressPct = stages[stageIdx][0];
          this.cloneProgress    = stages[stageIdx][1];
          stageIdx++;
        }
      }, 1800);

      try {
        const r = await axios.post('/ai-voice/api/voice_clone/upload', fd, {
          headers: { 'Content-Type': 'multipart/form-data' },
          onUploadProgress: (e) => {
            // Only use real progress for the upload phase (first 30%)
            if (e.total && stageIdx <= 1) {
              this.cloneProgressPct = Math.min(30, Math.round(e.loaded / e.total * 30));
            }
          },
        });

        clearInterval(timer);
        this.cloneProgressPct = 100;

        if (r.data.success) {
          this.cloneProgress = 'สร้าง Voice Clone สำเร็จ! 🎉';
          this.myClones.unshift(r.data.data?.clone || r.data.data);   // add to top of list
          showToast('success', 'สร้าง Voice Clone สำเร็จ', this.cloneForm.name.trim());
          // Reset form and close modal after short delay
          await new Promise(res => setTimeout(res, 800));
          this.closeCloneModal();
        } else {
          this.cloneProgress = 'สร้างล้มเหลว';
          showToast('error', 'สร้าง Voice Clone ล้มเหลว', r.data.message);
        }
      } catch (e) {
        clearInterval(timer);
        this.cloneProgress = 'เกิดข้อผิดพลาด';
        showToast('error', 'เกิดข้อผิดพลาด', e.response?.data?.message || e.message);
      }

      this.cloneUploading   = false;
      this.cloneProgressPct = 0;
    },

    // ─── Export ───────────────────────────────────────────────
    togglePlatform(id) {
      const idx = this.selectedPlatforms.indexOf(id);
      if (idx >= 0) this.selectedPlatforms.splice(idx, 1);
      else           this.selectedPlatforms.push(id);
    },

    async doExport() {
      if (!this.selectedPlatforms.length) return;
      this.exporting     = true;
      this.exportResults = [];
      try {
        const r = await axios.post('/ai-voice/api/export', {
          project_id: this.projectId,
          platforms:  this.selectedPlatforms,
        });
        if (r.data.success) {
          this.exportResults = r.data.data.exports;
          const doneCount = this.exportResults.filter(e => e.status === 'done').length;
          showToast('success', `Export สำเร็จ ${doneCount}/${this.exportResults.length} แพลตฟอร์ม`);
        } else {
          showToast('error', 'Export ล้มเหลว', r.data.message);
        }
      } catch (e) {
        showToast('error', 'เกิดข้อผิดพลาด', e.message);
      }
      this.exporting = false;
    },
  };
}
</script>

<!-- ══ Voice Clone Modal (Bootstrap) ══════════════════════════════════════ -->
<div class="modal fade" id="cloneModal" tabindex="-1" aria-hidden="true"
     data-bs-backdrop="true" data-bs-keyboard="true">
  <div class="modal-dialog modal-dialog-centered" style="max-width:480px;">
    <div class="modal-content" style="background:#13131f;border:1px solid #1e1e35;border-radius:16px;">

      <div class="modal-header border-0 pb-0">
        <h6 class="modal-title fw-bold text-white">
          <i class="bi bi-mic-fill me-2" style="color:#22c55e;"></i>เพิ่มเสียงของฉัน
        </h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body pt-3">
        <!-- Name -->
        <div class="mb-3">
          <label class="text-muted small mb-1">ชื่อเสียง <span style="color:#ef4444">*</span></label>
          <input type="text" id="cloneNameInput" class="form-control hs-input"
                 placeholder="เช่น เสียงของฉัน, เสียงร้านเรา" maxlength="100">
        </div>
        <!-- Description -->
        <div class="mb-3">
          <label class="text-muted small mb-1">คำอธิบาย (ไม่บังคับ)</label>
          <input type="text" id="cloneDescInput" class="form-control hs-input"
                 placeholder="เช่น เสียงผู้ชาย วัย 30 เสียงทุ้ม" maxlength="200">
        </div>
        <!-- Tab Switcher -->
        <div class="d-flex mb-3 rounded-2 p-1" style="background:#0d0d1a;border:1px solid #1e1e35;gap:4px;">
          <button id="tabUpload" type="button" class="btn btn-sm flex-fill py-1"
                  onclick="switchCloneTab('upload')"
                  style="background:#a78bfa;color:#fff;border-radius:6px;font-size:.8rem;font-weight:600;border:none;">
            <i class="bi bi-cloud-upload me-1"></i>อัปโหลดไฟล์
          </button>
          <button id="tabRecord" type="button" class="btn btn-sm flex-fill py-1"
                  onclick="switchCloneTab('record')"
                  style="background:transparent;color:#9ca3af;border-radius:6px;font-size:.8rem;border:none;">
            <i class="bi bi-mic me-1"></i>อัดเสียง
          </button>
        </div>

        <!-- Upload Panel -->
        <div id="panelUpload">
          <!-- File -->
          <div class="mb-3">
            <label class="text-muted small mb-1">ไฟล์เสียงตัวอย่าง <span style="color:#ef4444">*</span></label>
            <div id="cloneDropZone" class="p-3 rounded-3 text-center"
                 style="border:2px dashed #2a2a45;background:#0d0d1a;cursor:pointer;"
                 onclick="document.getElementById('cloneFileInput').click()">
              <div id="cloneDropDefault">
                <i class="bi bi-cloud-upload" style="font-size:2rem;color:#374151;"></i>
                <p class="text-muted small mt-2 mb-1">คลิกเพื่อเลือกไฟล์</p>
                <p class="text-muted mb-0" style="font-size:.72rem;">MP3, WAV, M4A · แนะนำ 1-5 นาที · เสียงพูดชัด ไม่มีเสียงดนตรี</p>
              </div>
              <div id="cloneDropSelected" style="display:none;">
                <i class="bi bi-file-music" style="font-size:1.8rem;color:#22c55e;"></i>
                <p id="cloneFileName" class="text-white small mt-2 mb-0"></p>
                <p id="cloneFileSize" class="text-muted mb-0" style="font-size:.72rem;"></p>
              </div>
            </div>
            <input type="file" id="cloneFileInput" class="d-none"
                   accept="audio/*,.mp3,.wav,.m4a,.ogg,.flac"
                   onchange="cloneFileChanged(this)">
          </div>
          <!-- Tips -->
          <div class="p-2 rounded-2 mb-2" style="background:#0a2218;border:1px solid #065f46;">
            <p class="text-muted mb-1" style="font-size:.72rem;"><strong style="color:#34d399;">💡 Tips:</strong></p>
            <ul class="text-muted mb-0" style="font-size:.72rem;padding-left:1.2rem;">
              <li>ระยะเวลา 1–5 นาที ให้ผลดีที่สุด</li>
              <li>เสียงพูดชัด ไม่มีเสียงรบกวนหรือดนตรี</li>
              <li>ควรพูดเองตามธรรมชาติ ไม่ใช่ audio ที่ประมวลผลแล้ว</li>
              <li>รองรับ: MP3, WAV, M4A, OGG, FLAC</li>
            </ul>
          </div>
        </div><!-- /panelUpload -->

        <!-- Record Panel -->
        <div id="panelRecord" style="display:none;">
          <!-- Status Box -->
          <div class="p-3 rounded-3 text-center mb-3"
               style="border:2px dashed #2a2a45;background:#0d0d1a;min-height:116px;display:flex;align-items:center;justify-content:center;">
            <div id="recIdleView" style="width:100%;">
              <i class="bi bi-mic-fill" style="font-size:2.5rem;color:#374151;"></i>
              <p class="text-muted small mt-2 mb-0">กดปุ่ม <strong style="color:#e2e8f0;">เริ่มอัด</strong> แล้วอนุญาตไมโครโฟน</p>
              <p class="text-muted mb-0" style="font-size:.7rem;margin-top:4px;color:#6b7280;">เบราว์เซอร์จะถามสิทธิ์ที่แถบ URL ด้านบน</p>
            </div>
            <div id="recRecordingView" style="display:none;width:100%;">
              <div style="width:52px;height:52px;border-radius:50%;background:#ef4444;margin:0 auto;display:flex;align-items:center;justify-content:center;animation:recPulse 1.2s ease-out infinite;">
                <i class="bi bi-mic-fill" style="font-size:1.4rem;color:#fff;"></i>
              </div>
              <p class="small mt-2 mb-0" style="color:#f87171;">● กำลังอัด... <span id="recTimer" style="font-weight:700;font-variant-numeric:tabular-nums;">0:00</span></p>
            </div>
            <div id="recDoneView" style="display:none;width:100%;">
              <i class="bi bi-check-circle-fill" style="font-size:1.8rem;color:#22c55e;"></i>
              <p class="text-white small mt-2 mb-2">อัดเสียงแล้ว · <span id="recDuration" style="color:#a78bfa;font-weight:600;"></span></p>
              <audio id="recPlayback" controls style="width:100%;max-width:280px;height:36px;"></audio>
            </div>
          </div>
          <!-- Record Buttons -->
          <div class="d-flex gap-2 justify-content-center mb-3">
            <button id="recStartBtn" type="button" onclick="recStart()"
                    class="btn btn-sm px-4"
                    style="background:#22c55e;color:#fff;border:none;border-radius:8px;font-weight:600;">
              <i class="bi bi-record-circle me-1"></i>เริ่มอัด
            </button>
            <button id="recStopBtn" type="button" onclick="recStop()"
                    class="btn btn-sm px-4"
                    style="background:#ef4444;color:#fff;border:none;border-radius:8px;font-weight:600;display:none;">
              <i class="bi bi-stop-fill me-1"></i>หยุด
            </button>
            <button id="recResetBtn" type="button" onclick="recReset()"
                    class="btn btn-sm px-3 btn-outline-secondary"
                    style="display:none;border-radius:8px;">
              <i class="bi bi-arrow-counterclockwise me-1"></i>อัดใหม่
            </button>
          </div>
          <!-- Record Tips -->
          <div class="p-2 rounded-2 mb-2" style="background:#0a2218;border:1px solid #065f46;">
            <p class="text-muted mb-1" style="font-size:.72rem;"><strong style="color:#34d399;">💡 Tips:</strong></p>
            <ul class="text-muted mb-0" style="font-size:.72rem;padding-left:1.2rem;">
              <li>พูดอย่างน้อย 1 นาที เสียงชัด ไม่มีเสียงรบกวน</li>
              <li>ปิดดนตรีพื้นหลัง พูดในห้องเงียบจะได้ผลดีที่สุด</li>
              <li>ไฟล์จะบันทึกเป็น WebM โดยอัตโนมัติ</li>
            </ul>
          </div>
        </div><!-- /panelRecord -->
        <!-- Progress -->
        <div id="cloneProgressArea" style="display:none;" class="mb-2">
          <div class="d-flex align-items-center gap-2 mb-2">
            <span class="spinner-border spinner-border-sm" style="color:#a78bfa;"></span>
            <span id="cloneProgressText" class="text-muted small">กำลังอัปโหลด...</span>
          </div>
          <div class="progress" style="height:4px;background:#1e1e35;">
            <div id="cloneProgressBar" class="progress-bar" style="background:var(--hs-purple);width:0%;transition:width .3s;"></div>
          </div>
        </div>
      </div>

      <div class="modal-footer border-0 pt-0">
        <button id="cloneSubmitBtn" type="button" class="btn btn-hs-primary flex-fill" onclick="submitClone()" disabled>
          <i class="bi bi-magic me-2"></i>สร้าง Voice Clone
        </button>
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ยกเลิก</button>
      </div>
    </div>
  </div>
</div>

<style>
@keyframes recPulse {
  0%   { box-shadow: 0 0 0 0 rgba(239,68,68,.65); }
  70%  { box-shadow: 0 0 0 16px rgba(239,68,68,0); }
  100% { box-shadow: 0 0 0 0 rgba(239,68,68,0); }
}
</style>
<script>
// ── Clone Modal JS (vanilla, no Alpine dependency) ─────────────────────────
var _cloneFile      = null;   // active file for submission
var _uploadFile     = null;   // file selected via upload tab
var _recordedFile   = null;   // file recorded via mic tab
var _cloneActiveTab = 'upload';
var _cloneModal     = null;

// ── Recording state ────────────────────────────────────────────────────────
var _recMediaRecorder = null;
var _recChunks        = [];
var _recBlob          = null;
var _recTimerInterval = null;
var _recSeconds       = 0;

// ── Init ───────────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
  _cloneModal = new bootstrap.Modal(document.getElementById('cloneModal'));

  document.getElementById('cloneModal').addEventListener('hidden.bs.modal', function() {
    // Reset text inputs
    document.getElementById('cloneNameInput').value = '';
    document.getElementById('cloneDescInput').value = '';
    // Reset upload tab state
    document.getElementById('cloneFileInput').value = '';
    document.getElementById('cloneDropDefault').style.display = '';
    document.getElementById('cloneDropSelected').style.display = 'none';
    _uploadFile = null;
    // Reset recording tab state
    recReset();
    // Reset shared state
    _cloneFile = null;
    // Reset progress
    document.getElementById('cloneProgressArea').style.display = 'none';
    document.getElementById('cloneProgressBar').style.width = '0%';
    // Reset submit button
    document.getElementById('cloneSubmitBtn').disabled = true;
    document.getElementById('cloneSubmitBtn').innerHTML = '<i class="bi bi-magic me-2"></i>สร้าง Voice Clone';
    // Go back to upload tab
    switchCloneTab('upload');
  });

  document.getElementById('cloneNameInput').addEventListener('input', function() {
    updateCloneSubmitBtn();
  });
});

function openVoiceCloneModal() {
  if (!_cloneModal) _cloneModal = new bootstrap.Modal(document.getElementById('cloneModal'));
  _cloneModal.show();
}

// ── Submit button state ────────────────────────────────────────────────────
function updateCloneSubmitBtn() {
  var name = document.getElementById('cloneNameInput').value.trim();
  _cloneFile = (_cloneActiveTab === 'upload') ? _uploadFile : _recordedFile;
  document.getElementById('cloneSubmitBtn').disabled = !(name && _cloneFile);
}

// ── Tab switching ──────────────────────────────────────────────────────────
function switchCloneTab(tab) {
  _cloneActiveTab = tab;
  var isUpload = (tab === 'upload');
  document.getElementById('panelUpload').style.display = isUpload ? '' : 'none';
  document.getElementById('panelRecord').style.display = isUpload ? 'none' : '';
  var tUp = document.getElementById('tabUpload');
  var tRe = document.getElementById('tabRecord');
  if (isUpload) {
    tUp.style.background  = '#a78bfa'; tUp.style.color = '#fff'; tUp.style.fontWeight = '600';
    tRe.style.background  = 'transparent'; tRe.style.color = '#9ca3af'; tRe.style.fontWeight = '';
  } else {
    tRe.style.background  = '#a78bfa'; tRe.style.color = '#fff'; tRe.style.fontWeight = '600';
    tUp.style.background  = 'transparent'; tUp.style.color = '#9ca3af'; tUp.style.fontWeight = '';
  }
  updateCloneSubmitBtn();
}

// ── File upload ────────────────────────────────────────────────────────────
function cloneFileChanged(input) {
  _uploadFile = input.files[0] || null;
  if (_uploadFile) {
    document.getElementById('cloneDropDefault').style.display = 'none';
    document.getElementById('cloneDropSelected').style.display = '';
    document.getElementById('cloneFileName').textContent = _uploadFile.name;
    document.getElementById('cloneFileSize').textContent = (_uploadFile.size/1024/1024).toFixed(1) + ' MB';
  }
  updateCloneSubmitBtn();
}

// ── MediaRecorder recording ────────────────────────────────────────────────
async function recStart() {
  // ── Guard: navigator.mediaDevices requires HTTPS or localhost ─────────────
  if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
    alert('เบราว์เซอร์ไม่รองรับการอัดเสียง\n\nกรุณาเปิดเว็บผ่าน http://localhost หรือ https://\n(ไม่รองรับ http://IP)');
    return;
  }

  // ── Show "requesting permission" state immediately ──────────────────────
  var startBtn = document.getElementById('recStartBtn');
  startBtn.disabled = true;
  startBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" style="width:12px;height:12px;border-width:2px;"></span>ขอสิทธิ์ไมค์...';

  try {
    var stream = await navigator.mediaDevices.getUserMedia({ audio: true });
    _recChunks = [];
    _recBlob   = null;
    _recordedFile = null;
    updateCloneSubmitBtn();

    // Pick best supported MIME type
    var mimeType = '';
    var candidates = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/ogg'];
    for (var i = 0; i < candidates.length; i++) {
      if (typeof MediaRecorder !== 'undefined' && MediaRecorder.isTypeSupported(candidates[i])) {
        mimeType = candidates[i]; break;
      }
    }

    _recMediaRecorder = new MediaRecorder(stream, mimeType ? { mimeType: mimeType } : {});

    _recMediaRecorder.ondataavailable = function(e) {
      if (e.data && e.data.size > 0) _recChunks.push(e.data);
    };

    _recMediaRecorder.onstop = function() {
      // Stop all mic tracks
      stream.getTracks().forEach(function(t) { t.stop(); });
      // Determine MIME / extension
      var finalMime = (_recMediaRecorder.mimeType && _recMediaRecorder.mimeType !== 'video/mp4')
                        ? _recMediaRecorder.mimeType : 'audio/webm';
      var ext = 'webm';
      if (finalMime.indexOf('ogg') !== -1) ext = 'ogg';
      // Build blob + File
      _recBlob      = new Blob(_recChunks, { type: finalMime });
      _recordedFile = new File([_recBlob], 'recorded_voice.' + ext, { type: finalMime });
      // Update UI → done view
      document.getElementById('recDuration').textContent = _formatRecTime(_recSeconds);
      document.getElementById('recRecordingView').style.display = 'none';
      document.getElementById('recDoneView').style.display = '';
      document.getElementById('recStopBtn').style.display = 'none';
      document.getElementById('recResetBtn').style.display = '';
      document.getElementById('recPlayback').src = URL.createObjectURL(_recBlob);
      updateCloneSubmitBtn();
    };

    _recMediaRecorder.start(100);   // collect every 100 ms
    _recSeconds = 0;
    document.getElementById('recTimer').textContent = '0:00';
    _recTimerInterval = setInterval(function() {
      _recSeconds++;
      document.getElementById('recTimer').textContent = _formatRecTime(_recSeconds);
    }, 1000);

    // Show recording view
    document.getElementById('recIdleView').style.display = 'none';
    document.getElementById('recRecordingView').style.display = '';
    document.getElementById('recStartBtn').style.display = 'none';
    document.getElementById('recStopBtn').style.display = '';

  } catch(err) {
    // Restore start button to clickable state
    var startBtnEl = document.getElementById('recStartBtn');
    if (startBtnEl) {
      startBtnEl.disabled = false;
      startBtnEl.innerHTML = '<i class="bi bi-record-circle me-1"></i>เริ่มอัด';
    }

    var isPermission = (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError');
    var msg = isPermission
      ? 'กรุณาอนุญาตการใช้ไมโครโฟนในเบราว์เซอร์\n\nคลิกที่ไอคอนล็อค/กล้อง ในแถบ URL แล้วเปลี่ยน Microphone → Allow'
      : (err.message || 'เกิดข้อผิดพลาดไม่ทราบสาเหตุ');

    // Use alert as fallback (always visible, even above modal)
    if (isPermission) {
      alert('❌ ไม่ได้รับอนุญาตไมโครโฟน\n\n' + msg);
    } else {
      try { showToast('error', 'ไม่สามารถเปิดไมโครโฟนได้', err.message); } catch(e) {}
      console.error('[recStart] error:', err.name, err.message);
    }
  }
}

function recStop() {
  clearInterval(_recTimerInterval);
  if (_recMediaRecorder && _recMediaRecorder.state !== 'inactive') {
    _recMediaRecorder.stop();
  }
}

function recReset() {
  clearInterval(_recTimerInterval);
  if (_recMediaRecorder && _recMediaRecorder.state !== 'inactive') {
    try { _recMediaRecorder.stop(); } catch(e) {}
  }
  _recChunks        = [];
  _recBlob          = null;
  _recordedFile     = null;
  _recSeconds       = 0;
  _recMediaRecorder = null;
  // Reset recording UI (guard: elements may not exist yet during early init)
  var idle = document.getElementById('recIdleView');
  if (!idle) return;
  idle.style.display = '';
  document.getElementById('recRecordingView').style.display = 'none';
  document.getElementById('recDoneView').style.display = 'none';
  document.getElementById('recStartBtn').style.display = '';
  document.getElementById('recStopBtn').style.display = 'none';
  document.getElementById('recResetBtn').style.display = 'none';
  document.getElementById('recPlayback').src = '';
  document.getElementById('recTimer').textContent = '0:00';
  updateCloneSubmitBtn();
}

function _formatRecTime(s) {
  return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
}

// ── Submit ─────────────────────────────────────────────────────────────────
async function submitClone() {
  var name = document.getElementById('cloneNameInput').value.trim();
  var desc = document.getElementById('cloneDescInput').value.trim();
  _cloneFile = (_cloneActiveTab === 'upload') ? _uploadFile : _recordedFile;
  if (!name || !_cloneFile) return;

  var btn          = document.getElementById('cloneSubmitBtn');
  var progressArea = document.getElementById('cloneProgressArea');
  var progressBar  = document.getElementById('cloneProgressBar');
  var progressText = document.getElementById('cloneProgressText');

  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>กำลังสร้าง...';
  progressArea.style.display = '';

  var stages = [
    [15, 'กำลังอัปโหลดไฟล์เสียง...'],
    [40, 'กำลังวิเคราะห์เสียง...'],
    [65, 'กำลังสร้าง Voice Clone...'],
    [85, 'รอการยืนยัน...'],
  ];
  var stageIdx = 0;
  var timer = setInterval(function() {
    if (stageIdx < stages.length) {
      progressBar.style.width  = stages[stageIdx][0] + '%';
      progressText.textContent = stages[stageIdx][1];
      stageIdx++;
    }
  }, 1800);

  try {
    var fd = new FormData();
    fd.append('name', name);
    fd.append('description', desc);
    fd.append('sample', _cloneFile);

    var r = await axios.post('/ai-voice/api/voice_clone/upload', fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });

    clearInterval(timer);
    progressBar.style.width = '100%';

    if (r.data.success) {
      progressText.textContent = 'สร้าง Voice Clone สำเร็จ! 🎉';
      showToast('success', 'สร้าง Voice Clone สำเร็จ', name);
      // Push new clone into Alpine.js list
      var alpineEl = document.querySelector('[x-data]');
      if (alpineEl && alpineEl._x_dataStack) {
        var alpineData = Alpine.$data(alpineEl);
        alpineData.myClones.unshift(r.data.data?.clone || r.data.data);
      }
      setTimeout(function() { if (_cloneModal) _cloneModal.hide(); }, 800);
    } else {
      clearInterval(timer);
      progressArea.style.display = 'none';
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-magic me-2"></i>สร้าง Voice Clone';
      showToast('error', 'สร้าง Voice Clone ล้มเหลว', r.data.message);
    }
  } catch(e) {
    clearInterval(timer);
    progressArea.style.display = 'none';
    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-magic me-2"></i>สร้าง Voice Clone';
    showToast('error', 'เกิดข้อผิดพลาด', e.response?.data?.message || e.message);
  }
}
</script>
