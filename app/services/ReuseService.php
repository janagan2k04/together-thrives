<?php
namespace Services;

use Core\Database;
use Core\FileUploader;
use Models\Reuse\ItemImage;
use Models\Reuse\ReuseItem;

class ReuseService
{
    public const MAX_PHOTOS = 5;

    private ReuseItem $items;
    private ItemImage $images;

    public function __construct()
    {
        $this->items  = new ReuseItem();
        $this->images = new ItemImage();
    }

    public function create(int $donorId, array $data, array $photos): int
    {
        $paths = $this->storePhotos($photos);

        try {
            return Database::transaction(function () use ($donorId, $data, $paths) {
                $itemId = $this->items->create([
                    'donor_id'       => $donorId,
                    'category_id'    => (int) $data['category_id'],
                    'title'          => $data['title'],
                    'description'    => $data['description'],
                    'item_condition' => $data['item_condition'],
                    'quantity'       => (int) $data['quantity'],
                    'city_id'        => (int) $data['city_id'],
                    'pickup_note'    => ($data['pickup_note'] ?? '') ?: null,
                    'status'         => ITEM_PENDING,
                ]);

                $this->attachPhotos($itemId, $paths, true);
                Audit::record("Reuse item {$itemId} listed by user {$donorId}");

                return $itemId;
            });
        } catch (\Throwable $e) {
            $this->discard($paths);
            throw $e;
        }
    }

    public function update(int $itemId, array $data, array $photos, array $removeImageIds = []): void
    {
        $current = $this->items->findAny($itemId);
        $requeue = $current && in_array($current['status'], [ITEM_AVAILABLE, ITEM_REJECTED], true);

        $paths = $this->storePhotos($photos);
        $dropped = [];

        try {
            $dropped = Database::transaction(function () use ($itemId, $data, $paths, $removeImageIds, $requeue) {
                $columns = [
                    'category_id'    => (int) $data['category_id'],
                    'title'          => $data['title'],
                    'description'    => $data['description'],
                    'item_condition' => $data['item_condition'],
                    'quantity'       => (int) $data['quantity'],
                    'city_id'        => (int) $data['city_id'],
                    'pickup_note'    => ($data['pickup_note'] ?? '') ?: null,
                ];
                if ($requeue) {
                    $columns['status'] = ITEM_PENDING;
                }

                $this->items->update($itemId, $columns);

                $dropped = $this->detachPhotos($itemId, $removeImageIds);

                $needsCover = $this->images->primaryFor($itemId) === null;
                $this->attachPhotos($itemId, $paths, $needsCover);

                Audit::record("Reuse item {$itemId} updated");
                return $dropped;
            });
        } catch (\Throwable $e) {
            $this->discard($paths);
            throw $e;
        }

        $this->discard($dropped);
    }

    public function withdraw(int $itemId): void
    {
        Database::transaction(function () use ($itemId) {
            $this->items->update($itemId, ['status' => ITEM_REMOVED]);
            $this->items->delete($itemId);
        });

        Audit::record("Reuse item {$itemId} withdrawn");
    }

    public function relist(int $itemId): void
    {
        Database::transaction(function () use ($itemId) {
            $this->items->restore($itemId);
            $this->items->update($itemId, ['status' => ITEM_PENDING]);
        });

        Audit::record("Reuse item {$itemId} relisted");
    }

    public static function normalizeFiles(?array $field): array
    {
        if (!$field || !isset($field['name'])) {
            return [];
        }

        if (!is_array($field['name'])) {
            return $field['error'] === UPLOAD_ERR_NO_FILE ? [] : [$field];
        }

        $files = [];
        foreach (array_keys($field['name']) as $i) {
            if ($field['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $files[] = [
                'name'     => $field['name'][$i],
                'type'     => $field['type'][$i],
                'tmp_name' => $field['tmp_name'][$i],
                'error'    => $field['error'][$i],
                'size'     => $field['size'][$i],
            ];
        }
        return $files;
    }

    private function storePhotos(array $photos): array
    {
        if (count($photos) > self::MAX_PHOTOS) {
            throw new \RuntimeException('You can upload at most ' . self::MAX_PHOTOS . ' photos.');
        }

        $paths = [];
        try {
            foreach ($photos as $photo) {
                $paths[] = FileUploader::store($photo, 'items', ['jpg', 'png'], 5);
            }
        } catch (\Throwable $e) {
            $this->discard($paths);
            throw $e;
        }
        return $paths;
    }

    private function attachPhotos(int $itemId, array $paths, bool $firstIsCover): void
    {
        foreach ($paths as $i => $path) {
            $this->images->create([
                'item_id'    => $itemId,
                'file_path'  => $path,
                'is_primary' => ($firstIsCover && $i === 0) ? 1 : 0,
            ]);
        }
    }

    private function detachPhotos(int $itemId, array $removeImageIds): array
    {
        $paths = [];
        foreach ($removeImageIds as $imageId) {
            $image = $this->images->find((int) $imageId);
            if (!$image || (int) $image['item_id'] !== $itemId) {
                continue;
            }
            $this->images->delete((int) $image['id']);
            $paths[] = $image['file_path'];
        }

        $remaining = $paths ? $this->images->forItem($itemId) : [];
        if ($remaining && !$remaining[0]['is_primary']) {
            $this->images->makePrimary((int) $remaining[0]['id'], $itemId);
        }

        return $paths;
    }

    private function discard(array $paths): void
    {
        foreach ($paths as $path) {
            FileUploader::delete($path);
        }
    }
}
