<?php

// 2026-12-04
// 注册插件
RegisterPlugin('Gravatar', 'ActivePlugin_Gravatar');

function ActivePlugin_Gravatar()
{
    global $zbp;

    Add_Filter_Plugin('Filter_Plugin_Member_Avatar', 'Gravatar_Url');
    if (version_compare(ZC_VERSION, '1.8.0', '>=')) {
        // 新旧后台共存的自定义管理页：注册 act 权限，避免 admin2 的 CheckRights 拦截
        $zbp->RegAction('GravatarMng', ZC_MEMBER_LEVER_ADMINISTRATOR, 'Gravatar头像');
        Add_Filter_Plugin('Filter_Plugin_Admin2_ActionInfo', 'Gravatar_Admin2_ActionInfo');
    }
}

function InstallPlugin_Gravatar()
{
    global $zbp;
    // $zbp->Config('Gravatar')->default_url='http://cn.gravatar.com/avatar/{%emailmd5%}?s=40&d={%source%}';
    $zbp->Config('Gravatar')->default_url = '//dn-qiniu-avatar.qbox.me/avatar/{%emailmd5%}.png?s=60&d=mm&r=G';
    $zbp->Config('Gravatar')->source = '{%host%}zb_users/avatar/0.png';
    $zbp->Config('Gravatar')->local_priority = 0;
    $zbp->SaveConfig('Gravatar');
}

function UninstallPlugin_Gravatar()
{
    global $zbp;
    $zbp->DelConfig('Gravatar');
}

// CDN 源清单（新旧后台共用）
function Gravatar_CdnSources()
{
    return [
        '极客族CDN' => 'http://fdn.geekzu.org/avatar/{%emailmd5%}.png?s=60&d=mm&r=G',
        '极客族CDN SSL' => 'https://sdn.geekzu.org/avatar/{%emailmd5%}.png?s=60&d=mm&r=G',
        '七牛Gravatar' => '//dn-qiniu-avatar.qbox.me/avatar/{%emailmd5%}?s=60&d=mm&r=G',
        'loli.net SSL' => 'https://gravatar.loli.net/avatar/{%emailmd5%}?s=60&d=mm&r=G',
        'V2EX SSL' => 'https://cdn.v2ex.com/gravatar/{%emailmd5%}.png?s=60&d=mm&r=G',
        '官方站点1' => '//cn.gravatar.com/avatar/{%emailmd5%}?s=60&d=mm&r=G',
        '官方站点2' => 'https://secure.gravatar.com/avatar/{%emailmd5%}?s=60&d=mm&r=G',
    ];
}

// 保存配置（新旧后台共用）
function Gravatar_SaveConfig()
{
    global $zbp;
    CheckIsRefererValid();
    $zbp->Config('Gravatar')->default_url = $_POST['default_url'];
    $zbp->Config('Gravatar')->source = $_POST['source'];
    $zbp->Config('Gravatar')->local_priority = $_POST['local_priority'];
    $zbp->SaveConfig('Gravatar');
    $zbp->SetHint('good');
}

// 共享表单（新旧后台共用），返回 HTML 字符串
function Gravatar_RenderForm($postUrl)
{
    global $zbp, $lang;
    $config = $zbp->Config('Gravatar');
    ob_start(); ?>
<form id="edit" name="edit" method="post" action="<?php echo htmlspecialchars($postUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <input type="hidden" name="csrfToken" value="<?php echo htmlspecialchars($zbp->GetCSRFToken(), ENT_QUOTES, 'UTF-8'); ?>">
    <table class="tableFull">
        <tr>
            <td style="width:20%;"><b>Gravatar URL</b></td>
            <td><input id="default_url" name="default_url" class="input-90" type="text" value="<?php echo htmlspecialchars($config->default_url, ENT_QUOTES, 'UTF-8'); ?>"></td>
        </tr>
        <tr>
            <td><span class="note">可选值:</span></td>
            <td>
<?php foreach (Gravatar_CdnSources() as $name => $url) { ?>
                <p><b><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></b>：<a href="javascript:void(0)" title="点我设置URL" class="enterGravatar"><?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?></a></p>
<?php } ?>
            </td>
        </tr>
        <tr>
            <td><b>无邮箱时的替换图片地址</b></td>
            <td><input id="source" name="source" class="input-90" type="text" value="<?php echo htmlspecialchars($config->source, ENT_QUOTES, 'UTF-8'); ?>"></td>
        </tr>
        <tr>
            <td><span class="note">默认值:</span></td>
            <td>{%host%}zb_users/avatar/0.png</td>
        </tr>
        <tr>
            <td><b>注册会员优先查找本地头像</b></td>
            <td><input id="local_priority" name="local_priority" class="checkbox" type="text" value="<?php echo htmlspecialchars($config->local_priority, ENT_QUOTES, 'UTF-8'); ?>"></td>
        </tr>
    </table>
    <p>CDN源有不能访问的问题或是有新的CDN源出现，请在插件发布<a target="_blank" href="https://app.zblogcn.com/?id=223">https://app.zblogcn.com/?id=223</a>页面讨论。</p>
    <p><input type="submit" class="button" value="<?php echo htmlspecialchars($lang['msg']['submit'], ENT_QUOTES, 'UTF-8'); ?>"></p>
</form>
<script>
$(function() {
    $(".enterGravatar").click(function() {
        $("#default_url").val($(this).text());
    });
});
</script>
<?php
        return ob_get_clean();
}

// 纯函数：根据邮箱生成 Gravatar URL，不改动 Filter 信号
function Gravatar_BuildUrl($member)
{
    global $zbp;
    $source = str_replace('{%host%}', $zbp->host, $zbp->Config('Gravatar')->source);
    $s = $zbp->Config('Gravatar')->default_url;
    $s = str_replace('{%source%}', urlencode($source), $s);
    $s = str_replace('{%emailmd5%}', md5($member->Email), $s);

    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

// 新后台 act 插槽：填充 ActionInfo，由 admin2/index.php 统一套壳渲染
function Gravatar_Admin2_ActionInfo($action, $main)
{
    if ('GravatarMng' !== $action) {
        return;
    }
    global $zbp;

    if (count($_POST) > 0) {
        Gravatar_SaveConfig();
        Redirect('index.php?act=GravatarMng');
    }

    $main->Title = 'Gravatar头像';
    $main->Header = $main->Title;
    $main->HeaderIcon = $zbp->host . 'zb_users/plugin/Gravatar/logo.png';
    $main->ActiveLeftMenu = 'aPluginMng';
    $main->Content = Gravatar_RenderForm('index.php?act=GravatarMng');
}

function Gravatar_Url(&$member)
{
    global $zbp;
    $source = str_replace('{%host%}', $zbp->host, $zbp->Config('Gravatar')->source);

    if ($zbp->Config('Gravatar')->local_priority && $member->ID > 0 && file_exists($zbp->usersdir . 'avatar/' . $member->ID . '.png')) {
        $GLOBALS['Filter_Plugin_Member_Avatar']['Gravatar_Url'] = PLUGIN_EXITSIGNAL_RETURN;

        return $zbp->host . 'zb_users/avatar/' . $member->ID . '.png';
    }

    if ('' !== $member->Email) {
        $GLOBALS['Filter_Plugin_Member_Avatar']['Gravatar_Url'] = PLUGIN_EXITSIGNAL_RETURN;

        return Gravatar_BuildUrl($member);
    }

    return $source;
}
