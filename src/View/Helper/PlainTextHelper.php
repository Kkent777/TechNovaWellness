<?php
declare(strict_types=1);

namespace App\View\Helper;

use Cake\View\Helper;

/** Safe plain-text presentation; stored input and audit history remain unchanged. */
class PlainTextHelper extends Helper
{
    /** Headings and labels wrap to their available width, without manual spacing. */
    public function inline(?string $text): string
    {
        return h($this->normalize((string)$text, false));
    }

    /** Preserve intentional line breaks and paragraphs, with at most one paragraph gap. */
    public function block(?string $text): string
    {
        $text = $this->normalize((string)$text, true);
        if ($text === '') {
            return '';
        }

        return implode('', array_map(
            static fn(string $paragraph): string => '<p>' . str_replace("\n", '<br>', h($paragraph)) . '</p>',
            explode("\n\n", $text),
        ));
    }

    /** Keep these rules aligned with the editor's text-preview.js normalization. */
    private function normalize(string $text, bool $multiline): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[^\S\n]+/u', ' ', $text) ?? '';
        $text = implode("\n", array_map('trim', explode("\n", $text)));
        $text = trim(preg_replace('/\n{3,}/', "\n\n", $text) ?? '');

        return $multiline ? $text : str_replace("\n", ' ', preg_replace('/\n+/', "\n", $text) ?? '');
    }
}
