<?php
namespace Models;

use Core\Model;

class District extends Model
{
    protected string $table = 'districts';
    protected array  $fillable = ['name', 'province'];
    protected bool   $softDelete = false;

    public function listAll(): array
    {
        return $this->all([], 'name ASC');
    }
}
