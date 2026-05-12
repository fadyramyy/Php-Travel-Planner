<?php
session_start();
require_once __DIR__.'/database.php';
// Simple autoloader: lets pages/controllers use OOP model classes without requiring every file manually.
spl_autoload_register(function($class){
    $paths = [
        __DIR__ . '/../models/' . $class . '.php',
        __DIR__ . '/../controllers/' . $class . '.php'
    ];
    foreach($paths as $path){ if(file_exists($path)){ require_once $path; return; } }
});
function db(){ return Database::getInstance(); }
function isLogged(){ return isset($_SESSION['user']); }
function user(){ return $_SESSION['user'] ?? null; }
function requireLogin(){ if(!isLogged()){ header('Location: /debugged_trips/auth/login.php'); exit; } }
function requireAdmin(){ requireLogin(); if(user()['role'] !== 'admin'){ http_response_code(403); die('<h1>403 Forbidden</h1><p>This page is only for admins. That means role-based authorization is working.</p>'); } }
function e($v){ return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8'); }
function audit($action,$details=''){ $uid=user()['id']??null; $s=db()->prepare('INSERT INTO audit_logs(user_id,action,details) VALUES(?,?,?)'); $s->execute([$uid,$action,$details]); }
function notifyUser($uid,$msg){ $s=db()->prepare('INSERT INTO notifications(user_id,message) VALUES(?,?)'); $s->execute([$uid,$msg]); }
function getTrip($id){ $s=db()->prepare('SELECT * FROM trips WHERE id=?'); $s->execute([(int)$id]); return $s->fetch(PDO::FETCH_ASSOC); }
function currentTripRole($tripId){ if(!isLogged()) return null; if(user()['role']==='admin') return 'admin'; $s=db()->prepare('SELECT role FROM trip_members WHERE trip_id=? AND user_id=?'); $s->execute([(int)$tripId,user()['id']]); return $s->fetchColumn() ?: null; }
function requireTripAccess($tripId){ requireLogin(); if(!currentTripRole($tripId)){ http_response_code(403); die('<h1>403 Forbidden</h1><p>You are not a member of this trip.</p>'); } }
function canManageTrip($tripId){ $r=currentTripRole($tripId); return in_array($r,['admin','organizer','editor']); }
function tripHeader($trip,$active='overview'){
  $id=(int)$trip['id'];
  echo '<div class="hero mb-4"><div class="d-flex justify-content-between flex-wrap gap-3"><div><h1 class="mb-1">'.e($trip['name']).'</h1><p class="mb-0">'.e($trip['destination']).' • '.e($trip['start_date']).' → '.e($trip['end_date']).'</p></div><div class="text-end"><div class="tiny">Budget</div><h3>'.number_format((float)$trip['budget'],2).' EGP</h3></div></div></div>';
  $tabs=['overview'=>'Overview','activities'=>'Activities','polls'=>'Polls','expenses'=>'Expenses','documents'=>'Documents'];
  echo '<div class="tabbar mb-4">';
  foreach($tabs as $k=>$label){ $href=$k==='overview'?"trip_details.php?id=$id":"$k.php?trip_id=$id"; $cls=$active===$k?'btn-primary':'btn-outline-primary'; echo "<a class='btn $cls' href='$href'>$label</a>"; }
  echo '</div>';
}
?>
