<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pages extends MY_Controller
{
    public function contact_redirect()
    {
        redirect('contact-us', 'location', 301);
    }

    public function policy($key)
    {
        $slug = str_replace('__', '/', $key);
        $metadata = editorial_pages()[$slug] ?? null;
        if (!$metadata) {
            show_404();
            return;
        }
        if (trim(uri_string(), '/') !== $slug) {
            redirect($slug, 'location', 301);
            return;
        }

        // Existing CMS copy is editorially owned. Seed placeholders use the maintained copy.
        $page = $this->db->where('slug', $slug)->get('pages')->row_array();
        if (!$page && $slug === 'policies-center') {
            $page = $this->db->where('slug', 'noi-quy')->get('pages')->row_array();
        }
        if ($page && !(int) $page['is_active']) { show_404(); return; }
        $custom = editorial_cms_override($page);
        $this->render('pages/policy', array(
            'title' => $slug === 'contact-us' || !$custom ? $metadata[0] : $page['title'],
            'meta_desc' => $metadata[1],
            'policy_slug' => $slug,
            'editorial_content' => $custom ? $page['content'] : null,
        ));
    }

    public function view($slug)
    {
        if ($slug === 'thanh-toan-va-hoan-tien') { show_404(); return; }
        if (isset(editorial_pages()[$slug])) {
            redirect($slug, 'location', 301);
            return;
        }
        $page = $this->db->where('slug', $slug)->where('is_active', 1)->get('pages')->row_array();
        if (!$page) { show_404(); return; }
        redirect($page['slug'], 'location', 301);
    }
}
