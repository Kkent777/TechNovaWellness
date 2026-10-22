<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Http\Exception\ConflictException;
use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorInterface;
use InvalidArgumentException;

/** A fixed content catalogue keeps administrators away from executable templates and HTML. */
class SiteContentService
{
    public const FIELDS = [
        'site_name' => ['Brand', 'Website name', 'text', 'Tech Nova Wellness', 80],
        'site_logo' => ['Brand', 'Website logo', 'image', '/img/tech-nova-wellness-logo.png', 255],
        'hero_eyebrow' => ['Homepage', 'Introduction label', 'text', 'Technology with a human touch', 100],
        'hero_title' => [
            'Homepage', 'Main heading', 'text', 'Helping care teams create safer, more connected days.', 180,
        ],
        'hero_description' => [
            'Homepage',
            'Introduction',
            'textarea',
            'Tech Nova Wellness brings practical digital solutions to aged-care providers, residents and families.',
            2000,
        ],
        'hero_image' => ['Homepage', 'Main image', 'image', '/img/hero-aged-care-technology.jpg', 255],
        'hero_image_alt' => [
            'Homepage',
            'Main image description',
            'text',
            'Aged-care staff and a resident using wellness technology together.',
            250,
        ],
        'about_title' => ['About us', 'About heading', 'text', 'Wellness grows when technology feels natural.', 180],
        'about_description' => [
            'About us',
            'About description',
            'textarea',
            'We help care organisations understand their needs, select suitable digital services and '
                . 'introduce them with confidence. Every conversation starts by listening.',
            4000,
        ],
        'about_image' => ['About us', 'About image', 'image', '/img/about-wellness-conversation.jpg', 255],
        'about_image_alt' => [
            'About us',
            'About image description',
            'text',
            'A care professional listening to an older adult in a calm shared space.',
            250,
        ],
        'contact_title' => ['Contact', 'Contact page heading', 'text', 'Start a conversation', 180],
        'contact_description' => [
            'Contact',
            'Contact page introduction',
            'textarea',
            'Tell us what your organisation needs. We’ll respond using the email address you provide.',
            2000,
        ],
        'contact_image' => ['Contact', 'Contact image', 'image', '/img/contact-aged-care-wellness.jpg', 255],
        'contact_image_alt' => [
            'Contact',
            'Contact image description',
            'text',
            'A welcoming aged-care conversation in a bright wellbeing space.',
            250,
        ],
        'contact_email' => ['Contact', 'Contact email', 'email', 'hello@technovawellness.com', 254],
        'contact_phone' => ['Contact', 'Contact phone (optional)', 'text', '', 50],
        'business_hours' => ['Contact', 'Business hours', 'text', 'Monday–Friday, 9am–5pm', 180],
        'footer_description' => [
            'Footer',
            'Footer introduction',
            'textarea',
            'Thoughtful technology supporting safer, more connected care.',
            500,
        ],
    ];

    public const WORD_LIMITS = [
        'site_name' => 10, 'hero_eyebrow' => 12, 'hero_title' => 20, 'hero_description' => 80,
        'hero_image_alt' => 40, 'about_title' => 20, 'about_description' => 160, 'about_image_alt' => 40,
        'contact_title' => 20, 'contact_description' => 80, 'contact_image_alt' => 40,
        'contact_email' => 1, 'contact_phone' => 10, 'business_hours' => 20, 'footer_description' => 40,
    ];

    /** Count whitespace-separated words while retaining the existing character caps. */
    public static function wordCount(string $value): int
    {
        return count(preg_split('/\\s+/u', trim($value), -1, PREG_SPLIT_NO_EMPTY) ?: []);
    }

    /** Use the application's table locator, including isolated test connections. */
    public function __construct(private LocatorInterface $tables)
    {
    }

    /** Load saved overrides once, with original design copy for unconfigured fields. */
    public function values(): array
    {
        $values = array_map(static fn($field) => $field[3], self::FIELDS);
        foreach ($this->tables->get('SiteContents')->find()->all() as $row) {
            if (isset(self::FIELDS[$row->content_key])) {
                $values[$row->content_key] = $row->value;
            }
        }

        return $values;
    }

    /** Save one permitted field, checking the version and retaining an audit record atomically. */
    public function save(string $key, mixed $value, mixed $version, int $adminId, bool $uploaded = false): void
    {
        $field = self::FIELDS[$key] ?? null;
        if (!$field || !is_string($value) || mb_strlen($value) > $field[4]) {
            throw new InvalidArgumentException('Enter valid content within the field limit.');
        }
        $value = trim($value);
        $wordLimit = self::WORD_LIMITS[$key] ?? null;
        if ($wordLimit !== null && self::wordCount($value) > $wordLimit) {
            throw new InvalidArgumentException('Use no more than ' . $wordLimit . ' words for this field.');
        }
        if ($value === '' && $key !== 'contact_phone') {
            throw new InvalidArgumentException('This content cannot be empty.');
        }
        if (preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $value)) {
            throw new InvalidArgumentException('Remove non-printing characters from the content.');
        }
        if ($field[2] === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Enter a valid email address.');
        }
        if ($field[2] === 'image' && (!$uploaded || !preg_match('#^/img/uploads/[a-f0-9]{32}\.webp$#D', $value))) {
            throw new InvalidArgumentException('Choose an image file to upload.');
        }
        if (!is_string($version) || !preg_match('/^(0|[1-9][0-9]{0,8})$/D', $version)) {
            throw new InvalidArgumentException('Reload this page before saving.');
        }
        $table = $this->tables->get('SiteContents');
        $table->getConnection()->transactional(function () use ($table, $key, $value, $version, $adminId): void {
            if (!$this->tables->get('Admins')->exists(['id' => $adminId, 'active' => true])) {
                throw new InvalidArgumentException('An active administrator is required.');
            }
            $row = $table->find()->where(['content_key' => $key])->firstOrFail();
            if ($row->version !== (int)$version) {
                throw new ConflictException(
                    'This content changed in another session. Reload and review it before saving.',
                );
            }
            if ($row->value === $value) {
                return;
            }
            $changed = $table->updateAll(['value' => $value, 'version' => (int)$version + 1,
                'modified' => DateTime::now()], ['id' => $row->id, 'version' => (int)$version]);
            if ($changed !== 1) {
                throw new ConflictException('This content changed in another session. Please reload.');
            }
            $revisions = $this->tables->get('ContentRevisions');
            $record = $revisions->newEmptyEntity();
            $record->patch(['site_content_id' => $row->id, 'admin_id' => $adminId, 'old_value' => $row->value,
                'new_value' => $value, 'created' => DateTime::now()], ['guard' => false]);
            $revisions->saveOrFail($record);
        });
    }
}
