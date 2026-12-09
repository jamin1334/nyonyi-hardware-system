<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
hs_headers(); hs_session(); hs_require_ajax_origin();
$action=(string)($_GET['action'] ?? 'db'); $method=$_SERVER['REQUEST_METHOD'] ?? 'GET';
try { $pdo=hs_db(); } catch(Throwable $e) { hs_json(['ok'=>false,'error'=>'Database unavailable. On the server computer open install.php and complete setup.'],503); }
function hs_auth_public(array $u): array { return ['id'=>$u['id'],'username'=>$u['username'],'name'=>$u['name'],'role'=>$u['role'],'active'=>(bool)$u['active'],'must_change_password'=>(bool)$u['must_change_password']]; }
function hs_state(PDO $pdo): array { $r=$pdo->query('SELECT state_json,revision FROM app_state WHERE id=1')->fetch(); if(!$r)return ['state'=>null,'revision'=>0]; $s=$r['state_json']===null?null:json_decode((string)$r['state_json'],true); return ['state'=>is_array($s)?$s:null,'revision'=>(int)$r['revision']]; }
function hs_password_min(PDO $pdo): int { $s=hs_state($pdo)['state']??[]; $n=(int)($s['security']['minPasswordLength']??1); return max(1,min(256,$n)); }
function hs_password_length(string $value): int { return function_exists('mb_strlen') ? mb_strlen($value,'UTF-8') : strlen($value); }
function hs_find_user(array $state, string $id): ?array { foreach(($state['users']??[]) as $u) if(($u['id']??'')===$id)return $u; return null; }
function hs_collection_changed(array $old,array $new,string $key): bool { return json_encode($old[$key]??[],JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE)!==json_encode($new[$key]??[],JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE); }
function hs_perm(array $user,array $old,string $key): bool { $u=hs_find_user($old,(string)$user['id'])??[]; $perms=is_array($u['approvedPermissions']??null)?$u['approvedPermissions']:[]; $pages=is_array($u['allowedPages']??null)?$u['allowedPages']:[]; if(!empty($u['accessConfigured'])) return in_array($key,$pages,true)||in_array($key,$perms,true); return in_array($key,$perms,true); }
function hs_department_matrix(array $user,array $old): array { $u=hs_find_user($old,(string)$user['id'])??[]; return is_array($u['departmentPermissions']??null)?$u['departmentPermissions']:[]; }
function hs_department_action(array $user,array $old,string $page,string $action): bool { if(hs_is_admin($user))return true; $matrix=hs_department_matrix($user,$old); if(count($matrix)>0)return !empty($matrix[$page][$action]); return $action==='view' ? hs_allowed_page_legacy($user,$old,$page) : hs_allowed_page_legacy($user,$old,$page); }
function hs_allowed_page_legacy(array $user,array $old,string $page): bool { $u=hs_find_user($old,(string)$user['id'])??[]; if(!empty($u['accessConfigured']))return in_array($page,$u['allowedPages']??[],true); $role=$user['role']??''; if($role==='system_admin'||$role==='admin')return true; if($role==='billing_officer')return in_array($page,['dashboard','sales','customers','reports'],true); if($role==='storekeeper')return in_array($page,['dashboard','products','purchases','suppliers','reports'],true); return in_array($page,['dashboard','reports'],true); }
function hs_allowed_page(array $user,array $old,string $page): bool { return hs_department_action($user,$old,$page,'view'); }
function hs_user_can_view_collection(array $user,array $state,string $key): bool { if(hs_is_admin($user))return true; $reports=hs_allowed_page($user,$state,'reports'); switch($key){case 'products':if($reports||hs_allowed_page($user,$state,'products')||hs_allowed_page($user,$state,'sales')||hs_allowed_page($user,$state,'purchases')||hs_allowed_page($user,$state,'returns')||hs_perm($user,$state,'add_products')||hs_perm($user,$state,'edit_products')||hs_perm($user,$state,'product_price_change')||hs_perm($user,$state,'edit_returns'))return true;if(hs_perm($user,$state,'approve_requests'))foreach(($state['accessRequests']??[]) as $request){$a=$request['action']??[];if(in_array(($request['status']??''),['Pending','Rejected'],true)&&($a['type']??'')==='delete'&&in_array(($a['collection']??''),['sales','purchases','returns','stocktakes'],true))return true;}if(hs_perm($user,$state,'delete_records'))foreach(($state['undoBin']??[]) as $deleted)if(in_array(($deleted['collection']??''),['sales','purchases','returns','stocktakes'],true))return true;return false;case 'sales':return $reports||hs_allowed_page($user,$state,'sales')||hs_allowed_page($user,$state,'customers')||hs_perm($user,$state,'edit_sales')||hs_perm($user,$state,'edit_customers');case 'purchases':return $reports||hs_allowed_page($user,$state,'purchases')||hs_allowed_page($user,$state,'suppliers')||hs_perm($user,$state,'edit_purchases')||hs_perm($user,$state,'edit_suppliers');case 'customers':return $reports||hs_allowed_page($user,$state,'customers')||hs_allowed_page($user,$state,'sales')||hs_perm($user,$state,'edit_customers');case 'suppliers':return $reports||hs_allowed_page($user,$state,'suppliers')||hs_allowed_page($user,$state,'purchases')||hs_perm($user,$state,'edit_suppliers');case 'expenses':return $reports||hs_allowed_page($user,$state,'expenses')||hs_perm($user,$state,'edit_expenses');case 'returns':return $reports||hs_allowed_page($user,$state,'returns')||hs_allowed_page($user,$state,'products')||hs_perm($user,$state,'edit_returns');case 'stocktakes':case 'categories':return $reports||hs_allowed_page($user,$state,'products');case 'payments':return $reports||hs_allowed_page($user,$state,'customers')||hs_allowed_page($user,$state,'sales')||hs_allowed_page($user,$state,'suppliers')||hs_allowed_page($user,$state,'purchases')||hs_perm($user,$state,'edit_customers')||hs_perm($user,$state,'edit_suppliers');case 'audit':return hs_allowed_page($user,$state,'audit')||hs_perm($user,$state,'edit_audit');case 'messages':return hs_allowed_page($user,$state,'messages')||hs_perm($user,$state,'send_messages');case 'undoBin':case 'deletedRecords':return hs_perm($user,$state,'delete_records');case 'backups':case 'cloud':return false;case 'templates':return $reports;default:return true;} }
function hs_filter_state_for_user(array $state,array $user): array {
  if(hs_is_admin($user)){foreach(($state['users']??[]) as &$usr)unset($usr['password']);unset($usr);$state['accessRequests']=array_values(array_filter($state['accessRequests']??[],fn($r)=>(string)($r['userId']??'')===(string)$user['id']));return $state;}
  $reviewer=false; // Only administrator accounts can view all permission requests.
  $state['accessRequests']=array_values(array_filter($state['accessRequests']??[],fn($r)=>(string)($r['userId']??'')===(string)$user['id']));
  if(hs_user_can_view_collection($user,$state,'messages'))$state['messages']=array_values(array_filter($state['messages']??[],fn($m)=>(string)($m['fromId']??'')===(string)$user['id']||in_array((string)$user['id'],array_map('strval',is_array($m['toIds']??null)?$m['toIds']:[]),true)));else $state['messages']=[];
  if(!$reviewer)$state['priceRequests']=array_values(array_filter($state['priceRequests']??[],fn($r)=>(string)($r['requestedById']??'')===(string)$user['id']||strcasecmp((string)($r['requestedBy']??''),(string)$user['username'])===0));
  $collections=['products','sales','purchases','customers','suppliers','expenses','payments','returns','stocktakes','categories'];
  foreach($collections as $collection){
    if(hs_user_can_view_collection($user,$state,$collection))continue;
    $visibleIds=[];
    if($reviewer)foreach(($state['accessRequests']??[]) as $request){$action=$request['action']??[];if(in_array(($request['status']??''),['Pending','Rejected'],true)&&($action['type']??'')==='delete'&&($action['collection']??'')===$collection&&!empty($action['id']))$visibleIds[(string)$action['id']]=true;}
    $state[$collection]=array_values(array_filter($state[$collection]??[],fn($record)=>isset($visibleIds[(string)($record['id']??'')])));
  }
  if(hs_user_can_view_collection($user,$state,'payments')){
    $canCustomerPayments=hs_allowed_page($user,$state,'customers')||hs_allowed_page($user,$state,'sales')||hs_allowed_page($user,$state,'reports');
    $canSupplierPayments=hs_allowed_page($user,$state,'suppliers')||hs_allowed_page($user,$state,'purchases')||hs_allowed_page($user,$state,'reports');
    $state['payments']=array_values(array_filter($state['payments']??[],fn($p)=>(($p['type']??'customer')==='customer'&&$canCustomerPayments)||(($p['type']??'')==='supplier'&&$canSupplierPayments)));
  }
  if(!hs_user_can_view_collection($user,$state,'audit'))$state['audit']=array_values(array_filter($state['audit']??[],fn($a)=>strcasecmp((string)($a['user']??''),(string)$user['username'])===0));
  if(!hs_user_can_view_collection($user,$state,'undoBin'))$state['undoBin']=[];
  foreach(['backups','cloud','deletedRecords'] as $k)$state[$k]=[];
  if(!hs_user_can_view_collection($user,$state,'templates'))$state['templates']=[];
  foreach(($state['users']??[]) as &$usr){unset($usr['password']);if((string)($usr['id']??'')!==(string)$user['id'])unset($usr['nin'],$usr['photo'],$usr['phone'],$usr['email']);}unset($usr);
  return $state;
}
function hs_map_by_id($items): array { $out=[]; foreach(is_array($items)?$items:[] as $x)if(is_array($x)&&isset($x['id']))$out[(string)$x['id']]=$x;return $out; }
function hs_has_approved_delete(array $old,array $new,string $collection,string $recordId): bool { $before=hs_map_by_id($old['accessRequests']??[]);$after=hs_map_by_id($new['accessRequests']??[]);foreach($before as $id=>$r){$n=$after[$id]??[];$a=$r['action']??[];if(in_array(($r['status']??''),['Pending','Rejected'],true)&&($n['status']??'')==='Approved'&&!empty($n['executed'])&&($a['type']??'')==='delete'&&($a['collection']??'')===$collection&&(string)($a['id']??'')===$recordId)return true;}return false; }
function hs_has_approved_restore(array $old,array $new,string $collection,string $recordId): bool { $before=hs_map_by_id($old['accessRequests']??[]);$after=hs_map_by_id($new['accessRequests']??[]);$bin=hs_map_by_id($old['undoBin']??[]);foreach($before as $id=>$r){$n=$after[$id]??[];$a=$r['action']??[];if(($r['status']??'')==='Approved'&&($n['status']??'')==='Rejected'&&!empty($r['executed'])&&($a['type']??'')==='delete'&&($a['collection']??'')===$collection&&(string)($a['id']??'')===$recordId){foreach($bin as $entry)if(($entry['collection']??'')===$collection&&(string)($entry['record']['id']??'')===$recordId)return true;}}return false; }
function hs_record_stock_effect(string $collection,array $record,string $productId): float {
  $delta=0.0;
  if($collection==='sales')foreach(($record['items']??[]) as $item){$pid=(string)($item['id']??$item['productId']??'');if($pid===$productId)$delta-=max(0,(float)($item['baseQty']??$item['qty']??0));}
  elseif($collection==='purchases'&&(string)($record['productId']??'')===$productId)$delta+=max(0,(float)($record['baseQty']??((float)($record['qty']??0)*(float)($record['conversion']??1))));
  elseif($collection==='returns'&&(string)($record['productId']??'')===$productId){$qty=max(0,(float)($record['qty']??0));$type=(string)($record['type']??'');if(in_array($type,['purchase_return','damaged','expired','adjustment_out'],true))$delta-=$qty;elseif($type==='adjustment_in'||($type==='sales_return'&&($record['condition']??'')==='saleable'))$delta+=$qty;}
  elseif($collection==='stocktakes'&&(string)($record['productId']??'')===$productId)$delta+=(float)($record['difference']??0);
  return $delta;
}
function hs_expected_stock_delta(array $old,array $new,string $productId): float {
  $expected=0.0;foreach(['sales','purchases','returns','stocktakes'] as $collection){$before=hs_map_by_id($old[$collection]??[]);$after=hs_map_by_id($new[$collection]??[]);foreach(array_unique(array_merge(array_keys($before),array_keys($after))) as $id){$expected+=hs_record_stock_effect($collection,$after[$id]??[],$productId)-hs_record_stock_effect($collection,$before[$id]??[],$productId);}}return round($expected,3);
}
function hs_check_collection(array $old,array $new,string $key,array $user): void {
  if(($user['role']??'')==='system_admin')return;
  // The Administrator role has full operational authority. Account-promotion safeguards remain in the save handler.
  if(($user['role']??'')==='admin')return;
  if(!hs_collection_changed($old,$new,$key))return;
  if($key==='users' && hs_perm($user,$old,'approve_requests')){
    $oldUsers=hs_map_by_id($old['users']??[]);$newUsers=hs_map_by_id($new['users']??[]);if(array_diff_key($oldUsers,$newUsers)||array_diff_key($newUsers,$oldUsers))hs_json(['ok'=>false,'error'=>'Approved request managers cannot create or delete user accounts.'],403);
    $oldReq=hs_map_by_id($old['accessRequests']??[]);$newReq=hs_map_by_id($new['accessRequests']??[]);
    foreach($oldUsers as $id=>$before){$after=$newUsers[$id];$b=$before;$a=$after;$bp=$b['approvedPermissions']??[];$ap=$a['approvedPermissions']??[];$bpages=$b['allowedPages']??[];$apages=$a['allowedPages']??[];$bc=(bool)($b['accessConfigured']??false);$ac=(bool)($a['accessConfigured']??false);unset($b['approvedPermissions'],$a['approvedPermissions'],$b['allowedPages'],$a['allowedPages'],$b['accessConfigured'],$a['accessConfigured']);if($b!=$a)hs_json(['ok'=>false,'error'=>'Approved request managers may change only granted permissions, not account identity, role, status, or contact details.'],403);if($bp!==$ap||$bpages!==$apages||$bc!==$ac){$matched=false;foreach($oldReq as $rid=>$r){$nr=$newReq[$rid]??[];if((string)($r['userId']??'')===(string)$id&&in_array(($r['status']??''),['Pending','Approved','Rejected'],true)&&in_array(($nr['status']??''),['Approved','Rejected'],true)&&($nr['status']??'')!==($r['status']??'')&&($nr['decidedBy']??'')===(string)$user['username']){$matched=true;break;}}if(!$matched)hs_json(['ok'=>false,'error'=>'Permission grants must be tied to a request decision made by you.'],403);}}
    return;
  }
  if(in_array($key,['users','settings','security','cloud','templates','backups','printStamp'],true))hs_json(['ok'=>false,'error'=>'Only an administrator can change system-wide settings, users, templates, password policy, or backups.'],403);
  $oldItems=hs_map_by_id($old[$key]??[]);$newItems=hs_map_by_id($new[$key]??[]);$pageMap=['products'=>'products','sales'=>'sales','purchases'=>'purchases','customers'=>'customers','suppliers'=>'suppliers','expenses'=>'expenses','payments'=>'customers','returns'=>'returns','stocktakes'=>'products','categories'=>'products'];
  $page=$pageMap[$key]??$key;
  if($key==='accessRequests'){
    $reviewer=hs_is_admin($user); // Only administrators may review or modify other users' requests.
    foreach($oldItems as $id=>$before){$after=$newItems[$id]??null;if($reviewer)continue;if(($before['userId']??'')!==(string)$user['id']){if($after===null||$after!=$before)hs_json(['ok'=>false,'error'=>'You may only view or change your own permission requests.'],403);}elseif($after!==null && ($after['status']??'Pending')!==($before['status']??'Pending'))hs_json(['ok'=>false,'error'=>'Only an authorized approver can decide a request.'],403);}
    foreach($newItems as $id=>$item)if(!isset($oldItems[$id])&&($item['userId']??'')!==(string)$user['id'])hs_json(['ok'=>false,'error'=>'You can submit requests only for your own account.'],403);
    return;
  }
  if($key==='priceRequests'){
    foreach($oldItems as $id=>$before){$after=$newItems[$id]??null;if($after===null||$after!=$before)hs_json(['ok'=>false,'error'=>'Only an administrator can decide or alter a submitted price-change request.'],403);}
    foreach($newItems as $id=>$item)if(!isset($oldItems[$id])&&(($item['requestedById']??'')!==(string)$user['id'])&&strcasecmp((string)($item['requestedBy']??''),(string)$user['username'])!==0)hs_json(['ok'=>false,'error'=>'You may submit only your own price-change requests.'],403);return;
  }
  if($key==='audit'){
    if(hs_perm($user,$old,'edit_audit'))return;
    // Existing history is immutable without the dedicated permission. Only automatic trimming of the oldest events at the 3,000-entry limit is allowed.
    $added=0;$oldestNew=PHP_INT_MAX;foreach($newItems as $id=>$event){if(!isset($oldItems[$id]))$added++;$t=strtotime((string)($event['at']??''));if($t!==false)$oldestNew=min($oldestNew,$t);}
    foreach($oldItems as $id=>$before){if(!isset($newItems[$id])){$t=strtotime((string)($before['at']??''));if(!(count($newItems)>=3000&&$added>0&&$t!==false&&$t<$oldestNew))hs_json(['ok'=>false,'error'=>'Audit history cannot be deleted without approved audit-edit permission.'],403);continue;}if($newItems[$id]!=$before)hs_json(['ok'=>false,'error'=>'Audit entries cannot be edited without approved audit-edit permission.'],403);}
    foreach($newItems as $id=>$event)if(!isset($oldItems[$id])&&((string)($event['user']??'')!==(string)$user['username']||(string)($event['role']??'')!==(string)$user['role']))hs_json(['ok'=>false,'error'=>'New audit entries must identify the signed-in user.'],403);return;
  }
  if($key==='messages'){
    foreach($oldItems as $id=>$before){$after=$newItems[$id]??null;if($after===null||$after!=$before){if(($before['fromId']??'')!==(string)$user['id'])hs_json(['ok'=>false,'error'=>'You may edit or delete only messages you sent.'],403);}}
    if(!hs_department_action($user,$old,'messages','view')&&!hs_perm($user,$old,'send_messages'))hs_json(['ok'=>false,'error'=>'Messaging view permission is required.'],403); foreach($newItems as $mid=>$msg)if(!isset($oldItems[$mid])&&!hs_department_action($user,$old,'messages','add'))hs_json(['ok'=>false,'error'=>'Messaging add permission is required.'],403); foreach($oldItems as $mid=>$msg){$after=$newItems[$mid]??null;if(($after===null||$after!=$msg)&&($msg['fromId']??'')===(string)$user['id']&&!hs_department_action($user,$old,'messages',$after===null?'delete':'edit'))hs_json(['ok'=>false,'error'=>'You do not have permission to edit or delete sent messages.'],403);}return;
  }
  if($key==='products'){
    foreach($oldItems as $id=>$before){$after=$newItems[$id]??null;if($after===null){if(!hs_perm($user,$old,'delete_records')&&!hs_department_action($user,$old,($key==='stocktakes'?'products':($key==='payments'?(($before['type']??'customer')==='supplier'?'suppliers':'customers'):$key)),'delete')&&!hs_has_approved_delete($old,$new,$key,(string)$id))hs_json(['ok'=>false,'error'=>'Approved delete-records permission or an approved deletion request is required.'],403);continue;}if($after!=$before){$changedPrice=(($before['cost']??null)!==($after['cost']??null)||($before['price']??null)!==($after['price']??null));$beforeQty=$before['qty']??null;$afterQty=$after['qty']??null;$beforeCopy=$before;$afterCopy=$after;unset($beforeCopy['qty'],$afterCopy['qty'],$beforeCopy['cost'],$afterCopy['cost'],$beforeCopy['price'],$afterCopy['price']);if($changedPrice&&!hs_perm($user,$old,'product_price_change'))hs_json(['ok'=>false,'error'=>'Approved product price-change permission is required.'],403);if($beforeCopy!=$afterCopy&&!hs_perm($user,$old,'edit_products')&&!hs_department_action($user,$old,'products','edit'))hs_json(['ok'=>false,'error'=>'Product department access or approved product-edit permission is required.'],403);if($beforeQty!==$afterQty&&!hs_allowed_page($user,$old,'products')&&!hs_perm($user,$old,'edit_products')){$actual=round((float)$afterQty-(float)$beforeQty,3);$expected=hs_expected_stock_delta($old,$new,(string)$id);if(abs($actual-$expected)>0.001)hs_json(['ok'=>false,'error'=>'Stock changes must match a recorded sale, purchase, return, stocktake, or approved deletion. Direct stock adjustment requires product-department or approved stock-edit permission.'],403);}}}
    foreach($newItems as $id=>$item)if(!isset($oldItems[$id])){$restoreAllowed=false;if(hs_perm($user,$old,'delete_records'))foreach(($old['undoBin']??[]) as $entry){if(($entry['collection']??'')==='products'&&(string)($entry['record']['id']??'')===(string)$id){$still=false;foreach(($new['undoBin']??[]) as $ne)if(($ne['id']??'')===($entry['id']??'')){$still=true;break;}if(!$still){$restoreAllowed=true;break;}}}if(!hs_perm($user,$old,'add_products')&&!hs_department_action($user,$old,'products','add')&&!hs_has_approved_restore($old,$new,$key,(string)$id)&&!$restoreAllowed)hs_json(['ok'=>false,'error'=>'Product department access or approved add-products permission is required.'],403);if((+(($item['cost']??0))>0||+(($item['price']??0))>0)&&!hs_perm($user,$old,'product_price_change')&&!$restoreAllowed)hs_json(['ok'=>false,'error'=>'Approved price-changing permission is required to set initial cost and selling price. Add the item with zero prices, then submit a price-change request.'],403);}return;
  }
  if(in_array($key,['sales','purchases','customers','suppliers','expenses','returns','payments','stocktakes','categories'],true)){
    $editPerm=['sales'=>'edit_sales','purchases'=>'edit_purchases','customers'=>'edit_customers','suppliers'=>'edit_suppliers','expenses'=>'edit_expenses','returns'=>'edit_returns','payments'=>'edit_customers','stocktakes'=>'edit_products','categories'=>'edit_products'][$key]??'';
    $oldItems=hs_map_by_id($old[$key]??[]);$newItems=hs_map_by_id($new[$key]??[]);
    $customerPaymentAdds=[];$supplierPaymentAdds=[];
    if(in_array($key,['sales','purchases'],true)){
      $oldPayments=hs_map_by_id($old['payments']??[]);$newPayments=hs_map_by_id($new['payments']??[]);
      foreach($newPayments as $pid=>$payment)if(!isset($oldPayments[$pid])){$contact=strtolower(trim((string)($payment['contact']??'')));$amount=max(0,(float)($payment['amount']??0));if(($payment['type']??'')==='customer')$customerPaymentAdds[$contact]=($customerPaymentAdds[$contact]??0)+$amount;elseif(($payment['type']??'')==='supplier')$supplierPaymentAdds[$contact]=($supplierPaymentAdds[$contact]??0)+$amount;}
    }
    $customerPaidDeltas=[];$supplierPaidDeltas=[];
    foreach($oldItems as $id=>$before){
      $after=$newItems[$id]??null;
      if($after===null){if(!hs_perm($user,$old,'delete_records')&&!hs_department_action($user,$old,($key==='stocktakes'?'products':($key==='payments'?(($before['type']??'customer')==='supplier'?'suppliers':'customers'):$key)),'delete')&&!hs_has_approved_delete($old,$new,$key,(string)$id))hs_json(['ok'=>false,'error'=>'Approved delete-records permission or an approved deletion request is required.'],403);continue;}
      $recordPage=$key==='payments'?((($after['type']??$before['type']??'customer')==='supplier')?'suppliers':'customers'):$page;
      $recordEditPerm=$key==='payments'&&(($after['type']??$before['type']??'customer')==='supplier')?'edit_suppliers':$editPerm;
      if($after!=$before&&!hs_perm($user,$old,$recordEditPerm)&&!hs_department_action($user,$old,$recordPage,'edit')){
        $beforeWithoutPaid=$before;$afterWithoutPaid=$after;$beforePaid=(float)($before['paid']??0);$afterPaid=(float)($after['paid']??0);unset($beforeWithoutPaid['paid'],$afterWithoutPaid['paid']);
        $customerPaymentOnly=$key==='sales'&&hs_allowed_page($user,$old,'customers')&&$afterPaid>=$beforePaid&&$beforeWithoutPaid==$afterWithoutPaid;
        $supplierPaymentOnly=$key==='purchases'&&hs_allowed_page($user,$old,'suppliers')&&$afterPaid>=$beforePaid&&$beforeWithoutPaid==$afterWithoutPaid;
        if($customerPaymentOnly){$contact=strtolower(trim((string)($before['customer']??'')));$customerPaidDeltas[$contact]=($customerPaidDeltas[$contact]??0)+($afterPaid-$beforePaid);}
        elseif($supplierPaymentOnly){$contact=strtolower(trim((string)($before['supplierCompany']??$before['supplier']??'')));$supplierPaidDeltas[$contact]=($supplierPaidDeltas[$contact]??0)+($afterPaid-$beforePaid);}
        else hs_json(['ok'=>false,'error'=>'You do not have permission to edit these records.'],403);
      }
      if($key==='purchases'&&(($before['cost']??null)!==($after['cost']??null))&&!hs_perm($user,$old,'product_price_change'))hs_json(['ok'=>false,'error'=>'Approved price-changing permission is required to edit the purchase unit cost.'],403);
    }
    if($key==='sales'&&!hs_allowed_page($user,$old,'sales')&&!hs_perm($user,$old,'edit_sales'))foreach($customerPaidDeltas as $contact=>$delta)if($delta>($customerPaymentAdds[$contact]??0)+0.0001)hs_json(['ok'=>false,'error'=>'Customer invoice payments must be backed by a matching customer payment record.'],403);
    if($key==='purchases'&&!hs_allowed_page($user,$old,'purchases')&&!hs_perm($user,$old,'edit_purchases'))foreach($supplierPaidDeltas as $contact=>$delta)if($delta>($supplierPaymentAdds[$contact]??0)+0.0001)hs_json(['ok'=>false,'error'=>'Supplier purchase payments must be backed by a matching supplier payment record.'],403);
    foreach($newItems as $id=>$item)if(!isset($oldItems[$id])){$newPage=$key==='payments'?((($item['type']??'customer')==='supplier')?'suppliers':'customers'):$page;$restoreAllowed=false;if(hs_perm($user,$old,'delete_records')){foreach(($old['undoBin']??[]) as $entry){if(($entry['collection']??'')===$key&&(string)($entry['record']['id']??'')===(string)$id){$binStillPresent=false;foreach(($new['undoBin']??[]) as $afterEntry)if(($afterEntry['id']??'')===($entry['id']??'')){$binStillPresent=true;break;}if(!$binStillPresent){$restoreAllowed=true;break;}}}}if(!hs_department_action($user,$old,$newPage,'add')&&!hs_has_approved_restore($old,$new,$key,(string)$id)&&!$restoreAllowed)hs_json(['ok'=>false,'error'=>'You do not have access to add records in this department.'],403);}
    return;
  }
  if(in_array($key,['undoBin','deletedRecords'],true)&&!hs_perm($user,$old,'delete_records')){
    $oldBin=hs_map_by_id($old[$key]??[]);$newBin=hs_map_by_id($new[$key]??[]);$oldRequests=hs_map_by_id($old['accessRequests']??[]);$newRequests=hs_map_by_id($new['accessRequests']??[]);$allowedAdds=[];
    foreach($oldRequests as $rid=>$rq){$nr=$newRequests[$rid]??[];$act=$rq['action']??[];if(in_array(($rq['status']??''),['Pending','Rejected'],true)&&($nr['status']??'')==='Approved'&&!empty($nr['executed'])&&(($act['type']??'')==='delete'))$allowedAdds[(string)($act['collection']??'').'|'.(string)($act['id']??'')]=true;}
    foreach($oldBin as $id=>$entry)if(!isset($newBin[$id])||$newBin[$id]!=$entry)hs_json(['ok'=>false,'error'=>'Only users with approved deletion permission may edit or remove existing recovery entries.'],403);
    foreach($newBin as $id=>$entry)if(!isset($oldBin[$id])){$keyRef=(string)($entry['collection']??'').'|'.(string)($entry['record']['id']??'');if(!isset($allowedAdds[$keyRef]))hs_json(['ok'=>false,'error'=>'A recovery entry can only be created by an approved deletion request.'],403);}
    return;
  }
}
if ($action==='login' && $method==='POST') {
  $body=hs_read_body(); $username=trim((string)($body['username']??'')); $password=(string)($body['password']??'');
  if($username===''||$password==='')hs_json(['ok'=>false,'error'=>'Enter username and password.'],400);
  $st=$pdo->prepare('SELECT * FROM auth_users WHERE username=? LIMIT 1');$st->execute([$username]);$u=$st->fetch();
  if($u && $u['locked_until'] && strtotime((string)$u['locked_until'])>time())hs_json(['ok'=>false,'error'=>'Account temporarily locked after repeated failed sign-in attempts. Try again later.'],429);
  if(!$u || !(int)$u['active'] || !password_verify($password,$u['password_hash'])){
    if($u){$fails=(int)$u['failed_attempts']+1;$lock=$fails>=5?date('Y-m-d H:i:s',time()+900):null;$st=$pdo->prepare('UPDATE auth_users SET failed_attempts=?,locked_until=? WHERE id=?');$st->execute([$fails,$lock,$u['id']]);}
    usleep(250000);hs_json(['ok'=>false,'error'=>'Incorrect username or password, or account disabled.'],401);
  }
  $pdo->prepare('UPDATE auth_users SET failed_attempts=0,locked_until=NULL WHERE id=?')->execute([$u['id']]);session_regenerate_id(true);$_SESSION['hs_uid']=$u['id'];$_SESSION['hs_login_at']=time();
  hs_json(['ok'=>true,'user'=>hs_auth_public($u)]);
}
if ($action==='logout' && $method==='POST') { hs_current_user(true); $_SESSION=[]; if(ini_get('session.use_cookies')){$p=session_get_cookie_params();setcookie(session_name(),'',['expires'=>time()-42000,'path'=>$p['path'],'secure'=>$p['secure'],'httponly'=>$p['httponly'],'samesite'=>'Strict']);}session_destroy();hs_json(['ok'=>true]); }
if ($action==='change_password' && $method==='POST') {
  $u=hs_current_user(true);$body=hs_read_body();$current=(string)($body['currentPassword']??'');$new=(string)($body['newPassword']??'');$confirm=(string)($body['confirmPassword']??'');
  $st=$pdo->prepare('SELECT password_hash FROM auth_users WHERE id=?');$st->execute([$u['id']]);$row=$st->fetch();
  if(!$row||!password_verify($current,$row['password_hash']))hs_json(['ok'=>false,'error'=>'Current password is incorrect.'],403);
  $minLength=hs_password_min($pdo); if(hs_password_length($new)<$minLength||$new!==$confirm)hs_json(['ok'=>false,'error'=>'Passwords must match and meet the administrator-configured minimum length of '.$minLength.' character(s).'],400);
  $pdo->prepare('UPDATE auth_users SET password_hash=?,must_change_password=0,failed_attempts=0,locked_until=NULL WHERE id=?')->execute([password_hash($new,PASSWORD_DEFAULT),$u['id']]);
  hs_json(['ok'=>true]);
}
if ($action==='me' && $method==='GET') { $u=hs_current_user(true); hs_json(['ok'=>true,'user'=>hs_auth_public($u)]); }
if ($action==='db' && $method==='GET') {
  $u=hs_current_user(false); if(!$u)hs_json(['ok'=>true,'value'=>null,'revision'=>0]);
  if(!empty($u['must_change_password']))hs_json(['ok'=>false,'error'=>'Change the default password before accessing the system.'],403);
  $s=hs_state($pdo);$state=$s['state'];
  if(is_array($state)&&!hs_is_admin($u))$state=hs_filter_state_for_user($state,$u);
  $json=$state===null?null:json_encode($state,JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
  hs_json(['ok'=>true,'value'=>$json,'revision'=>$s['revision']]);
}
if ($action==='db' && $method==='POST') {
  $u=hs_current_user(true);$body=hs_read_body();$raw=(string)($body['value']??'');$incoming=json_decode($raw,true);if(!is_array($incoming))hs_json(['ok'=>false,'error'=>'Invalid system data.'],400);
  $pdo->beginTransaction();
  try {
    $q=$pdo->query('SELECT state_json,revision FROM app_state WHERE id=1 FOR UPDATE')->fetch();$old=$q&&$q['state_json']!==null?json_decode((string)$q['state_json'],true):[];if(!is_array($old))$old=[];$rev=(int)($q['revision']??0);
    if(isset($body['revision'])&&(int)$body['revision']!==$rev){$pdo->rollBack();hs_json(['ok'=>false,'conflict'=>true,'error'=>'Another computer saved newer data. Your changes were not saved to prevent overwriting it. Refresh the page, review the latest records, and retry.'],409);}
    $isAdmin=hs_is_admin($u);
    // Restore private requests omitted by a non-reviewer and prohibit modifying another user's request.
    if(!$isAdmin){$reviewer=false;$oldReq=hs_map_by_id($old['accessRequests']??[]);$newReq=hs_map_by_id($incoming['accessRequests']??[]);foreach($oldReq as $id=>$r)if(($r['userId']??'')!==(string)$u['id'])$newReq[$id]=$r;$incoming['accessRequests']=array_values($newReq);
      $oldPrice=hs_map_by_id($old['priceRequests']??[]);$newPrice=hs_map_by_id($incoming['priceRequests']??[]);foreach($oldPrice as $id=>$r)if((string)($r['requestedById']??'')!==(string)$u['id']&&strcasecmp((string)($r['requestedBy']??''),(string)$u['username'])!==0)$newPrice[$id]=$r;$incoming['priceRequests']=array_values($newPrice);
      $oldUsers=hs_map_by_id($old['users']??[]);$newUsers=hs_map_by_id($incoming['users']??[]);foreach($oldUsers as $id=>$ou)if(isset($newUsers[$id]))foreach(['nin','photo','phone','email'] as $privateField)if(!array_key_exists($privateField,$newUsers[$id])&&array_key_exists($privateField,$ou))$newUsers[$id][$privateField]=$ou[$privateField];$incoming['users']=array_values($newUsers);
      $oldMessages=hs_map_by_id($old['messages']??[]);$newMessages=hs_map_by_id($incoming['messages']??[]);if(!hs_user_can_view_collection($u,$old,'messages'))$newMessages=$oldMessages;else foreach($oldMessages as $id=>$m){$visible=(string)($m['fromId']??'')===(string)$u['id']||in_array((string)$u['id'],array_map('strval',is_array($m['toIds']??null)?$m['toIds']:[]),true);if(!$visible)$newMessages[$id]=$m;}$incoming['messages']=array_values($newMessages);
      foreach(['products','sales','purchases','customers','suppliers','expenses','payments','returns','stocktakes','categories'] as $collection)if(!hs_user_can_view_collection($u,$old,$collection)){$hiddenItems=hs_map_by_id($old[$collection]??[]);$oldRequests=hs_map_by_id($old['accessRequests']??[]);$newRequests=hs_map_by_id($incoming['accessRequests']??[]);$oldBin=hs_map_by_id($old['undoBin']??[]);foreach($oldRequests as $rid=>$request){$newRequest=$newRequests[$rid]??[];$action=$request['action']??[];$targetId=(string)($action['id']??'');if(in_array(($request['status']??''),['Pending','Rejected'],true)&&($newRequest['status']??'')==='Approved'&&!empty($newRequest['executed'])&&($action['type']??'')==='delete'&&($action['collection']??'')===$collection){unset($hiddenItems[$targetId]);}elseif(($request['status']??'')==='Approved'&&($newRequest['status']??'')==='Rejected'&&!empty($request['executed'])&&($action['type']??'')==='delete'&&($action['collection']??'')===$collection){foreach($oldBin as $deleted)if(($deleted['collection']??'')===$collection&&(string)($deleted['record']['id']??'')===$targetId)$hiddenItems[$targetId]=$deleted['record'];}}$incoming[$collection]=array_values($hiddenItems);}
      if(hs_user_can_view_collection($u,$old,'payments')){$canCustomerPayments=hs_allowed_page($u,$old,'customers')||hs_allowed_page($u,$old,'sales')||hs_allowed_page($u,$old,'reports');$canSupplierPayments=hs_allowed_page($u,$old,'suppliers')||hs_allowed_page($u,$old,'purchases')||hs_allowed_page($u,$old,'reports');$oldPayments=hs_map_by_id($old['payments']??[]);$newPayments=hs_map_by_id($incoming['payments']??[]);foreach($oldPayments as $pid=>$payment){$hiddenCustomer=(($payment['type']??'customer')==='customer'&&!$canCustomerPayments);$hiddenSupplier=(($payment['type']??'')==='supplier'&&!$canSupplierPayments);if($hiddenCustomer||$hiddenSupplier)$newPayments[$pid]=$payment;}$incoming['payments']=array_values($newPayments);}
      if(!hs_user_can_view_collection($u,$old,'audit')){$oldAudit=hs_map_by_id($old['audit']??[]);$newAudit=hs_map_by_id($incoming['audit']??[]);foreach($oldAudit as $id=>$entry)if(strcasecmp((string)($entry['user']??''),(string)$u['username'])!==0)$newAudit[$id]=$entry;$incoming['audit']=array_values($newAudit);}
      if(!hs_user_can_view_collection($u,$old,'undoBin')){$oldBin=hs_map_by_id($old['undoBin']??[]);$newBin=hs_map_by_id($incoming['undoBin']??[]);foreach($oldBin as $id=>$entry)$newBin[$id]=$entry;$incoming['undoBin']=array_values($newBin);}
      foreach(['backups','cloud','templates','deletedRecords'] as $hiddenKey)$incoming[$hiddenKey]=$old[$hiddenKey]??[];
    }
    $keys=['users','settings','security','cloud','templates','backups','printStamp','products','sales','purchases','customers','suppliers','expenses','payments','returns','stocktakes','categories','accessRequests','priceRequests','audit','messages','undoBin','deletedRecords'];
    foreach($keys as $key)hs_check_collection($old,$incoming,$key,$u);
    // Keep old schema fields if an older client omitted them.
    foreach($old as $k=>$v)if(!array_key_exists($k,$incoming))$incoming[$k]=$v;
    // User passwords are only accepted transiently so they can be hashed into auth_users; never persist them in app_state.
    $oldUsers=hs_map_by_id($old['users']??[]);$newUsers=hs_map_by_id($incoming['users']??[]);
    if(isset($oldUsers['admin-default']) && (!isset($newUsers['admin-default']) || ($newUsers['admin-default']['role']??'')!=='system_admin')){$pdo->rollBack();hs_json(['ok'=>false,'error'=>'The primary System Administrator account cannot be deleted or demoted.'],403);}
    if(($u['role']??'')==='admin'){
      foreach($newUsers as $id=>$nu){$ou=$oldUsers[$id]??[];if(($nu['role']??'')==='system_admin' && ($ou['role']??'')!=='system_admin'){$pdo->rollBack();hs_json(['ok'=>false,'error'=>'Only the System Administrator can grant System Administrator status.'],403);}if(($ou['role']??'')==='system_admin' && (($nu['role']??'')!=='system_admin'||$id!==(string)$u['id'])){$pdo->rollBack();hs_json(['ok'=>false,'error'=>'Only the System Administrator can manage that account.'],403);}}
      foreach($oldUsers as $id=>$ou)if(($ou['role']??'')==='system_admin'&&!isset($newUsers[$id])){$pdo->rollBack();hs_json(['ok'=>false,'error'=>'Only the System Administrator can manage that account.'],403);}
    }
    if($isAdmin && is_array($incoming['users']??null)){
      $present=[];
      foreach($incoming['users'] as &$usr){if(!is_array($usr)||empty($usr['id'])||empty($usr['username']))continue;$id=(string)$usr['id'];$present[]=$id;$pw=(string)($usr['password']??'');$role=(string)($usr['role']??'viewer');$active=!empty($usr['active'])?1:0;$name=trim((string)($usr['name']??$usr['username']));
        $find=$pdo->prepare('SELECT id,password_hash,must_change_password FROM auth_users WHERE id=?');$find->execute([$id]);$existing=$find->fetch();
        $minimum=max(1,min(256,(int)($incoming['security']['minPasswordLength']??hs_password_min($pdo))));
        if((!$existing || $pw!=='') && hs_password_length($pw)<$minimum) { $pdo->rollBack(); hs_json(['ok'=>false,'error'=>'New or changed passwords must meet the administrator-configured minimum of '.$minimum.' character(s).'],400); }
        if($existing){if($pw!==''){$hash=password_hash($pw,PASSWORD_DEFAULT);$pdo->prepare('UPDATE auth_users SET username=?,name=?,role=?,active=?,password_hash=?,must_change_password=0 WHERE id=?')->execute([(string)$usr['username'],$name,$role,$active,$hash,$id]);}else{$pdo->prepare('UPDATE auth_users SET username=?,name=?,role=?,active=? WHERE id=?')->execute([(string)$usr['username'],$name,$role,$active,$id]);}}
        else{$pdo->prepare('INSERT INTO auth_users (id,username,name,role,active,password_hash,must_change_password) VALUES (?,?,?,?,?,?,0)')->execute([$id,(string)$usr['username'],$name,$role,$active,password_hash($pw,PASSWORD_DEFAULT)]);}
        unset($usr['password']);
      }unset($usr);
      // Disable accounts removed by an administrator, never remove the active primary administrator.
      $authRows=$pdo->query('SELECT id FROM auth_users')->fetchAll(PDO::FETCH_COLUMN);foreach($authRows as $authId)if(!in_array((string)$authId,$present,true)&&$authId!=='admin-default')$pdo->prepare('UPDATE auth_users SET active=0 WHERE id=?')->execute([$authId]);
    } else { foreach(($incoming['users']??[]) as &$usr)unset($usr['password']);unset($usr); }
    // The database keeps the full state, but the response must follow the same read permissions as GET.
    if(count($incoming['audit']??[])>3000){usort($incoming['audit'],fn($a,$b)=>(strtotime((string)($b['at']??''))?:0)<=>(strtotime((string)($a['at']??''))?:0));$incoming['audit']=array_slice($incoming['audit'],0,3000);}
    $encoded=json_encode($incoming,JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);if($encoded===false)throw new RuntimeException('Could not encode system data.');
    $st=$pdo->prepare('UPDATE app_state SET state_json=?,revision=revision+1 WHERE id=1');$st->execute([$encoded]);$newRev=$rev+1;$pdo->commit();
    $responseState=hs_filter_state_for_user($incoming,$u);$responseJson=json_encode($responseState,JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);if($responseJson===false)$responseJson=$encoded;
    hs_json(['ok'=>true,'revision'=>$newRev,'value'=>$responseJson,'savedAt'=>date(DATE_ATOM)]);
  } catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();if($e instanceof PDOException && strpos($e->getMessage(),'Duplicate entry') !== false)hs_json(['ok'=>false,'error'=>'That username already exists. Choose another.'],409);error_log('Hardware Shop save failed: '.$e->getMessage());hs_json(['ok'=>false,'error'=>'Save failed due to a server/database error. Check the Apache error log.'],500);}
}
if ($action==='db' && $method==='DELETE') { $u=hs_current_user(true);if(!hs_is_admin($u))hs_json(['ok'=>false,'error'=>'Administrator only.'],403);$pdo->exec("UPDATE app_state SET state_json='null',revision=revision+1 WHERE id=1");hs_json(['ok'=>true]); }
hs_json(['ok'=>false,'error'=>'Unknown action or unsupported method.'],405);
