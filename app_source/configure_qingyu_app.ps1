$ErrorActionPreference = 'Stop'

$ProjectDir = 'C:\Users\bbbbbb\Desktop\qingyu_android_app'
$IconSource = 'C:\Users\bbbbbb\Desktop\6A7D34F9240736B5914547F60FC64270.jpg'
$AppName = '云栖瑜'
$AppBaseUrl = 'https://www.appshipin.com'
$AppEntryKey = 'yunqiyu-app-entry'
$EntryUrl = "$AppBaseUrl/?app_key=$AppEntryKey"

if (!(Test-Path $ProjectDir)) {
    New-Item -Path $ProjectDir -ItemType Directory | Out-Null
}

if (!(Test-Path $IconSource)) {
    throw "Icon source not found: $IconSource"
}

Add-Type -AssemblyName System.Drawing

function Save-AppIcon {
    param(
        [int]$Size,
        [string]$Path
    )

    $img = [System.Drawing.Image]::FromFile($IconSource)
    try {
        $bmp = New-Object System.Drawing.Bitmap $Size, $Size
        $g = [System.Drawing.Graphics]::FromImage($bmp)
        $g.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
        $g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
        $g.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::HighQuality
        $g.Clear([System.Drawing.Color]::Transparent)

        $side = [Math]::Min($img.Width, $img.Height)
        $x = [int](($img.Width - $side) / 2)
        $y = [int](($img.Height - $side) / 2)
        $srcRect = New-Object System.Drawing.Rectangle $x, $y, $side, $side
        $dstRect = New-Object System.Drawing.Rectangle 0, 0, $Size, $Size
        $g.DrawImage($img, $dstRect, $srcRect, [System.Drawing.GraphicsUnit]::Pixel)
        $bmp.Save($Path, [System.Drawing.Imaging.ImageFormat]::Png)
    }
    finally {
        if ($g) { $g.Dispose() }
        if ($bmp) { $bmp.Dispose() }
        $img.Dispose()
    }
}

Save-AppIcon 512 (Join-Path $ProjectDir 'icon.png')
Save-AppIcon 48  (Join-Path $ProjectDir 'icon-mdpi.png')
Save-AppIcon 72  (Join-Path $ProjectDir 'icon-hdpi.png')
Save-AppIcon 96  (Join-Path $ProjectDir 'icon-xhdpi.png')
Save-AppIcon 144 (Join-Path $ProjectDir 'icon-xxhdpi.png')
Save-AppIcon 192 (Join-Path $ProjectDir 'icon-xxxhdpi.png')

$manifest = @"
{
    "@platforms" : [ "android" ],
    "id" : "qingyu_android_app",
    "name" : "$AppName",
    "version" : {
        "name" : "1.0.0",
        "code" : "100"
    },
    "description" : "$AppName 移动端付费视频观看应用封装。",
    "icons" : {
        "72" : "icon.png"
    },
    "launch_path" : "$EntryUrl",
    "developer" : {
        "name" : "yunqiyu",
        "email" : "",
        "url" : "$AppBaseUrl/"
    },
    "permissions" : {
        "Cache" : { "description" : "管理应用缓存" },
        "Console" : { "description" : "跟踪调试输出日志" },
        "Device" : {},
        "Events" : { "description" : "应用扩展事件" },
        "File" : {},
        "Invocation" : {},
        "Runtime" : {},
        "Storage" : {},
        "XMLHttpRequest" : {},
        "Webview" : {},
        "NativeUI" : {},
        "Navigator" : {},
        "UIWebview" : {}
    },
    "plus" : {
        "kernel" : {
            "ios" : "WKWebview"
        },
        "launchwebview" : {
            "contentAdjust" : false,
            "kernel" : "WKWebview"
        },
        "splashscreen" : {
            "autoclose" : true,
            "waiting" : true
        },
        "statusbar" : {
            "immersed" : "supportedDevice",
            "background" : "#18191b",
            "style" : "light"
        },
        "popGesture" : "close",
        "runmode" : "liberate",
        "distribute" : {
            "google" : {
                "packagename" : "com.qingyu.app",
                "keystore" : "",
                "password" : "",
                "aliasname" : "",
                "permissions" : [
                    "<uses-permission android:name=\"android.permission.INTERNET\"/>",
                    "<uses-permission android:name=\"android.permission.ACCESS_NETWORK_STATE\"/>",
                    "<uses-permission android:name=\"android.permission.ACCESS_WIFI_STATE\"/>",
                    "<uses-permission android:name=\"android.permission.WAKE_LOCK\"/>"
                ],
                "schemes" : "qingyu"
            },
            "orientation" : [ "portrait-primary" ],
            "icons" : {
                "android" : {
                    "mdpi" : "icon-mdpi.png",
                    "ldpi" : "icon-mdpi.png",
                    "hdpi" : "icon-hdpi.png",
                    "xhdpi" : "icon-xhdpi.png",
                    "xxhdpi" : "icon-xxhdpi.png",
                    "xxxhdpi" : "icon-xxxhdpi.png"
                }
            },
            "splashscreen" : {
                "android" : {
                    "mdpi" : "icon.png",
                    "ldpi" : "icon.png",
                    "hdpi" : "icon.png",
                    "xhdpi" : "icon.png",
                    "xxhdpi" : "icon.png"
                }
            }
        }
    }
}
"@

Set-Content -Path (Join-Path $ProjectDir 'manifest.json') -Value $manifest -Encoding UTF8

$sitemap = @"
{
    "global": {
        "webviewParameter": {
            "titleNView": false,
            "statusbar": {
                "background": "#18191b",
                "style": "light"
            },
            "appendCss": "server_index_append.css",
            "appendJs": ""
        },
        "easyConfig": {}
    },
    "pages": [
        {
            "webviewId": "qingyu_home",
            "matchUrls": [
                { "href": "$AppBaseUrl/" },
                { "href": "$AppBaseUrl/?app_key=$AppEntryKey" },
                { "href": "$AppBaseUrl/index.php" },
                { "href": "$AppBaseUrl/*" }
            ],
            "webviewParameter": {
                "titleNView": false,
                "statusbar": {
                    "background": "#18191b",
                    "style": "light"
                }
            }
        }
    ]
}
"@

Set-Content -Path (Join-Path $ProjectDir 'sitemap.json') -Value $sitemap -Encoding UTF8

$appJs = @'
App({
    options: {
        debug: false
    },
    onLaunch: function() {
        console.log('云栖瑜 app launch');
    },
    onShow: function() {
        console.log('云栖瑜 app show');
    },
    onHide: function() {
        console.log('云栖瑜 app hide');
    }
});

Page('qingyu_home', {
    onShow: function() {},
    onClose: function() {}
});
'@

Set-Content -Path (Join-Path $ProjectDir 'app.js') -Value $appJs -Encoding UTF8

$appendCss = @'
/* 追加到远程页面的样式：用于让 PHP H5 在 App WebView 内更接近原生 App */
html, body {
    -webkit-user-select: none;
    user-select: none;
    -webkit-touch-callout: none;
    overscroll-behavior: none;
}

* {
    -webkit-tap-highlight-color: transparent;
}
'@

Set-Content -Path (Join-Path $ProjectDir 'server_index_append.css') -Value $appendCss -Encoding UTF8

$readme = @"
# 云栖瑜 Android APP 封装项目

这是通过 HBuilderX `wap2app` 模板生成的安卓封装项目。

## 当前配置

- APP 名称：$AppName
- Android 包名：com.qingyu.app
- 入口网址：`$EntryUrl`
- APP 入口密钥：`$AppEntryKey`
- 图标来源：桌面 `6A7D34F9240736B5914547F60FC64270.jpg`

## PHP 网站侧建议

APP 首次入口会访问：

```text
$EntryUrl
```

PHP 可以通过 `$_GET['app_key'] === '$AppEntryKey'` 判断来自 APP 入口，并写入 Session/Cookie。

## HBuilderX 打包步骤

1. 打开 HBuilderX。
2. 菜单选择：文件 -> 打开目录。
3. 选择此目录：`C:\Users\bbbbbb\Desktop\qingyu_android_app`。
4. 打开 `manifest.json`，检查 APP 名称、包名、图标、入口网址。
5. 菜单选择：发行 -> 原生App-云打包。
6. 平台选择 Android。
7. 如果没有自己的证书，可先选择公共测试证书；正式发布建议使用自有证书。
8. 点击打包，等待生成 APK。

> 注意：当前 HBuilderX 命令行只显示插件安装命令，未提供可直接离线生成 APK 的命令；云打包通常需要登录 DCloud 账号。
"@

Set-Content -Path (Join-Path $ProjectDir 'README.md') -Value $readme -Encoding UTF8

Get-ChildItem $ProjectDir | Select-Object Name, Length, LastWriteTime | Format-Table -AutoSize
