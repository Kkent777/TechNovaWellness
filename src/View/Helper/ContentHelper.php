<?php
declare(strict_types=1);

namespace App\View\Helper;

use App\Service\SiteContentService;
use Cake\Datasource\FactoryLocator;
use Cake\View\Helper;

/** View data only: callers still escape text and attributes through Cake helpers. */
class ContentHelper extends Helper
{
    private ?array $values = null;

    /** Load one request's content snapshot lazily. */
    public function get(string $key): string
    {
        $this->values ??= (new SiteContentService(FactoryLocator::get('Table')))->values();

        return (string)($this->values[$key] ?? '');
    }
}
