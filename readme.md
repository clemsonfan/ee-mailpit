# Mail Pit

![Mail Pit thumbnail](icon.png)

Mail Pit is a local testing add-on for ExpressionEngine. When installed, it captures outgoing email in a local log instead of delivering it to recipients.

## Requirements

- ExpressionEngine 7.2 or newer
- PHP 8.2 or newer

The Composer autoloader is included in this package. You do not need to run Composer to install the add-on.

## Install

1. Copy the complete `mail_pit` folder into your site's `system/user/addons/` directory.
2. In the ExpressionEngine Control Panel, open **Developer → Add-Ons**.
3. Find **Mail Pit** and choose **Install**.

Installation registers the email interception hook, but Mail Pit does nothing until you turn it on. This keeps an accidental install on a live site from swallowing its email.

## Enable

Add this to the site's ExpressionEngine config file, only in local or development environments:

```php
$config['mail_pit_enabled'] = 'y';
```

While enabled, Mail Pit logs messages sent through ExpressionEngine's email service without handing them to the configured mail transport. Without the setting, email is sent normally.

## Log location

By default, messages are appended to `PATH_CACHE/mail_pit/mail_pit.log` in the site's ExpressionEngine cache directory. Mail Pit creates that directory (`0750`) and an empty log file in it when the add-on is installed or updated, and recreates them on the next send if they have been removed. It also writes an `.htaccess` and `index.html` into it to block web access on Apache. The log file is `0640`. Both can be read by the PHP user and its group (for example `www-data`), and not by anyone else: add your own user to that group to read the log. The PHP process must have permission to write there.

**nginx and other servers ignore `.htaccess`.** If the `system` folder is inside your web root, either deny the directory in the server config (for nginx: `location ^~ /system/ { deny all; }`) or set a log path outside the web root.

To use another absolute path (ideally outside the web root), add this to the site's ExpressionEngine config file:

```php
$config['mail_pit_log_path'] = '/absolute/path/to/mail_pit.log';
```

Each message is stored as one JSON object per line (JSONL). A record includes the UTC log time, recipient, CC and BCC values, headers, subject, and rendered message body. The log can contain personal or confidential content; it includes password-reset and activation links. Keep it in a local, access-controlled location and remove it when no longer needed. Mail Pit only writes deny rules into its default directory, not into a custom path.

## Delivery behavior

Mail Pit prevents delivery even if it cannot write a log record. In that case, the email operation returns a failure result and the message is still not sent. Check the configured path and PHP write permissions if messages are not appearing in the log.

## Uninstall

In **Developer → Add-Ons**, uninstall Mail Pit. The add-on removes its email interception hook. The log file is not deleted automatically; remove it yourself if it is no longer needed.
