<?php require 'includes/db.php';
if(($_POST['g_csrf_token']??'a')!==($_COOKIE['g_csrf_token']??'b')) die('Bad request');
$t=json_decode((string)@file_get_contents('https://oauth2.googleapis.com/tokeninfo?id_token='.urlencode($_POST['credential']??'')),true);
if(!$t||($t['aud']??'')!==GOOGLE_CLIENT_ID||($t['email_verified']??'')!=='true') die('Google sign-in failed');
social_login($pdo,'google',$t['sub'],$t['email'],$t['name']??$t['email']);
