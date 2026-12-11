<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pages extends Admin_Controller
{
    public function index()
    {
        $stored = array_column($this->db->order_by('id', 'DESC')->get('pages')->result_array(), null, 'slug');
        $pages = array();
        foreach (editorial_pages() as $slug => $metadata) {
            $page = editorial_managed_page($stored, $slug);
            $custom = editorial_cms_override($page);
            $pages[] = array(
                'slug' => $slug,
                'title' => $custom ? $page['title'] : $metadata[0],
                'content' => $custom ? $page['content'] : $metadata[1],
                'is_active' => $page['is_active'] ?? 1,
                'updated_at' => $custom ? $page['updated_at'] : null,
                'editorial' => true,
            );
        }
        $reserved = array_merge(array_keys(editorial_pages()), editorial_legacy_slugs());
        foreach ($stored as $slug => $page) {
            if (!in_array($slug, $reserved, true)) $pages[] = $page;
        }
        $this->render('admin/pages/index', array(
            'title' => 'Trang tĩnh',
            'pages' => $pages,
        ));
    }

    public function edit($id = null)
    {
        if ($id !== null && !ctype_digit((string) $id)) {
            $this->edit_editorial(str_replace('__', '/', $id));
            return;
        }
        $page = $id ? $this->db->where('id', $id)->get('pages')->row_array() : null;
        if ($id && !$page) {
            show_404();
            return;
        }
        if ($page && ($slug = $this->editorial_slug($page['slug']))) {
            redirect('admin/pages/edit/' . str_replace('/', '__', $slug));
            return;
        }

        if ($this->input->method() === 'post') {
            $requested_slug = trim((string) $this->input->post('slug', true), " /");
            $slug = unique_slug('pages', $requested_slug ?: $this->input->post('title', true), $id);
            if ($this->editorial_slug($requested_slug) || $this->editorial_slug($slug)) {
                set_flash('danger', 'Đường dẫn đã có. Vui lòng chỉnh sửa trang hiện tại.');
                redirect('admin/pages');
                return;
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

    private function editorial_slug($slug)
    {
        if (isset(editorial_pages()[$slug])) return $slug;
        return array_search($slug, editorial_legacy_slugs(), true);
    }

    private function edit_editorial($slug)
    {
        $metadata = editorial_pages()[$slug] ?? null;
        if (!$metadata) {
            show_404();
            return;
        }

        $legacy = editorial_legacy_slugs()[$slug] ?? $slug;
        $rows = $this->db->where_in('slug', array_unique(array($slug, $legacy)))->get('pages')->result_array();
        $page = editorial_managed_page(array_column($rows, null, 'slug'), $slug);
        if ($this->input->method() === 'post') {
            $title = trim((string) $this->input->post('title', true));
            $content = trim((string) $this->input->post('content'));
            if ($title === '' || $content === '') {
                set_flash('danger', 'Vui lòng nhập tiêu đề và nội dung.');
                redirect('admin/pages/edit/' . str_replace('/', '__', $slug));
                return;
            }
            $active = (int) (bool) $this->input->post('is_active');
            if ($page) {
                $this->db->where('id', $page['id'])->update('pages', array(
                    'slug' => $slug, 'title' => $title, 'content' => $content, 'is_active' => $active,
                ));
                $id = $page['id'];
            } else {
                $this->db->query(
                    'INSERT INTO pages (slug, title, content, is_active) VALUES (?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id), title = VALUES(title),
                         content = VALUES(content), is_active = VALUES(is_active)',
                    array($slug, $title, $content, $active)
                );
                $id = $this->db->insert_id();
            }
            $this->log_action('save_page', 'pages', $id);
            set_flash('success', 'Đã lưu trang.');
            redirect('admin/pages');
            return;
        }

        $custom = editorial_cms_override($page);
        $this->render('admin/pages/edit', array(
            'title' => 'Sửa trang',
            'editorial' => true,
            'p' => array(
                'slug' => $slug,
                'title' => $custom ? $page['title'] : $metadata[0],
                'content' => $custom ? $page['content'] : editorial_default_content($this->load, $slug, true),
                'is_active' => $page['is_active'] ?? 1,
            ),
        ));
    }

    public function delete($id)
    {
        $page = $this->db->where('id', $id)->get('pages')->row_array();
        if ($page && $this->editorial_slug($page['slug'])) {
            set_flash('danger', 'Bạn có thể tắt hiển thị trang trong biểu mẫu chỉnh sửa.');
            redirect('admin/pages');
            return;
        }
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
