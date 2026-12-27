<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<link rel="stylesheet" href="<?= base_url('assets/site/css/dating-register.css') ?>?v=<?= filemtime(FCPATH . 'assets/site/css/dating-register.css') ?>">
<div class="container dating-request">
    <section class="request-card">
        <header class="request-intro">
            <div>
                <h1><?= $sent ? 'Đã nhận đăng ký của bạn' : 'Đăng ký hẹn hò' ?></h1>
                <p><?= $sent ? 'Ban quản trị sẽ xem mong muốn của bạn và liên hệ qua số điện thoại bạn đã cung cấp.' : 'Chia sẻ đôi điều về bạn để ban quản trị hỗ trợ tìm người phù hợp.' ?></p>
            </div>
            <svg aria-hidden="true" viewBox="0 0 96 96"><use href="<?= base_url('assets/images/bot-welcome.svg') ?>#icon"/></svg>
        </header>
        <?php if ($sent): ?>
            <div class="request-content"><a class="btn btn-primary" href="<?= site_url('hen-ho') ?>">Khám phá thành viên</a></div>
        <?php else: ?>
            <form class="auth-form request-content" method="post" action="<?= site_url('form-hen-ho') ?>">
                <?php if ($error): ?><p role="alert" class="alert alert-danger"><?= e($error) ?></p><?php endif; ?>
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <div class="request-fields">
                    <div>
                        <label for="request-name">Tên bạn muốn được gọi</label>
                        <input id="request-name" type="text" name="name" autocomplete="name" maxlength="100" value="<?= e($fields['name']) ?>" required>
                    </div>
                    <div>
                        <label for="request-phone">Số điện thoại liên hệ</label>
                        <input id="request-phone" type="tel" name="phone" autocomplete="tel" value="<?= e($fields['phone']) ?>" required>
                    </div>
                    <div class="request-pair">
                        <div>
                            <label for="request-age">Tuổi</label>
                            <input id="request-age" type="number" name="age" min="18" max="120" value="<?= e($fields['age']) ?>" required>
                        </div>
                        <div>
                            <label for="request-gender">Giới tính</label>
                            <select id="request-gender" name="gender" required>
                                <option value="">Chọn</option>
                                <?php foreach ($genders as $gender): ?>
                                    <option <?= $fields['gender'] === $gender ? 'selected' : '' ?>><?= e($gender) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="request-location">Tỉnh, thành phố đang sống</label>
                        <input id="request-location" type="text" name="location" maxlength="100" value="<?= e($fields['location']) ?>" required>
                    </div>
                </div>
                <div>
                    <label for="request-wishes">Bạn muốn gặp người như thế nào?</label>
                    <textarea id="request-wishes" name="wishes" rows="4" maxlength="2000" placeholder="Bạn có thể chia sẻ về bản thân, độ tuổi, nơi ở của người muốn gặp và mối quan hệ bạn mong muốn." required><?= e($fields['wishes']) ?></textarea>
                </div>
                <p class="request-privacy">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/></svg>
                    Chỉ ban quản trị xem được thông tin trong đơn.
                </p>
                <label class="checkbox"><input type="checkbox" name="consent" value="1" required>
                    Tôi đồng ý để ban quản trị lưu thông tin và liên hệ hỗ trợ ghép đôi.</label>
                <button type="submit" class="btn btn-primary">Gửi đăng ký hẹn hò</button>
            </form>
        <?php endif; ?>
    </section>
</div>
