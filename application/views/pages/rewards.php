<?php defined('BASEPATH') OR exit('No direct script access allowed');
/** Trang /phan-thuong: khối phần thưởng, bên dưới là thể lệ (sửa được trong Quản trị → Trang). */
?>
<div class="container rw-page">
    <header class="rw-head">
        <a href="<?= site_url() ?>" aria-label="Về trang chủ"><?= tk_icon('arrow-left') ?></a>
        <h1>Phần thưởng</h1>
        <a href="#the-le" aria-label="Xem thể lệ"><?= tk_icon('info') ?></a>
    </header>
    <?php $this->load->view('rewards/_hub', array('hub' => $hub)); ?>
    <article class="rw-card rw-rules" id="the-le">
        <?= editorial_render_content($editorial_content, $settings) ?>
        <p class="rw-rules-links"><a href="<?= site_url('tro-giup') ?>">Trung tâm trợ giúp</a><a href="<?= site_url('contact-us') ?>">Liên hệ và hỗ trợ</a></p>
    </article>
</div>
