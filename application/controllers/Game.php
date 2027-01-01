<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Khách chơi với máy, thành viên có thể vào phòng. */
class Game extends MY_Controller
{
    private function catalog()
    {
        $this->config->load('games');
        return $this->config->item('games');
    }

    public function ticket()
    {
        $this->output->set_header('Cache-Control: private, no-store, no-cache, must-revalidate');
        if ($this->input->method() !== 'get') return $this->json(array('ok' => false), 405);
        $user = $this->auth->user();
        if (!$user) return $this->json(array('ok' => false), 401);
        if (!empty($user['deleted_at']) || in_array($user['status'], array('banned', 'locked'), true)) {
            return $this->json(array('ok' => false), 403);
        }
        if (!$this->realtime->enabled()) return $this->json(array('ok' => false));
        return $this->json(array(
            'ok' => true,
            'ticket' => $this->realtime->game_ticket($user),
            'url' => rtrim($this->realtime->url(), '/') . '/game',
        ));
    }

    public function index()
    {
        $this->render('game/index', array(
            'title' => 'Game',
            'meta_desc' => 'Chơi một ván vui cùng Saigon Cupid. Không cần đăng nhập.',
            'games' => $this->catalog(),
            'game_css' => array('assets/site/css/game/hub.css'),
        ));
    }

    public function play($slug = '')
    {
        $games = $this->catalog();
        if (!isset($games[$slug]) || $games[$slug]['status'] !== 'ready') { show_404(); return; }
        $game = $games[$slug];
        $this->render($game['view'], array(
            'title' => $game['name'],
            'meta_desc' => $game['description'],
            'game' => $game,
            'bare' => true,
            'game_fullscreen' => true,
            'game_css' => $game['css'],
            'game_js' => $game['js'],
        ));
    }
}
