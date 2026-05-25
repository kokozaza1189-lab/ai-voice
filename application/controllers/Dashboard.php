<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Dashboard Controller
 */
class Dashboard extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->_require_auth();
    }

    /**
     * Main dashboard page
     */
    public function index()
    {
        $user_id = (int)$this->session->userdata('user_id');
        $user    = $this->user_model->get_by_id($user_id);

        if (!$user) {
            $this->session->sess_destroy();
            redirect('login');
        }

        $data = [
            'page_title' => 'Dashboard',
            'user'       => $user,
        ];

        $this->load->view('templates/header', $data);
        $this->load->view('dashboard/index', $data);
        $this->load->view('templates/footer', $data);
    }

    /**
     * Require authentication helper.
     */
    private function _require_auth(): void
    {
        if (!$this->session->userdata('user_id')) {
            redirect('login');
        }
    }
}
