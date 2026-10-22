<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddSiteContents extends BaseMigration
{
    /** Persist editable content separately from page templates and commerce data. */
    public function up(): void
    {
        $this->table('site_contents')
            ->addColumn('content_key', 'string', ['limit' => 80])
            ->addColumn('value', 'text')
            ->addColumn('version', 'integer', ['default' => 0])
            ->addColumn('modified', 'datetime', ['null' => true])
            ->addIndex(['content_key'], ['unique' => true])->create();
        $this->table('content_revisions')
            ->addColumn('site_content_id', 'integer')
            ->addColumn('admin_id', 'integer')
            ->addColumn('old_value', 'text')->addColumn('new_value', 'text')
            ->addColumn('created', 'datetime')
            ->addForeignKey('site_content_id', 'site_contents', 'id', ['delete' => 'RESTRICT'])
            ->addForeignKey('admin_id', 'admins', 'id', ['delete' => 'RESTRICT'])
            ->addIndex(['site_content_id', 'created'])->create();
        $this->table('site_contents')->insert([
            ['content_key' => 'site_name', 'value' => 'Tech Nova Wellness', 'version' => 0],
            ['content_key' => 'site_logo', 'value' => '/img/tech-nova-wellness-logo.png', 'version' => 0],
            ['content_key' => 'hero_eyebrow', 'value' => 'Technology with a human touch', 'version' => 0],
            ['content_key' => 'hero_title', 'value' => 'Helping care teams create safer, more connected days.', 'version' => 0],
            ['content_key' => 'hero_description', 'value' => 'Tech Nova Wellness brings practical digital solutions to aged-care providers, residents and families.', 'version' => 0],
            ['content_key' => 'hero_image', 'value' => '/img/hero-aged-care-technology.jpg', 'version' => 0],
            ['content_key' => 'hero_image_alt', 'value' => 'Aged-care staff and a resident using wellness technology together.', 'version' => 0],
            ['content_key' => 'about_title', 'value' => 'Wellness grows when technology feels natural.', 'version' => 0],
            ['content_key' => 'about_description', 'value' => 'We help care organisations understand their needs, select suitable digital services and introduce them with confidence. Every conversation starts by listening.', 'version' => 0],
            ['content_key' => 'about_image', 'value' => '/img/about-wellness-conversation.jpg', 'version' => 0],
            ['content_key' => 'about_image_alt', 'value' => 'A care professional listening to an older adult in a calm shared space.', 'version' => 0],
            ['content_key' => 'contact_title', 'value' => 'Start a conversation', 'version' => 0],
            ['content_key' => 'contact_description', 'value' => 'Tell us what your organisation needs. We’ll respond using the email address you provide.', 'version' => 0],
            ['content_key' => 'contact_image', 'value' => '/img/contact-aged-care-wellness.jpg', 'version' => 0],
            ['content_key' => 'contact_image_alt', 'value' => 'A welcoming aged-care conversation in a bright wellbeing space.', 'version' => 0],
            ['content_key' => 'contact_email', 'value' => 'hello@technovawellness.com', 'version' => 0],
            ['content_key' => 'contact_phone', 'value' => '', 'version' => 0],
            ['content_key' => 'business_hours', 'value' => 'Monday–Friday, 9am–5pm', 'version' => 0],
            ['content_key' => 'footer_description', 'value' => 'Thoughtful technology supporting safer, more connected care.', 'version' => 0],
        ])->save();
    }

    /** Refuse rollback once editors have saved real content history. */
    public function down(): void
    {
        $count = $this->fetchRow('SELECT COUNT(*) AS total FROM content_revisions');
        if ((int)$count['total'] > 0) {
            throw new RuntimeException('Archive content revision history before rolling back CMS.');
        }
        $this->table('content_revisions')->drop()->save();
        $this->table('site_contents')->drop()->save();
    }
}
