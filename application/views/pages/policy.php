<?php defined('BASEPATH') OR exit('No direct script access allowed');
$contact = editorial_contact($settings);
?>
<div class="container static-layout static-layout--single">
    <nav class="breadcrumb" aria-label="Đường dẫn">
        <a href="<?= site_url() ?>">Trang chủ</a>
        <?php if (strpos($policy_slug, 'huong-dan/') === 0): ?>
            <span aria-hidden="true">›</span><a href="<?= site_url('tro-giup') ?>">Trợ giúp</a>
        <?php endif; ?>
        <span aria-hidden="true">›</span><span aria-current="page"><?= e($title) ?></span>
    </nav>
    <article class="content-box static-page">
        <h1 class="detail-title"><?= e($title) ?></h1>
        <div class="static-content">
            <?php if ($editorial_content !== null): ?>
                <?= $editorial_content ?>
            <?php else: ?>
                <?php $this->load->view('pages/editorial/' . str_replace('/', '__', $policy_slug), array('contact' => $contact)); ?>
            <?php endif; ?>
            <nav aria-label="Trang liên quan">
                <?php if ($policy_slug !== 'tro-giup'): ?><a href="<?= site_url('tro-giup') ?>">Trung tâm trợ giúp</a><?php endif; ?>
                <?php if ($policy_slug !== 'contact-us'): ?><p><a href="<?= site_url('contact-us') ?>">Liên hệ và hỗ trợ</a></p><?php endif; ?>
            </nav>
        </div>
    </article>
</div>
