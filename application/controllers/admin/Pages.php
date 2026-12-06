<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pages extends Admin_Controller
{
    public function index()
    {
        $this->render('admin/pages/index', array(
            'title' => 'Trang tĩnh',
            'pages' => $this->db->order_by('id', 'DESC')->get('pages')->result_array(),
        ));
    }

    public function edit($id = null)
    {
        $page = $id ? $this->db->where('id', $id)->get('pages')->row_array() : null;
        if ($id && !$page) {
            show_404();
        }

        if ($this->input->method() === 'post') {
            $requested_slug = trim((string) $this->input->post('slug', true), " /");
            if (isset(editorial_pages()[$requested_slug])) {
                $this->db->where('slug', $requested_slug);
                if ($id) $this->db->where('id !=', $id);
                if ($this->db->count_all_results('pages') > 0) {
                    set_flash('danger', 'Đường dẫn đã có. Vui lòng chỉnh sửa trang hiện tại.');
                    redirect($id ? 'admin/pages/edit/' . $id : 'admin/pages/edit');
                    return;
                }
                $slug = $requested_slug;
            } else {
                $slug = unique_slug('pages', $requested_slug ?: $this->input->post('title', true), $id);
            }
            $data = array(
                'title'     => $this->input->post('title', true),
                'slug'      => $slug,
                'content'   => $this->input->post('content'),
                'is_active' => (int) (bool) $this->input->post('is_active'),
            );

            if ($id) {
                $this->db->where('id', $id)->update('pages', $data);
            } else {
                $this->db->insert('pages', $data);
                $id = $this->db->insert_id();
            }

            $this->log_action('save_page', 'pages', $id);
            set_flash('success', 'Đã lưu trang.');
            redirect('admin/pages');
        }

        $this->render('admin/pages/edit', array(
            'title' => $id ? 'Sửa trang' : 'Thêm trang',
            'p'     => $page,
        ));
    }

    public function delete($id)
    {
        $this->db->where('id', $id)->delete('pages');
        $this->log_action('delete_page', 'pages', $id);
        set_flash('success', 'Đã xoá trang.');
        redirect('admin/pages');
    }

    /** Nhận ảnh dán/tải lên từ trình soạn thảo CKEditor. */
    public function upload_image()
    {
        return $this->ckeditor_upload();
    }
}
