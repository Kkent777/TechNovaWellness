<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Entity\Customer;
use App\Model\Entity\CustomerAddress;
use App\Model\Table\CustomerAddressesTable;
use App\Model\Table\CustomersTable;
use Cake\Http\Exception\NotFoundException;

class AddressBookService
{
    /** Keep address selection and the legacy customer snapshot in one transaction. */
    public function __construct(
        private readonly CustomersTable $customers,
        private readonly CustomerAddressesTable $addresses,
    ) {
    }

    /** Fetch only an address owned by the current customer; do not expose other accounts. */
    public function ownedAddress(int $customerId, int $addressId): CustomerAddress
    {
        return $this->addresses->find()->where(['id' => $addressId, 'customer_id' => $customerId])->firstOrFail();
    }

    /** Save a new or edited address and optionally select it for subsequent checkout. */
    public function save(Customer $customer, CustomerAddress $address, bool $select): bool
    {
        if (!$address->isNew() && (int)$address->customer_id !== (int)$customer->id) {
            throw new NotFoundException('Address not found.');
        }
        $address->set('customer_id', $customer->id);
        $address->setErrors($this->addresses->getValidator()->validate(
            $address->extract(['label', ...CustomerAddressesTable::FIELDS]),
            true,
        ));
        if ($address->hasErrors()) {
            return false;
        }

        return $this->addresses->getConnection()->transactional(function () use ($customer, $address, $select): bool {
            $customer = $this->lockedCustomer((int)$customer->id);
            if (!$address->isNew()) {
                $this->lockedAddress((int)$customer->id, (int)$address->id);
            }
            $this->addresses->saveOrFail($address);
            if ($select || (int)$customer->selected_shipping_address_id === (int)$address->id) {
                $this->copySelection($customer, $address);
            }

            return true;
        });
    }

    /** Select an existing owned address after checking required delivery details. */
    public function select(Customer $customer, int $addressId): bool
    {
        return $this->customers->getConnection()->transactional(function () use ($customer, $addressId): bool {
            $customer = $this->lockedCustomer((int)$customer->id);
            $address = $this->lockedAddress((int)$customer->id, $addressId);
            if (!$this->isComplete($address)) {
                return false;
            }
            $this->copySelection($customer, $address);

            return true;
        });
    }

    /** Delete an owned address and report whether its checkout selection was cleared. */
    public function remove(Customer $customer, int $addressId): bool
    {
        $result = $this->addresses->getConnection()->transactional(function () use ($customer, $addressId): array {
            $customer = $this->lockedCustomer((int)$customer->id);
            $address = $this->lockedAddress((int)$customer->id, $addressId);
            $selected = (int)$customer->selected_shipping_address_id === $addressId;
            if ($selected) {
                $customer->set('selected_shipping_address_id', null);
                foreach (CustomerAddressesTable::FIELDS as $field) {
                    $customer->set($field, null);
                }
                $this->customers->saveOrFail($customer);
            }
            $this->addresses->deleteOrFail($address);

            return ['selectionCleared' => $selected];
        });

        return $result['selectionCleared'];
    }

    /** Resolve the selected address server-side, preserving compatibility with old profiles. */
    public function selected(Customer $customer): CustomerAddress|Customer|null
    {
        $id = (int)$customer->selected_shipping_address_id;
        $address = $id > 0
            ? $this->addresses->find()->where(['id' => $id, 'customer_id' => $customer->id])->first()
            : $customer;

        return $address && $this->isComplete($address) ? $address : null;
    }

    /** Do not trust an incomplete imported address at checkout. */
    private function isComplete(CustomerAddress|Customer $address): bool
    {
        return $this->customers->getValidator('shipping')
            ->validate($address->extract(CustomerAddressesTable::FIELDS), true) === [];
    }

    /** Serialize address changes before looking up any address that could be deleted. */
    private function lockedCustomer(int $customerId): Customer
    {
        return $this->customers->find()->where(['id' => $customerId, 'active' => true])
            ->epilog('FOR UPDATE')->firstOrFail();
    }

    /** A locking read rejects addresses deleted while another form was open. */
    private function lockedAddress(int $customerId, int $addressId): CustomerAddress
    {
        return $this->addresses->find()->where(['id' => $addressId, 'customer_id' => $customerId])
            ->epilog('FOR UPDATE')->firstOrFail();
    }

    /** Future orders use the selection; existing immutable order snapshots are untouched. */
    private function copySelection(Customer $customer, CustomerAddress $address): void
    {
        foreach (CustomerAddressesTable::FIELDS as $field) {
            $customer->set($field, $address->get($field));
        }
        $customer->set('selected_shipping_address_id', $address->id);
        $this->customers->saveOrFail($customer);
    }
}
