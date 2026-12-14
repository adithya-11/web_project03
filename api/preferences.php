<?php
require '../includes/api.php';
serve(function($uid,$input) {
    $settings=$input['settings']??null;
    if ($settings===null) {
        $stored=query('SELECT settings FROM preferences WHERE user_id=?',$uid)->fetchColumn();
        return json_decode($stored,true);
    }
    ensure(is_array($settings)&&count($settings)===6);
    ensure(in_array($settings['palette']??null,['Auto','Day','Night','Aurora'],true));
    ensure(in_array($settings['accent']??null,['Gold','Mint','Rose'],true));
    ensure(is_string($settings['volume']??null)&&preg_match('/^(100|[0-9]{1,2})$/D',$settings['volume']));
    foreach (['automatic','contrast','motion'] as $key) ensure(is_bool($settings[$key]??null));
    query('UPDATE preferences SET settings=? WHERE user_id=?',json_encode($settings),$uid);
    return $settings;
});
