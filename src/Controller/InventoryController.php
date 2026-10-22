<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\InventoryAlertService;
use App\Service\ManagedImageService;
use App\Service\PageContext;
use App\Service\ProductManagementService;
use Cake\Http\Exception\ConflictException;
use Cake\Http\Response;
use InvalidArgumentException;
use Psr\Http\Message\UploadedFileInterface;

/** Administrator product catalogue and stock controls. */
class InventoryController extends AdminAreaController
{
    /** List all products, including inactive products. */
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $stockFilter = $this->request->getQuery('stock', 'all');
        if (!is_string($stockFilter) || !in_array($stockFilter, ['all', 'low', 'out'], true)) {
            $stockFilter = 'all';
        }
        $alerts = new InventoryAlertService($this->getTableLocator());
        $stockSummary = $alerts->summary();
        $lowStockThreshold = InventoryAlertService::LOW_STOCK_THRESHOLD;
        $products = $this->paginate($alerts->products($stockFilter)->orderBy(['Products.id' => 'DESC']), [
            'limit' => 20, 'maxLimit' => 20,
        ]);
        $this->set(compact('products', 'stockFilter', 'stockSummary', 'lowStockThreshold'));
    }

    /** Create a product and its opening stock audit entry. */
    public function add(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $product = $this->fetchTable('Products')->newEmptyEntity();
        if ($this->request->is('post')) {
            $storedImage = null;
            $saved = false;
            try {
                $storedImage = $this->storedImage();
                $product = $this->service()->create(
                    $this->request->getData(),
                    $this->currentAdminId,
                    $storedImage,
                );
                $saved = true;
                $this->Flash->success('Product added. Opening stock was recorded in its history.');

                return $this->redirect(
                    '/admin/products/' . $product->id . '/edit'
                    . PageContext::suffix($this->request->getQueryParams()),
                );
            } catch (InvalidArgumentException | ConflictException $exception) {
                $this->Flash->error($exception->getMessage());
            } finally {
                if (!$saved && $storedImage !== null) {
                    (new ManagedImageService())->removeGenerated($storedImage);
                }
            }
        }
        $this->set(compact('product'));

        return null;
    }

    /** Edit catalogue details independently of stock management. */
    public function edit(int $id): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $products = $this->fetchTable('Products');
        $product = $products->get($id);
        if ($this->request->is('post')) {
            $storedImage = null;
            $saved = false;
            try {
                $storedImage = $this->storedImage();
                $product = $this->service()->update(
                    $id,
                    $this->request->getData(),
                    $this->currentAdminId,
                    $storedImage,
                );
                $saved = true;
                $this->Flash->success('Product details saved.');

                return $this->redirect(
                    '/admin/products/' . $id . '/edit' . PageContext::suffix($this->request->getQueryParams()),
                );
            } catch (InvalidArgumentException | ConflictException $exception) {
                $this->Flash->error($exception->getMessage());
            } finally {
                if (!$saved && $storedImage !== null) {
                    (new ManagedImageService())->removeGenerated($storedImage);
                }
            }
        }
        $this->set(compact('product'));

        return null;
    }

    /** Record a signed stock adjustment after comparing the displayed balance. */
    public function stock(int $id): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $product = $this->fetchTable('Products')->get($id);
        if ($this->request->is('get')) {
            $this->set(compact('product'));

            return null;
        }
        try {
            $this->service()->adjustStock(
                $id,
                $this->request->getData('delta'),
                $this->request->getData('expected_stock'),
                $this->request->getData('expected_version'),
                $this->request->getData('reason'),
                $this->currentAdminId,
            );
            $this->Flash->success('Stock updated and recorded in history.');
        } catch (InvalidArgumentException | ConflictException $exception) {
            $this->Flash->error($exception->getMessage());
        }

        $destination = $this->request->getQuery('view') === 'stock' ? '/stock' : '/edit';

        return $this->redirect(
            '/admin/products/' . $id . $destination . PageContext::suffix($this->request->getQueryParams()),
        );
    }

    /** Browse the complete stock audit trail without mixing it into the edit form. */
    public function history(int $id): void
    {
        $this->request->allowMethod(['get']);
        $product = $this->fetchTable('Products')->get($id);
        $history = $this->paginate($this->fetchTable('InventoryAdjustments')->find()
            ->contain(['Admins'])
            ->where(['product_id' => $id])
            ->orderBy(['InventoryAdjustments.id' => 'DESC']), [
                'limit' => 20, 'maxLimit' => 20, 'scope' => 'history',
            ]);
        $this->set(compact('product', 'history'));
    }

    /** Store only a validated uploaded image. */
    private function storedImage(): ?string
    {
        $upload = $this->request->getData('image');
        if (
            $upload === null
            || ($upload instanceof UploadedFileInterface && $upload->getError() === UPLOAD_ERR_NO_FILE)
        ) {
            return null;
        }
        if (!$upload instanceof UploadedFileInterface) {
            throw new InvalidArgumentException('Choose a valid image file.');
        }

        return (new ManagedImageService())->store($upload);
    }

    /** Use the request table locator for shared transactional state. */
    private function service(): ProductManagementService
    {
        return new ProductManagementService($this->getTableLocator());
    }
}
