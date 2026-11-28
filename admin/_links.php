<?php foreach(['reports'=>['index.php','speedometer2','Dashboard'],'products'=>['products.php','box-seam','Products'],'orders'=>['orders.php','receipt','Orders'],
 'promotions'=>['coupons.php','tag','Coupons'],'content'=>['cms.php','layout-text-window','CMS'],'settings'=>['settings.php','gear','Settings'],'staff'=>['staff.php','people','Staff']] as $perm=>[$u,$i,$l])
 if(can($perm)) echo '<a class="text-white me-3" href="'.$u.'"><i class="bi bi-'.$i.' me-1"></i>'.$l.'</a>'; ?><a class="text-white" href="../index.php"><i class="bi bi-shop"></i></a>
