<?php
// Shared HTTP client and assertions for the API tests.
require_once __DIR__.'/../includes/db.php';
$base=rtrim(getenv('BASE')?:'http://127.0.0.1:8080','/');
$passed=0;$failed=0;
function check($label,$ok,$detail='') {
    global $passed,$failed;
    $ok?$passed++:$failed++;
    echo ($ok?"PASS ":"FAIL ")."$label".($ok||$detail===''?'':"  -> $detail")."\n";
}
class Client {
    public $jar,$csrf='',$name;
    function __construct($name) { $this->name=$name; $this->jar=tempnam(sys_get_temp_dir(),'ww'); }
    function raw($method,$path,$body=null,$headers=[]) {
        global $base;
        $c=curl_init("$base/$path");
        curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$this->jar,CURLOPT_COOKIEFILE=>$this->jar,
            CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>$headers,CURLOPT_FOLLOWLOCATION=>true]);
        if ($body!==null) curl_setopt($c,CURLOPT_POSTFIELDS,$body);
        $out=curl_exec($c);
        $code=curl_getinfo($c,CURLINFO_RESPONSE_CODE);
        if (preg_match('/name="csrf" content="([a-f0-9]+)"/',$out,$m)) $this->csrf=$m[1];
        return [$code,$out];
    }
    function page($path) { return $this->raw('GET',$path); }
    function form($path,$fields) { return $this->raw('POST',$path,http_build_query($fields+['csrf'=>$this->csrf])); }
    function api($route,$body,$csrf=true) {
        if (is_array($body)) $body+=['actionId'=>bin2hex(random_bytes(16))];
        $h=['Content-Type: application/json'];
        if ($csrf) $h[]='X-CSRF-Token: '.$this->csrf;
        [$code,$out]=$this->raw('POST',"api/$route.php",is_string($body)?$body:json_encode($body),$h);
        return [$code,json_decode($out,true)];
    }
    function get($route,$query) {
        [$code,$out]=$this->raw('GET',"api/$route.php?".http_build_query($query));
        return [$code,json_decode($out,true)];
    }
    function register() {
        $this->page('index.php?register');
        $this->form('index.php?register',['username'=>$this->name,'password'=>'snowflake-pass']);
        [,$out]=$this->page('workshop.php');
        return str_contains($out,'id="board"');
    }
    function solve($run) {
        $path=json_decode(query('SELECT p.solution FROM game_sessions g JOIN puzzles p ON p.id=g.puzzle_id WHERE g.id=?',$run['id'])->fetchColumn(),true);
        $s=$run;
        foreach ($path as $tile) {
            [$code,$r]=$this->api('actions',['type'=>'slide','runId'=>$s['id'],'revision'=>$s['revision'],'tile'=>$tile]);
            if ($code!==200) return [$code,$r];
            $s=$r['data'];
        }
        return [200,['data'=>$s]];
    }
}
