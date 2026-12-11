<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Public editorial pages only; profiles, search and thin locations stay private. */
function seo_indexable($path)
{
    $path = trim($path, '/');
    return isset(editorial_pages()[$path]) || $path === '' || preg_match('~^(hen-ho|tam-su)(/(nam|nu|gay|les))?(/trang/[1-9][0-9]*)?$~D', $path)
        || preg_match('~^tin-tuc(?:/[a-z0-9-]+|/trang/[1-9][0-9]*)?$~D', $path)
        || preg_match('~^clubs(?:/[a-z0-9-]+)?$~D', $path)
        || in_array($path, array('swipe-match'), true);
}

/** Do not invent account URLs from placeholder handles. */
function seo_social_urls($settings)
{
    $domains = array('facebook' => 'facebook.com', 'instagram' => 'instagram.com', 'youtube' => 'youtube.com', 'tiktok' => 'tiktok.com');
    $urls = array();
    foreach ($domains as $name => $domain) {
        $url = trim($settings[$name . '_url'] ?? '');
        $host = strtolower(parse_url($url, PHP_URL_HOST) ?? '');
        if (filter_var($url, FILTER_VALIDATE_URL) && parse_url($url, PHP_URL_SCHEME) === 'https'
            && !in_array(trim(parse_url($url, PHP_URL_PATH) ?? '', '/'), array('', 'share', 'sharer', 'login', 'intent'), true)
            && ($host === $domain || substr($host, -strlen('.' . $domain)) === '.' . $domain)) {
            $urls[$name] = $url;
        }
    }
    return $urls;
}

/** Publication metadata for the maintained static pages. */
function editorial_pages()
{
    static $pages;
    if ($pages === null) $pages = require __DIR__ . '/../config/editorial_pages.php';
    return $pages;
}

function editorial_legacy_slugs()
{
    return array('about-us' => 'gioi-thieu', 'policies-center' => 'noi-quy');
}

function editorial_managed_page($pages, $slug)
{
    $legacy = editorial_legacy_slugs()[$slug] ?? null;
    return $pages[$slug] ?? ($legacy !== null ? ($pages[$legacy] ?? null) : null);
}

function editorial_default_content($loader, $slug, $editable = false)
{
    $content = $loader->view('pages/editorial/' . str_replace('/', '__', $slug), array(), true);
    if ($editable) {
        // Giữ liên kết nội bộ dùng được khi chuyển nội dung sang tên miền khác.
        $content = str_replace('href="' . e(site_url()), 'href="/', $content);
    }
    return $content;
}

function editorial_render_content($content, $settings)
{
    $contact = editorial_contact($settings);
    $values = array(
        '{{contact_email}}' => e($contact['email']),
        '{{contact_phone}}' => e($contact['phone']),
        '{{contact_phone_link}}' => e(preg_replace('/[^+0-9]/', '', $contact['phone'])),
        '{{company_name}}' => e($contact['company']),
    );
    if (strpos($content, '{{profile_unlock_cost}}') !== false) {
        $values['{{profile_unlock_cost}}'] = (string) profile_unlock_cost();
    }
    return strtr($content, $values);
}

function editorial_cms_override($page)
{
    if (!$page || trim(strip_tags(html_entity_decode($page['content'], ENT_QUOTES, 'UTF-8'))) === '') return false;
    $legacy_seed = array(
        'policies-center' => '<p>Nghiêm cấm đăng ảnh phản cảm, thông tin lừa đảo, mua bán dịch vụ trái pháp luật. Tin vi phạm sẽ bị gỡ và khoá tài khoản.</p>',
        'noi-quy' => '<p>Nghiêm cấm đăng ảnh phản cảm, thông tin lừa đảo, mua bán dịch vụ trái pháp luật. Tin vi phạm sẽ bị gỡ và khoá tài khoản.</p>',
        'dieu-khoan' => '<p>Khi sử dụng website, bạn đồng ý chịu trách nhiệm với nội dung mình đăng tải.</p>',
        'contact-us' => '<p>Email: support@henho24.local — Hotline: 0900 000 000</p>',
    );
    return trim($page['content']) !== ($legacy_seed[$page['slug']] ?? null);
}

function editorial_contact($settings)
{
    $email = trim($settings['contact_email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/\.(local|test|invalid)$/i', $email)) {
        $email = 'contact@saigoncupid.com';
    }
    $phone = trim($settings['hotline'] ?? '');
    if (!preg_match('/^\+?[0-9 .()-]+$/D', $phone) || strlen(preg_replace('/\D/', '', $phone)) < 9
        || preg_replace('/\D/', '', $phone) === '0900000000') {
        $phone = '0899.015.709';
    }
    return array('email' => $email, 'phone' => $phone, 'company' => trim($settings['company_name'] ?? '') ?: 'CÔNG TY TNHH KỸ THUẬT TÂM QUANG EMT');
}
