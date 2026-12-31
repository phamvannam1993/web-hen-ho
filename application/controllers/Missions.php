<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Trang Nhiệm vụ (/nhiem-vu): nhận xu, mời bạn. Bảng xếp hạng tuần ở /leaderboard. */
class Missions extends Member_Controller
{
    public function index()
    {
        $this->load->helper('chat_group');
        $this->render('missions/index', array(
            'title'       => 'Nhiệm vụ nhận Xu',
            'hub'         => $this->reward_hub(),
            'has_leaderboard' => chat_groups_enabled(),
            'invite_url'  => site_url('moi-ban/' . $this->auth->user()['uuid']),
        ));
    }

    /** Bảng xếp hạng tuần (/leaderboard). */
    public function leaderboard()
    {
        $this->load->helper('chat_group');
        require_once APPPATH . 'libraries/Rewards.php';
        $this->render('missions/leaderboard', array(
            'title'       => 'Bảng xếp hạng tuần',
            'leaderboard' => chat_groups_enabled() ? Rewards::leaderboard($this->db) : array(),
        ));
    }

    /** Địa chỉ cũ /tai-khoan/nhiem-vu còn nằm trong thông báo và tin nhắn đã gửi. */
    public function moved()
    {
        redirect('nhiem-vu', 'location', 301);
    }

    /** POST: bấm Nhận xu của một nhiệm vụ đã xong. */
    public function claim()
    {
        $token = $this->session->userdata('mission_token');
        $given = $this->input->post('mission_token');
        if ($this->input->method() !== 'post' || !is_string($token) || !is_string($given) || !hash_equals($token, $given)) {
            return $this->json(array('ok' => false, 'message' => 'Phiên đã thay đổi. Hãy tải lại trang.'), 403);
        }
        require_once APPPATH . 'libraries/Rewards.php';
        try {
            $result = Rewards::claim($this->db, $this->auth->id(), $this->input->post('code'));
        } catch (RuntimeException $e) {
            $code = $e->getCode();
            return $this->json(array('ok' => false, 'message' => $e->getMessage()), $code >= 400 && $code < 600 ? $code : 500);
        }
        if (super_admin_unlimited($this->auth->user(), 'coins')) $result['balance'] = null;   // xu không giới hạn
        return $this->json(array('ok' => true) + $result);
    }
}
