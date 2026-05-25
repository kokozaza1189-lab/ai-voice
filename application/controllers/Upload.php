<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Upload Controller
 * Serves the upload wizard page.
 * Actual upload processing is handled by Api::upload()
 */
class Upload extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->_require_auth();
    }

    /**
     * Upload wizard page
     */
    public function wizard()
    {
        $user_id = (int)$this->session->userdata('user_id');
        $user    = $this->user_model->get_by_id($user_id);

        $data = [
            'page_title' => 'อัปโหลดคลิปใหม่',
            'user'       => $user,
        ];

        $this->load->view('templates/header', $data);
        $this->load->view('upload/wizard', $data);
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
