<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Entity\Customer;
use App\Model\Entity\CustomerAddress;
use App\Model\Table\CustomerAddressesTable;
use App\Service\AddressBookService;
use Cake\Http\Response;
use Cake\ORM\Exception\PersistenceFailedException;
use PDOException;

class ShippingAddressesController extends CustomerAreaController
{
    /** List saved addresses. Accept the old shipping form POST as an add operation. */
    public function index(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        if ($this->request->is('post')) {
            return $this->add();
        }
        $customer = $this->customer();
        $addresses = $this->fetchTable('CustomerAddresses')->find()
            ->where(['customer_id' => $customer->id])->orderByAsc('id')->all();
        $selectedAddress = $this->book()->selected($customer);
        $this->set(compact('addresses', 'customer', 'selectedAddress'));

        return null;
    }

    /** Add another address without overwriting the previously saved entries. */
    public function add(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);

        return $this->form($this->fetchTable('CustomerAddresses')->newEmptyEntity());
    }

    /** Edit one owned address; another customer's ID behaves like a missing resource. */
    public function edit(int $id): ?Response
    {
        $this->request->allowMethod(['get', 'post']);

        return $this->form($this->book()->ownedAddress((int)$this->customer()->id, $id));
    }

    /** Show an owned address for confirmation; only a protected POST deletes it. */
    public function delete(int $id): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $customer = $this->customer();
        $address = $this->book()->ownedAddress((int)$customer->id, $id);
        if ($this->request->is('post')) {
            try {
                $cleared = $this->book()->remove($customer, $id);
                $this->Flash->success($cleared
                    ? 'Address deleted. Select or add a delivery address before your next checkout.'
                    : 'Address deleted.');
            } catch (PDOException | PersistenceFailedException) {
                $this->Flash->error('The address could not be deleted right now. Please try again later.');
            }

            return $this->redirect('/shipping');
        }
        $selected = (int)$customer->selected_shipping_address_id === $id;
        $this->set(compact('address', 'selected'));

        return null;
    }

    /** Switch the address before checkout with a CSRF-protected POST. */
    public function select(): Response
    {
        $this->request->allowMethod(['post']);
        $id = filter_var($this->request->getData('address_id'), FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            $this->Flash->error('Choose one of your saved addresses.');

            return $this->redirect('/shipping');
        }
        if (!$this->book()->select($this->customer(), $id)) {
            $this->Flash->error('Complete this address before using it for delivery.');

            return $this->redirect('/shipping/' . $id . '/edit');
        }
        $this->Flash->success('Delivery address selected. Review your cart before payment.');

        return $this->redirect('/cart');
    }

    /** Reuse the same form, validation and ownership allowlist for add and edit. */
    private function form(CustomerAddress $address): ?Response
    {
        $customer = $this->customer();
        $editing = !$address->isNew();
        if ($this->request->is('post')) {
            $address = $this->fetchTable('CustomerAddresses')->patchEntity($address, $this->request->getData(), [
                'fields' => ['label', ...CustomerAddressesTable::FIELDS],
            ]);
            $select = $this->request->getData('use_for_checkout', '1') === '1';
            $saveFailed = false;
            try {
                if (!$address->hasErrors() && $this->book()->save($customer, $address, $select)) {
                    $this->Flash->success($select ? 'Address saved and selected for checkout.' : 'Address saved.');

                    return $this->redirect($select ? '/cart' : '/shipping');
                }
                $saveFailed = !$address->hasErrors();
            } catch (PDOException | PersistenceFailedException) {
                $saveFailed = true;
            }
            $this->Flash->error($saveFailed
                ? 'Your address could not be saved right now. Please try again later.'
                : 'Please correct the highlighted shipping details.');
        }
        $this->set(compact('address', 'editing'));
        $this->viewBuilder()->setTemplate('form');

        return null;
    }

    /** Resolve an active customer only when identity and session ownership agree. */
    private function customer(): ?Customer
    {
        return $this->fetchTable('Customers')->get($this->currentCustomerId);
    }

    /** Build the address-book service with this application's ORM tables. */
    private function book(): AddressBookService
    {
        return new AddressBookService($this->fetchTable('Customers'), $this->fetchTable('CustomerAddresses'));
    }
}
