<?php
/*
 * @package   RadicalReviews - RadicalMart
 * @version   __DEPLOY_VERSION__
 * @author    Delo Design
 * @copyright Copyright (c) 2023 Delo Design. All rights reserved.
 * @license   GNU/GPL license: http://www.gnu.org/copyleft/gpl.html
 * @link      https://delo-design.ru
 */

namespace Joomla\Plugin\RadicalReviews\RadicalMart\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Date\Date;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;

/**
 * Helper for managing review invitation email requests.
 *
 * @since  1.1.0
 */
class ReviewMailHelper
{
	private const CHECK_CACHE_KEY = 'plg_radicalreviews_radicalmart_review_mail_check';

	private const CHECK_INTERVAL = 3600;

	/**
	 * Generate a unique token for a review request.
	 *
	 * @return string
	 *
	 * @since  1.1.0
	 */
	public static function generateToken(): string
	{
		return bin2hex(random_bytes(32));
	}

	/**
	 * Schedule review requests for all products in an order
	 * when the order status matches one of the configured rules.
	 *
	 * @param   object    $order      Order object
	 * @param   int       $newStatus  New order status ID
	 * @param   Registry  $params     Plugin params
	 *
	 * @return int Number of scheduled requests
	 *
	 * @since  1.1.0
	 */
	public static function scheduleFromOrder(object $order, int $newStatus, Registry $params): int
	{
		if (!$params->get('review_request_enable', 0))
		{
			return 0;
		}

		$rules = $params->get('review_request_rules', []);

		if (empty($rules))
		{
			return 0;
		}

		$daysDelay = 0;
		$matched   = false;

		foreach ($rules as $rule)
		{
			$rule     = (new Registry($rule))->toArray();
			$statuses = $rule['statuses'] ?? [];

			if (!is_array($statuses))
			{
				$statuses = [$statuses];
			}

			if (in_array($newStatus, $statuses))
			{
				$daysDelay = max(0, (int) ($rule['days_delay'] ?? 7));
				$matched   = true;
				break;
			}
		}

		if (!$matched)
		{
			return 0;
		}

		// Get customer info
		$userEmail = '';
		$userName  = '';
		$contacts  = [];

		if (!empty($order->contacts))
		{
			$contacts = $order->contacts;

			if (is_string($contacts))
			{
				$contacts = (new Registry($contacts))->toArray();
			}
		}

		if (!empty($contacts['email']))
		{
			$userEmail = $contacts['email'];
		}

		if (!empty($contacts['first_name']))
		{
			$userName = $contacts['first_name'];
		}
		elseif (!empty($order->name))
		{
			$userName = $order->name;
		}

		if (empty($userEmail))
		{
			return 0;
		}

		// Get products — may be array of objects or JSON string
		$products = [];

		if (!empty($order->products))
		{
			if (is_string($order->products))
			{
				$products = (new Registry($order->products))->toArray();
			}
			elseif (is_array($order->products))
			{
				$products = $order->products;
			}
			elseif (is_object($order->products))
			{
				$products = (array) $order->products;
			}
		}

		if (empty($products))
		{
			return 0;
		}

		$scheduledAt = new Date('+' . $daysDelay . ' days');
		$count       = 0;
		$db          = Factory::getContainer()->get('DatabaseDriver');

		foreach ($products as $product)
		{
			if (is_array($product))
			{
				$productId   = (int) ($product['id'] ?? 0);
				$productName = (string) ($product['title'] ?? $product['product_title'] ?? '');
			}
			elseif (is_object($product))
			{
				$productId   = (int) ($product->id ?? 0);
				$productName = (string) ($product->title ?? $product->product_title ?? '');
			}
			else
			{
				continue;
			}

			if (!$productId)
			{
				continue;
			}

			if (self::existsForProduct((int) ($order->id ?? 0), $productId))
			{
				continue;
			}

			$request = (object) [
				'order_id'     => (int) ($order->id ?? 0),
				'product_id'   => $productId,
				'product_name' => $productName,
				'user_email'   => $userEmail,
				'user_name'    => $userName,
				'status_id'    => $newStatus,
				'token'        => self::generateToken(),
				'created_at'   => Factory::getDate()->toSql(),
				'scheduled_at' => $scheduledAt->toSql(),
			];

			try
			{
				$db->insertObject('#__radicalreviews_review_requests', $request);
				$count++;
			}
			catch (\RuntimeException $e)
			{
				// Noop
			}
		}

		return $count;
	}

	/**
	 * Check if a review request already exists for this order + product.
	 *
	 * @param   int  $orderId    Order ID
	 * @param   int  $productId  Product ID
	 *
	 * @return bool
	 *
	 * @since  1.1.0
	 */
	public static function existsForProduct(int $orderId, int $productId): bool
	{
		$db = Factory::getContainer()->get('DatabaseDriver');

		$query = $db->getQuery(true)
			->select('COUNT(id)')
			->from($db->quoteName('#__radicalreviews_review_requests'))
			->where($db->quoteName('order_id') . ' = :orderId')
			->where($db->quoteName('product_id') . ' = :productId')
			->bind(':orderId', $orderId, ParameterType::INTEGER)
			->bind(':productId', $productId, ParameterType::INTEGER);

		return (bool) $db->setQuery($query)->loadResult();
	}

	/**
	 * Send all due review invitation emails.
	 *
	 * @param   Registry  $params  Plugin params
	 * @param   bool      $force   Bypass frequency check
	 *
	 * @return int Number of emails sent
	 *
	 * @since  1.1.0
	 */
	public static function sendDueRequests(Registry $params, bool $force = false): int
	{
		if (!$params->get('review_request_enable', 0))
		{
			return 0;
		}

		if (!$force && !self::checkFrequency())
		{
			return 0;
		}

		$db  = Factory::getContainer()->get('DatabaseDriver');
		$now = Factory::getDate()->toSql();

		$query = $db->getQuery(true)
			->select('*')
			->from($db->quoteName('#__radicalreviews_review_requests'))
			->where($db->quoteName('sent_at') . ' IS NULL')
			->where($db->quoteName('fulfilled_at') . ' IS NULL')
			->where($db->quoteName('scheduled_at') . ' <= :now')
			->bind(':now', $now, ParameterType::STRING);

		$requests = $db->setQuery($query)->loadObjectList();

		if (empty($requests))
		{
			return 0;
		}

		$sent = 0;

		foreach ($requests as $request)
		{
			if (self::sendMail($request, $params))
			{
				$sent++;
			}
		}

		return $sent;
	}

	/**
	 * Count due review requests without sending.
	 *
	 * @return int
	 *
	 * @since  1.1.0
	 */
	public static function countDueRequests(): int
	{
		$db  = Factory::getContainer()->get('DatabaseDriver');
		$now = Factory::getDate()->toSql();

		$query = $db->getQuery(true)
			->select('COUNT(id)')
			->from($db->quoteName('#__radicalreviews_review_requests'))
			->where($db->quoteName('sent_at') . ' IS NULL')
			->where($db->quoteName('fulfilled_at') . ' IS NULL')
			->where($db->quoteName('scheduled_at') . ' <= :now')
			->bind(':now', $now, ParameterType::STRING);

		return (int) $db->setQuery($query)->loadResult();
	}

	/**
	 * Send a single review invitation email.
	 *
	 * @param   object    $request  Review request row
	 * @param   Registry  $params   Plugin params
	 *
	 * @return bool
	 *
	 * @since  1.1.0
	 */
	protected static function sendMail(object $request, Registry $params): bool
	{
		if (empty($request->user_email))
		{
			return false;
		}

		$app  = Factory::getApplication();

		// Load site language for email content
		$lang = Factory::getLanguage();
		$siteLang = ComponentHelper::getParams('com_languages')->get('site', 'en-GB');
		$lang->load('plg_radicalreviews_radicalmart', JPATH_SITE, $siteLang, false);
		$lang->load('plg_radicalreviews_radicalmart', JPATH_ADMINISTRATOR, $siteLang, false);
		$lang->load('com_radicalreviews', JPATH_SITE, $siteLang, false);

		// Build root URL — fix CLI context (joomla.php → index.php)
		if ($app->isClient('cli'))
		{
			$source = [
				'PHP_SELF'    => $_SERVER['PHP_SELF'] ?? '/index.php',
				'SCRIPT_NAME' => $_SERVER['SCRIPT_NAME'] ?? '/index.php',
			];
			$_SERVER['PHP_SELF']    = '/index.php';
			$_SERVER['SCRIPT_NAME'] = '/index.php';
			\Joomla\CMS\Uri\Uri::reset();
			\Joomla\CMS\Uri\Uri::getInstance();
			\Joomla\CMS\Uri\Uri::root();
			\Joomla\CMS\Uri\Uri::base();
		}

		$root = $app->get('live_site', '');
		if (empty($root))
		{
			$root = \Joomla\CMS\Uri\Uri::base();
		}
		$root = rtrim(str_replace('/index.php', '', $root), '/') . '/';

		// Restore original server vars after URL generation
		if ($app->isClient('cli'))
		{
			$_SERVER['PHP_SELF']    = $source['PHP_SELF'];
			$_SERVER['SCRIPT_NAME'] = $source['SCRIPT_NAME'];
		}

		$senderEmail = $params->get('review_request_sender_email', $app->get('mailfrom'));
		$senderName  = $params->get('review_request_sender_name', $app->get('sitename'));

		$reviewLink = $root . 'index.php?option=com_radicalreviews&view=form'
			. '&item=radicalmart.product-' . (int) $request->product_id
			. '&token=' . urlencode($request->token);
		$productLink = $root . 'index.php?option=com_radicalmart&view=product&id=' . (int) $request->product_id;

		// Use language object directly for translations (not Text::)
		$body = LayoutHelper::render('plugins.radicalreviews.radicalmart.email.invitation', [
			'request'     => $request,
			'reviewLink'  => $reviewLink,
			'productLink' => $productLink,
			'sitename'    => $app->get('sitename'),
			'lang'        => $lang,
		]);

		$subject = Text::sprintf(
			'PLG_RADICALREVIEWS_RADICALMART_REVIEW_REQUEST_SUBJECT',
			$app->get('sitename'),
			$request->product_name
		);

		try
		{
			$mail = Factory::getMailer();
			$mail->setSubject($subject);
			$mail->setSender([$senderEmail, $senderName]);
			$mail->addRecipient($request->user_email);
			$mail->setBody($body);
			$mail->isHtml(true);
			$mail->Encoding = 'base64';
			$mail->send();

			$db = Factory::getContainer()->get('DatabaseDriver');
			$update = (object) [
				'id'      => (int) $request->id,
				'sent_at' => Factory::getDate()->toSql(),
			];
			$db->updateObject('#__radicalreviews_review_requests', $update, 'id');

			return true;
		}
		catch (\Exception $e)
		{
			return false;
		}
	}

	/**
	 * Validate a review token and return the request row, or null.
	 *
	 * @param   string  $token  Token from URL
	 *
	 * @return object|null
	 *
	 * @since  1.1.0
	 */
	public static function validateToken(string $token): ?object
	{
		$db = Factory::getContainer()->get('DatabaseDriver');

		$query = $db->getQuery(true)
			->select('*')
			->from($db->quoteName('#__radicalreviews_review_requests'))
			->where($db->quoteName('token') . ' = :token')
			->bind(':token', $token, ParameterType::STRING);

		$request = $db->setQuery($query)->loadObject();

		if (!$request || !empty($request->fulfilled_at))
		{
			return null;
		}

		if (self::hasExistingReview((int) $request->product_id, $request->user_email))
		{
			self::markFulfilled((int) $request->id);
			return null;
		}

		return $request;
	}

	/**
	 * Check if a review already exists for this product + email.
	 *
	 * @param   int     $productId  Product ID
	 * @param   string  $email      User email
	 *
	 * @return bool
	 *
	 * @since  1.1.0
	 */
	public static function hasExistingReview(int $productId, string $email): bool
	{
		$db = Factory::getContainer()->get('DatabaseDriver');

		$query = $db->getQuery(true)
			->select('COUNT(id)')
			->from($db->quoteName('#__radicalreviews_reviews'))
			->where($db->quoteName('item_id') . ' = :productId')
			->where($db->quoteName('context') . ' = :context')
			->where($db->quoteName('email') . ' = :email')
			->bind(':productId', $productId, ParameterType::INTEGER)
			->bind(':context', 'com_radicalmart.product')
			->bind(':email', $email, ParameterType::STRING);

		return (bool) $db->setQuery($query)->loadResult();
	}

	/**
	 * Mark a review request as fulfilled.
	 *
	 * @param   int  $requestId  Request ID
	 *
	 * @return void
	 *
	 * @since  1.1.0
	 */
	public static function markFulfilled(int $requestId): void
	{
		try
		{
			$db     = Factory::getContainer()->get('DatabaseDriver');
			$update = (object) [
				'id'           => $requestId,
				'fulfilled_at' => Factory::getDate()->toSql(),
			];
			$db->updateObject('#__radicalreviews_review_requests', $update, 'id');
		}
		catch (\RuntimeException $e)
		{
			// Noop
		}
	}

	/**
	 * Fulfill a request by matching user email + product ID.
	 *
	 * @param   string  $email      Reviewer email
	 * @param   int     $productId  Product ID
	 *
	 * @return void
	 *
	 * @since  1.1.0
	 */
	public static function fulfillByReview(string $email, int $productId): void
	{
		$db = Factory::getContainer()->get('DatabaseDriver');

		$query = $db->getQuery(true)
			->select($db->quoteName('id'))
			->from($db->quoteName('#__radicalreviews_review_requests'))
			->where($db->quoteName('user_email') . ' = :email')
			->where($db->quoteName('product_id') . ' = :productId')
			->where($db->quoteName('fulfilled_at') . ' IS NULL')
			->bind(':email', $email, ParameterType::STRING)
			->bind(':productId', $productId, ParameterType::INTEGER);

		$ids = $db->setQuery($query)->loadColumn();

		foreach ($ids as $id)
		{
			self::markFulfilled((int) $id);
		}
	}

	/**
	 * Check frequency limit for send-due checks.
	 *
	 * @return bool
	 *
	 * @since  1.1.0
	 */
	protected static function checkFrequency(): bool
	{
		$cache = Factory::getCache('plg_radicalreviews_radicalmart', 'output');
		$lastCheck = $cache->get(self::CHECK_CACHE_KEY);

		if ($lastCheck && (time() - (int) $lastCheck) < self::CHECK_INTERVAL)
		{
			return false;
		}

		$cache->store(time(), self::CHECK_CACHE_KEY);

		return true;
	}
}
