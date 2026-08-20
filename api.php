<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

const DB_HOST='localhost';
const DB_NAME='sp_samajwadi_party';
const DB_USER='root';
const DB_PASS='';
const ADMIN_ID='SpAmanYdv';
const ADMIN_PASSWORD='@shivanshi@895711';
const ADMIN_RECOVERY_KEY='SP-ADMIN-RESET-482917';
const UPLOAD_DIR=__DIR__.'/uploads';
const MEDIA_DIR=__DIR__.'/uploads/media';
const UPLOAD_WEB='uploads/';
const MEDIA_WEB='uploads/media/';

function out($a){echo json_encode($a,JSON_UNESCAPED_UNICODE);exit;}
function clean($v){return trim((string)$v);}
function member_payload($u){
  unset($u['password_hash']);
  if(!empty($u['photo_path'])) $u['photo_url']=UPLOAD_WEB.basename($u['photo_path']);
  return $u;
}
function require_admin(){if(empty($_SESSION['is_admin'])) out(['ok'=>false,'message'=>'Unauthorized']);}
function require_owner(){require_admin(); if(($_SESSION['admin_id']??'')!==ADMIN_ID) out(['ok'=>false,'message'=>'केवल मुख्य Admin ही Admin accounts manage कर सकता है।']);}
function require_superadmin(){require_owner();}
function ensure_dir($d){if(!is_dir($d)) @mkdir($d,0755,true);}
function mime_ext($mime){
  $map=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif','video/mp4'=>'mp4','video/webm'=>'webm','video/ogg'=>'ogv','application/pdf'=>'pdf','text/plain'=>'txt','application/zip'=>'zip','application/x-zip-compressed'=>'zip','application/vnd.ms-excel'=>'xls','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'=>'xlsx','application/vnd.ms-powerpoint'=>'ppt','application/vnd.openxmlformats-officedocument.presentationml.presentation'=>'pptx','application/msword'=>'doc','application/vnd.openxmlformats-officedocument.wordprocessingml.document'=>'docx'];
  return $map[$mime]??null;
}
try{$pdo=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);}
catch(Throwable $e){out(['ok'=>false,'message'=>'Database connection error. Hosting में DB settings भरें।']);}

/* Upgrade-safe schema: creates the content tables and adds new registration fields if needed. */
try{
  $cols=$pdo->query('SHOW COLUMNS FROM members')->fetchAll(PDO::FETCH_COLUMN);
  $adds=[
    'gender'=>"VARCHAR(30) NULL AFTER father_name",'mother_name'=>"VARCHAR(150) NULL AFTER gender",'age'=>"INT NULL AFTER dob",'email'=>"VARCHAR(180) NULL AFTER mobile",'marital_status'=>"VARCHAR(60) NULL AFTER email",'blood_group'=>"VARCHAR(10) NULL AFTER marital_status",'aadhaar'=>"VARCHAR(20) NULL AFTER blood_group",'occupation'=>"VARCHAR(150) NULL AFTER aadhaar",'city_village'=>"VARCHAR(150) NULL AFTER address",'pincode'=>"VARCHAR(10) NULL AFTER city_village",'party_affiliation'=>"VARCHAR(150) NULL AFTER membership_type",'join_reason'=>"TEXT NULL AFTER party_affiliation",'previous_party'=>"VARCHAR(30) NULL AFTER join_reason",'previous_party_name'=>"VARCHAR(150) NULL AFTER previous_party",'learned_from'=>"VARCHAR(150) NULL AFTER previous_party_name",'reference_person'=>"VARCHAR(150) NULL AFTER learned_from",'consent'=>"TINYINT(1) NOT NULL DEFAULT 0 AFTER reference_person",'status'=>"VARCHAR(20) NOT NULL DEFAULT 'submitted' AFTER consent",'rejection_reason'=>"TEXT NULL AFTER status",'reviewed_at'=>"DATETIME NULL AFTER rejection_reason"
  ];
  foreach($adds as $c=>$def){if(!in_array($c,$cols,true)) $pdo->exec("ALTER TABLE members ADD COLUMN `$c` $def");}
  $pdo->exec("CREATE TABLE IF NOT EXISTS media_items (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,title VARCHAR(200) NOT NULL,description TEXT NULL,type VARCHAR(20) NOT NULL,url TEXT NULL,file_path VARCHAR(255) NULL,mime VARCHAR(120) NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX idx_media_type(type),INDEX idx_media_created(created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $pdo->exec("CREATE TABLE IF NOT EXISTS admin_credentials (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, admin_id VARCHAR(100) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, role VARCHAR(20) NOT NULL DEFAULT 'admin', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $pdo->exec("CREATE TABLE IF NOT EXISTS admin_credentials (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, admin_id VARCHAR(100) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, role VARCHAR(20) NOT NULL DEFAULT 'admin', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  try{$pdo->exec("ALTER TABLE admin_credentials ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'admin'");}catch(Throwable $e){}
  try{$pdo->exec("UPDATE admin_credentials SET role='admin' WHERE admin_id='".ADMIN_ID."'");}catch(Throwable $e){}
  $pdo->exec("CREATE TABLE IF NOT EXISTS member_messages (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, member_id BIGINT UNSIGNED NOT NULL, sender_type VARCHAR(20) NOT NULL DEFAULT 'admin', subject VARCHAR(200) NULL, message TEXT NOT NULL, image_path VARCHAR(255) NULL, image_mime VARCHAR(120) NULL, is_read TINYINT(1) NOT NULL DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_msg_member(member_id,is_read), INDEX idx_msg_created(created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}catch(Throwable $e){/* Fresh database.sql handles this; do not block site if ALTER is restricted. */}

$raw=file_get_contents('php://input');$in=json_decode($raw,true);if(!is_array($in))$in=[];$action=$_POST['action']??($in['action']??'');
$memberFields='id,member_id,name,father_name,gender,mother_name,dob,age,mobile,email,marital_status,blood_group,aadhaar,occupation,address,city_village,pincode,state,district,assembly,membership_type,party_affiliation,join_reason,previous_party,previous_party_name,learned_from,reference_person,consent,status,rejection_reason,reviewed_at,photo_path,username,issue_date,created_at';

if($action==='register'){
  $name=clean($_POST['name']??'');$father=clean($_POST['father_name']??'');$gender=clean($_POST['gender']??'');$mother=clean($_POST['mother_name']??'');$dob=clean($_POST['dob']??'');$mobile=clean($_POST['mobile']??'');$email=clean($_POST['email']??'');$marital=clean($_POST['marital_status']??'');$blood=clean($_POST['blood_group']??'');$aadhaar=preg_replace('/\D/','',clean($_POST['aadhaar']??''));$occupation=clean($_POST['occupation']??'');$address=clean($_POST['address']??'');$city=clean($_POST['city_village']??'');$pincode=clean($_POST['pincode']??'');$state=clean($_POST['state']??'');$district=clean($_POST['district']??'');$assembly=clean($_POST['assembly']??'');$type=clean($_POST['membership_type']??'सक्रिय सदस्य');$party=clean($_POST['party_affiliation']??'');$reason=clean($_POST['join_reason']??'');$previous=clean($_POST['previous_party']??'');$previousName=clean($_POST['previous_party_name']??'');$learned=clean($_POST['learned_from']??'');$reference=clean($_POST['reference_person']??'');$consent=!empty($_POST['consent'])?1:0;$username=clean($_POST['username']??'');$password=(string)($_POST['password']??'');
  if(!$name||!$father||!$gender||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$dob)||!preg_match('/^[0-9]{10}$/',$mobile)||!$address||!$state||!$district||!$assembly||!$consent||strlen($username)<4||strlen($password)<8) out(['ok'=>false,'message'=>'सभी जरूरी जानकारी सही तरीके से भरें और घोषणा स्वीकार करें।']);
  if($email && !filter_var($email,FILTER_VALIDATE_EMAIL)) out(['ok'=>false,'message'=>'ईमेल सही नहीं है।']);
  if($aadhaar && strlen($aadhaar)!==12) out(['ok'=>false,'message'=>'आधार नंबर 12 अंकों का होना चाहिए।']);
  if($pincode && !preg_match('/^[0-9]{6}$/',$pincode)) out(['ok'=>false,'message'=>'पिन कोड 6 अंकों का होना चाहिए।']);
  $birth=new DateTime($dob);$today=new DateTime();$age=(int)$today->diff($birth)->y;
  if($age<1||$age>120) out(['ok'=>false,'message'=>'जन्म तिथि सही दर्ज करें।']);
  if(empty($_FILES['photo'])||$_FILES['photo']['error']!==UPLOAD_ERR_OK) out(['ok'=>false,'message'=>'पासपोर्ट साइज फोटो अपलोड करें।']);
  if($_FILES['photo']['size']>5*1024*1024) out(['ok'=>false,'message'=>'फोटो अधिकतम 5 MB की होनी चाहिए।']);
  $finfo=finfo_open(FILEINFO_MIME_TYPE);$mime=finfo_file($finfo,$_FILES['photo']['tmp_name']);finfo_close($finfo);$allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];if(!isset($allowed[$mime]))out(['ok'=>false,'message'=>'केवल JPG, PNG या WEBP फोटो मान्य है।']);
  $q=$pdo->prepare('SELECT id FROM members WHERE username=? OR mobile=?');$q->execute([$username,$mobile]);if($q->fetch())out(['ok'=>false,'message'=>'यूज़रनेम या मोबाइल पहले से registered है।']);
  ensure_dir(UPLOAD_DIR);$file='member_'.bin2hex(random_bytes(8)).'.'.$allowed[$mime];$path=UPLOAD_DIR.'/'.$file;if(!move_uploaded_file($_FILES['photo']['tmp_name'],$path))out(['ok'=>false,'message'=>'फोटो सेव नहीं हो पाई।']);
  try{$pdo->beginTransaction();$sql='INSERT INTO members(member_id,name,father_name,gender,mother_name,dob,age,mobile,email,marital_status,blood_group,aadhaar,occupation,address,city_village,pincode,state,district,assembly,membership_type,party_affiliation,join_reason,previous_party,previous_party_name,learned_from,reference_person,consent,status,photo_path,username,password_hash,issue_date) VALUES(NULL,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';$q=$pdo->prepare($sql);$q->execute([$name,$father,$gender,$mother,$dob,$age,$mobile,$email,$marital,$blood,$aadhaar,$occupation,$address,$city,$pincode,$state,$district,$assembly,$type,$party,$reason,$previous,$previousName,$learned,$reference,$consent,'submitted',$file,$username,password_hash($password,PASSWORD_DEFAULT),date('Y-m-d')]);$id=(int)$pdo->lastInsertId();$prefix=preg_replace('/[^A-Z0-9]/i','',strtoupper(substr($district,0,3)));$prefix=str_pad($prefix,3,'X');$memberId='SP'.$prefix.date('Y').str_pad((string)$id,5,'0',STR_PAD_LEFT);$q=$pdo->prepare('UPDATE members SET member_id=? WHERE id=?');$q->execute([$memberId,$id]);$pdo->commit();}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();@unlink($path);out(['ok'=>false,'message'=>'Registration सेव करने में समस्या हुई।']);}
  $q=$pdo->prepare("SELECT $memberFields FROM members WHERE id=?");$q->execute([$id]);$u=$q->fetch();$_SESSION['member_id']=$id;out(['ok'=>true,'message'=>'Registration सफल। आपका ID card तैयार है।','user'=>member_payload($u)]);
}

if($action==='login'){$q=$pdo->prepare("SELECT $memberFields,password_hash FROM members WHERE username=? LIMIT 1");$q->execute([clean($in['username']??'')]);$u=$q->fetch();if(!$u||!password_verify($in['password']??'',$u['password_hash']))out(['ok'=>false,'message'=>'Username या password गलत है।']);$_SESSION['member_id']=$u['id'];out(['ok'=>true,'message'=>'Login सफल।','user'=>member_payload($u)]);}
if($action==='me'){if(empty($_SESSION['member_id']))out(['ok'=>false,'message'=>'Login required']);$q=$pdo->prepare("SELECT $memberFields FROM members WHERE id=?");$q->execute([$_SESSION['member_id']]);$u=$q->fetch();if(!$u)out(['ok'=>false,'message'=>'Member नहीं मिला']);out(['ok'=>true,'user'=>member_payload($u)]);}
if($action==='logout'){session_destroy();out(['ok'=>true]);}
if($action==='admin_login'){
  $uid=clean($in['username']??''); $pw=(string)($in['password']??'');
  $q=$pdo->prepare('SELECT * FROM admin_credentials WHERE admin_id=? LIMIT 1'); $q->execute([$uid]); $row=$q->fetch();
  if(!$row && hash_equals(ADMIN_ID,$uid) && hash_equals(ADMIN_PASSWORD,$pw)){ $q=$pdo->prepare('INSERT INTO admin_credentials(admin_id,password_hash,role) VALUES(?,?,?)'); $q->execute([ADMIN_ID,password_hash(ADMIN_PASSWORD,PASSWORD_DEFAULT),'owner']); $q=$pdo->prepare('SELECT * FROM admin_credentials WHERE admin_id=?');$q->execute([$uid]);$row=$q->fetch(); }
  if(!$row || !password_verify($pw,$row['password_hash'])) out(['ok'=>false,'message'=>'Admin ID या password गलत है।']);
  $_SESSION['is_admin']=true; $_SESSION['admin_id']=$row['admin_id']; $_SESSION['is_superadmin']=false; out(['ok'=>true,'message'=>'Admin login सफल।','role'=>($row['admin_id']===ADMIN_ID?'owner':'admin')]);
}
if($action==='admin_change_password'){
  require_admin(); $current=(string)($in['current_password']??''); $new=(string)($in['new_password']??''); $confirm=(string)($in['confirm_password']??'');
  if(strlen($new)<8) out(['ok'=>false,'message'=>'नया password कम से कम 8 अक्षरों का रखें।']); if($new!==$confirm) out(['ok'=>false,'message'=>'New password और confirm password समान नहीं हैं।']);
  $q=$pdo->prepare('SELECT password_hash FROM admin_credentials WHERE admin_id=? LIMIT 1');$q->execute([$_SESSION['admin_id']]);$row=$q->fetch(); if(!$row||!password_verify($current,$row['password_hash'])) out(['ok'=>false,'message'=>'Current password गलत है।']);
  $q=$pdo->prepare('UPDATE admin_credentials SET password_hash=? WHERE admin_id=?');$q->execute([password_hash($new,PASSWORD_DEFAULT),$_SESSION['admin_id']]); out(['ok'=>true,'message'=>'Admin password successfully बदल गया।']);
}
if($action==='admin_forgot_password'){
  $uid=clean($in['username']??''); $key=(string)($in['recovery_key']??''); $new=(string)($in['new_password']??''); $confirm=(string)($in['confirm_password']??'');
  if(!hash_equals(ADMIN_ID,$uid) || !hash_equals(ADMIN_RECOVERY_KEY,$key)) out(['ok'=>false,'message'=>'Admin ID या Recovery Key गलत है।']);
  if(strlen($new)<8) out(['ok'=>false,'message'=>'नया password कम से कम 8 अक्षरों का रखें।']);
  if($new!==$confirm) out(['ok'=>false,'message'=>'New password और confirm password समान नहीं हैं।']);
  $hash=password_hash($new,PASSWORD_DEFAULT);
  $q=$pdo->prepare('INSERT INTO admin_credentials(id,admin_id,password_hash) VALUES(1,?,?) ON DUPLICATE KEY UPDATE admin_id=VALUES(admin_id),password_hash=VALUES(password_hash)');$q->execute([ADMIN_ID,$hash]);
  out(['ok'=>true,'message'=>'Password reset हो गया। अब नए password से login करें।']);
}


if($action==='admin_list'){require_superadmin();$rows=$pdo->query('SELECT id,admin_id,role,created_at FROM admin_credentials ORDER BY id')->fetchAll();out(['ok'=>true,'items'=>$rows]);}
if($action==='admin_add'){require_superadmin();$uid=clean($in['admin_id']??'');$pw=(string)($in['password']??'');if(strlen($uid)<4||strlen($pw)<8)out(['ok'=>false,'message'=>'Admin ID कम से कम 4 और password कम से कम 8 अक्षरों का रखें।']);$q=$pdo->prepare('SELECT id FROM admin_credentials WHERE admin_id=?');$q->execute([$uid]);if($q->fetch())out(['ok'=>false,'message'=>'यह Admin ID पहले से मौजूद है।']);$next=(int)$pdo->query('SELECT COALESCE(MAX(id),0)+1 FROM admin_credentials')->fetchColumn();$q=$pdo->prepare('INSERT INTO admin_credentials(id,admin_id,password_hash,role) VALUES(?,?,?,?)');$q->execute([$next,$uid,password_hash($pw,PASSWORD_DEFAULT),'admin']);out(['ok'=>true,'message'=>'नया Admin जोड़ दिया गया।']);}
if($action==='admin_delete'){require_superadmin();$id=(int)($in['id']??0);$q=$pdo->prepare('SELECT admin_id FROM admin_credentials WHERE id=?');$q->execute([$id]);$r=$q->fetch();if(!$r)out(['ok'=>false,'message'=>'Admin नहीं मिला।']);if($r['admin_id']===ADMIN_ID)out(['ok'=>false,'message'=>'मुख्य Admin को delete नहीं किया जा सकता।']);$pdo->prepare('DELETE FROM admin_credentials WHERE id=?')->execute([$id]);out(['ok'=>true,'message'=>'Admin delete कर दिया गया।']);}
if($action==='admin_role'){require_superadmin();$id=(int)($in['id']??0);$q=$pdo->prepare("UPDATE admin_credentials SET role='admin' WHERE id=?");$q->execute([$id]);out(['ok'=>true,'message'=>'Admin role update कर दिया गया।']);}

if($action==='stats'){
  require_admin();
  $total=(int)$pdo->query('SELECT COUNT(*) FROM members')->fetchColumn();
  function grp($pdo,$col){$q=$pdo->query("SELECT `$col` label,COUNT(*) count FROM members GROUP BY `$col` ORDER BY count DESC,label ASC");return $q->fetchAll();}
  $states=grp($pdo,'state');$districts=grp($pdo,'district');$assemblies=grp($pdo,'assembly');$sources=grp($pdo,'learned_from');$statuses=grp($pdo,'status');
  $today=(int)$pdo->query("SELECT COUNT(*) FROM members WHERE DATE(created_at)=CURDATE()")->fetchColumn();
  $pending=(int)$pdo->query("SELECT COUNT(*) FROM members WHERE status IN ('submitted','pending')")->fetchColumn();
  $approved=(int)$pdo->query("SELECT COUNT(*) FROM members WHERE status='approved'")->fetchColumn();
  $successful=(int)$pdo->query("SELECT COUNT(*) FROM members WHERE status='successful'")->fetchColumn();
  $rejected=(int)$pdo->query("SELECT COUNT(*) FROM members WHERE status='rejected'")->fetchColumn();
  $members=$pdo->query("SELECT $memberFields FROM members ORDER BY id DESC LIMIT 1000")->fetchAll();
  out(['ok'=>true,'total'=>$total,'today'=>$today,'pending'=>$pending,'approved'=>$approved,'successful'=>$successful,'rejected'=>$rejected,'states'=>$states,'districts'=>$districts,'assemblies'=>$assemblies,'sources'=>$sources,'statuses'=>$statuses,'members'=>array_map('member_payload',$members)]);
}

if($action==='member_status'){
  require_admin();
  $id=(int)($in['id']??0);$next=clean($in['status']??'');$reason=clean($in['reason']??'');
  $allowed=['submitted'=>['pending','rejected'],'pending'=>['approved','rejected'],'approved'=>['successful','rejected'],'successful'=>[],'rejected'=>['pending']];
  $q=$pdo->prepare('SELECT status FROM members WHERE id=?');$q->execute([$id]);$cur=$q->fetchColumn();
  if(!$cur||!isset($allowed[$cur])||!in_array($next,$allowed[$cur],true)) out(['ok'=>false,'message'=>'यह status change अभी allowed नहीं है।']);
  if($next==='rejected' && !$reason) out(['ok'=>false,'message'=>'Reject करने के लिए कारण लिखें।']);
  $q=$pdo->prepare('UPDATE members SET status=?,rejection_reason=?,reviewed_at=NOW() WHERE id=?');$q->execute([$next,$next==='rejected'?$reason:null,$id]);
  out(['ok'=>true,'message'=>'Application status: '.$next]);
}


if($action==='admin_send_message'){
  require_admin();
  $member=(int)($_POST['member_id']??0);$subject=clean($_POST['subject']??'');$message=clean($_POST['message']??'');
  if(!$member||!$message) out(['ok'=>false,'message'=>'Member और message जरूरी है।']);
  $q=$pdo->prepare('SELECT id,name,member_id FROM members WHERE id=? LIMIT 1');$q->execute([$member]);$u=$q->fetch();
  if(!$u) out(['ok'=>false,'message'=>'Member नहीं मिला।']);
  $imagePath=null;$imageMime=null;
  if(!empty($_FILES['image']) && $_FILES['image']['error']===UPLOAD_ERR_OK){
    if($_FILES['image']['size']>5*1024*1024) out(['ok'=>false,'message'=>'Photo अधिकतम 5 MB की होनी चाहिए।']);
    $fi=finfo_open(FILEINFO_MIME_TYPE);$imageMime=finfo_file($fi,$_FILES['image']['tmp_name']);finfo_close($fi);
    $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'][$imageMime]??null;
    if(!$ext) out(['ok'=>false,'message'=>'केवल JPG, PNG, WEBP या GIF photo भेज सकते हैं।']);
    ensure_dir(MEDIA_DIR);$imagePath='message_'.bin2hex(random_bytes(10)).'.'.$ext;
    if(!move_uploaded_file($_FILES['image']['tmp_name'],MEDIA_DIR.'/'.$imagePath)) out(['ok'=>false,'message'=>'Photo save नहीं हो पाई।']);
  }
  try{$q=$pdo->prepare('INSERT INTO member_messages(member_id,sender_type,subject,message,image_path,image_mime) VALUES(?,?,?,?,?,?)');$q->execute([$member,'admin',$subject,$message,$imagePath,$imageMime]);}
  catch(Throwable $e){if($imagePath)@unlink(MEDIA_DIR.'/'.$imagePath);out(['ok'=>false,'message'=>'Message save नहीं हुआ।']);}
  out(['ok'=>true,'message'=>'Member को message भेज दिया गया।','member_name'=>$u['name']]);
}

if($action==='member_messages'){
  if(empty($_SESSION['member_id'])) out(['ok'=>false,'message'=>'Login required']);
  $q=$pdo->prepare('SELECT id,subject,message,image_path,image_mime,is_read,created_at FROM member_messages WHERE member_id=? ORDER BY id DESC LIMIT 50');$q->execute([$_SESSION['member_id']]);$rows=$q->fetchAll();
  foreach($rows as &$r){if(!empty($r['image_path']))$r['image_url']=MEDIA_WEB.basename($r['image_path']);}unset($r);
  $unread=0;foreach($rows as $r)$unread+=(int)!empty($r['is_read']);
  $q=$pdo->prepare('SELECT COUNT(*) FROM member_messages WHERE member_id=? AND is_read=0');$q->execute([$_SESSION['member_id']]);$unread=(int)$q->fetchColumn();
  out(['ok'=>true,'items'=>$rows,'unread'=>$unread]);
}

if($action==='member_messages_read'){
  if(empty($_SESSION['member_id'])) out(['ok'=>false,'message'=>'Login required']);
  $pdo->prepare('UPDATE member_messages SET is_read=1 WHERE member_id=?')->execute([$_SESSION['member_id']]);
  out(['ok'=>true,'message'=>'Notifications read हो गईं।']);
}

if($action==='verify'){
  $mid=clean($in['member_id']??'');
  if(!$mid) out(['ok'=>false,'message'=>'Member ID जरूरी है।']);
  $q=$pdo->prepare("SELECT $memberFields FROM members WHERE member_id=? LIMIT 1");$q->execute([$mid]);$u=$q->fetch();
  if(!$u) out(['ok'=>false,'message'=>'Member ID नहीं मिला।']);
  if(!in_array($u['status'],['approved','successful'],true)) out(['ok'=>false,'message'=>'यह सदस्यता अभी सत्यापन के लिए approved नहीं है।','status'=>$u['status']]);
  unset($u['aadhaar']);
  out(['ok'=>true,'user'=>member_payload($u)]);
}

if($action==='delete_member'){require_admin();$id=(int)($in['id']??0);$q=$pdo->prepare('SELECT photo_path FROM members WHERE id=?');$q->execute([$id]);$u=$q->fetch();if(!$u)out(['ok'=>false,'message'=>'Member नहीं मिला।']);$q=$pdo->prepare('DELETE FROM members WHERE id=?');$q->execute([$id]);if(!empty($u['photo_path']))@unlink(UPLOAD_DIR.'/'.basename($u['photo_path']));out(['ok'=>true,'message'=>'Member delete कर दिया गया।']);}

if($action==='authorization_certificate_upload'){require_superadmin();if(empty($_FILES['certificate'])||$_FILES['certificate']['error']!==UPLOAD_ERR_OK)out(['ok'=>false,'message'=>'Certificate file चुनें।']);ensure_dir(UPLOAD_DIR);$ext=strtolower(pathinfo($_FILES['certificate']['name'],PATHINFO_EXTENSION));$allowed=['pdf','jpg','jpeg','png'];if(!in_array($ext,$allowed,true))out(['ok'=>false,'message'=>'केवल PDF/JPG/PNG certificate मान्य है।']);$name='authorization_certificate_'.bin2hex(random_bytes(6)).'.'.$ext;$path=UPLOAD_DIR.'/'.$name;if(!move_uploaded_file($_FILES['certificate']['tmp_name'],$path))out(['ok'=>false,'message'=>'Certificate upload नहीं हुआ।']);$q=$pdo->prepare('INSERT INTO site_settings(key_name,value_text) VALUES(?,?) ON DUPLICATE KEY UPDATE value_text=VALUES(value_text)');$q->execute(['authorization_certificate_url',UPLOAD_WEB.$name]);out(['ok'=>true,'message'=>'Authorization certificate save हो गया।','url'=>UPLOAD_WEB.$name]);}

if($action==='site_get'){
  $rows=$pdo->query('SELECT key_name,value_text FROM site_settings')->fetchAll();$settings=[];foreach($rows as $r)$settings[$r['key_name']]=$r['value_text'];out(['ok'=>true,'settings'=>$settings]);
}
if($action==='site_settings'){
  require_admin(); $settings=$in['settings']??[]; if(!is_array($settings))out(['ok'=>false,'message'=>'Settings data गलत है।']);
  $allowed=['site_name','site_subtitle','topbar_text','logo_text','hero1_title','hero1_text','hero2_title','hero2_text','hero3_title','hero3_text','join_title','login_title','gallery_title','footer_text','website_launch_date','authorization_certificate_url','primary_color','accent_color','background_color','background_image','card_radius','contact_email','contact_mobile','contact_whatsapp','contact_message'];
  $q=$pdo->prepare('INSERT INTO site_settings(key_name,value_text) VALUES(?,?) ON DUPLICATE KEY UPDATE value_text=VALUES(value_text)'); foreach($allowed as $k){if(array_key_exists($k,$settings))$q->execute([$k,clean($settings[$k])]);}
  out(['ok'=>true,'message'=>'Website settings save हो गईं।']);
}

if($action==='media_list'){$rows=$pdo->query('SELECT id,title,description,type,url,file_path,mime,created_at FROM media_items ORDER BY id DESC')->fetchAll();foreach($rows as &$r){if(!empty($r['file_path']))$r['file_url']=MEDIA_WEB.basename($r['file_path']);}unset($r);out(['ok'=>true,'items'=>$rows]);}
if($action==='media_add'){require_admin();$title=clean($_POST['title']??'');$desc=clean($_POST['description']??'');$type=clean($_POST['type']??'');$url=clean($_POST['url']??'');if(!$title||!in_array($type,['image','video','youtube','file','link'],true))out(['ok'=>false,'message'=>'Title और content type जरूरी है।']);$filePath=null;$mime=null;if($type==='youtube'){ $q=trim($_POST['youtube_query']??''); if(!$q)out(['ok'=>false,'message'=>'YouTube URL या search text डालें।']); if(filter_var($q,FILTER_VALIDATE_URL)){ $url=$q; } else { $url='https://www.youtube.com/results?search_query='.rawurlencode($q); } } elseif($type==='link'){if(!$url||!filter_var($url,FILTER_VALIDATE_URL))out(['ok'=>false,'message'=>'Valid URL डालें।']);}else{if(empty($_FILES['file'])||$_FILES['file']['error']!==UPLOAD_ERR_OK)out(['ok'=>false,'message'=>'File चुनें।']);/* No application-level file size limit. Actual upload limit is controlled by PHP/hosting configuration. */ $finfo=finfo_open(FILEINFO_MIME_TYPE);$mime=finfo_file($finfo,$_FILES['file']['tmp_name']);finfo_close($finfo);$ext=mime_ext($mime);$ok=false;if($type==='image')$ok=str_starts_with($mime,'image/');if($type==='video')$ok=str_starts_with($mime,'video/');if($type==='file')$ok=true;if(!$ok)out(['ok'=>false,'message'=>'चुनी गई file type से match नहीं करती।']);ensure_dir(MEDIA_DIR);$origExt=strtolower(pathinfo($_FILES['file']['name']??'',PATHINFO_EXTENSION));$origExt=preg_replace('/[^a-z0-9]/','',$origExt);if(strlen($origExt)>10)$origExt='';$finalExt=$ext?:$origExt;$filePath='media_'.bin2hex(random_bytes(10)).($finalExt?'.'.$finalExt:'');if(!move_uploaded_file($_FILES['file']['tmp_name'],MEDIA_DIR.'/'.$filePath))out(['ok'=>false,'message'=>'File save नहीं हुई।']);}
  try{$q=$pdo->prepare('INSERT INTO media_items(title,description,type,url,file_path,mime) VALUES(?,?,?,?,?,?)');$q->execute([$title,$desc,$type,$url,$filePath,$mime]);}catch(Throwable $e){if($filePath)@unlink(MEDIA_DIR.'/'.$filePath);out(['ok'=>false,'message'=>'Content save नहीं हुआ।']);}out(['ok'=>true,'message'=>'Content add हो गया।']);}
if($action==='media_delete'){require_admin();$id=(int)($in['id']??0);$q=$pdo->prepare('SELECT file_path FROM media_items WHERE id=?');$q->execute([$id]);$r=$q->fetch();if(!$r)out(['ok'=>false,'message'=>'Content नहीं मिला।']);$pdo->prepare('DELETE FROM media_items WHERE id=?')->execute([$id]);if(!empty($r['file_path']))@unlink(MEDIA_DIR.'/'.basename($r['file_path']));out(['ok'=>true,'message'=>'Content delete हो गया।']);}

if($action==='public_media'){$rows=$pdo->query('SELECT id,title,description,type,url,file_path,mime,created_at FROM media_items ORDER BY id DESC')->fetchAll();foreach($rows as &$r){if(!empty($r['file_path']))$r['file_url']=MEDIA_WEB.basename($r['file_path']);}unset($r);out(['ok'=>true,'items'=>$rows]);}
out(['ok'=>false,'message'=>'Invalid action']);
?>
