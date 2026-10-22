<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\ReviewService;
use Cake\Http\Exception\ConflictException;
use Cake\Http\Response;
use InvalidArgumentException;

class AdminReviewsController extends AdminAreaController
{
    /** Show the twenty newest reviews for moderation. */
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $query = $this->fetchTable('ProductReviews')->find()
            ->contain(['Products'])
            ->orderBy(['ProductReviews.created' => 'DESC', 'ProductReviews.id' => 'DESC']);
        $reviews = $this->paginate($query, ['limit' => 20, 'maxLimit' => 20]);
        $this->set(compact('reviews'));
    }

    /** Apply an approved or hidden state through a CSRF-protected POST. */
    public function moderate(int $id): Response
    {
        $this->request->allowMethod(['post']);
        $service = new ReviewService($this->getTableLocator());
        try {
            $service->moderate($id, $this->currentAdminId, $this->request->getData());
            $review = $this->fetchTable('ProductReviews')->get($id, contain: ['Products']);
            $publishedMessage = ($review->product->status ?? null) === 'active'
                ? 'Review published. Visible on the product reviews page.'
                : 'Review published. Product is unavailable in the shop; this review is not currently visible.';
            $this->Flash->success($review->status === 'approved'
                ? $publishedMessage : 'Review hidden. Not visible to customers.');
        } catch (InvalidArgumentException | ConflictException $e) {
            $this->Flash->error($e->getMessage());
        }

        return $this->redirect('/admin/reviews');
    }
}
