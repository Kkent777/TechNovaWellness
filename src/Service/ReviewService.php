<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Entity\ProductReview;
use Cake\Http\Exception\ConflictException;
use Cake\Http\Exception\NotFoundException;
use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorInterface;
use InvalidArgumentException;
use Throwable;

class ReviewService
{
    /** Use the application's table locator, including its isolated test connection. */
    public function __construct(private LocatorInterface $tables)
    {
    }

    /** Verify ownership and payment; historical reviews remain readable before delivery. */
    public function purchase(int $customerId, int $orderId, int $itemId): object
    {
        $item = $this->tables->get('OrderItems')->find()
            ->where(['OrderItems.id' => $itemId, 'OrderItems.order_id' => $orderId])
            ->contain(['Orders'])->first();
        if (!$item || (int)$item->order->customer_id !== $customerId || $item->order->payment_status !== 'paid') {
            throw new NotFoundException('Paid purchase not found.');
        }

        return $item;
    }

    /** New ratings and optional comments are available only after a paid order is delivered. */
    public function canReviewOrder(object $order): bool
    {
        return $order->payment_status === 'paid' && $order->fulfilment_status === 'delivered';
    }

    /** Return the customer's prior review regardless of moderation status. */
    public function existing(int $customerId, int $productId): ?ProductReview
    {
        return $this->tables->get('ProductReviews')->find()
            ->where(['customer_id' => $customerId, 'product_id' => $productId])->first();
    }

    /** Save one customer rating per product, anchored to a paid, delivered order item. */
    public function submit(int $customerId, int $orderId, int $itemId, array $input): ProductReview
    {
        $item = $this->purchase($customerId, $orderId, $itemId);
        if (!$this->canReviewOrder($item->order)) {
            throw new NotFoundException('Reviews are available after delivery of a paid order.');
        }
        $rating = $input['rating'] ?? null;
        $body = array_key_exists('body', $input) ? $input['body'] : '';
        if (!is_string($rating) || !preg_match('/^[1-5]$/D', $rating)) {
            throw new InvalidArgumentException('Choose a rating from 1 to 5.');
        }
        if (!is_string($body) || mb_strlen($body) > 2000 || str_contains($body, "\0")) {
            throw new InvalidArgumentException('Enter a comment of up to 2000 characters, or leave it blank.');
        }
        $reviews = $this->tables->get('ProductReviews');
        if ($this->existing($customerId, (int)$item->product_id)) {
            throw new ConflictException('You have already reviewed this product.');
        }
        $review = $reviews->newEmptyEntity();
        $review->patch([
            'customer_id' => $customerId, 'product_id' => (int)$item->product_id,
            'order_item_id' => $itemId, 'rating' => (int)$rating, 'body' => trim($body),
            'status' => 'pending', 'moderation_version' => 0,
        ], ['guard' => false]);
        try {
            $reviews->saveOrFail($review);
        } catch (Throwable $e) {
            if ($this->existing($customerId, (int)$item->product_id)) {
                throw new ConflictException('You have already reviewed this product.', null, $e);
            }
            throw $e;
        }

        return $review;
    }

    /** Public aggregates deliberately ignore pending and hidden reviews. */
    public function publicSummary(int $productId): array
    {
        $count = 0;
        $sum = 0;
        foreach (
            $this->tables->get('ProductReviews')->find()->select(['rating'])
            ->where(['product_id' => $productId, 'status' => 'approved']) as $review
        ) {
            $count++;
            $sum += (int)$review->rating;
        }

        return ['count' => $count, 'average' => $count ? round($sum / $count, 1) : null];
    }

    /** Versioned conditional write prevents two moderators from overwriting each other. */
    public function moderate(int $reviewId, int $adminId, array $input): void
    {
        $status = $input['status'] ?? null;
        $version = $input['version'] ?? null;
        if (
            !is_string($status) || !in_array($status, ['approved', 'hidden'], true)
            || !is_string($version) || !preg_match('/^(0|[1-9][0-9]{0,8})$/D', $version)
        ) {
            throw new InvalidArgumentException('Choose a valid moderation action and reload the review.');
        }
        if (!$this->tables->get('Admins')->exists(['id' => $adminId, 'active' => true])) {
            throw new InvalidArgumentException('An active administrator is required.');
        }
        $reviews = $this->tables->get('ProductReviews');
        $review = $reviews->get($reviewId);
        if ((int)$review->moderation_version !== (int)$version) {
            throw new ConflictException('This review changed. Reload it before moderating.');
        }
        if ($review->status === $status) {
            return;
        }
        $changed = $reviews->updateAll([
            'status' => $status, 'moderation_version' => (int)$version + 1,
            'moderated_by_admin_id' => $adminId, 'moderated_at' => DateTime::now(),
            'modified' => DateTime::now(),
        ], ['id' => $reviewId, 'moderation_version' => (int)$version]);
        if ($changed !== 1) {
            throw new ConflictException('This review changed. Reload it before moderating.');
        }
    }
}
