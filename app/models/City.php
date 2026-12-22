<?php
namespace Models;

use Core\Database;
use Core\Model;

class City extends Model
{
    protected string $table = 'cities';
    protected array  $fillable = ['district_id', 'name'];
    protected bool   $softDelete = false;

    public function listAll(): array
    {
        return $this->all([], 'name ASC');
    }

    public function forDistrict(int $districtId): ?int
    {
        $id = Database::value(
            'SELECT id FROM cities WHERE district_id = ? ORDER BY id LIMIT 1',
            [$districtId]
        );
        return $id === null ? null : (int) $id;
    }

    public function listWithDistrict(): array
    {
        return Database::all(
            'SELECT c.id, c.name, d.name AS district
               FROM cities c
               JOIN districts d ON d.id = c.district_id
           ORDER BY d.name ASC'
        );
    }
}
