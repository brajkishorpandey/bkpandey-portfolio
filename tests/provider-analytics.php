<?php
declare(strict_types=1);
require __DIR__.'/../hosting/bkpandey-private/core.php';
require __DIR__.'/../hosting/bkpandey-private/analytics-live.php';
require __DIR__.'/../hosting/bkpandey-private/admin-navigation.php';
$checks=0;
function check_provider(bool $value,string $message):void{global $checks;$checks++;if(!$value)throw new RuntimeException($message);}
function reject_provider(callable $fn,string $message):void{try{$fn();}catch(Throwable $e){check_provider(true,$message);return;}check_provider(false,$message);}
$today=new DateTimeImmutable('2026-12-21',new DateTimeZone('Asia/Kolkata'));
check_provider(bp_analytics_range([],$today)===['2026-12-15','2026-12-21'],'Default seven-day range');
check_provider(bp_analytics_range(['day'=>'2026-11-30'],$today)===['2026-11-30','2026-11-30'],'Preserve existing daily report links');
reject_provider(fn()=>bp_analytics_range(['from'=>'2026-12-22'],$today),'Reject future date');
reject_provider(fn()=>bp_analytics_range(['from'=>['2026-12-01']],$today),'Reject array date input');
reject_provider(fn()=>bp_analytics_range(['from'=>'2026-12-10','to'=>'2026-12-01'],$today),'Reject reversed range');
reject_provider(fn()=>bp_analytics_range(['from'=>'2026-08-01','to'=>'2026-12-21'],$today),'Bound query duration');
$now=new DateTimeImmutable('2026-12-21T12:00:00Z');
check_provider(bp_cloudflare_window(null,$now)===['2026-12-20T12:00:00Z','2026-12-21T12:00:00Z'],'Rolling 24-hour UTC window');
check_provider(bp_cloudflare_window('2026-12-20',$now)===['2026-12-19T18:30:00Z','2026-12-20T18:30:00Z'],'India calendar date maps to exact UTC bounds');
check_provider(bp_cloudflare_window('2026-12-21',$now)[1]==='2026-12-21T12:00:00Z','Today ends now, not in the future');
reject_provider(fn()=>bp_cloudflare_window('2026-11-01',$now),'Bound provider retention');
reject_provider(fn()=>bp_cloudflare_window('2026-13-01',$now),'Reject invalid calendar date');
$headers=['metricHeaders'=>[['name'=>'screenPageViews'],['name'=>'activeUsers']]];
$row=['metricValues'=>[['value'=>'17'],['value'=>'3']]];
check_provider(bp_ga4_metric_values($headers,['activeUsers','screenPageViews'],$row)===['activeUsers'=>3,'screenPageViews'=>17],'Respect metric headers rather than summing dimension users');
check_provider(bp_ga4_metric_values($headers,['activeUsers','screenPageViews'])['activeUsers']===0,'Valid empty provider report is zero');
reject_provider(fn()=>bp_ga4_metric_values([],['activeUsers']),'Missing report is not a zero report');
reject_provider(fn()=>bp_ga4_metric_values($headers,['activeUsers','screenPageViews'],['metricValues'=>[]]),'Missing row metric is not zero');
reject_provider(fn()=>bp_ga4_metric_values(['metricHeaders'=>[['name'=>'activeUsers']]],['activeUsers'],['metricValues'=>[['value'=>'INF']]]),'Reject invalid provider numbers');
check_provider(bp_ga4_stream_id('123456789')==='123456789'&&bp_ga4_stream_id('123/extra')==='','Numeric stream filter is constrained');
$zone=['totals'=>[['count'=>100,'sum'=>['edgeResponseBytes'=>4096,'visits'=>8]]],
    'countries'=>[['count'=>60,'dimensions'=>['clientCountryName'=>'NG']],['count'=>40,'dimensions'=>['clientCountryName'=>'KE']]],
    'trend'=>[['count'=>100,'dimensions'=>['datetimeHour'=>'2026-12-20T12:00:00Z']]],
    'statuses'=>[['count'=>90,'dimensions'=>['edgeResponseStatus'=>200]],['count'=>7,'dimensions'=>['edgeResponseStatus'=>404]],['count'=>3,'dimensions'=>['edgeResponseStatus'=>500]]],
    'cache'=>[['count'=>40,'dimensions'=>['cacheStatus'=>'hit']],['count'=>60,'dimensions'=>['cacheStatus'=>'miss']]]];
$parsed=bp_cloudflare_parse(['data'=>['viewer'=>['zones'=>[$zone]]],'errors'=>null]);
check_provider($parsed['metrics']['requests']===100&&$parsed['metrics']['visits']===8,'Keep requests separate from visits');
check_provider($parsed['metrics']['bytes']===4096&&$parsed['metrics']['cache_hit_percent']===40.0,'Bandwidth and cache share');
check_provider($parsed['metrics']['http4xx']===7&&$parsed['metrics']['http5xx']===3,'Separate HTTP errors without inventing bot classifications');
check_provider($parsed['countries'][0]===['name'=>'NG','value'=>60],'Country dimensions remain provider aggregates');
reject_provider(fn()=>bp_cloudflare_parse(['data'=>null,'errors'=>[['message'=>'Permission denied']]]),'GraphQL HTTP-200 errors must fail');
reject_provider(fn()=>bp_cloudflare_parse(['data'=>['viewer'=>['zones'=>[]]]]),'No zone access is not zero traffic');
$broken=$zone;unset($broken['totals'][0]['sum']['edgeResponseBytes']);
reject_provider(fn()=>bp_cloudflare_parse(['data'=>['viewer'=>['zones'=>[$broken]]]]),'Incomplete totals must fail');
$empty=array_fill_keys(['totals','countries','trend','statuses','cache'],[]);
check_provider(bp_cloudflare_parse(['data'=>['viewer'=>['zones'=>[$empty]]]])['has_rows']===false,'Valid empty Cloudflare report is distinct from an error');
reject_provider(fn()=>bp_analytics_number(-1),'Reject negative provider counts');
reject_provider(fn()=>bp_analytics_number(INF),'Reject non-finite provider counts');
check_provider(str_contains(bp_cloudflare_query(),'clientRequestHTTPHost:"bkpandey.com"')&&str_contains(bp_cloudflare_query(),'requestSource:"eyeball"'),'Scope to the website and visitor-facing edge traffic');
check_provider(bp_admin_section(['cloudflare'=>'1'])==='cloudflare','Dedicated Cloudflare navigation');
check_provider(bp_admin_return_path(['cloudflare'=>'1','day'=>'2026-12-20'])==='/admin?cloudflare=1&day=2026-12-20','Keep report date after login');
reject_provider(fn()=>bp_analytics_private_write('/tmp/untrusted-reporting-path.json',[]),'No user-selected credential path');
reject_provider(fn()=>bp_analytics_google_credentials(['type'=>'service_account','client_email'=>'attacker@example.com','private_key'=>'not a key']),'Reject malformed credential data');
reject_provider(fn()=>bp_analytics_google_upload(['error'=>UPLOAD_ERR_OK,'tmp_name'=>__FILE__,'name'=>'fake.json']),'Only real JSON uploads may become credentials');
$db=new PDO('sqlite::memory:');$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
$db->exec('CREATE TABLE bp_site_settings(setting_key TEXT,setting_value TEXT)');
foreach(['ga4','realtime','cloudflare'] as $provider){
    $payload=bp_analytics_payload($db,['data'=>$provider]);
    check_provider($payload['state']==='disconnected'&&!isset($payload['report']),'Missing credentials never produce fabricated report totals');
}
reject_provider(fn()=>bp_analytics_payload($db,['data'=>'https://example.test']),'No arbitrary provider endpoint');
// Run the real owner route without any database configuration or session.
$controller=realpath(__DIR__.'/../hosting/bkpandey-private/controllers/admin.php');
foreach(['GET'=>401,'POST'=>405] as $method=>$expected){
    $script='$_SERVER["HTTPS"]="on";$_SERVER["REQUEST_METHOD"]='.var_export($method,true).';$_GET=["analytics"=>"1","data"=>"ga4"];register_shutdown_function(function(){fwrite(STDERR,"STATUS:".http_response_code());});require '.var_export($controller,true).';';
    $pipes=[];$process=proc_open([PHP_BINARY,'-r',$script],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
    check_provider(is_resource($process),'Start owner-route check');
    $output=stream_get_contents($pipes[1]);$error=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
    check_provider(proc_close($process)===0,'Owner route exits cleanly');
    check_provider(str_contains($error,'STATUS:'.$expected),'Unauthenticated and wrong-method requests are denied');
    $json=json_decode($output,true,8,JSON_THROW_ON_ERROR);
    check_provider($json['state']==='error'&&!isset($json['report']),'No report leaks before owner authentication');
}
echo $checks." provider analytics checks passed.\n";
