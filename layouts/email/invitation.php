<?php
/*
 * @package   RadicalReviews - RadicalMart
 * @version   __DEPLOY_VERSION__
 * @author    Delo Design
 * @copyright Copyright (c) 2023 Delo Design. All rights reserved.
 * @license   GNU/GPL license: http://www.gnu.org/copyleft/gpl.html
 * @link      https://delo-design.ru
 */

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * Display data:
 *
 * @var  object  $request     Review request row
 * @var  string  $reviewLink  Full URL to the review form with token
 * @var  string  $productLink Full URL to the product page
 * @var  string  $sitename    Site name
 * @var  \Joomla\CMS\Language\Language  $lang  Language object
 */

$request     = $displayData['request'];
$reviewLink  = $displayData['reviewLink'];
$productLink = $displayData['productLink'];
$sitename    = $displayData['sitename'];
$lang        = $displayData['lang'] ?? null;
?>
<!DOCTYPE html>
<html lang="<?php echo Text::_('PLG_RADICALREVIEWS_RADICALMART_HTML_LANG'); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo Text::sprintf('PLG_RADICALREVIEWS_RADICALMART_REVIEW_REQUEST_SUBJECT', $sitename, htmlspecialchars($request->product_name, ENT_QUOTES, 'UTF-8')); ?></title>
</head>
<body style="margin:0; padding:0; background-color:#f4f4f4; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;">
<table role="presentation" cellpadding="0" cellspacing="0" style="width:100%; background-color:#f4f4f4;">
    <tr>
        <td align="center" style="padding:40px 20px;">
            <table role="presentation" cellpadding="0" cellspacing="0" style="max-width:600px; width:100%; background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.08);">
                <tr>
                    <td style="background-color:#2b5de3; padding:30px 40px; text-align:center;">
                        <h1 style="color:#ffffff; font-size:24px; margin:0; font-weight:600;">
                            <?php echo Text::_('PLG_RADICALREVIEWS_RADICALMART_REVIEW_REQUEST_HEADER'); ?>
                        </h1>
                    </td>
                </tr>
                <tr>
                    <td style="padding:40px;">
                        <p style="color:#333333; font-size:16px; line-height:1.6; margin:0 0 20px;">
                            <?php echo Text::sprintf('PLG_RADICALREVIEWS_RADICALMART_REVIEW_REQUEST_GREETING', htmlspecialchars($request->user_name, ENT_QUOTES, 'UTF-8')); ?>
                        </p>
                        <p style="color:#333333; font-size:16px; line-height:1.6; margin:0 0 24px;">
                            <?php echo Text::sprintf('PLG_RADICALREVIEWS_RADICALMART_REVIEW_REQUEST_BODY', htmlspecialchars($request->product_name, ENT_QUOTES, 'UTF-8'), '', htmlspecialchars($sitename, ENT_QUOTES, 'UTF-8')); ?>
                        </p>
                        <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%; background-color:#f8f9fa; border-radius:6px; margin-bottom:24px;">
                            <tr>
                                <td style="padding:16px 20px;">
                                    <p style="color:#555555; font-size:14px; margin:0 0 4px; font-weight:600;">
                                        <?php echo Text::_('PLG_RADICALREVIEWS_RADICALMART_REVIEW_REQUEST_PRODUCT'); ?>
                                    </p>
                                    <p style="color:#333333; font-size:16px; margin:0;">
                                        <?php echo htmlspecialchars($request->product_name, ENT_QUOTES, 'UTF-8'); ?>
                                    </p>
                                </td>
                            </tr>
                        </table>
                        <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%; margin-bottom:24px;">
                            <tr>
                                <td align="center">
                                    <a href="<?php echo htmlspecialchars($reviewLink, ENT_QUOTES, 'UTF-8'); ?>"
                                       style="display:inline-block; background-color:#2b5de3; color:#ffffff; font-size:16px; font-weight:600; text-decoration:none; padding:14px 36px; border-radius:6px;">
                                        <?php echo Text::_('PLG_RADICALREVIEWS_RADICALMART_REVIEW_REQUEST_BUTTON'); ?>
                                    </a>
                                </td>
                            </tr>
                        </table>
                        <p style="color:#777777; font-size:13px; line-height:1.5; margin:0 0 16px; text-align:center;">
                            <?php echo Text::_('PLG_RADICALREVIEWS_RADICALMART_REVIEW_REQUEST_OR'); ?>
                        </p>
                        <p style="color:#777777; font-size:13px; line-height:1.5; margin:0 0 16px; text-align:center; word-break:break-all;">
                            <a href="<?php echo htmlspecialchars($reviewLink, ENT_QUOTES, 'UTF-8'); ?>" style="color:#2b5de3;"><?php echo htmlspecialchars($reviewLink, ENT_QUOTES, 'UTF-8'); ?></a>
                        </p>
                        <p style="color:#777777; font-size:13px; line-height:1.5; margin:0; text-align:center;">
                            <a href="<?php echo htmlspecialchars($productLink, ENT_QUOTES, 'UTF-8'); ?>" style="color:#2b5de3;">
                                <?php echo Text::_('PLG_RADICALREVIEWS_RADICALMART_REVIEW_REQUEST_VIEW_PRODUCT'); ?>
                            </a>
                        </p>
                    </td>
                </tr>
                <tr>
                    <td style="background-color:#f8f9fa; padding:20px 40px; text-align:center; border-top:1px solid #e9ecef;">
                        <p style="color:#999999; font-size:12px; line-height:1.5; margin:0;">
                            <?php echo Text::sprintf('PLG_RADICALREVIEWS_RADICALMART_REVIEW_REQUEST_FOOTER', htmlspecialchars($sitename, ENT_QUOTES, 'UTF-8')); ?>
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
