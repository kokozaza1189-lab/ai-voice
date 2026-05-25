<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Auth Controller
 * Serves login and register page views.
 * Actual authentication logic lives in Api::auth()
 */
class Auth extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        // If already logged in, go to dashboard
        // (except when logging out — let logout() run even when logged in)
        $method = $this->router->fetch_method();
        if ($method !== 'logout' && $this->session->userdata('user_id')) {
            redirect('dashboard');
        }
    }

    /**
     * Default: redirect to login
     */
    public function index()
    {
        redirect('login');
    }

    /**
     * Show login page
     */
    public function login()
    {
        $data = [
            'page_title' => 'เข้าสู่ระบบ',
        ];
        $this->load->view('templates/header', $data);
        $this->load->view('auth/login', $data);
        $this->load->view('templates/footer', $data);
    }

    /**
     * Show register page
     */
    public function register()
    {
        $data = [
            'page_title' => 'สมัครสมาชิก',
        ];
        $this->load->view('templates/header', $data);
        $this->load->view('auth/register', $data);
        $this->load->view('templates/footer', $data);
    }

    /**
     * Logout and redirect
     */
    public function logout()
    {
        // Capture session ID before destroying
        $sid = session_id();

        // Destroy the CI3 session (clears userdata + PHP session)
        $this->session->sess_destroy();

        // Direct PDO delete — CI3's shutdown write can race with the destroy in PHP 8.x
        if ($sid) {
            try {
                $dsn = 'mysql:host=localhost;dbname=ai_voice;charset=utf8mb4';
                $pdo = new PDO($dsn, 'root', 'root', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                $stmt = $pdo->prepare('DELETE FROM ci_sessions WHERE id = ?');
                $stmt->execute([$sid]);
            } catch (Exception $e) {
                // Silently ignore — session will expire naturally
            }
        }

        redirect('login');
    }
}
