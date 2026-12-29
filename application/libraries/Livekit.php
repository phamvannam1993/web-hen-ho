<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Cấp vé vào phòng LiveKit và gọi API máy chủ. Khoá bí mật chỉ dùng ở đây. */
class Livekit
{
    const TICKET_TTL = 600;

    /** Địa chỉ và khoá; null nếu livestream chưa bật. Máy phát triển tự dùng `livekit-server --dev`. */
    public static function config()
    {
        if (getenv('LIVE_ENABLED') === '0') return null;
        $url = trim((string) getenv('LIVEKIT_URL'));
        $key = trim((string) getenv('LIVEKIT_API_KEY'));
        $secret = trim((string) getenv('LIVEKIT_API_SECRET'));
        if ($url === '' && $key === '' && $secret === '' && (PHP_SAPI === 'cli-server' || (defined('ENVIRONMENT') && ENVIRONMENT === 'development'))) {
            return array('url' => 'ws://127.0.0.1:7880', 'key' => 'devkey', 'secret' => 'secret');
        }
        if (!preg_match('~\Awss?://[a-z0-9.-]+(?::\d{1,5})?/?\z~i', $url) || $key === '' || $secret === '') return null;
        return array('url' => rtrim($url, '/'), 'key' => $key, 'secret' => $secret);
    }

    public function url() { return self::config()['url'] ?? ''; }

    /** Vé cho trình duyệt: chỉ người phát được gửi hình tiếng, không ai được tự phát dữ liệu. */
    public function ticket($room, $identity, $is_host)
    {
        return $this->sign(array('sub' => $identity, 'video' => array('room' => $room, 'roomJoin' => true,
            'canPublish' => (bool) $is_host, 'canSubscribe' => !$is_host, 'canPublishData' => false)), self::TICKET_TTL);
    }

    /** Gửi sự kiện tới mọi người trong phòng. Lỗi không chặn thao tác chính: trình duyệt vẫn hỏi lại định kỳ. */
    public function broadcast($room, array $event)
    {
        return $this->call('SendData', $room, array('data' => base64_encode(json_encode($event, JSON_UNESCAPED_UNICODE)), 'kind' => 'RELIABLE')) !== null;
    }

    public function close($room) { return $this->call('DeleteRoom', $room, array()) !== null; }

    /** Ngắt mọi thẻ đang mở của một người xem. */
    public function kick($room, $identity_prefix)
    {
        $list = $this->call('ListParticipants', $room, array());
        foreach ($list['participants'] ?? array() as $p) {
            if (strpos($p['identity'], $identity_prefix . '-') === 0) $this->call('RemoveParticipant', $room, array('identity' => $p['identity']));
        }
    }

    private function call($method, $room, array $body)
    {
        $config = self::config();
        if (!$config) return null;
        $grant = array('room' => $room, 'roomAdmin' => true, 'roomCreate' => true, 'roomList' => true);
        $ch = curl_init(preg_replace('~^ws~i', 'http', $config['url']) . '/twirp/livekit.RoomService/' . $method);
        curl_setopt_array($ch, array(CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT_MS => 800, CURLOPT_TIMEOUT_MS => 2500,
            CURLOPT_HTTPHEADER => array('Content-Type: application/json', 'Authorization: Bearer ' . $this->sign(array('video' => $grant), 60)),
            CURLOPT_POSTFIELDS => json_encode(array('room' => $room) + $body)));
        $text = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($code === 200) return json_decode($text, true) ?: array();
        // 404: phòng trống đã tự đóng, không phải sự cố.
        if ($code !== 404) log_message('error', 'LiveKit ' . $method . ': HTTP ' . $code . ' ' . curl_error($ch));
        return null;
    }

    private function sign(array $claims, $ttl)
    {
        $config = self::config();
        if (!$config) throw new RuntimeException('Livestream chưa được cấu hình.', 503);
        $encode = function ($v) { return rtrim(strtr(base64_encode($v), '+/', '-_'), '='); };
        $claims += array('iss' => $config['key'], 'nbf' => time() - 10, 'exp' => time() + $ttl);
        $body = $encode('{"alg":"HS256","typ":"JWT"}') . '.' . $encode(json_encode($claims));
        return $body . '.' . $encode(hash_hmac('sha256', $body, $config['secret'], true));
    }
}
