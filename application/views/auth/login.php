<div class="min-vh-100 d-flex align-items-center justify-content-center py-4"
     style="background: radial-gradient(ellipse at top, rgba(124,58,237,.25) 0%, transparent 60%), var(--hs-bg)">

  <div class="w-100 px-3" style="max-width:440px">

    <!-- Logo -->
    <div class="text-center mb-4">
      <div class="d-inline-flex align-items-center gap-2 mb-2">
        <div class="hs-logo-icon" style="width:48px;height:48px;border-radius:14px;font-size:22px;">▶</div>
        <span class="fw-black fs-3 text-white">HyperShorts</span>
      </div>
      <p class="text-muted small mb-0">Thai AI Voice-Over Platform</p>
    </div>

    <!-- Card -->
    <div class="card hs-card p-4" x-data="loginForm()">

      <h5 class="fw-bold mb-1 text-white">เข้าสู่ระบบ</h5>
      <p class="text-muted small mb-4">ยินดีต้อนรับกลับมา 👋</p>

      <!-- Alert area -->
      <div x-show="errorMsg" x-transition
           class="alert alert-danger d-flex align-items-center gap-2 py-2 px-3 mb-3"
           style="background:#7f1d1d33;border:1px solid #ef444466;border-radius:10px;">
        <i class="bi bi-exclamation-triangle-fill text-danger"></i>
        <span class="small" x-text="errorMsg"></span>
      </div>

      <!-- Email -->
      <div class="mb-3">
        <label class="form-label small fw-semibold text-muted">อีเมล</label>
        <div class="input-group">
          <span class="input-group-text" style="background:#1e1e35;border-color:#2a2a45;color:#6b7280;">
            <i class="bi bi-envelope"></i>
          </span>
          <input type="email"
                 class="form-control hs-input"
                 placeholder="admin@demo.com"
                 x-model="email"
                 @keydown.enter="submit()"
                 autocomplete="email">
        </div>
      </div>

      <!-- Password -->
      <div class="mb-4">
        <label class="form-label small fw-semibold text-muted">รหัสผ่าน</label>
        <div class="input-group">
          <span class="input-group-text" style="background:#1e1e35;border-color:#2a2a45;color:#6b7280;">
            <i class="bi bi-lock"></i>
          </span>
          <input :type="showPass ? 'text' : 'password'"
                 class="form-control hs-input"
                 placeholder="••••••••"
                 x-model="password"
                 @keydown.enter="submit()"
                 autocomplete="current-password">
          <button class="input-group-text border-0"
                  style="background:#1e1e35;border:1px solid #2a2a45;border-left:none;cursor:pointer;"
                  type="button"
                  @click="showPass = !showPass">
            <i :class="showPass ? 'bi-eye-slash' : 'bi-eye'" class="bi text-muted"></i>
          </button>
        </div>
      </div>

      <!-- Submit -->
      <button class="btn btn-hs-primary w-100 py-2 fw-semibold"
              @click="submit()"
              :disabled="loading">
        <span x-show="!loading">
          <i class="bi bi-box-arrow-in-right me-2"></i>เข้าสู่ระบบ
        </span>
        <span x-show="loading">
          <span class="spinner-border spinner-border-sm me-2"></span>กำลังเข้าสู่ระบบ...
        </span>
      </button>

      <hr style="border-color:#1e1e35;margin:1.5rem 0;">

      <p class="text-center text-muted small mb-0">
        ยังไม่มีบัญชี?
        <a href="<?= base_url('register') ?>" class="text-decoration-none" style="color:var(--hs-purple-l)">
          สมัครสมาชิกฟรี
        </a>
      </p>

      <!-- Demo hint -->
      <div class="mt-3 p-3 rounded-3 text-center" style="background:#0d0d1a;border:1px dashed #2a2a45;">
        <p class="text-muted small mb-1">บัญชีทดสอบ</p>
        <code style="color:#a78bfa;font-size:.8rem;">admin@demo.com</code>
        <span class="text-muted mx-2">/</span>
        <code style="color:#a78bfa;font-size:.8rem;">demo1234</code>
      </div>

    </div><!-- /card -->

  </div>
</div>

<script>
function loginForm() {
  return {
    email:    'admin@demo.com',
    password: 'demo1234',
    loading:  false,
    showPass: false,
    errorMsg: '',

    async submit() {
      this.errorMsg = '';

      if (!this.email || !this.password) {
        this.errorMsg = 'กรุณากรอกอีเมลและรหัสผ่าน';
        return;
      }

      this.loading = true;
      try {
        const r = await axios.post('/ai-voice/api/auth/login', {
          email:    this.email,
          password: this.password,
        });
        if (r.data.success) {
          window.location.href = '/ai-voice/dashboard';
        } else {
          this.errorMsg = r.data.message || 'เข้าสู่ระบบล้มเหลว';
        }
      } catch (e) {
        const msg = e.response?.data?.message || e.message || 'เกิดข้อผิดพลาด';
        this.errorMsg = msg;
      }
      this.loading = false;
    }
  };
}
</script>
