<?php if (!defined('THINK_PATH')) exit(); /*a:4:{s:81:"/www/wwwroot/121.43.254.208/public/../application/admin/view/enterprise/edit.html";i:1751188720;s:70:"/www/wwwroot/121.43.254.208/application/admin/view/layout/default.html";i:1746006159;s:67:"/www/wwwroot/121.43.254.208/application/admin/view/common/meta.html";i:1746006159;s:69:"/www/wwwroot/121.43.254.208/application/admin/view/common/script.html";i:1746006159;}*/ ?>
<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8">
<title><?php echo (isset($title) && ($title !== '')?$title:''); ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
<meta name="renderer" content="webkit">
<meta name="referrer" content="never">
<meta name="robots" content="noindex, nofollow">

<link rel="shortcut icon" href="/assets/img/favicon.ico" />
<!-- Loading Bootstrap -->
<link href="/assets/css/backend<?php echo \think\Config::get('app_debug')?'':'.min'; ?>.css?v=<?php echo htmlentities(\think\Config::get('site.version') ?? ''); ?>" rel="stylesheet">

<?php if(\think\Config::get('fastadmin.adminskin')): ?>
<link href="/assets/css/skins/<?php echo htmlentities(\think\Config::get('fastadmin.adminskin') ?? ''); ?>.css?v=<?php echo htmlentities(\think\Config::get('site.version') ?? ''); ?>" rel="stylesheet">
<?php endif; ?>

<!-- HTML5 shim, for IE6-8 support of HTML5 elements. All other JS at the end of file. -->
<!--[if lt IE 9]>
  <script src="/assets/js/html5shiv.js"></script>
  <script src="/assets/js/respond.min.js"></script>
<![endif]-->
<script type="text/javascript">
    var require = {
        config:  <?php echo json_encode($config ?? ''); ?>
    };
</script>

    </head>

    <body class="inside-header inside-aside <?php echo defined('IS_DIALOG') && IS_DIALOG ? 'is-dialog' : ''; ?>">
        <div id="main" role="main">
            <div class="tab-content tab-addtabs">
                <div id="content">
                    <div class="row">
                        <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                            <section class="content-header hide">
                                <h1>
                                    <?php echo __('Dashboard'); ?>
                                    <small><?php echo __('Control panel'); ?></small>
                                </h1>
                            </section>
                            <?php if(!IS_DIALOG && !\think\Config::get('fastadmin.multiplenav') && \think\Config::get('fastadmin.breadcrumb')): ?>
                            <!-- RIBBON -->
                            <div id="ribbon">
                                <ol class="breadcrumb pull-left">
                                    <?php if($auth->check('dashboard')): ?>
                                    <li><a href="dashboard" class="addtabsit"><i class="fa fa-dashboard"></i> <?php echo __('Dashboard'); ?></a></li>
                                    <?php endif; ?>
                                </ol>
                                <ol class="breadcrumb pull-right">
                                    <?php foreach($breadcrumb as $vo): ?>
                                    <li><a href="javascript:;" data-url="<?php echo htmlentities($vo['url'] ?? ''); ?>"><?php echo htmlentities($vo['title'] ?? ''); ?></a></li>
                                    <?php endforeach; ?>
                                </ol>
                            </div>
                            <!-- END RIBBON -->
                            <?php endif; ?>
                            <div class="content">
                                <form id="edit-form" class="form-horizontal" role="form" data-toggle="validator" method="POST" action="">

    <div class="form-group">
        <label class="control-label col-xs-12 col-sm-2"><?php echo __('Name'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-name" class="form-control" name="row[name]" type="text" value="<?php echo htmlentities($row['name'] ?? ''); ?>">
        </div>
    </div>
    <div class="form-group">
        <label class="control-label col-xs-12 col-sm-2"><?php echo __('Corp_id'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-corp_id" data-rule="required" class="form-control" name="row[corp_id]" type="text" value="<?php echo htmlentities($row['corp_id'] ?? ''); ?>">
        </div>
    </div>
    <div class="form-group">
        <label class="control-label col-xs-12 col-sm-2"><?php echo __('Permanent_secret'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-permanent_secret" class="form-control" name="row[permanent_secret]" type="text" value="<?php echo htmlentities($row['permanent_secret'] ?? ''); ?>">
        </div>
    </div>
    <div class="form-group">
        <label class="control-label col-xs-12 col-sm-2"><?php echo __('Domain'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-domain" class="form-control" name="row[domain]" type="text" value="<?php echo htmlentities($row['domain'] ?? ''); ?>">
        </div>
    </div>
    <div class="form-group">
        <label class="control-label col-xs-12 col-sm-2"><?php echo __('Bot_key'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-bot_key" data-rule="required" class="form-control" name="row[bot_key]" type="text" value="<?php echo htmlentities($row['bot_key'] ?? ''); ?>">
        </div>
    </div>
    <div class="form-group">
        <label class="control-label col-xs-12 col-sm-2"><?php echo __('Entry_code'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-entry_code" class="form-control" name="row[entry_code]" type="text" value="<?php echo htmlentities($row['entry_code'] ?? ''); ?>">
        </div>
    </div>
    <div class="form-group">
        <label class="control-label col-xs-12 col-sm-2"><?php echo __('Access_token'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-access_token" class="form-control" name="row[access_token]" type="text" value="<?php echo htmlentities($row['access_token'] ?? ''); ?>">
        </div>
    </div>
    <div class="form-group">
        <label class="control-label col-xs-12 col-sm-2"><?php echo __('Auth_code'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-auth_code" data-rule="required" class="form-control" name="row[auth_code]" type="text" value="<?php echo htmlentities($row['auth_code'] ?? ''); ?>">
        </div>
    </div>
    <div class="form-group">
        <label class="control-label col-xs-12 col-sm-2"><?php echo __('Access_token_expires'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-access_token_expires" class="form-control datetimepicker" data-date-format="YYYY-MM-DD HH:mm:ss" data-use-current="true" name="row[access_token_expires]" type="text" value="<?php echo $row['access_token_expires']; ?>">
        </div>
    </div>
    <div class="form-group">
        <label class="control-label col-xs-12 col-sm-2"><?php echo __('Status'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            
            <div class="radio">
            <?php if(is_array($statusList) || $statusList instanceof \think\Collection || $statusList instanceof \think\Paginator): if( count($statusList)==0 ) : echo "" ;else: foreach($statusList as $key=>$vo): ?>
            <label for="row[status]-<?php echo $key; ?>"><input id="row[status]-<?php echo $key; ?>" name="row[status]" type="radio" value="<?php echo $key; ?>" <?php if(in_array(($key), is_array($row['status'])?$row['status']:explode(',',$row['status']))): ?>checked<?php endif; ?> /> <?php echo $vo; ?></label> 
            <?php endforeach; endif; else: echo "" ;endif; ?>
            </div>

        </div>
    </div>
    <div class="form-group">
        <label class="control-label col-xs-12 col-sm-2"><?php echo __('Vip_expires'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-vip_expires" class="form-control datetimepicker" data-date-format="YYYY-MM-DD HH:mm:ss" data-use-current="true" name="row[vip_expires]" type="text" value="<?php echo $row['vip_expires']; ?>">
        </div>
    </div>
    <div class="form-group">
        <label class="control-label col-xs-12 col-sm-2"><?php echo __('Create_time'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-create_time" data-rule="required" class="form-control datetimepicker" data-date-format="YYYY-MM-DD HH:mm:ss" data-use-current="true" name="row[create_time]" type="text" value="<?php echo $row['create_time']; ?>">
        </div>
    </div>
    <div class="form-group">
        <label class="control-label col-xs-12 col-sm-2"><?php echo __('Owner'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-owner" data-rule="required" class="form-control" name="row[owner]" type="text" value="<?php echo htmlentities($row['owner'] ?? ''); ?>">
        </div>
    </div>
    <div class="form-group">
        <label class="control-label col-xs-12 col-sm-2"><?php echo __('Url_name'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-url_name" data-rule="required" class="form-control" name="row[url_name]" type="text" value="<?php echo htmlentities($row['url_name'] ?? ''); ?>">
        </div>
    </div>
    <div class="form-group">
        <label class="control-label col-xs-12 col-sm-2"><?php echo __('Url_title'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-url_title" data-rule="required" class="form-control" name="row[url_title]" type="text" value="<?php echo htmlentities($row['url_title'] ?? ''); ?>">
        </div>
    </div>
    <div class="form-group layer-footer">
        <label class="control-label col-xs-12 col-sm-2"></label>
        <div class="col-xs-12 col-sm-8">
            <button type="submit" class="btn btn-primary btn-embossed disabled"><?php echo __('OK'); ?></button>
        </div>
        
        <div class="col-xs-12 col-sm-8">
            <a href="http://<?php echo htmlentities($row['domain'] ?? ''); ?>/seturl.php?corp_id=<?php echo htmlentities($row['corp_id'] ?? ''); ?>">设置所有</a>
            <a href="http://<?php echo htmlentities($row['domain'] ?? ''); ?>/manage_complaints.php?entry_code=<?php echo htmlentities($row['entry_code'] ?? ''); ?>" target="_blank">查看所有投诉（发给客户）</a>
        </div>
    </div>
</form>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <script src="/assets/js/require.min.js" data-main="/assets/js/require-backend<?php echo \think\Config::get('app_debug')?'':'.min'; ?>.js?v=<?php echo htmlentities($site['version'] ?? ''); ?>"></script>

    </body>
</html>
