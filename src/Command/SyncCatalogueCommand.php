<?php
declare(strict_types=1);

namespace App\Command;

use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;

class SyncCatalogueCommand extends Command
{
    /** Safely upsert the approved eleven-item demonstration catalogue. */
    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $items = self::items();
        $products = $this->fetchTable('Products');
        $names = array_column($items, 0);
        foreach ($products->find()->where(['name NOT IN' => $names]) as $old) {
            $old->status = 'inactive';
            $products->saveOrFail($old);
        }
        foreach ($items as [$name, $short, $description, $price, $stock, $image]) {
            $product = $products->find()->where(['name' => $name])->first();
            $isNew = $product === null;
            $product ??= $products->newEmptyEntity();
            $fields = [
                'name' => $name,
                'short_description' => $short,
                'description' => $description,
                'price' => $price,
                'image_path' => $image,
                'status' => 'active',
            ];
            if ($isNew) {
                $fields['stock_quantity'] = $stock;
            }
            // This command owns the fixed, reviewed catalogue payload. Product
            // fields remain closed to request mass assignment everywhere else.
            $product->patch($fields, ['guard' => false]);
            $products->saveOrFail($product);
        }
        $io->success('The 11-product catalogue is ready.');

        return Command::CODE_SUCCESS;
    }

    /** Return the ordered demonstration catalogue and matching local image paths. */
    public static function items(): array
    {
        // Product copy is intentionally kept together so the ordered image and
        // catalogue mapping remains easy to audit.
        // phpcs:disable Generic.Files.LineLength.TooLong
        $items = [
            ['EasyView Digital Blood Pressure Monitor', 'Large-screen monitor for clear, at-home readings.', 'A simple upper-arm monitor with a clear display and easy-to-handle cuff. It is designed to help users record readings to discuss with their health professional.', 89.00, 18, '/img/products/easyview-digital-blood-pressure-monitor.png'],
            ['ClearCheck Pulse Oximeter', 'Easy-to-read fingertip oxygen and pulse display.', 'A compact fingertip device with a high-contrast screen for checking oxygen saturation and pulse rate. It provides information only and is not a substitute for medical advice.', 49.00, 24, '/img/products/clearcheck-pulse-oximeter.jpeg'],
            ['Weekly Easy-Open Pill Organiser', 'Seven-day organiser with simple flip-open compartments.', 'A practical weekly organiser with easy-open lids and day labels to support a familiar medication routine. Always follow the directions supplied by your pharmacist or clinician.', 19.00, 40, '/img/products/weekly-easy-open-pill-organiser.jpeg'],
            ['SmartDose Medication Reminder', 'Visual and audible reminders for planned medication times.', 'A straightforward tabletop reminder with clear time display and acknowledgement button. It supports routine planning but does not replace clinical medication management.', 69.00, 15, '/img/products/smartdose-medication-reminder.jpeg'],
            ['ComfortGrip Adjustable Walking Cane', 'Height-adjustable cane with a comfortable hand grip.', 'A lightweight adjustable cane with a supportive grip and wrist strap for everyday mobility. A suitably qualified professional can help confirm the right fit and safe use.', 45.00, 20, '/img/products/comfortgrip-adjustable-walking-cane.jpeg'],
            ['FoldEasy Walking Stick', 'Foldable walking stick for convenient storage and travel.', 'A compact folding stick with an ergonomic handle and wrist strap. Check that the stick is correctly adjusted and locked before each use.', 55.00, 18, '/img/products/foldeasy-walking-stick.jpeg'],
            ['SafeStep Anti-Slip Bath Mat', 'Textured bath mat for a more secure bathroom surface.', 'A soft textured mat designed for dry, stable placement on a clean bathroom floor. Keep the surrounding area dry and check the mat regularly for wear.', 29.00, 35, '/img/products/safestep-anti-slip-bath-mat.jpeg'],
            ['NightGuard Motion Sensor Light', 'Gentle automatic light for nighttime pathways.', 'A compact motion-sensor light that provides soft illumination when movement is detected. It can support clearer pathways without creating harsh glare.', 34.00, 30, '/img/products/nightguard-motion-sensor-light.jpeg'],
            ['SecureGrip Shower Support Bar', 'Wall-mounted support bar with a textured grip.', 'A textured shower support bar intended for a suitable wall and professional installation. Confirm mounting requirements and use it only as directed.', 64.00, 16, '/img/products/securegrip-shower-support-bar.jpeg'],
            ['WarmEase Electric Heating Pad', 'Soft heating pad with simple controls and timer.', 'A padded electric heat wrap with clear controls for personal comfort. Read all product instructions and safety guidance before use.', 59.00, 22, '/img/products/warmease-electric-heating-pad.jpeg'],
            ['RelaxStep Foot Massager', 'Seated foot massager with gentle comfort settings.', 'A seated foot massager with simple controls for a relaxing routine at home. Stop use if uncomfortable and seek advice from a health professional when needed.', 139.00, 12, '/img/products/relaxstep-foot-massager.jpeg'],
        ];
        // phpcs:enable Generic.Files.LineLength.TooLong

        return $items;
    }
}
