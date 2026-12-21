<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Two recommendation rounds per day: 08:00 and 20:00 Vietnam time. */
class M_daily extends CI_Model
{
    /** Lần gọi tao_cho() gần nhất có thực sự chốt gợi ý mới hay không. */
    public $vua_tao = false;

    protected function now() { return time(); }

    private function bat_dau_luot($now = null)
    {
        $time = (new DateTimeImmutable('@' . ($now ?? $this->now())))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'));
        $hour = (int)$time->format('H');
        if ($hour < 8) $time = $time->modify('-1 day');
        return $time->setTime($hour >= 8 && $hour < 20 ? 8 : 20, 0);
    }

    private function ngay_goi_y($now = null) { return $this->bat_dau_luot($now)->format('Y-m-d'); }
    private function khung_goi_y($now = null) { return (int)$this->bat_dau_luot($now)->format('H'); }
    private function han_dung($now = null) { return $this->bat_dau_luot($now)->modify('+12 hours')->format('Y-m-d H:i:s'); }
    private function con_han($expires)
    {
        return (new DateTimeImmutable($expires, new DateTimeZone('Asia/Ho_Chi_Minh')))->getTimestamp() > $this->now();
    }

    /** Gợi ý của hôm nay, kèm hồ sơ người được gợi ý. */
    public function today($user_id)
    {
        $now = $this->now();
        $row = $this->db->select('d.*, u.display_name, u.nickname, u.slug, u.avatar, u.gender,
                                  u.birthday, u.bio, u.job, u.height_cm, u.marital_status,
                                  u.last_active_at, p.name AS province_name,
                                  (SELECT GROUP_CONCAT(i.name ORDER BY i.name SEPARATOR "|")
                                     FROM user_interests ui JOIN interests i ON i.id = ui.interest_id
                                    WHERE ui.user_id = u.id) AS interest_names')
            ->from('daily_matches d')
            ->join('users u', 'u.id = d.match_user_id')
            ->join('provinces p', 'p.id = u.province_id', 'left')
            ->where('d.user_id', (int) $user_id)
            ->where('d.match_date', $this->ngay_goi_y($now))->where('d.match_slot', $this->khung_goi_y($now))
            ->where('u.profile_visible', 1)
            ->where('u.deleted_at', null)
            ->get()->row_array();

        if (!$row) {
            return null;
        }

        // Recheck saved suggestions against the current profile/preferences.
        // Keep answered cards visible, but never offer an ineligible pending card.
        $owner = $this->db->where('id', (int) $user_id)->get('users')->row_array();
        if (!$owner || !$this->tim_ung_vien($owner, (int) $row['match_user_id'],
                (int) $row['id'], $row['status'] === 'pending')) {
            return null;
        }

        // Quá hạn mà cron chưa kịp quét thì đánh dấu ngay khi đọc
        if ($row['status'] === 'pending' && !$this->con_han($row['expires_at'])) {
            $this->db->where('id', $row['id'])->update('daily_matches', array('status' => 'expired'));
            $row['status'] = 'expired';
        }
        return $row;
    }

    /**
     * Chọn hồ sơ khác giới phù hợp nhất cho lượt hiện tại.
     * Trả về mảng gợi ý, hoặc null nếu không tìm được ai.
     */
    public function tao_cho($user_id)
    {
        $this->vua_tao = false;
        $now = $this->now();
        $user_id = (int) $user_id;
        $u = $this->db->where('id', $user_id)->get('users')->row_array();
        if (!$u) {
            return null;
        }

        // Mỗi lượt chỉ chốt một hồ sơ; chạy lại không đổi người
        $da_co = $this->db->where('user_id', $user_id)->where('match_date', $this->ngay_goi_y($now))->where('match_slot', $this->khung_goi_y($now))
            ->count_all_results('daily_matches') > 0;
        if ($da_co) {
            $this->vua_tao = false;
            $this->notify_today($user_id);
            return $this->today($user_id);
        }

        $chon = $this->tim_ung_vien($u);
        if (!$chon) {
            return null;
        }

        $inserted = $this->db->query('INSERT IGNORE INTO daily_matches
            (user_id,match_user_id,match_date,match_slot,score,expires_at) VALUES (?,?,?,?,?,?)', array(
                $user_id, (int)$chon['id'], $this->ngay_goi_y($now), $this->khung_goi_y($now), (int)$chon['diem'], $this->han_dung($now),
            ));
        if (!$inserted) return null;
        $this->vua_tao = $this->db->affected_rows() === 1;
        $this->notify_today($user_id);
        return $this->today($user_id);
    }

    /** Both channels use the current 08:00 or 20:00 recommendation round. */
    public function notify_today($user_id)
    {
        $daily = $this->today((int)$user_id);
        if (!$daily || $daily['status'] !== 'pending' || !$this->con_han($daily['expires_at'])) return null;
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;
        try {
            $this->load->model('m_inbox_notice');
            return $this->m_inbox_notice->deliver((int)$user_id, (int)$daily['match_user_id'], 'daily_match', (int)$daily['id']);
        } catch (Throwable $error) {
            log_message('error', 'Daily match notification for user ' . (int)$user_id . ': ' . $error->getMessage());
            return null;
        } finally {
            $this->db->db_debug = $debug;
        }
    }

    /**
     * Thang điểm đúng mục 1.3 của đặc tả:
     * cùng tỉnh +10, tuổi lệch ≤3 +5, hoạt động trong 24h +5, có ảnh +3,
     * bio từ 50 ký tự +2, mỗi sở thích trùng +1. Hoà điểm thì bốc ngẫu nhiên.
     */
    private function tim_ung_vien(array $u, $target_id = null, $daily_id = 0, $pending = true)
    {
        $pref = $this->db->where('user_id', $u['id'])->get('user_preferences')->row_array();
        if (!$pref || !in_array($pref['seeking_gender'] ?? '', array('male', 'female', 'all'), true)) {
            return null;
        }
        $muon = array('male'=>'female', 'female'=>'male')[$u['gender'] ?? ''] ?? null;
        if (!$muon) return null;
        $age_min = max(18, (int) ($pref['age_min'] ?? 18));
        $age_max = (int) ($pref['age_max'] ?? 60);
        if ($age_max < $age_min) {
            return null;
        }
        $this->load->model('m_user');
        $complete = $this->m_user->dieu_kien_ho_so_du('u2');
        $tuoi = age_from($u['birthday']) ?: 0;

        $exclude = $pending ? "
                AND u2.id NOT IN (SELECT target_id FROM likes
                                   WHERE user_id = ? AND target_type = 'user')
                AND u2.id NOT IN (SELECT passed_id FROM user_passes WHERE user_id = ?)
                AND u2.id NOT IN (SELECT IF(user_low_id = ?, user_high_id, user_low_id)
                                    FROM matches WHERE ? IN (user_low_id, user_high_id))" : '';
        $bindings = array((int) $u['province_id'], $tuoi, $u['id'], $u['id'],
            $muon, $muon, $age_min, $age_max);
        if ($pending) {
            array_push($bindings, $u['id'], $u['id'], $u['id'], $u['id']);
        }
        array_push($bindings, $u['id'], $u['id'], $u['id'], (int) $daily_id);
        $target = '';
        if ($target_id !== null) {
            $target = ' AND u2.id = ?';
            $bindings[] = (int) $target_id;
        }

        $rows = $this->db->query(
            "SELECT u2.id,
                    (  IF(u2.province_id IS NOT NULL AND u2.province_id = ?, 10, 0)
                     + IF(ABS(TIMESTAMPDIFF(YEAR, u2.birthday, CURDATE()) - ?) <= 3, 5, 0)
                     + IF(u2.last_active_at > NOW() - INTERVAL 1 DAY, 5, 0)
                     + IF(u2.avatar IS NOT NULL AND u2.avatar <> '', 3, 0)
                     + IF(CHAR_LENGTH(COALESCE(u2.bio, '')) >= 50, 2, 0)
                     + (SELECT COUNT(*) FROM user_interests a
                          JOIN user_interests b ON b.interest_id = a.interest_id AND b.user_id = u2.id
                         WHERE a.user_id = ?)
                    ) AS diem
               FROM users u2
              WHERE u2.id <> ?
                AND u2.status = 'active' AND u2.role = 'member' AND u2.deleted_at IS NULL
                AND (? = 'all' OR u2.gender = ?)
                AND TIMESTAMPDIFF(YEAR, u2.birthday, CURDATE()) BETWEEN ? AND ?
                AND u2.last_active_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)
                AND $complete
                AND EXISTS (SELECT 1 FROM user_preferences ready WHERE ready.user_id = u2.id
                            AND ready.seeking_gender <> '' AND ready.purpose <> '')
                $exclude
                AND u2.id NOT IN (SELECT blocked_id FROM blocks WHERE user_id = ?)
                AND u2.id NOT IN (SELECT user_id FROM blocks WHERE blocked_id = ?)
                -- Đã từng được gợi ý rồi thì không gợi lại
                AND u2.id NOT IN (SELECT match_user_id FROM daily_matches WHERE user_id = ? AND id <> ?)
                $target
           ORDER BY diem DESC, RAND()
              LIMIT 1",
            $bindings
        )->result_array();

        return $rows ? $rows[0] : null;
    }

    /**
     * Người dùng bấm Thích hoặc Bỏ qua.
     * Trả về ['ok'=>bool, 'matched'=>bool, 'message'=>string].
     */
    public function tra_loi($user_id, $id, $hanh_dong)
    {
        $row = $this->db->where('id', (int) $id)->where('user_id', (int) $user_id)
            ->get('daily_matches')->row_array();

        if (!$row) {
            return array('ok' => false, 'matched' => false, 'message' => 'Không tìm thấy gợi ý này.');
        }
        if ($row['status'] !== 'pending') {
            return array('ok' => false, 'matched' => false, 'message' => 'Gợi ý này đã được trả lời hoặc đã hết hạn.');
        }
        if (!$this->con_han($row['expires_at'])) {
            $this->db->where('id', $row['id'])->update('daily_matches', array('status' => 'expired'));
            return array('ok' => false, 'matched' => false,
                'message' => 'Gợi ý đã hết hạn. Quay lại ở lượt 8h hoặc 20h tiếp theo nhé!');
        }

        // A stale page must not like a profile that no longer meets the filters.
        $current = $this->today($user_id);
        if (!$current || (int) $current['id'] !== (int) $id) {
            return array('ok' => false, 'matched' => false,
                'message' => 'Hồ sơ này không còn phù hợp với tiêu chí hiện tại. Vui lòng tải lại trang.');
        }

        $this->load->model('m_interaction');

        if ($hanh_dong === 'skip') {
            // Bỏ qua thì ghi luôn vào user_passes để không bao giờ gợi lại
            $this->db->replace('user_passes', array(
                'user_id' => (int) $user_id, 'passed_id' => (int) $row['match_user_id'],
            ));
            $this->db->where('id', $row['id'])->update('daily_matches', array('status' => 'skipped'));
            return array('ok' => true, 'matched' => false, 'message' => 'Đã bỏ qua. Hẹn bạn ở lượt gợi ý tiếp theo!');
        }

        $kq = $this->m_interaction->toggle_like($user_id, 'user', $row['match_user_id']);
        if (isset($kq['ok']) && !$kq['ok']) {
            return $kq;
        }
        $this->db->where('id', $row['id'])->update('daily_matches', array(
            'status' => !empty($kq['matched']) ? 'matched' : 'liked',
        ));

        return array(
            'ok'      => true,
            'matched' => !empty($kq['matched']),
            'message' => !empty($kq['matched'])
                ? 'Ghép đôi thành công! Hai bạn có thể nhắn tin cho nhau.'
                : 'Đã gửi lượt thích. Chờ người ấy trả lời nhé!',
        );
    }

    /** Đánh dấu hết hạn cho các gợi ý quá giờ (cron gọi). */
    public function het_han()
    {
        $this->db->where('status', 'pending')
            ->where('expires_at <=', (new DateTimeImmutable('@' . $this->now()))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))->format('Y-m-d H:i:s'))
            ->update('daily_matches', array('status' => 'expired'));
        return $this->db->affected_rows();
    }

    /** Lịch sử gợi ý đã nhận. */
    public function history($user_id, $limit = 30, $with_card_details = false)
    {
        $this->load->model('m_user');
        $visible = $this->m_user->dieu_kien_ho_so_du('u');
        $user_id = (int) $user_id;
        $this->db->select('d.*, u.display_name, u.nickname, u.slug, u.avatar, u.gender, u.birthday')
            ->from('daily_matches d')->join('users u', 'u.id = d.match_user_id')
            ->where('d.user_id', $user_id)->where('u.deleted_at', null)->where($visible, null, false);
        if ($with_card_details) {
            $this->db->select('u.charge_enabled, u.height_cm, u.marital_status, p.name AS province_name')
                ->join('provinces p', 'p.id = u.province_id', 'left')
                ->where('u.status', 'active')
                ->where("u.id NOT IN (SELECT blocked_id FROM blocks WHERE user_id = $user_id)", null, false)
                ->where("u.id NOT IN (SELECT user_id FROM blocks WHERE blocked_id = $user_id)", null, false);
        }
        return $this->db->order_by('d.match_date', 'DESC')->order_by('d.match_slot', 'DESC')->limit($limit)->get()->result_array();
    }
}
