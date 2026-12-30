<?php
defined('BASEPATH') OR exit('No direct script access allowed');

trait Private_message_delivery
{
    /** Chỉ gọi sau khi lưu tin thành công. Hai kênh có cài đặt riêng và có thể lỗi độc lập. */
    private function notify_private_message($conversation_id, array $row, $sender_id, $receiver_id, $email = true)
    {
        try {
            $this->load->library('realtime');
            $this->realtime->tin_rieng($conversation_id, $row, $sender_id, $receiver_id);
        } catch (Throwable $error) {
            log_message('error', 'Message realtime #' . $row['id'] . ': ' . $error->getMessage());
        }

        if (!$email) return;
        try {
            $this->load->library('emailer');
            $sender = $this->db->select('id, display_name, nickname, avatar, gender')
                ->where('id', $sender_id)->get('users')->row_array();
            if ($sender) $this->emailer->new_message($receiver_id, $sender, $conversation_id);
        } catch (Throwable $error) {
            log_message('error', 'Message email #' . $row['id'] . ': ' . $error->getMessage());
        }
    }
}
