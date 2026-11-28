<?php if(GOOGLE_CLIENT_ID): ?>
<script src="https://accounts.google.com/gsi/client" async></script>
<div id="g_id_onload" data-client_id="<?=e(GOOGLE_CLIENT_ID)?>" data-login_uri="<?=e(BASE_URL)?>/google_login.php" data-auto_prompt="false"></div>
<div class="g_id_signin mb-2" data-type="standard" data-size="large" data-text="continue_with" data-width="380"></div>
<?php endif; if(APPLE_CLIENT_ID): ?>
<script src="https://appleid.cdn-apple.com/appleauth/static/jsapi/appleid/1/en_US/appleid.auth.js"></script>
<div id="appleid-signin" data-color="black" data-border="true" data-type="continue" style="width:380px;height:44px"></div>
<script>AppleID.auth.init({clientId:'<?=e(APPLE_CLIENT_ID)?>',scope:'name email',redirectURI:'<?=e(BASE_URL)?>/apple_login.php',usePopup:false});</script>
<?php endif; if(!GOOGLE_CLIENT_ID && !APPLE_CLIENT_ID) echo '<p class="small text-muted"><i class="bi bi-info-circle"></i> Set GOOGLE_CLIENT_ID / APPLE_CLIENT_ID in includes/config.php to enable social sign-in.</p>'; ?>
