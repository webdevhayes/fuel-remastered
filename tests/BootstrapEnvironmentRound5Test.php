<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class BootstrapEnvironmentRound5Test extends TestCase {
 public static function cases(): array {
  $r=[];foreach(['production','development','test','staging','custom'] as $env)foreach([0,1,2,3,4] as $mode)foreach([false,true] as $existing)$r[]=[$env,$mode,$existing];return $r;
 }
 #[DataProvider('cases')]
 public function testEnvironmentPrecedence(string $env,int $mode,bool $existing): void {
  $dir=sys_get_temp_dir().'/fuel-bootstrap-'.bin2hex(random_bytes(8));mkdir($dir,0700);
  file_put_contents($dir.'/bootstrap.php','<?php class Autoloader {public static function add_classes($v){Fuel::$events[]="classes";}public static function register(){Fuel::$events[]="register";}} class Arr {public static function get($a,$k,$d=null){return $a[$k]??$d;}} class Fuel {const DEVELOPMENT="development";public static $env;public static array $events=[];public static function init($file){self::$events[]=$file;}}');
  try {
   $source='define("COREPATH",'.var_export($dir.'/',true).');$_SERVER=[];$_ENV=[];putenv("FUEL_ENV");';
   if($existing){$source.='putenv("FUEL_ENV=fallback");';}
   if($mode===0){$source.='$_SERVER["FUEL_ENV"]='.var_export($env,true).';$_ENV["FUEL_ENV"]="other";';}
   if($mode===1){$source.='$_ENV["FUEL_ENV"]='.var_export($env,true).';';}
   if($mode===2){$source.='putenv('.var_export('FUEL_ENV='.$env,true).');';}
   if($mode===3){$source.='$_SERVER["FUEL_ENV"]='.var_export($env,true).';';}
   $source.='require '.var_export(dirname(__DIR__).'/fuel/app/bootstrap.php',true).';echo json_encode([Fuel::$env,Fuel::$events],JSON_THROW_ON_ERROR);';
   $p=proc_open([PHP_BINARY,'-r',$source],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
   self::assertIsResource($p);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
   self::assertSame(0,proc_close($p),$err);
   self::assertSame([$mode===4?($existing?'fallback':'development'):$env,['classes','register','config.php']],json_decode($out,true,512,JSON_THROW_ON_ERROR));
  } finally {unlink($dir.'/bootstrap.php');rmdir($dir);}
 }
}
