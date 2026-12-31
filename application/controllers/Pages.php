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

        $legacy = editorial_legacy_slugs()[$slug] ?? $slug;
        $pages = $this->db->where_in('slug', array_unique(array($slug, $legacy)))->get('pages')->result_array();
        $page = editorial_managed_page(array_column($pages, null, 'slug'), $slug);
        if ($page && !(int) $page['is_active']) { show_404(); return; }
        $custom = editorial_cms_override($page);
        $is_rewards = $slug === 'phan-thuong';
        $this->render($is_rewards ? 'pages/rewards' : 'pages/policy', array(
            'hub' => $is_rewards ? $this->reward_hub() : null,
            'title' => $custom ? $page['title'] : $metadata[0],
            'meta_desc' => $metadata[1],
            'policy_slug' => $slug,
            'editorial_content' => $custom ? $page['content'] : editorial_default_content($this->load, $slug),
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
