<div class="min-vh-100 d-flex align-items-center justify-content-center py-4"
     style="background: radial-gradient(ellipse at top, rgba(124,58,237,.25) 0%, transparent 60%), var(--hs-bg)">

  <div class="w-100 px-3" style="max-width:480px">

    <!-- Logo -->
    <div class="text-center mb-4">
      <div class="d-inline-flex align-items-center gap-2 mb-2">
        <div class="hs-logo-icon" style="width:48px;height:48px;border-radius:14px;font-size:22px;">▶</div>
        <span class="fw-black fs-3 text-white">HyperShorts</span>
      </div>
      <p class="text-muted small mb-0">เริ่มพากย์เสียงสินค้าด้วย AI วันนี้</p>
    </div>

    <!-- Card -->
    <div class="card hs-card p-4" x-data="registerForm()">

      <h5 class="fw-bold mb-1 text-white">สมัครสมาชิก</h5>
      <p class="text-muted small mb-4">สร้างบัญชีฟรี เริ่มใช้งานได้ทันที 🚀</p>

      <!-- Alert -->
      <div x-show="errorMsg" x-transition
           class="alert d-flex align-items-start gap-2 py-2 px-3 mb-3"
           :class="successMsg ? 'alert-success' : 'alert-danger'"
           :style="successMsg
             ? 'background:#064e3b33;border:1px solid #34d39966;border-radius:10px;'
             : 'background:#7f1d1d33;border:1px solid #ef444466;border-radius:10px;'">
        <i :class="successMsg ? 'bi-check-circle-fill text-success' : 'bi-exclamation-triangle-fill text-danger'" class="bi mt-1"></i>
        <span class="small" x-text="errorMsg"></span>
      </div>

      <!-- Name -->
      <div class="mb-3">
        <label class="form-label small fw-semibold text-muted">ชื่อ-นามสกุล <span class="text-danger">*</span></label>
        <div class="input-group">
          <span class="input-group-text" style="background:#1e1e35;border-color:#2a2a45;color:#6b7280;">
            <i class="bi bi-person"></i>
          </span>
          <input type="text"
                 class="form-control hs-input"
                 placeholder="กรอกชื่อของคุณ"
                 x-model="name"
                 autocomplete="name">
        </div>
      </div>

      <!-- Shop Name -->
      <div class="mb-3">
        <label class="form-label small fw-semibold text-muted">ชื่อร้านค้า / แบรนด์</label>
        <div class="input-group">
          <span class="input-group-text" style="background:#1e1e35;border-color:#2a2a45;color:#6b7280;">
            <i class="bi bi-shop"></i>
          </span>
          <input type="text"
                 class="form-control hs-input"
                 placeholder="ชื่อร้าน (ไม่บังคับ)"
                 x-model="shopName"
                 autocomplete="organization">
        </div>
      </div>

      <!-- Email -->
      <div class="mb-3">
        <label class="form-label small fw-semibold text-muted">อีเมล <span class="text-danger">*</span></label>
        <div class="input-group">
          <span class="input-group-text" style="background:#1e1e35;border-color:#2a2a45;color:#6b7280;">
            <i class="bi bi-envelope"></i>
          </span>
          <input type="email"
                 class="form-control hs-input"
                 placeholder="email@example.com"
                 x-model="email"
                 autocomplete="email">
        </div>
      </div>

      <!-- Password -->
      <div class="mb-3">
        <label class="form-label small fw-semibold text-muted">รหัสผ่าน <span class="text-danger">*</span></label>
        <div class="input-group">
          <span class="input-group-text" style="background:#1e1e35;border-color:#2a2a45;color:#6b7280;">
            <i class="bi bi-lock"></i>
          </span>
          <input :type="showPass ? 'text' : 'password'"
                 class="form-control hs-input"
                 placeholder="อย่างน้อย 6 ตัวอักษร"
                 x-model="password"
                 autocomplete="new-password">
          <button class="input-group-text border-0"
                  style="background:#1e1e35;border:1px solid #2a2a45;border-left:none;cursor:pointer;"
                  type="button"
                  @click="showPass = !showPass">
            <i :class="showPass ? 'bi-eye-slash' : 'bi-eye'" class="bi text-muted"></i>
          </button>
        </div>
        <!-- Password strength -->
        <div class="mt-2" x-show="password.length > 0">
          <div class="progress" style="height:4px;background:#1e1e35;">
            <div class="progress-bar"
                 :style="'width:' + passStrength + '%;background:' + passColor"
                 :aria-valuenow="passStrength"></div>
          </div>
          <small class="text-muted" x-text="passLabel" style="font-size:.75rem;"></small>
        </div>
      </div>

      <!-- Confirm Password -->
      <div class="mb-4">
        <label class="form-label small fw-semibold text-muted">ยืนยันรหัสผ่าน <span class="text-danger">*</span></label>
        <div class="input-group">
          <span class="input-group-text" style="background:#1e1e35;border-color:#2a2a45;color:#6b7280;">
            <i class="bi bi-lock-fill"></i>
          </span>
          <input :type="showPass ? 'text' : 'password'"
                 class="form-control hs-input"
                 :class="confirmPassword && password !== confirmPassword ? 'border-danger' : ''"
                 placeholder="กรอกรหัสผ่านอีกครั้ง"
                 x-model="confirmPassword"
                 @keydown.enter="submit()"
                 autocomplete="new-password">
        </div>
        <small class="text-danger" x-show="confirmPassword && password !== confirmPassword">
          รหัสผ่านไม่ตรงกัน
        </small>
      </div>

      <!-- Submit -->
      <button class="btn btn-hs-primary w-100 py-2 fw-semibold"
              @click="submit()"
              :disabled="loading || (confirmPassword && password !== confirmPassword)">
        <span x-show="!loading">
          <i class="bi bi-person-plus me-2"></i>สมัครสมาชิก
        </span>
        <span x-show="loading">
          <span class="spinner-border spinner-border-sm me-2"></span>กำลังสมัครสมาชิก...
        </span>
      </button>

      <hr style="border-color:#1e1e35;margin:1.5rem 0;">

      <p class="text-center text-muted small mb-0">
        มีบัญชีแล้ว?
        <a href="<?= base_url('login') ?>" class="text-decoration-none" style="color:var(--hs-purple-l)">
          เข้าสู่ระบบ
        </a>
      </p>

    </div><!-- /card -->

  </div>
</div>

<script>
function registerForm() {
  return {
    name:            '',
    shopName:        '',
    email:           '',
    password:        '',
    confirmPassword: '',
    loading:         false,
    showPass:        false,
    errorMsg:        '',
    successMsg:      false,

    get passStrength() {
      const p = this.password;
      if (!p) return 0;
      let score = 0;
      if (p.length >= 6)  score += 25;
      if (p.length >= 10) score += 25;
      if (/[A-Z]/.test(p)) score += 25;
      if (/[^A-Za-z0-9]/.test(p)) score += 25;
      return score;
    },
    get passColor() {
      const s = this.passStrength;
      if (s <= 25)  return '#ef4444';
      if (s <= 50)  return '#f59e0b';
      if (s <= 75)  return '#3b82f6';
      return '#22c55e';
    },
    get passLabel() {
      const s = this.passStrength;
      if (s <= 25)  return 'รหัสผ่านอ่อนแอ';
      if (s <= 50)  return 'รหัสผ่านพอใช้';
      if (s <= 75)  return 'รหัสผ่านดี';
      return 'รหัสผ่านแข็งแกร่ง';
    },

    async submit() {
      this.errorMsg   = '';
      this.successMsg = false;

      if (!this.name || !this.email || !this.password) {
        this.errorMsg = 'กรุณากรอกข้อมูลที่จำเป็นให้ครบถ้วน';
        return;
      }
      if (this.password !== this.confirmPassword) {
        this.errorMsg = 'รหัสผ่านไม่ตรงกัน';
        return;
      }
      if (this.password.length < 6) {
        this.errorMsg = 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร';
        return;
      }

      this.loading = true;
      try {
        const r = await axios.post('/ai-voice/api/auth/register', {
          name:      this.name,
          shop_name: this.shopName,
          email:     this.email,
          password:  this.password,
        });

        if (r.data.success) {
          this.successMsg = true;
          this.errorMsg   = 'สมัครสมาชิกสำเร็จ! กำลังพาคุณไปยัง Dashboard...';
          setTimeout(() => { window.location.href = '/ai-voice/dashboard'; }, 1500);
        } else {
          this.errorMsg = r.data.message || 'สมัครสมาชิกล้มเหลว';
        }
      } catch (e) {
        this.errorMsg = e.response?.data?.message || e.message || 'เกิดข้อผิดพลาด';
      }
      this.loading = false;
    }
  };
}
</script>
