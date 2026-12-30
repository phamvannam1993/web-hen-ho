<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Các việc chạy nền của hệ thống email.
 *
 * Chỉ chạy được từ dòng lệnh (php index.php cron ...), không gọi qua trình
 * duyệt được — tránh ai đó bấm URL để ép gửi thư hàng loạt.
 *
 * Lịch chạy đề nghị (giờ Việt Nam, GMT+7):
 *   * * * * *  php index.php cron worker      # gửi thư trong hàng đợi, mỗi phút
 *   0 8,20 * * * php index.php cron goi_y_ngay # gợi ý + thông báo + bot, hai lượt
 *   5 8 * * * php index.php cron goi_y       # email gợi ý / quay lại
 *   # keo_lai và nhac_ho_so gọi lại goi_y; không cần lịch riêng.
 *   0 20 * * * php index.php cron gom_thong_bao  # gom lượt thích/xem, 20h
 */
class Cron extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!is_cli()) {
            show_404();
        }
        dong_bo_mui_gio_db($this);
        $this->load->model(array('m_email', 'm_user', 'm_interaction'));
        $this->load->library(array('mailer', 'emailer'));
    }

    private function noi($chu)
    {
        echo date('H:i:s') . '  ' . $chu . PHP_EOL;
    }

    /* ===================== Gửi thư trong hàng đợi ===================== */

    /**
     * Chỉ cho một tiến trình chạy tại một thời điểm.
     *
     * worker hẹn mỗi phút, mà gửi qua SMTP thì có lúc lâu hơn một phút. Không
     * khoá lại thì cron chạy chồng lên nhau, hai tiến trình cùng bốc một thư
     * trong hàng đợi và người nhận lãnh hai bản giống hệt.
     *
     * @return resource|false giữ lại để khoá không bị nhả sớm
     */
    private function khoa($ten)
    {
        $f = fopen(sys_get_temp_dir() . '/cupid-cron-' . $ten . '.lock', 'c');
        if (!$f) {
            return false;   // không tạo được khoá thì cứ chạy, còn hơn đứng im
        }
        if (!flock($f, LOCK_EX | LOCK_NB)) {
            fclose($f);
            return false;
        }
        return $f;
    }

    public function worker($limit = 50)
    {
        $worker_lock = $this->khoa('worker');
        if ($worker_lock === false) {
            return;   // lượt trước còn đang chạy, để yên cho nó làm nốt
        }

        $cho = $this->m_email->den_han((int) $limit);
        if (!$cho) {
            return;   // im lặng khi không có gì, tránh rác log cron
        }

        // Chưa khai báo SMTP thì dừng hẳn, KHÔNG đụng vào hàng đợi. Nếu cứ thử
        // gửi, mọi thư đều hỏng rồi bị tính là bounce, và chỉ sau ba lượt là
        // toàn bộ người dùng bị đánh dấu ngừng nhận email — hỏng dữ liệu thật
        // chỉ vì một lỗi cấu hình.
        if (!$this->mailer->enabled() || !getenv('MAIL_FROM_ADDRESS')) {
            $this->noi('worker: chưa cấu hình MAIL_* trong .env, tạm dừng (' . count($cho) . ' thư vẫn nằm chờ)');
            return;
        }

        $gui = $bo = $hong = 0;
        foreach ($cho as $thu) {
            $payload = json_decode($thu['payload'], true) ?: array();
            if ($thu['type'] === 'new_message') {
                // Hàng đợi cũ có thể còn phần xem trước; bỏ trước khi dựng email.
                unset($payload['preview']);
            }

            // Tới giờ gửi mới kiểm tra lại điều kiện: hoàn cảnh có thể đã đổi
            $ly_do = $this->con_hop_le($thu);
            if ($ly_do !== true) {
                if ($ly_do === 'daily_cap') {
                    $this->db->where('id', $thu['id'])->update('email_queue', array(
                        'send_after' => date('Y-m-d 08:05:00', strtotime('tomorrow'))));
                    continue;
                }
                $this->m_email->danh_dau_bo_qua($thu['id'], $ly_do);
                $bo++;
                continue;
            }

            // A queued activation reminder follows the member's current next step.
            if ($thu['type'] === 'activation_nudge') {
                $recipient = $this->m_user->find($thu['user_id']);
                $payload['verify'] = empty($recipient['email_verified_at']);
                $payload['missing'] = array_values($this->m_user->thieu_thong_tin($recipient['id']));
                $payload['review'] = !$payload['verify'] && !$payload['missing'] && $recipient['status'] === 'pending';
                $payload['link'] = site_url($payload['verify'] ? 'xac-thuc' : ($payload['review'] ? 'tai-khoan' : 'tai-khoan/bat-dau'));
                $thu['subject'] = $payload['verify'] ? 'Xác nhận email để bắt đầu kết nối tại Saigon Cupid'
                    : ($payload['review'] ? 'Theo dõi trạng thái tài khoản Saigon Cupid của bạn' : 'Hoàn thiện hồ sơ để tìm người phù hợp với bạn');
            }

            // Mọi nút bấm đi vòng qua bộ đếm để biết thư nào thực sự kéo được
            // người quay lại. Chỉ bọc các khoá là đường dẫn nội bộ.
            foreach (array('link', 'link_like') as $khoa) {
                if (!empty($payload[$khoa])) {
                    $payload[$khoa] = site_url('email/bam/' . (int) $thu['id'])
                        . '?u=' . urlencode($payload[$khoa]);
                }
            }

            $p = $this->m_email->prefs($thu['user_id']);
            $payload['ly_do']        = 'Bạn nhận thư này vì đang dùng tài khoản tại '
                . setting('site_name', 'Saigon Cupid') . '.';
            $payload['link_cai_dat'] = site_url('tai-khoan/email');
            $payload['link_huy']     = site_url('email/huy/' . $p['token']);
            $payload['link_mo']      = site_url('email/mo/' . (int) $thu['id']);

            if ($this->mailer->send($thu['to_email'], $thu['subject'], $thu['view'], $payload)) {
                $this->m_email->danh_dau_gui($thu['id']);
                $gui++;
            } else {
                $this->m_email->danh_dau_hong($thu['id'], $thu['user_id'], $thu['attempts'], 'SMTP gửi thất bại');
                $hong++;
            }
        }

        $this->noi("worker: gửi $gui, bỏ qua $bo, hỏng $hong");
    }

    /**
     * Điều kiện gửi được kiểm lại ngay trước lúc gửi.
     * Trả về true, hoặc một chuỗi lý do bỏ qua.
     */
    private function con_hop_le(array $thu)
    {
        $recipient = $this->m_user->find($thu['user_id']);
        if (!$recipient || !empty($recipient['deleted_at'])
            || !in_array($recipient['status'], array('active', 'pending'), true)
            || !filter_var($recipient['email'] ?? '', FILTER_VALIDATE_EMAIL)) return 'Recipient unavailable';
        if ($recipient['email'] !== $thu['to_email']) return 'Recipient email changed';
        if ($thu['type'] === 'new_message' && !empty($thu['related_id'])) {
            try {
                $this->load->model('m_conversation_notification');
                if (!$this->m_conversation_notification->enabled($thu['related_id'],$thu['user_id'])) return 'Conversation notifications disabled';
            } catch (Throwable $e) { return 'Conversation notification preferences unavailable'; }
        }
        if ($thu['type'] === 'match_suggest'
            && (!$this->tim_nguoi_hop($recipient, $thu['related_id'])
                || empty($recipient['email_verified_at']) || $this->m_user->thieu_thong_tin($recipient['id']))) {
            return 'Suggested profile or recipient no longer eligible';
        }
        if ($thu['type'] === 'activation_nudge'
            && !empty($recipient['email_verified_at']) && !$this->m_user->thieu_thong_tin($recipient['id'])
            && $recipient['status'] === 'active') return 'Setup already completed';
        if ($thu['type'] === 'profile_nudge' && !$this->m_user->thieu_thong_tin($recipient['id'])) return 'Profile already completed';
        if ($this->m_email->duoc_gui($thu['user_id'], $thu['type'], true)
            && !$this->m_email->duoc_gui($thu['user_id'], $thu['type'])) return 'daily_cap';
        if (!$this->m_email->duoc_gui($thu['user_id'], $thu['type'])) {
            return 'Người nhận đã tắt loại thư này hoặc đã chạm trần thư trong ngày';
        }

        return true;
    }

    /* ===================== Gợi ý ghép đôi ===================== */

    public function goi_y()
    {
        $lock = $this->khoa('retention');
        if ($lock === false) return;
        // LEFT JOIN includes legacy/new members without an email_prefs record.
        // No verification/completion/activity cutoff: everyone is considered.
        $members = $this->db->query(
            "SELECT u.* FROM users u LEFT JOIN email_prefs p ON p.user_id = u.id
              WHERE u.status IN ('active', 'pending') AND u.role = 'member'
                AND u.deleted_at IS NULL AND u.email IS NOT NULL AND u.email <> ''
                AND (p.user_id IS NULL OR p.disabled_at IS NULL)
              ORDER BY u.id"
        )->result_array();
        $queued = 0;
        foreach ($members as $u) {
            $prefs = $this->m_email->prefs($u['id']);
            $days = max(1, (int) ($prefs['match_every_days'] ?? 2));
            $last_active = strtotime($u['last_active_at'] ?: $u['created_at']);
            if ($last_active && $last_active < time() - 30 * 86400) $days = max(7, $days);
            if (!$this->m_email->retention_due($u['id'], $days)) continue;
            if (!filter_var($u['email'], FILTER_VALIDATE_EMAIL)) continue;
            $missing = $this->m_user->thieu_thong_tin($u['id']);
            $verify = empty($u['email_verified_at']);
            if ($verify || $missing || $u['status'] === 'pending') {
                if ($this->emailer->activation_nudge($u['id'], $verify, $missing)) $queued++;
                continue;
            }
            if (empty($prefs['match_suggest'])) continue;
            $match = $this->tim_nguoi_hop($u);
            if ($match) {
                if ($this->emailer->match_suggest($u['id'], $match, $match['diem_phan_tram'])) $queued++;
            } elseif ($this->emailer->re_engage($u['id'], $this->m_interaction->liked_me_count($u['id']), array())) {
                $queued++;
            }
        }
        $this->noi('retention: queued ' . $queued . ' / considered ' . count($members));
    }

    /**
     * Chọn một người phù hợp nhất để gợi ý.
     * Thang điểm theo đặc tả: cùng tỉnh +10, tuổi lệch ≤3 +5, mới hoạt động +5,
     * có ảnh +3.
     */
    private function tim_nguoi_hop(array $u, $target_id = null)
    {
        $pref = $this->db->where('user_id', $u['id'])->get('user_preferences')->row_array();
        $muon = $pref['seeking_gender'] ?? 'all';
        $tuoi = age_from($u['birthday']) ?: 0;
        $complete = $this->m_user->dieu_kien_ho_so_du('u2');
        $age_min = max(18, (int) ($pref['age_min'] ?? 18));
        $age_max = (int) ($pref['age_max'] ?? 60);
        if ($age_max < $age_min) return null;
        $purpose = $pref['purpose'] ?? '';
        if (!in_array($muon, array('all', 'male', 'female'), true)) return null;
        $target = $target_id !== null ? ' AND u2.id = ' . (int) $target_id : '';
        $recent = $target_id === null ? " AND NOT EXISTS (SELECT 1 FROM email_queue q
                   WHERE q.user_id = " . (int) $u['id'] . " AND q.type = 'match_suggest'
                     AND q.related_id = u2.id AND q.status IN ('pending', 'sent')
                     AND q.created_at >= '" . date('Y-m-d H:i:s', time() - 7 * 86400) . "')" : '';

        $rows = $this->db->query(
            "SELECT u2.*, p.name AS province_name,
                    (SELECT GROUP_CONCAT(i.name ORDER BY i.name SEPARATOR '|')
                       FROM user_interests ui JOIN interests i ON i.id = ui.interest_id
                      WHERE ui.user_id = u2.id) AS interest_names,
                    (  IF(u2.province_id IS NOT NULL AND u2.province_id = ?, 10, 0)
                     + IF(ABS(TIMESTAMPDIFF(YEAR, u2.birthday, CURDATE()) - ?) <= 3, 5, 0)
                     + IF(u2.last_active_at > NOW() - INTERVAL 1 DAY, 5, 0)
                     + IF(u2.avatar IS NOT NULL AND u2.avatar <> '', 3, 0)
                    ) AS diem
               FROM users u2
          LEFT JOIN provinces p ON p.id = u2.province_id
              WHERE u2.id <> ?
                AND u2.status = 'active' AND u2.role = 'member' AND u2.deleted_at IS NULL
                AND (? = 'all' OR u2.gender = ?)
                AND TIMESTAMPDIFF(YEAR, u2.birthday, CURDATE()) BETWEEN ? AND ?
                AND $complete
                AND EXISTS (SELECT 1 FROM user_preferences candidate_pref WHERE candidate_pref.user_id = u2.id
                            AND (? = '' OR candidate_pref.purpose = ?))
                $target $recent
                AND u2.id NOT IN (SELECT passed_id FROM user_passes WHERE user_id = ?)
                AND u2.last_active_at >= ?
                AND u2.id NOT IN (SELECT target_id FROM likes
                                   WHERE user_id = ? AND target_type = 'user')
                AND u2.id NOT IN (SELECT IF(user_low_id = ?, user_high_id, user_low_id)
                                    FROM matches WHERE ? IN (user_low_id, user_high_id))
                AND u2.id NOT IN (SELECT blocked_id FROM blocks WHERE user_id = ?)
                AND u2.id NOT IN (SELECT user_id FROM blocks WHERE blocked_id = ?)
           ORDER BY diem DESC, u2.last_active_at DESC
              LIMIT 1",
            array(
                (int) $u['province_id'], $tuoi, $u['id'],
                $muon, $muon, $age_min, $age_max, $purpose, $purpose, $u['id'],
                date('Y-m-d H:i:s', strtotime('-30 days')),
                $u['id'], $u['id'], $u['id'], $u['id'], $u['id'],
            )
        )->result_array();

        if (!$rows) {
            return null;
        }
        $m = $rows[0];
        // Quy đổi điểm thực; không nâng điểm thấp lên một mức phần trăm giả.
        $m['diem_phan_tram'] = max(0, min(100, (int) round((int) $m['diem'] * 100 / 23)));
        return $m;
    }

    /* ===================== Gom thông báo cuối ngày ===================== */

    public function gom_thong_bao()
    {
        $tu = date('Y-m-d H:i:s', strtotime('-24 hours'));

        $rows = $this->db->query(
            "SELECT l.target_id AS user_id, COUNT(*) AS so
               FROM likes l
               JOIN users u ON u.id = l.target_id
               JOIN email_prefs p ON p.user_id = u.id
              WHERE l.target_type = 'user' AND l.status = 'pending' AND l.created_at >= ?
                AND u.status = 'active' AND u.deleted_at IS NULL
                AND p.notification = 1 AND p.disabled_at IS NULL
           GROUP BY l.target_id",
            array($tu)
        )->result_array();

        $gui = 0;
        foreach ($rows as $r) {
            $avatars = array();
            $ds = $this->db->select('u.avatar, u.gender')->from('likes l')
                ->join('users u', 'u.id = l.user_id')
                ->where('l.target_type', 'user')->where('l.target_id', $r['user_id'])
                ->where('l.status', 'pending')->where('l.created_at >=', $tu)
                ->limit(5)->get()->result_array();
            foreach ($ds as $a) {
                $avatars[] = avatar_url($a['avatar'], $a['gender']);
            }

            $u = $this->m_user->find($r['user_id']);
            if ($this->emailer->batch_likes($r['user_id'], $r['so'], $avatars, !empty($u['is_vip']))) {
                $gui++;
            }
        }

        $this->noi("gom lượt thích: xếp hàng $gui thư");
        $this->gom_luot_xem($tu);
    }

    /** Gom lượt xem hồ sơ trong ngày thành một thư. */
    private function gom_luot_xem($tu)
    {
        $rows = $this->db->query(
            "SELECT v.owner_id AS user_id, COUNT(*) AS so
               FROM profile_views v
               JOIN users u ON u.id = v.owner_id
               JOIN users w ON w.id = v.viewer_id AND w.deleted_at IS NULL
               JOIN email_prefs p ON p.user_id = u.id
              WHERE v.viewed_at >= ?
                AND u.status = 'active' AND u.deleted_at IS NULL
                AND p.notification = 1 AND p.disabled_at IS NULL
           GROUP BY v.owner_id",
            array($tu)
        )->result_array();

        $gui = 0;
        foreach ($rows as $r) {
            if ($this->emailer->batch_views($r['user_id'], $r['so'])) {
                $gui++;
            }
        }
        $this->noi("gom lượt xem hồ sơ: xếp hàng $gui thư");
    }

    /* ===================== Gợi ý mỗi ngày ===================== */

    /**
     * Chốt hồ sơ khác giới phù hợp cho người còn hoạt động trong 30 ngày.
     * Chạy 8h và 20h; khoá duy nhất (user_id, match_date, match_slot) chống trùng.
     */
    public function goi_y_ngay()
    {
        $guideHour = (int)date('G');
        $this->load->model('m_daily');

        $het = $this->m_daily->het_han();
        $ds = $this->db->select('id')->from('users')
            ->where('status', 'active')->where('role', 'member')->where('deleted_at', null)
            ->where('last_active_at >=', date('Y-m-d H:i:s', strtotime('-30 days')))
            ->get()->result_array();

        $tao = $da_co = $khong_co = 0;
        foreach ($ds as $u) {
            $daily = $this->m_daily->tao_cho($u['id']);
            if (!$daily) { $khong_co++; continue; }
            // Phân biệt "vừa chốt mới" với "hôm nay đã có rồi", để chạy lại cron
            // không báo con số sai lệch.
            $this->m_daily->vua_tao ? $tao++ : $da_co++;
        }
        $this->noi("gợi ý hôm nay: chốt mới $tao, đã có sẵn $da_co / " . count($ds)
            . " người, chưa có người phù hợp $khong_co; đánh dấu hết hạn $het gợi ý cũ");
        $this->guide_members($ds,$guideHour);
    }

    private function guide_members(array $members, $hour)
    {
        require_once APPPATH.'libraries/Inbox_guide.php';
        $setting = $this->db->get_where('settings',array('key'=>'inbox_guide'))->row_array();
        $config = Inbox_guide::read($setting['value'] ?? '');
        if (!$config['enabled'] || $hour !== $config['hour'] || !$members) return;
        $lock = $this->khoa('inbox-guide');
        if (!$lock) return;
        if (!$this->db->table_exists('inbox_notice_deliveries')) {
            $this->noi('Cần chạy php database/migrate_inbox_notices.php để gửi hướng dẫn.');
            return;
        }
        $this->load->model('m_inbox_notice');
        $bot = $this->m_user->notification_bot_id();
        $sent = $failed = 0;
        foreach ($members as $member) {
            try {
                if ($this->m_inbox_notice->remind($member['id'],$bot,$config)) $sent++;
            } catch (Throwable $error) {
                $failed++;
                log_message('error','Inbox guide #'.$member['id'].' '.$error->getMessage());
            }
        }
        $this->noi("Bot hướng dẫn đã gửi $sent tin, gặp $failed lỗi.");
    }

    /* ===================== Nhắc giữ chuỗi ===================== */

    /**
     * Nhắc những ai đang có chuỗi mà hôm nay chưa ghé — chạy 20h.
     *
     * Chỉ nhắc người thật sự sắp mất cái gì đó (chuỗi từ 2 ngày trở lên), để
     * lời nhắc còn có sức nặng. Người mới có 1 ngày thì mất cũng chẳng tiếc,
     * nhắc chỉ thành phiền.
     */
    public function nhac_chuoi()
    {
        $this->load->model(array('m_streak', 'm_notification'));

        $ds = $this->db->select('u.id, u.display_name, u.nickname, s.current_streak')
            ->from('user_streaks s')
            ->join('users u', 'u.id = s.user_id')
            ->where('u.status', 'active')->where('u.deleted_at', null)
            ->where('s.current_streak >=', 2)
            ->where('s.last_active_date <', date('Y-m-d'))
            ->get()->result_array();

        $gui = 0;
        foreach ($ds as $u) {
            $this->m_notification->push($u['id'], 'system',
                'Chuỗi ' . (int) $u['current_streak'] . ' ngày của bạn sắp mất!',
                'Ghé vào trước nửa đêm để giữ chuỗi nhé.',
                site_url('tai-khoan/chuoi'));
            $gui++;
        }

        $this->noi("nhắc giữ chuỗi: $gui người");
    }

    /* ===================== Kéo người vắng lâu quay lại ===================== */

    public function keo_lai()
    {
        $this->goi_y();
    }

    /* ===================== Nhắc hoàn thiện hồ sơ ===================== */

    /**
     * Hai thư nhắc nhẹ cho người mới mà hồ sơ vẫn bị ẩn (thiếu ảnh, khu vực…):
     * lần 1 sau 1 ngày, lần 2 sau 3 ngày kể từ lúc đăng ký. Không bao giờ quá 2.
     * Chạy mỗi ngày một lần, giờ nào cũng được.
     */
    public function nhac_ho_so()
    {
        $this->goi_y();
    }
}
