<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\PageContext;
use App\Service\ReviewService;
use Cake\Http\Exception\ConflictException;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use InvalidArgumentException;

class ReviewsController extends CustomerAreaController
{
    /** Require a paid, delivered purchase for new reviews; keep existing reviews readable. */
    public function add(int $orderId, int $itemId): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $service = new ReviewService($this->getTableLocator());
        $item = $service->purchase($this->currentCustomerId, $orderId, $itemId);
        $existing = $service->existing($this->currentCustomerId, (int)$item->product_id);
        if (!$existing && !$service->canReviewOrder($item->order)) {
            throw new NotFoundException('Reviews are available after delivery of a paid order.');
        }
        $postedRating = $this->request->getData('rating');
        $postedBody = $this->request->getData('body');
        $formRating = is_string($postedRating) && preg_match('/^[1-5]$/D', $postedRating)
            ? $postedRating : '';
        $formBody = is_string($postedBody) && mb_strlen($postedBody) <= 2000
            ? $postedBody : '';
        if ($this->request->is('post')) {
            try {
                $service->submit($this->currentCustomerId, $orderId, $itemId, $this->request->getData());
                $this->Flash->success('Thank you. Your review is pending approval.');

                return $this->redirect('/orders/' . $orderId . PageContext::suffix($this->request->getQueryParams()));
            } catch (InvalidArgumentException | ConflictException $e) {
                $this->Flash->error($e->getMessage());
                $existing = $service->existing($this->currentCustomerId, (int)$item->product_id);
            }
        }
        $productAvailable = $this->fetchTable('Products')->exists([
            'id' => (int)$item->product_id, 'status' => 'active',
        ]);
        $this->set(compact('item', 'existing', 'orderId', 'formRating', 'formBody', 'productAvailable'));

        return null;
    }
}
