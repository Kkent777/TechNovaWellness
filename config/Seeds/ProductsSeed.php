<?php
declare(strict_types=1);

use App\Command\SyncCatalogueCommand;
use Migrations\AbstractSeed;

class ProductsSeed extends AbstractSeed
{
    /** Insert the same approved demonstration catalogue used by the sync command. */
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');
        $rows = [];
        foreach (SyncCatalogueCommand::items() as [$name, $short, $description, $price, $stock, $image]) {
            $rows[] = [
                'name' => $name,
                'short_description' => $short,
                'description' => $description,
                'price' => $price,
                'image_path' => $image,
                'stock_quantity' => $stock,
                'status' => 'active',
                'created' => $now,
                'modified' => $now,
            ];
        }
        $this->table('products')->insert($rows)->saveData();
    }
}
