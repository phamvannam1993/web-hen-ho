<?php
// Run with web or api argument. Controller fixtures; no database or file uploads.
define('BASEPATH', __DIR__);
class CommentAuth {
    public $viewer = 2;
    function id() { return $this->viewer; }
    function check() { return true; }
    function da_xac_thuc() { return true; }
}
class CommentUsers {
    function by_slug($slug) { return array('id'=>1,'slug'=>'owner','status'=>'active'); }
    function find($id) { return $this->by_slug('owner'); }
}
class CommentInput { function post($key, $clean = false) { return $key === 'content' ? 'Text comment' : null; } }
class CommentStorage {
    public $saved = 0;
    function create(...$args) { $this->saved++; return 1; }
}
class MY_Controller { public $auth, $input, $m_user, $m_user_comment; }
class Api_Controller extends MY_Controller {
    public $me, $loi_anh = '', $uploads = 0;
    function can_auth() { return true; }
    function can_xac_thuc($action) { return true; }
    function body($key) { return ''; }
    function tai_anh(...$args) { $this->uploads++; return null; }
    function loi($message, $code) { throw new RuntimeException($message, $code); }
}
function show_error($message, $code) { throw new RuntimeException($message, $code); }
function set_flash(...$args) {}
function redirect(...$args) {}
$api = ($argv[1] ?? 'web') === 'api';
require __DIR__ . '/../application/controllers/' . ($api ? 'api/' : '') . 'Members.php';
$controller = (new ReflectionClass('Members'))->newInstanceWithoutConstructor();
$controller->auth = new CommentAuth(); $controller->input = new CommentInput();
$controller->m_user = new CommentUsers(); $controller->m_user_comment = new CommentStorage();
if ($api) $controller->me = array('id'=>2);
foreach (array(array(), array('image'=>array('name'=>'attempt.jpg'))) as $files) {
    $_FILES = $files;
    try { $controller->comment($api ? 1 : 'owner'); throw new Exception('Other profile accepted a comment'); }
    catch (RuntimeException $e) { if ($e->getCode() !== 403) throw $e; }
}
if ($controller->m_user_comment->saved !== 0 || ($api && $controller->uploads !== 0)) throw new Exception('Rejected comment caused a write or upload');
$_FILES = array(); $controller->auth->viewer = 1;
if ($api) $controller->me = array('id'=>1);
try { $controller->comment($api ? 1 : 'owner'); throw new Exception('Owner comment was accepted'); }
catch (RuntimeException $e) { if ($e->getCode() !== 403) throw $e; }
if ($controller->m_user_comment->saved !== 0 || ($api && $controller->uploads !== 0)) throw new Exception('Disabled comments caused a write or upload');
echo 'PASS: ' . ($api ? 'API' : 'web') . " rejects all profile comments before uploads or writes.\n";
