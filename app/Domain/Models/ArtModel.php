<?php

declare(strict_types=1);

namespace App\Domain\Models;

class ArtModel extends BaseModel
{
    public const SORT_FIELDS = ['title', 'start_year', 'end_year', 'acquisition_date', 'created_at'];

    private const COLUMNS = 'object_id, title, object_name, department_id, culture_id, period_id, medium_id, '
        . 'object_date, start_year, end_year, height_cm, width_cm, credit_line, is_highlight, '
        . 'is_public_domain, acquisition_date, rights_and_reproduction, created_at, updated_at';

    public function getArtifacts(array $filters, string $sort, int $limit, int $offset): array
    {
        $descending = str_starts_with($sort, '-');
        $sort_field = $descending ? substr($sort, 1) : $sort;
        if (!in_array($sort_field, self::SORT_FIELDS, true)) {
            throw new \InvalidArgumentException('Invalid sort field.');
        }

        $sql = 'SELECT ' . self::COLUMNS . ' FROM artifact WHERE 1 = 1';
        $values = [];
        if (array_key_exists('title', $filters)) {
            $sql .= ' AND INSTR(LOWER(title), LOWER(:title)) > 0';
            $values['title'] = $filters['title'];
        }
        foreach (['department_id', 'culture_id', 'start_year', 'is_public_domain'] as $field) {
            if (array_key_exists($field, $filters)) {
                $sql .= ' AND ' . $field . ' = :' . $field;
                $values[$field] = $filters[$field];
            }
        }

        $sql .= ' ORDER BY ' . $sort_field . ($descending ? ' DESC' : ' ASC') . ', object_id ASC';
        $sql .= ' LIMIT :limit OFFSET :offset';
        $values['limit'] = $limit;
        $values['offset'] = $offset;

        return $this->fetchAll($sql, $values);
    }

    public function getArtifactById(int $object_id): array|false
    {
        return $this->fetchSingle(
            'SELECT ' . self::COLUMNS . ' FROM artifact WHERE object_id = :object_id',
            ['object_id' => $object_id]
        );
    }

    /**
     * Inserts validated artifact columns through the template's bound parameters.
     * @param array $artifact Writable artifact fields.
     * @return int Generated object_id.
     */
    public function createArtifact(array $artifact): int
    {
        $artifact = $this->prepareBooleans($artifact);
        return (int) $this->insert('artifact', $artifact);
    }

    /**
     * Updates validated columns for one artifact.
     * @param int $object_id Primary key.
     * @param array $artifact Writable artifact fields.
     * @return int Number of changed rows; zero also means unchanged values.
     */
    public function updateArtifact(int $object_id, array $artifact): int
    {
        $artifact = $this->prepareBooleans($artifact);
        return $this->update('artifact', $artifact, ['object_id' => $object_id]);
    }

    /**
     * Deletes one artifact without deleting related team data.
     * @param int $object_id Primary key.
     * @return int Number of deleted rows.
     */
    public function deleteArtifact(int $object_id): int
    {
        return $this->delete('artifact', ['object_id' => $object_id]);
    }

    /**
     * Checks a relationship using a fixed table/column whitelist.
     * @param string $field Artifact foreign key column.
     * @param int $id Referenced primary key.
     * @return bool Whether the related record exists.
     */
    public function relatedRecordExists(string $field, int $id): bool
    {
        $tables = ['department_id' => 'department', 'culture_id' => 'culture',
            'period_id' => 'period', 'medium_id' => 'medium'];
        if (!isset($tables[$field])) {
            throw new \InvalidArgumentException('Unsupported artifact relationship.');
        }
        return $this->fetchSingle('SELECT ' . $field . ' FROM ' . $tables[$field]
            . ' WHERE ' . $field . ' = :id', ['id' => $id]) !== false;
    }

    /**
     * Converts JSON booleans to SQL integers for the template's execute bindings.
     * @param array $artifact Validated writable columns.
     * @return array Values ready for PDO; null remains null.
     */
    private function prepareBooleans(array $artifact): array
    {
        foreach (['is_highlight', 'is_public_domain'] as $field) {
            if (isset($artifact[$field])) {
                $artifact[$field] = (int) $artifact[$field];
            }
        }
        return $artifact;
    }
}
