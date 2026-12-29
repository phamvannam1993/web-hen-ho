<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Quà là gói xu có hình: mua bằng xu, giữ trong kho, tặng người khác hoặc bán lại lấy xu.
 * Quà nhận được vào thẳng kho của người nhận nên cũng tặng tiếp hoặc bán được.
 */
class M_gift extends CI_Model
{
    const MAX_QUANTITY = 99;
    const MAX_NOTE = 200;

    public function ready() { return $this->db->table_exists('gift_sales'); }

    /** Xu nhận lại khi bán. Tỉ lệ chỉnh ở Admin → Cấu hình, mặc định đủ giá mua. */
    public function sell_value($gift, $quantity = 1)
    {
        $percent = setting('gift_sell_percent', '100');
        $percent = is_numeric($percent) ? max(0, min(100, (int) $percent)) : 100;
        return (int) floor($gift['price'] * $quantity * $percent / 100);
    }

    public function catalog()
    {
        static $list;
        if ($list === null) $list = require APPPATH . 'config/gifts.php';
        return $list;
    }

    /** Quà đang có trong kho: danh sách kèm số lượng. */
    public function inventory($user_id)
    {
        $stock = array_column($this->db->where('user_id', (int) $user_id)->where('quantity >', 0)
            ->get('gift_inventory')->result_array(), 'quantity', 'code');
        $items = array();
        foreach ($this->catalog() as $code => $gift) {
            if (isset($stock[$code])) $items[] = array('code'=>$code, 'quantity'=>(int) $stock[$code], 'sell'=>$this->sell_value($gift)) + $gift;
        }
        return $items;
    }

    /** Trừ xu và thêm quà vào kho trong một giao dịch. Gửi lại cùng $key không mua thêm lần nữa. */
    public function buy($user_id, $code, $quantity, $price, $key)
    {
        $gift = $this->catalog()[(string) $code] ?? null;
        if (!$gift || (isset($gift['selling']) && !$gift['selling'])) throw new RuntimeException('Món quà này hiện không bán.', 404);
        $quantity = filter_var($quantity, FILTER_VALIDATE_INT, array('options'=>array('min_range'=>1, 'max_range'=>self::MAX_QUANTITY)));
        if (!$quantity) throw new RuntimeException('Mỗi lần mua từ 1 đến ' . self::MAX_QUANTITY . ' món.', 422);
        if ((int) $price !== $gift['price']) throw new RuntimeException('Giá quà vừa thay đổi. Hãy xem lại giá rồi mua.', 409);
        $this->check_key($key);
        $coins = $gift['price'] * $quantity;
        $this->load->model('m_user');
        $this->db->trans_begin();
        try {
            $this->lock_users(array($user_id));
            $this->db->query('INSERT IGNORE INTO gift_purchases(request_key,user_id,code,quantity,coins) VALUES (?,?,?,?,?)',
                array($key, (int) $user_id, $code, $quantity, $coins));
            if ($this->db->affected_rows() === 1) {
                $id = $this->db->insert_id();
                if (!$this->m_user->adjust_coin($user_id, -$coins, 'spend', 'gift', $id, 'Mua quà: ' . $gift['name'] . ' × ' . $quantity)) {
                    throw new RuntimeException('Bạn cần ' . $coins . ' xu để mua. Số dư hiện tại chưa đủ.', 422);
                }
                $this->add_stock($user_id, $code, $quantity);
            }
            if (!$this->db->trans_status()) throw new RuntimeException('Chưa mua được quà, xu chưa bị trừ.', 503);
            $this->db->trans_commit();
        } catch (Throwable $e) { $this->db->trans_rollback(); throw $e; }
        return $gift;
    }

    /** Bán quà trong kho lấy xu. */
    public function sell($user_id, $code, $quantity, $expected, $key)
    {
        $gift = $this->catalog()[(string) $code] ?? null;
        if (!$gift) throw new RuntimeException('Không tìm thấy món quà.', 404);
        $quantity = filter_var($quantity, FILTER_VALIDATE_INT, array('options'=>array('min_range'=>1, 'max_range'=>1000000)));
        if (!$quantity) throw new RuntimeException('Số lượng không hợp lệ.', 422);
        $this->check_key($key);
        $coins = $this->sell_value($gift, $quantity);
        if ($coins < 1) throw new RuntimeException('Món quà này hiện chưa bán lại được.', 422);
        if ((int) $expected !== $coins) throw new RuntimeException('Giá bán lại vừa thay đổi. Hãy xem lại rồi bán.', 409);
        $this->load->model('m_user');
        $this->db->trans_begin();
        try {
            $this->lock_users(array($user_id));
            $this->db->query('INSERT IGNORE INTO gift_sales(request_key,user_id,code,quantity,coins) VALUES (?,?,?,?,?)', array($key, (int) $user_id, $code, $quantity, $coins));
            if ($this->db->affected_rows() === 1) {
                $id = $this->db->insert_id();
                if (!$this->take_stock($user_id, $code, $quantity)) throw new RuntimeException('Kho của bạn không đủ món này.', 422);
                if (!$this->m_user->adjust_coin($user_id, $coins, 'earn', 'gift_sale', $id, 'Bán quà: ' . $gift['name'] . ' × ' . $quantity)) throw new RuntimeException('Chưa bán được quà.', 503);
            }
            if (!$this->db->trans_status()) throw new RuntimeException('Chưa bán được quà. Món quà vẫn ở trong kho.', 503);
            $this->db->trans_commit();
        } catch (Throwable $e) { $this->db->trans_rollback(); throw $e; }
        return array('coins'=>$coins) + $gift;
    }

    /**
     * Tặng trong phòng live: lấy quà sẵn có trong kho trước, thiếu thì trừ xu mua thêm.
     * Trả về dòng thông báo để hiện trong phòng, hoặc null nếu yêu cầu này đã xử lý.
     */
    public function give_live($sender_id, $live, $code, $quantity, $price, $key)
    {
        $gift = $this->catalog()[(string) $code] ?? null;
        if (!$gift) throw new RuntimeException('Không tìm thấy món quà.', 404);
        $quantity = filter_var($quantity, FILTER_VALIDATE_INT, array('options'=>array('min_range'=>1, 'max_range'=>self::MAX_QUANTITY)));
        if (!$quantity) throw new RuntimeException('Mỗi lần tặng từ 1 đến ' . self::MAX_QUANTITY . ' món.', 422);
        if ((int) $price !== $gift['price']) throw new RuntimeException('Giá quà vừa thay đổi. Hãy tải lại trang.', 409);
        $this->check_key($key);
        $receiver_id = (int) $live['user_id'];
        if ((int) $sender_id === $receiver_id) throw new RuntimeException('Bạn không thể tự tặng quà cho mình.', 422);
        $this->load->model('m_user');
        $comment_id = null;
        $this->db->trans_begin();
        try {
            $this->lock_users(array($sender_id, $receiver_id));
            $open = $this->db->query("SELECT id FROM live_sessions WHERE id=? AND status='live' FOR UPDATE", array((int) $live['id']))->row_array();
            if (!$open) throw new RuntimeException('Buổi live đã kết thúc.', 409);
            $this->db->query('INSERT IGNORE INTO gift_transfers(request_key,sender_id,receiver_id,code,quantity,coins,live_id) VALUES (?,?,?,?,?,?,?)',
                array($key, (int) $sender_id, $receiver_id, $code, $quantity, $gift['price'] * $quantity, (int) $live['id']));
            if ($this->db->affected_rows() === 1) {
                $id = $this->db->insert_id();
                $stock = (int) ($this->db->query('SELECT quantity FROM gift_inventory WHERE user_id=? AND code=? FOR UPDATE', array((int) $sender_id, $code))->row_array()['quantity'] ?? 0);
                $from_stock = min($stock, $quantity);
                $missing = $quantity - $from_stock;
                if ($missing && isset($gift['selling']) && !$gift['selling']) throw new RuntimeException('Món quà này đã ngừng bán.', 422);
                if ($from_stock) $this->take_stock($sender_id, $code, $from_stock);
                if ($missing && !$this->m_user->adjust_coin($sender_id, -$missing * $gift['price'], 'spend', 'gift_live', $id, 'Tặng quà trong live: ' . $gift['name'] . ' × ' . $missing)) {
                    throw new RuntimeException('Bạn cần ' . ($missing * $gift['price']) . ' xu để tặng. Số dư hiện tại chưa đủ.', 422);
                }
                $this->add_stock($receiver_id, $code, $quantity);
                $this->db->insert('live_comments', array('live_id'=>(int) $live['id'], 'user_id'=>(int) $sender_id, 'kind'=>'gift',
                    'content'=>$code, 'gift_quantity'=>$quantity, 'created_at'=>date('Y-m-d H:i:s')));
                $comment_id = $this->db->insert_id();
            }
            if (!$this->db->trans_status()) throw new RuntimeException('Chưa tặng được quà, xu chưa bị trừ.', 503);
            $this->db->trans_commit();
        } catch (Throwable $e) { $this->db->trans_rollback(); throw $e; }
        require_once APPPATH . 'libraries/Rewards.php';
        Rewards::run($this->db, $sender_id);
        return $comment_id;
    }

    /** Chuyển một món từ kho của người gửi sang người nhận và báo tin cho họ. */
    public function send($sender_id, $receiver_id, $code, $note, $key)
    {
        $gift = $this->catalog()[(string) $code] ?? null;
        if (!$gift) throw new RuntimeException('Hãy chọn một món quà trong kho.', 422);
        $note = trim((string) $note);
        if (mb_strlen($note) > self::MAX_NOTE) throw new RuntimeException('Lời nhắn tối đa ' . self::MAX_NOTE . ' ký tự.', 422);
        $this->check_key($key);
        $this->load->model(array('m_interaction', 'm_notification'));
        $error = $this->m_interaction->message_permission($sender_id, $receiver_id);
        if ($error !== null) throw new RuntimeException(str_replace(array('gửi tin nhắn tới', 'nhận tin nhắn'), array('tặng quà cho', 'nhận quà'), $error), 403);
        $this->db->trans_begin();
        try {
            $this->lock_users(array($sender_id, $receiver_id));
            $this->db->query('INSERT IGNORE INTO gift_transfers(request_key,sender_id,receiver_id,code,coins,note) VALUES (?,?,?,?,?,?)',
                array($key, (int) $sender_id, (int) $receiver_id, $code, $gift['price'], $note));
            if ($this->db->affected_rows() === 1) {
                if (!$this->take_stock($sender_id, $code, 1)) throw new RuntimeException('Kho của bạn không còn món này. Hãy mua thêm trong cửa hàng.', 422);
                $this->add_stock($receiver_id, $code, 1);
                $sender = $this->db->select('display_name, nickname')->where('id', (int) $sender_id)->get('users')->row_array();
                $this->m_notification->push($receiver_id, 'gift', display_name($sender) . ' tặng bạn ' . $gift['icon'] . ' ' . $gift['name'],
                    $note !== '' ? '“' . $note . '”' : 'Mở để xem món quà bạn vừa nhận.', site_url('tai-khoan/qua-tang') . '#da-nhan', $sender_id);
            }
            if (!$this->db->trans_status()) throw new RuntimeException('Chưa tặng được quà. Món quà vẫn ở trong kho.', 503);
            $this->db->trans_commit();
        } catch (Throwable $e) { $this->db->trans_rollback(); throw $e; }
        require_once APPPATH . 'libraries/Rewards.php';
        Rewards::run($this->db, $sender_id);
        return $gift;
    }

    /** Quà đã nhận ($side = receiver) hoặc đã tặng ($side = sender), kèm người ở phía bên kia. */
    public function history($user_id, $side, $limit = 20)
    {
        $other = $side === 'receiver' ? 'sender' : 'receiver';
        $rows = $this->db->query("SELECT t.code, t.quantity, t.live_id, t.note, t.created_at, u.id AS user_id, u.display_name, u.nickname, u.slug, u.avatar, u.gender, u.status, u.deleted_at
            FROM gift_transfers t JOIN users u ON u.id=t.{$other}_id WHERE t.{$side}_id=? ORDER BY t.id DESC LIMIT " . (int) $limit, array((int) $user_id))->result_array();
        return array_values(array_filter(array_map(function ($r) {
            $gift = $this->catalog()[$r['code']] ?? null;
            return $gift ? $r + $gift : null;
        }, $rows)));
    }

    /** Tổng số quà đã nhận theo từng món. */
    public function received_totals($user_id)
    {
        $counts = array_column($this->db->query('SELECT code, SUM(quantity) AS n FROM gift_transfers WHERE receiver_id=? GROUP BY code', array((int) $user_id))->result_array(), 'n', 'code');
        $items = array();
        foreach ($this->catalog() as $code => $gift) if (isset($counts[$code])) $items[] = array('quantity'=>(int) $counts[$code]) + $gift;
        return $items;
    }

    private function check_key($key)
    {
        if (!is_string($key) || !preg_match('/^[a-f0-9]{32}$/D', $key)) throw new RuntimeException('Yêu cầu không hợp lệ. Hãy tải lại trang.', 422);
    }

    private function add_stock($user_id, $code, $quantity)
    {
        $this->db->query('INSERT INTO gift_inventory(user_id,code,quantity) VALUES (?,?,?) ON DUPLICATE KEY UPDATE quantity=quantity+VALUES(quantity)', array((int) $user_id, $code, $quantity));
    }

    private function take_stock($user_id, $code, $quantity)
    {
        $this->db->query('UPDATE gift_inventory SET quantity=quantity-? WHERE user_id=? AND code=? AND quantity>=?', array($quantity, (int) $user_id, $code, $quantity));
        return $this->db->affected_rows() === 1;
    }

    /** Khoá theo thứ tự id để hai người tặng nhau cùng lúc không chờ vòng tròn. */
    private function lock_users(array $ids)
    {
        $ids = array_unique(array_map('intval', $ids));
        sort($ids);
        foreach ($ids as $id) {
            $user = $this->db->query('SELECT status, deleted_at FROM users WHERE id=? FOR UPDATE', array($id))->row_array();
            if (!$user || $user['status'] !== 'active' || $user['deleted_at']) throw new RuntimeException('Tài khoản không có quyền thực hiện.', 403);
        }
    }
}
