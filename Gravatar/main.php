<?php
// 2026-12-04
require '../../../zb_system/function/c_system_base.php';

require '../../../zb_system/function/c_system_admin.php';

$zbp->Load();

$action = 'root';
if (!$zbp->CheckRights($action)) {
    $zbp->ShowError(6);

    exit();
}

if (!$zbp->CheckPlugin('Gravatar')) {
    $zbp->ShowError(48);

    exit();
}

// 新旧后台共存：新后台走 admin2 的 act 插槽，旧后台仍用原管理页
if (version_compare(ZC_VERSION, '1.8.0', '>=') && isset($zbp->option['ZC_MANAGE_UI']) && 2 == $zbp->option['ZC_MANAGE_UI']) {
    Redirect($zbp->host . 'zb_system/admin2/index.php?act=GravatarMng');
}

$blogtitle = 'Gravatar头像';

if (count($_POST) > 0) {
    Gravatar_SaveConfig();
    Redirect('./main.php');
}

require $blogpath . 'zb_system/admin/admin_header.php';

require $blogpath . 'zb_system/admin/admin_top.php';

?>
<div id="divMain">
  <div class="divHeader"><?php echo $blogtitle; ?></div>
  <div class="SubMenu"></div>
  <div id="divMain2">
    <?php echo Gravatar_RenderForm('./main.php'); ?>
    <script type="text/javascript">ActiveLeftMenu("aPluginMng");</script>
    <script type="text/javascript">AddHeaderIcon("<?php echo $bloghost . 'zb_users/plugin/Gravatar/logo.png'; ?>");</script>
  </div>
</div>
<?php
require $blogpath . 'zb_system/admin/admin_footer.php';

RunTime();
?>
