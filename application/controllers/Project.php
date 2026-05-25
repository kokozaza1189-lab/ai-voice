<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Project Controller
 * Serves the project detail page.
 */
class Project extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->_require_auth();
    }

    /**
     * Project detail page
     *
     * @param int $id Project ID
     */
    public function detail(int $id)
    {
        $user_id = (int)$this->session->userdata('user_id');
        $project = $this->project_model->get_by_id($id, $user_id);

        if (!$project) {
            show_404();
        }

        $project = $this->project_model->add_urls($project);
        $user    = $this->user_model->get_by_id($user_id);
        $exports = $this->export_model->get_by_project($id);

        $data = [
            'page_title' => esc($project['title']),
            'user'       => $user,
            'project'    => $project,
            'exports'    => $exports,
        ];

        $this->load->view('templates/header', $data);
        $this->load->view('project/detail', $data);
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
