<?php // Needs: composer require firebase/php-jwt   (run in this folder)
require 'includes/db.php'; require 'vendor/autoload.php';
use Firebase\JWT\JWT; use Firebase\JWT\JWK;
try{
 $keys=JWK::parseKeySet(json_decode(file_get_contents('https://appleid.apple.com/auth/keys'),true));
 $c=JWT::decode($_POST['id_token']??'',$keys);
 if($c->iss!=='https://appleid.apple.com'||$c->aud!==APPLE_CLIENT_ID) throw new Exception('bad token');
 social_login($pdo,'apple',$c->sub,$c->email,'Apple user');
}catch(Exception $ex){ die('Apple sign-in failed'); }
