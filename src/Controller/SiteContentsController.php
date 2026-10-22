<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\ManagedImageService;
use App\Service\PageContext;
use App\Service\SiteContentService;
use Cake\Http\Exception\ConflictException;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use InvalidArgumentException;
use Psr\Http\Message\UploadedFileInterface;

class SiteContentsController extends AdminAreaController
{
    public const GROUPS = [
        'brand' => 'Brand', 'homepage' => 'Homepage', 'about-us' => 'About us',
        'contact' => 'Contact', 'footer' => 'Footer',
    ];

    /** Show content categories before their individual fields. */
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $this->set(['groups' => self::GROUPS]);
    }

    /** Display only the fields belonging to the selected website section. */
    public function group(string $group): void
    {
        $this->request->allowMethod(['get']);
        $groupName = self::GROUPS[$group] ?? null;
        if ($groupName === null) {
            throw new NotFoundException();
        }
        $fields = array_filter(SiteContentService::FIELDS, static fn($field) => $field[0] === $groupName);
        $values = (new SiteContentService($this->getTableLocator()))->values();
        $this->set(compact('group', 'groupName', 'fields', 'values'));
    }

    /** Browse the complete revision history for one permitted content field. */
    public function history(string $key): void
    {
        $this->request->allowMethod(['get']);
        $field = SiteContentService::FIELDS[$key] ?? null;
        if (!$field) {
            throw new NotFoundException();
        }
        $content = $this->fetchTable('SiteContents')->find()->where(['content_key' => $key])->firstOrFail();
        $history = $this->paginate($this->fetchTable('ContentRevisions')->find()
            ->where(['site_content_id' => $content->id])->orderBy(['id' => 'DESC']), [
                'limit' => 20, 'maxLimit' => 20, 'scope' => 'history',
            ]);
        $group = array_search($field[0], self::GROUPS, true);
        $this->set(compact('key', 'field', 'content', 'history', 'group'));
    }

    /** Edit a single field with optimistic locking and an append-only revision history. */
    public function edit(string $key): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $field = SiteContentService::FIELDS[$key] ?? null;
        if (!$field) {
            throw new NotFoundException();
        }
        $content = $this->fetchTable('SiteContents')->find()->where(['content_key' => $key])->firstOrFail();
        $formVersion = (string)$content->version;
        $group = array_search($field[0], self::GROUPS, true);
        if ($this->request->is('post')) {
            $newImage = null;
            $saved = false;
            $images = new ManagedImageService();
            $postedVersion = $this->request->getData('version');
            try {
                if (!is_string($postedVersion) || !preg_match('/^(0|[1-9][0-9]{0,8})$/D', $postedVersion)) {
                    throw new InvalidArgumentException('Reload this page before saving.');
                }
                if ((int)$postedVersion !== (int)$content->version) {
                    throw new ConflictException(
                        'This content changed in another session. Reload and review it before saving.',
                    );
                }
                $value = $this->request->getData('value');
                if ($field[2] === 'image') {
                    $file = $this->request->getData('image');
                    if (!$file instanceof UploadedFileInterface) {
                        throw new InvalidArgumentException('Choose an image file.');
                    }
                    $newImage = $images->store($file);
                    $value = $newImage;
                }
                (new SiteContentService($this->getTableLocator()))->save(
                    $key,
                    $value,
                    $this->request->getData('version'),
                    $this->currentAdminId,
                    $field[2] === 'image',
                );
                $saved = true;
                $this->Flash->success('Website content updated.');

                return $this->redirect(
                    '/admin/content/group/' . $group . PageContext::suffix($this->request->getQueryParams()),
                );
            } catch (InvalidArgumentException | ConflictException $exception) {
                $this->setResponse($this->response->withStatus($exception instanceof ConflictException ? 409 : 422));
                $this->set('contentError', $exception->getMessage());
                $formVersion = is_string($postedVersion) ? $postedVersion : '';
                $content = $this->fetchTable('SiteContents')->get($content->id);
            } finally {
                if ($newImage !== null && !$saved) {
                    $images->removeGenerated($newImage);
                }
            }
        }
        $this->set(compact('key', 'field', 'content', 'group', 'formVersion'));

        return null;
    }
}
