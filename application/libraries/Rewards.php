<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Xu thưởng theo mốc hồ sơ, nhiệm vụ Clubs, kết nối và tặng quà.
 *
 * Mốc được suy ra từ dữ liệu thật, nên gọi sync() bao nhiêu lần cũng được:
 * khoá chính (user_id, code) của reward_claims bảo đảm mỗi mốc chỉ ghi một lần.
 * Đạt mốc chỉ ghi nhận và báo tin; xu vào ví khi thành viên bấm Nhận (claim).
 */
class Rewards
{
    const MIN_MESSAGE_LENGTH = 10;

    public static function definitions()
    {
        static $list;
        if ($list === null) $list = require APPPATH . 'config/rewards.php';
        return $list;
    }

    /** Dùng trong luồng chính (gửi tin, lưu hồ sơ...): lỗi thưởng xu không được làm hỏng thao tác đó. */
    public static function run($db, $user_id)
    {
        $debug = $db->db_debug;
        $db->db_debug = false;
        try {
            return self::sync($db, $user_id);
        } catch (Throwable $e) {
            log_message('error', 'Rewards for user ' . (int) $user_id . ': ' . $e->getMessage());
            return array();
        } finally {
            $db->db_debug = $debug;
        }
    }

    /** Có bảng và đã nâng cấp sang kiểu bấm nhận. */
    private static function ready($db) { return $db->table_exists('reward_claims') && $db->field_exists('claimed_at', 'reward_claims'); }

    /** Ghi nhận mọi mốc vừa đạt, rồi trả về danh sách mốc kèm tiến độ. */
    public static function sync($db, $user_id)
    {
        $user_id = (int) $user_id;
        if ($user_id < 1 || !self::ready($db)) return array();
        $list = self::mark_reached($db, $user_id);

        // Người được mời vừa đủ điều kiện thì ghi mốc mời bạn cho người mời.
        $inviter = $db->query('SELECT r.inviter_id FROM referrals r
            LEFT JOIN reward_claims c ON c.user_id=r.inviter_id AND c.code=?
            WHERE r.invitee_id=? AND c.user_id IS NULL', array('club_invite', $user_id))->row_array();
        if ($inviter) self::mark_reached($db, (int) $inviter['inviter_id'], array('club_invite'));
        return $list;
    }

    private static function mark_reached($db, $user_id, $only = null)
    {
        $reached = array_column($db->query('SELECT code, coins, claimed_at FROM reward_claims WHERE user_id=?', array($user_id))->result_array(), null, 'code');
        $user = $db->query('SELECT * FROM users WHERE id=? AND status=? AND deleted_at IS NULL', array($user_id, 'active'))->row_array();
        $result = array();
        $profile = null;
        foreach (self::definitions() as $code => $item) {
            if ($only && !in_array($code, $only, true)) continue;
            $done = isset($reached[$code]);
            $progress = $item['goal'];
            if (!$done) {
                if ($user && $item['group'] === 'profile' && $profile === null) $profile = self::profile_progress($db, $user);
                $progress = !$user ? 0 : ($item['group'] === 'profile' ? $profile[$code] : self::activity_progress($db, $user_id, $code));
                if ($progress >= $item['goal']) $done = self::reach($db, $user_id, $code, $item);
            }
            $result[] = array('code'=>$code, 'progress'=>min($item['goal'], $progress), 'done'=>$done, 'claimed'=>!empty($reached[$code]['claimed_at']),
                'coins'=>(int) ($reached[$code]['coins'] ?? $item['coins'])) + $item;
        }
        return $result;
    }

    private static function profile_progress($db, $user)
    {
        $steps = array(
            'profile_avatar'    => (int) !empty($user['avatar']),
            'profile_area'      => (int) !empty($user['province_id']),
            'profile_bio'       => (int) (trim((string) $user['bio']) !== ''),
            'profile_interests' => (int) (bool) $db->query('SELECT 1 FROM user_interests WHERE user_id=? LIMIT 1', array($user['id']))->row_array(),
        );
        $steps['profile_full'] = array_sum($steps);
        return $steps;
    }

    private static function activity_progress($db, $user_id, $code)
    {
        $queries = array(
            'club_join' => array('SELECT COUNT(*) AS n FROM chat_group_people WHERE user_id=? AND agreed_at IS NOT NULL AND is_banned=0', array($user_id)),
            'club_messages' => array("SELECT COUNT(DISTINCT TRIM(content)) AS n FROM room_messages
                WHERE user_id=? AND type='text' AND deleted_at IS NULL AND CHAR_LENGTH(TRIM(content))>=?", array($user_id, self::MIN_MESSAGE_LENGTH)),
            'club_friend' => array("SELECT COUNT(*) AS n FROM conversations c WHERE (c.user_low_id=? OR c.user_high_id=?)
                AND EXISTS (SELECT 1 FROM messages m WHERE m.conversation_id=c.id AND m.sender_id=c.user_low_id AND m.type IN ('text','image') AND m.call_id IS NULL)
                AND EXISTS (SELECT 1 FROM messages m WHERE m.conversation_id=c.id AND m.sender_id=c.user_high_id AND m.type IN ('text','image') AND m.call_id IS NULL)", array($user_id, $user_id)),
            'club_topic' => array('SELECT COUNT(*) AS n FROM room_messages r JOIN room_messages parent ON parent.id=r.reply_to_id
                WHERE r.user_id=? AND r.deleted_at IS NULL AND (parent.user_id IS NULL OR parent.user_id<>r.user_id)', array($user_id)),
            'club_invite' => array("SELECT COUNT(*) AS n FROM referrals r JOIN users u ON u.id=r.invitee_id
                WHERE r.inviter_id=? AND u.status='active' AND u.deleted_at IS NULL AND u.email_verified_at IS NOT NULL
                AND u.province_id>0 AND TRIM(COALESCE(u.avatar,''))<>''", array($user_id)),
            'connect_likes' => array("SELECT COUNT(*) AS n FROM likes WHERE user_id=? AND target_type='user'", array($user_id)),
            'connect_match' => array('SELECT COUNT(*) AS n FROM matches WHERE user_low_id=? OR user_high_id=?', array($user_id, $user_id)),
            'gift_first' => array('SELECT COUNT(*) AS n FROM gift_transfers WHERE sender_id=?', array($user_id)),
            'gift_three' => array('SELECT COUNT(DISTINCT receiver_id) AS n FROM gift_transfers WHERE sender_id=?', array($user_id)),
        );
        if (strpos($code, 'gift_') === 0 && !$db->table_exists('gift_transfers')) return 0;
        if (in_array($code, array('club_join', 'club_messages', 'club_topic'), true) && !$db->field_exists('agreed_at', 'chat_group_people')) return 0;
        return (int) $db->query($queries[$code][0], $queries[$code][1])->row_array()['n'];
    }

    /** Ghi nhận mốc và báo tin, chưa cộng xu. */
    private static function reach($db, $user_id, $code, $item)
    {
        $db->trans_begin();
        try {
            $db->query('INSERT IGNORE INTO reward_claims(user_id,code,coins,claimed_at) VALUES (?,?,?,NULL)', array($user_id, $code, $item['coins']));
            if ($db->affected_rows() === 1) {
                $db->insert('notifications', array('user_id'=>$user_id, 'type'=>'coin',
                    'title'=>'Bạn có ' . $item['coins'] . ' xu đang chờ nhận',
                    'body'=>'Đã hoàn thành “' . $item['name'] . '”. Mở Nhiệm vụ và bấm Nhận để lấy xu.',
                    'url'=>site_url('tai-khoan/nhiem-vu')));
            }
            if (!$db->trans_status()) throw new RuntimeException('Chưa ghi được mốc ' . $code . '.');
            $db->trans_commit();
            return true;
        } catch (Throwable $e) { $db->trans_rollback(); throw $e; }
    }

    /** Số nhiệm vụ đã xong mà chưa nhận xu, cho chấm đỏ trên menu. */
    public static function waiting($db, $user_id)
    {
        if (!self::ready($db)) return 0;
        return count(array_intersect(array_column($db->query('SELECT code FROM reward_claims WHERE user_id=? AND claimed_at IS NULL',
            array((int) $user_id))->result_array(), 'code'), array_keys(self::definitions())));
    }

    /** Thành viên bấm Nhận: cộng xu đúng một lần, ghi sổ, trả về số xu và số dư mới. */
    public static function claim($db, $user_id, $code)
    {
        $user_id = (int) $user_id;
        $item = is_string($code) ? (self::definitions()[$code] ?? null) : null;
        if (!$item || !self::ready($db)) throw new RuntimeException('Không tìm thấy nhiệm vụ này.', 404);
        $db->trans_begin();
        try {
            $wallet = $db->query('SELECT coin_balance FROM users WHERE id=? AND status=? AND deleted_at IS NULL FOR UPDATE', array($user_id, 'active'))->row_array();
            if (!$wallet) throw new RuntimeException('Tài khoản không có quyền thực hiện.', 403);
            $row = $db->query('SELECT coins, claimed_at FROM reward_claims WHERE user_id=? AND code=? FOR UPDATE', array($user_id, $code))->row_array();
            if (!$row) throw new RuntimeException('Bạn chưa hoàn thành nhiệm vụ này.', 422);
            if ($row['claimed_at']) throw new RuntimeException('Bạn đã nhận xu của nhiệm vụ này rồi.', 409);
            $coins = (int) $row['coins'];
            $balance = (int) $wallet['coin_balance'] + $coins;
            $db->query('UPDATE reward_claims SET claimed_at=? WHERE user_id=? AND code=?', array(date('Y-m-d H:i:s'), $user_id, $code));
            $db->query('UPDATE users SET coin_balance=? WHERE id=?', array($balance, $user_id));
            $db->insert('coin_transactions', array('user_id'=>$user_id, 'amount'=>$coins, 'balance_after'=>$balance,
                'reason'=>'bonus', 'ref_type'=>'reward', 'note'=>'Thưởng mốc: ' . $item['name']));
            if (!$db->trans_status()) throw new RuntimeException('Chưa nhận được xu. Hãy thử lại.', 503);
            $db->trans_commit();
        } catch (Throwable $e) { $db->trans_rollback(); throw $e; }
        return array('name'=>$item['name'], 'coins'=>$coins, 'balance'=>$balance, 'waiting'=>self::waiting($db, $user_id));
    }

    /** Ghi nhớ ai đã mời người vừa đăng ký. Mã mời là uuid của người mời. */
    public static function refer($db, $invitee_id, $code)
    {
        if (!is_string($code) || !preg_match('/^[a-f0-9-]{36}$/D', $code) || !$db->table_exists('referrals')) return;
        $db->query("INSERT IGNORE INTO referrals(invitee_id,inviter_id)
            SELECT ?, id FROM users WHERE uuid=? AND id<>? AND status='active' AND deleted_at IS NULL", array((int) $invitee_id, $code, (int) $invitee_id));
    }

    /**
     * Bảng vinh danh từ thứ Hai tuần này. Xếp theo danh tính TRONG TỪNG NHÓM
     * (public_id), nhờ vậy nhóm ẩn danh chỉ lộ tên giả, không lộ hồ sơ thật.
     */
    public static function leaderboard($db)
    {
        if (!$db->table_exists('chat_group_people') || !$db->field_exists('room_id', 'room_messages')) return array();
        $since = date('Y-m-d 00:00:00', strtotime('monday this week'));
        $boards = array(
            array('Thành viên tích cực nhất', 'trophy', 'tin nhắn',
                "SELECT r.sender_public_id AS pid, COUNT(DISTINCT TRIM(r.content)) AS n FROM room_messages r
                 WHERE r.created_at>=? AND r.deleted_at IS NULL AND r.type='text' AND CHAR_LENGTH(TRIM(r.content))>=" . self::MIN_MESSAGE_LENGTH . ' GROUP BY r.sender_public_id'),
            array('Người kết nối cộng đồng', 'users', 'người đã trò chuyện',
                'SELECT r.sender_public_id AS pid, COUNT(DISTINCT parent.sender_public_id) AS n FROM room_messages r
                 JOIN room_messages parent ON parent.id=r.reply_to_id AND parent.sender_public_id<>r.sender_public_id
                 WHERE r.created_at>=? AND r.deleted_at IS NULL GROUP BY r.sender_public_id'),
            array('Người có nhiều lượt tương tác', 'heart', 'lượt thả cảm xúc nhận được',
                'SELECT r.sender_public_id AS pid, COUNT(*) AS n FROM room_messages r
                 JOIN chat_group_reactions x ON x.message_id=r.id AND x.actor_key<>r.actor_key
                 WHERE r.created_at>=? AND r.deleted_at IS NULL GROUP BY r.sender_public_id'),
        );
        $result = array();
        foreach ($boards as $board) {
            $rows = $db->query('SELECT t.n, p.public_id, p.nickname AS guest_name, g.name AS group_name, g.identity_mode, u.display_name, u.nickname, u.avatar, u.gender
                FROM (' . $board[3] . ") t JOIN chat_group_people p ON p.public_id=t.pid AND p.is_banned=0
                JOIN chat_groups g ON g.id=p.group_id AND g.status<>'closed' LEFT JOIN users u ON u.id=p.user_id
                WHERE p.user_id IS NULL OR (u.status='active' AND u.deleted_at IS NULL)
                ORDER BY t.n DESC, p.id LIMIT 3", array($since))->result_array();
            $result[] = array('name'=>$board[0], 'icon'=>$board[1], 'unit'=>$board[2], 'rows'=>array_map(function ($r) {
                $real = $r['identity_mode'] !== 'guest' && $r['display_name'] !== null;
                return array('name'=>$real ? display_name($r) : $r['guest_name'], 'detail'=>$r['group_name'], 'count'=>(int) $r['n'],
                    'avatar'=>$real ? avatar_url($r['avatar'], $r['gender']) : chat_group_guest_avatar_url($r['public_id']));
            }, $rows));
        }
        $rows = $db->query("SELECT g.name, g.identity_mode, g.avatar, COUNT(*) AS n FROM room_messages r JOIN chat_groups g ON g.id=r.room_id AND g.status<>'closed'
            WHERE r.created_at>=? AND r.deleted_at IS NULL GROUP BY g.id, g.name, g.identity_mode, g.avatar ORDER BY n DESC, g.id LIMIT 3", array($since))->result_array();
        $result[] = array('name'=>'Nhóm chat sôi động nhất', 'icon'=>'flame', 'unit'=>'tin nhắn', 'rows'=>array_map(function ($r) {
            return array('name'=>$r['name'], 'detail'=>'', 'count'=>(int) $r['n'],
                'avatar'=>base_url($r['avatar'] ?: 'assets/images/' . ($r['identity_mode'] === 'guest' ? 'chat-guest.svg' : 'chat-community.svg')));
        }, $rows));
        return $result;
    }
}
