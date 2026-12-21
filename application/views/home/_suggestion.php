<?php defined('BASEPATH') OR exit('No direct script access allowed');
$ic = function ($path, $extra = '') {
    return '<svg viewBox="0 0 24 24" class="hm-ic ' . $extra . '">' . $path . '</svg>';
};
$ic_heart  = '<path d="M12 20.8s-7.2-4.5-7.2-9.6a4.5 4.5 0 0 1 7.2-3.6 4.5 4.5 0 0 1 7.2 3.6c0 5.1-7.2 9.6-7.2 9.6z"/>';
$ic_chat   = '<path d="M4 5.5h16v11H9.5L5.5 20v-3.5H4z"/>';
$ic_close  = '<path d="M6 6l12 12M18 6L6 18"/>';
?>
            <?php
                $tuoi     = age_from($m['birthday']);
                $access = function_exists('profile_access_card') ? profile_access_card($m,$user['id'] ?? 0) : array('charge'=>false,'detail'=>true,'label'=>'');
                $da_match = in_array((int) $m['id'], $matched_ids ?? array(), true);
                // match_score tối đa lý thuyết là 155 nhưng thực tế hiếm khi vượt
                // 120, nên lấy 120 làm mốc 100% rồi kẹp trong khoảng 60–99 để
                // con số vừa sát thực vừa không hiện những mức khó tin.
                $hop = max(60, min(99, (int) round(($m['match_score'] ?? 0) * 100 / 120)));
                $chips = array_filter(array(
                    'province' => !empty($m['province_name']) ? $m['province_name'] : null,
                    'height' => $access['detail'] && !empty($m['height_cm']) ? (int) $m['height_cm'] . 'cm' : null,
                    'marital' => $access['detail'] && !empty($m['marital_status']) && $m['marital_status'] === 'doc_than' ? 'Độc thân' : null,
                ));
            ?>
                <article class="hm-sug<?= $access['charge'] ? ' is-profile-paid' : '' ?><?= !empty($access['purchased']) ? ' is-profile-unlocked' : '' ?>" data-user="<?= (int) $m['id'] ?>" tabindex="0" aria-label="Xem hồ sơ" data-profile-preview-card="<?= e($m['slug']) ?>">
                    <a class="hm-sug-photo" href="<?= site_url('profile/' . $m['slug']) ?>">
                        <img src="<?= e(avatar_url($m['avatar'], $m['gender'])) ?>" data-home-avatar-fallback="<?= e(avatar_url(null, $m['gender'])) ?>" alt="<?= e(display_name($m)) ?>" loading="lazy">
                    </a>

                    <div class="hm-sug-body">
                        <div class="hm-sug-top">
                            <h3><a href="<?= site_url('profile/' . $m['slug']) ?>"><?= e(display_name($m)) ?><?php if ($tuoi): ?><span class="hm-sug-age">, <?= (int) $tuoi ?></span><?php endif; ?></a></h3>
                            <?php if ($access['charge'] && empty($access['purchased'])): ?>
                                <span class="hm-sug-unlock-price" aria-label="Mở hồ sơ với <?= (int) profile_unlock_cost() ?> xu"><span aria-hidden="true">🔒&nbsp;</span><?= (int) profile_unlock_cost() ?> xu</span>
                            <?php endif; ?>
                            <?php if (isset($m['match_score'])): ?><span class="hm-pill hm-pill-pink hm-sug-compatibility">Tương hợp: <?= $hop ?>%</span><?php endif; ?>
                            <?php if ($da_match): ?>
                                <span class="hm-pill hm-pill-green">Đã match!</span>
                            <?php endif; ?>
                        </div>

                        <?php if ($chips): ?>
                            <p class="hm-sug-chips">
                                <?php foreach ($chips as $key => $c): ?><span<?= $key === 'height' ? ' class="hm-sug-height"' : ($key === 'province' ? ' class="hm-sug-location"' : ($key === 'marital' ? ' class="hm-sug-marital"' : '')) ?>><?php if ($key === 'province'): ?><?= tk_icon('pin', 'tk-ic hm-sug-location-icon') ?><?php endif; ?><?= e($c) ?></span><?php endforeach; ?>
                            </p>
                        <?php endif; ?>
                        <?php if ($tuoi): ?>
                            <p class="hm-sug-mobile-age"><?= tk_icon('calendar') ?><span><?= (int) $tuoi ?> tuổi</span></p>
                        <?php endif; ?>
                        <p class="hm-sug-mobile-distance">
                            <?php if (empty($user) || !isset($m['distance_km']) || !is_numeric($m['distance_km'])): ?>
                                Chưa rõ khoảng cách
                            <?php elseif (!empty($m['distance_same_province']) && empty($m['distance_real'])): ?>
                                Cùng khu vực<?= !empty($m['province_name']) ? ' · ' . e($m['province_name']) : '' ?>
                            <?php else: ?>
                                Ước tính · Cách bạn <?= (float)$m['distance_km'] < 1 ? 'dưới 1' : number_format(round((float)$m['distance_km']), 0, ',', '.') ?> km
                            <?php endif; ?>
                        </p>
                        <?php if (!empty($history_card)): ?>
                            <time class="tk-gy-history-date" datetime="<?= e($history_card['date']) ?>"><?= date('d/m/Y', strtotime($history_card['date'])) ?><?= isset($history_card['slot']) ? ' · ' . (int)$history_card['slot'] . 'h' : '' ?></time>
                        <?php endif; ?>
                    </div>


                    <div class="hm-sug-actions">
                        <?php if (!empty($history_card)): ?>
                            <span class="tk-pill<?= $history_card['tone'] ? ' tk-pill--' . e($history_card['tone']) : '' ?>"><?= e($history_card['label']) ?></span>
                        <?php elseif ($da_match): ?>
                            <button type="button" class="btn-hm btn-hm-solid" data-chat-with="<?= (int) $m['id'] ?>">
                                <?= $ic($ic_chat) ?>Trò chuyện ngay
                            </button>
                        <?php else: ?>
                            <button type="button" class="btn-hm btn-hm-line" data-card-action="pass">
                                <?= $ic($ic_close) ?>Bỏ qua
                            </button>
                            <button type="button" class="btn-hm btn-hm-solid <?= !empty($m['liked']) ? 'is-liked' : '' ?>"
                                    data-card-action="like" data-like-label="Thả tim">
                                <?= $ic($ic_heart) ?><span class="js-like-text"><?= !empty($m['liked']) ? 'Đã thích' : 'Thả tim' ?></span>
                            </button>
                        <?php endif; ?>
                    </div>
                </article>
