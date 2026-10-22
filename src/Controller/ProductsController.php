<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\ReviewService;
use Cake\Event\EventInterface;
use Cake\Http\Exception\NotFoundException;

class ProductsController extends AppController
{
    /** Permit public catalogue browsing. */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);
        $this->Authentication->allowUnauthenticated(['index', 'view', 'reviews']);
    }

    /** Display active products, optionally filtered by a safe keyword search. */
    public function index(): void
    {
        $search = trim((string)$this->request->getQuery('q'));
        $query = $this->Products->find()->where(['Products.status' => 'active']);
        if ($search !== '') {
            $term = '%' . addcslashes($search, '%_\\') . '%';
            // The configured utf8mb4_general_ci collation performs case-insensitive
            // English matching; Cake binds $term as a value rather than SQL text.
            $query->where(['OR' => [
                'Products.name LIKE' => $term,
                'Products.short_description LIKE' => $term,
                'Products.description LIKE' => $term,
            ]]);
        }
        $products = $query->orderByAsc('Products.name')->all();
        $this->set(compact('products', 'search'));
    }

    /** Display one active product. */
    public function view(int $id): void
    {
        $product = $this->Products->find()->where(['id' => $id, 'status' => 'active'])->first();
        if (!$product) {
            throw new NotFoundException();
        }
        $service = new ReviewService($this->getTableLocator());
        $reviewSummary = $service->publicSummary($id);
        $reviews = $this->fetchTable('ProductReviews')->find()
            ->where(['product_id' => $id, 'status' => 'approved'])
            ->orderBy(['created' => 'DESC', 'id' => 'DESC'])
            ->limit(3)->all();
        $this->set(compact('product', 'reviewSummary', 'reviews'));
    }

    /** Read approved purchase reviews on their own paginated page. */
    public function reviews(int $id): void
    {
        $this->request->allowMethod(['get']);
        $this->view($id);
        $query = $this->fetchTable('ProductReviews')->find()
            ->where(['product_id' => $id, 'status' => 'approved'])
            ->orderBy(['created' => 'DESC', 'id' => 'DESC']);
        $reviews = $this->paginate($query, ['limit' => 20, 'maxLimit' => 20]);
        $this->set(compact('reviews'));
    }
}
