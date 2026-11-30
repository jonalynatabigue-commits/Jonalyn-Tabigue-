<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/database.php';
function out($ok, $message, $data=null, $status=200) { http_response_code($status); echo json_encode(['success'=>$ok,'message'=>$message,'data'=>$data], JSON_UNESCAPED_UNICODE); exit; }
$user = $_SESSION['user'] ?? null;
if (!$user) out(false, 'Mag-log in muna.', null, 401);
$action = $_GET['action'] ?? '';
$body = json_decode(file_get_contents('php://input'), true) ?: [];
try {
  if ($action === 'list') {
    if ($user['category'] === 'Farmer') {
      $q=$pdo->prepare("SELECT l.*, u.full_name AS farmer_name, u.mobile AS farmer_mobile, u.farm_location FROM crop_listings l JOIN users u ON u.user_id=l.farmer_id WHERE l.farmer_id=? ORDER BY l.created_at DESC"); $q->execute([$user['user_id']]);
    } else {
      $q=$pdo->query("SELECT l.*, u.full_name AS farmer_name, u.mobile AS farmer_mobile, u.farm_location FROM crop_listings l JOIN users u ON u.user_id=l.farmer_id WHERE l.is_sold=0 ORDER BY l.created_at DESC");
    }
    out(true,'Mga listing',$q->fetchAll());
  }
  if ($action === 'save') {
    if ($user['category'] !== 'Farmer') out(false,'Magsasaka lamang ang maaaring mag-post.',null,403);
    $id=(int)($body['listing_id']??0); $crop=trim($body['crop_name']??''); $qty=(float)($body['quantity']??0); $price=(float)($body['price_per_unit']??0);
    if ($crop==='' || $qty<=0 || $price<=0) out(false,'Pakisuri ang pananim, dami at presyo.',null,400);
    if ($id) { $q=$pdo->prepare('UPDATE crop_listings SET crop_name=?,quantity=?,price_per_unit=? WHERE listing_id=? AND farmer_id=?'); $q->execute([$crop,$qty,$price,$id,$user['user_id']]); }
    else { $q=$pdo->prepare('INSERT INTO crop_listings (farmer_id,crop_name,quantity,price_per_unit) VALUES (?,?,?,?)'); $q->execute([$user['user_id'],$crop,$qty,$price]); $id=(int)$pdo->lastInsertId(); }
    out(true,'Nai-save ang listing.',['listing_id'=>$id]);
  }
  if ($action === 'delete') {
    if ($user['category']!=='Farmer') out(false,'Hindi pinapayagan.',null,403);
    $q=$pdo->prepare('DELETE FROM crop_listings WHERE listing_id=? AND farmer_id=?'); $q->execute([(int)($body['listing_id']??0),$user['user_id']]); out(true,'Nabura ang listing.');
  }
  if ($action === 'sold') {
    if ($user['category']!=='Farmer') out(false,'Magsasaka lamang.',null,403);
    $q=$pdo->prepare('UPDATE crop_listings SET is_sold=?, buyer_name=? WHERE listing_id=? AND farmer_id=?'); $q->execute([!empty($body['is_sold'])?1:0,trim($body['buyer_name']??'') ?: null,(int)($body['listing_id']??0),$user['user_id']]); out(true,'Na-update ang status.');
  }
  if ($action === 'inquire') {
    if ($user['category']!=='Buyer') out(false,'Mamimili lamang ang maaaring magpadala ng inquiry.',null,403);
    $id=(int)($body['listing_id']??0); $qty=(float)($body['quantity']??0); $msg=trim($body['message']??'');
    $q=$pdo->prepare('SELECT farmer_id,quantity,is_sold FROM crop_listings WHERE listing_id=?'); $q->execute([$id]); $listing=$q->fetch();
    if (!$listing || $listing['is_sold'] || $qty<=0 || $qty>(float)$listing['quantity']) out(false,'Hindi available ang listing o hindi wasto ang dami.',null,400);
    if ((int)$listing['farmer_id']===(int)$user['user_id']) out(false,'Hindi maaaring bumili sa sariling listing.',null,400);
    $q=$pdo->prepare('INSERT INTO purchase_inquiries (listing_id,buyer_id,farmer_id,quantity,message) VALUES (?,?,?,?,?)'); $q->execute([$id,$user['user_id'],$listing['farmer_id'],$qty,$msg]); out(true,'Naipadala ang iyong kahilingan sa magsasaka.');
  }
  if ($action === 'inquiries') {
    if ($user['category']==='Farmer') { $q=$pdo->prepare("SELECT i.*,l.crop_name,l.price_per_unit,u.full_name AS buyer_name,u.mobile AS buyer_mobile FROM purchase_inquiries i JOIN crop_listings l ON l.listing_id=i.listing_id JOIN users u ON u.user_id=i.buyer_id WHERE i.farmer_id=? ORDER BY i.created_at DESC"); }
    else { $q=$pdo->prepare("SELECT i.*,l.crop_name,l.price_per_unit,u.full_name AS farmer_name,u.mobile AS farmer_mobile FROM purchase_inquiries i JOIN crop_listings l ON l.listing_id=i.listing_id JOIN users u ON u.user_id=i.farmer_id WHERE i.buyer_id=? ORDER BY i.created_at DESC"); }
    $q->execute([$user['user_id']]); out(true,'Mga inquiry',$q->fetchAll());
  }
  if ($action === 'inquiry-status') {
    if ($user['category']!=='Farmer') out(false,'Magsasaka lamang.',null,403);
    $status=$body['status']??''; if (!in_array($status,['Accepted','Declined','Completed'],true)) out(false,'Hindi wastong status.',null,400);
    $q=$pdo->prepare('UPDATE purchase_inquiries SET status=? WHERE inquiry_id=? AND farmer_id=?'); $q->execute([$status,(int)($body['inquiry_id']??0),$user['user_id']]); out(true,'Na-update ang inquiry.');
  }
  if ($action === 'rate-buyer') {
    if ($user['category']!=='Farmer') out(false,'Magsasaka lamang.',null,403);
    $buyer=trim($body['buyer_name']??''); $rating=(int)($body['rating']??0); $comment=trim($body['comment']??'');
    if ($buyer==='' || $rating<1 || $rating>5) out(false,'Pakilagay ang pangalan at rating na 1 hanggang 5.',null,400);
    $q=$pdo->prepare('INSERT INTO buyer_ratings (farmer_id,buyer_name,rating,comment) VALUES (?,?,?,?)'); $q->execute([$user['user_id'],$buyer,$rating,$comment]); out(true,'Salamat sa iyong rating.');
  }
  if ($action === 'ratings') { $q=$pdo->prepare('SELECT * FROM buyer_ratings WHERE farmer_id=? ORDER BY created_at DESC'); $q->execute([$user['user_id']]); out(true,'Mga rating',$q->fetchAll()); }
  out(false,'Hindi kilalang aksyon.',null,404);
} catch (Throwable $e) { error_log($e->getMessage()); out(false,'May naganap na error sa server. Siguraduhing na-import ang marketplace.sql.',null,500); }
