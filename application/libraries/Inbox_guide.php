<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Inbox_guide
{
    const STEPS = array(
        'avatar' => array('Thêm ảnh đại diện', 'tai-khoan/ho-so', 'Chọn một tấm ảnh rõ mặt để mọi người dễ nhận ra bạn nhé!'),
        'profile' => array('Cập nhật hồ sơ', 'tai-khoan/ho-so', 'Bạn thích làm gì vào cuối tuần? Hãy kể đôi dòng về mình, chọn sở thích và khu vực để dễ tìm bạn cùng gu.'),
        'photos' => array('Thêm ảnh hồ sơ', 'tai-khoan/anh', 'Một bức ảnh trong chuyến đi hay lúc bạn làm điều mình thích có thể mở đầu một cuộc trò chuyện.'),
        'like' => array('Khám phá thành viên', 'hen-ho', 'Gặp ai có cùng sở thích? Hãy thả tim để người ấy biết bạn quan tâm nhé!'),
        'chat' => array('Đọc và gửi tin nhắn', 'messenger', 'Thử mở lời bằng một câu hỏi về sở thích trên hồ sơ của người bạn muốn làm quen nhé!'),
        'mission' => array('Xem nhiệm vụ', 'tai-khoan/nhiem-vu', 'Chọn một nhiệm vụ vừa sức và theo dõi tiến độ để nhận thêm xu nhé!'),
        'claim' => array('Nhận thưởng xu', 'tai-khoan/nhiem-vu', 'Bạn có phần thưởng đang chờ. Mở Nhiệm vụ và bấm Nhận để cộng xu vào ví nhé!')
    );

    public static function defaults()
    {
        $config = array('enabled'=>false, 'days'=>2, 'hour'=>8, 'steps'=>array());
        foreach (self::STEPS as $key=>$step) {
            $config['steps'][$key] = array('enabled'=>true, 'order'=>count($config['steps'])+1, 'text'=>$step[2]);
        }
        return $config;
    }

    public static function validate(array $input)
    {
        $config = self::defaults();
        $config['enabled'] = !empty($input['enabled']);
        $config['days'] = (int)($input['days'] ?? 0);
        $config['hour'] = (int)($input['hour'] ?? 0);
        if ($config['days'] < 1 || $config['days'] > 30 || !in_array($config['hour'], array(8,20), true)) {
            throw new InvalidArgumentException('Chọn giờ gửi và khoảng cách từ 1 đến 30 ngày.');
        }
        foreach (self::STEPS as $key=>$step) {
            $row = $input['steps'][$key] ?? array();
            $order = (int)($row['order'] ?? 0);
            $text = is_string($row['text'] ?? null) ? trim(strip_tags($row['text'])) : '';
            if ($order < 1 || $order > 99 || $text === '' || mb_strlen($text) > 500) {
                throw new InvalidArgumentException('Kiểm tra thứ tự và nội dung của bước “'.$step[0].'”.');
            }
            $config['steps'][$key] = array('enabled'=>!empty($row['enabled']), 'order'=>$order, 'text'=>$text);
        }
        uasort($config['steps'], static function ($a,$b) { return $a['order'] <=> $b['order']; });
        return $config;
    }

    public static function read($json)
    {
        $data = json_decode((string)$json, true);
        return is_array($data) ? self::validate($data) : self::defaults();
    }

    // Visit each unfinished step in order before repeating the least recent reminder.
    public static function nextStep($config, $pending, $history, $today)
    {
        if (!$config['enabled']) return null;
        $cutoff = date('Y-m-d', strtotime($today.' -'.$config['days'].' days'));
        if ($history && max($history) > $cutoff) return null;
        $next = null;
        foreach ($config['steps'] as $key=>$row) {
            if (!$row['enabled'] || empty($pending[$key])) continue;
            if (empty($history[$key])) return $key;
            if ($next === null || $history[$key] < $history[$next]) $next = $key;
        }
        return $next;
    }
}
