<?php
// Copyright (c) 2025-2026 Murilo Gomes <profmugomes.com.br>. All Rights Reserved. (https://profmugomes.com.br)

// Licensed under the PolyForm Perimeter License 1.0.1.
// See LICENSE.md for details.

declare(strict_types=1);

namespace MiPhantDB;

class table extends database
{
    private string $sEngine = 'MyISAM';

    private array $sCreateColumns = [];

    private bool $ctInt = false;
    private bool $ctLongText = false;
    private bool $ctMediumText = false;
    private bool $ctText = false;
    private bool $ctDateTime = false;
    private bool $ctNull = false;
    private bool $ctAutoIncrement = false;
    private bool $ctPrimaryKey = false;
    private int $ctTamanho = 45;
    private int $ciTamanho = 11;
    private string $ctDefaultValue = '';
    private bool $ctDefaultValueZero = false;
    private string $ctAfter = '';

    private function clean():void
    {
        $this->ctInt = false;
        $this->ctLongText = false;
        $this->ctMediumText = false;
        $this->ctText = false;
        $this->ctDateTime = false;
        $this->ctNull = false;
        $this->ctAutoIncrement = false;
        $this->ctPrimaryKey = false;
        $this->ctTamanho = 45;
        $this->ciTamanho = 11;
        $this->ctDefaultValue = '';
        $this->ctAfter = '';
        $this->sEngine = 'MyISAM';
        $this->ctDefaultValueZero = false;
    }

    public function cleanAll():void
    {
        $this->clean();
        $this->sCreateColumns = [];
        $this->sTabelas = [];
    }

    public function int():self
    {
        $this->ctInt = true;
        return $this;
    }

    public function longtext():self
    {
        $this->ctLongText = true;
        return $this;
    }

    public function mediumtext():self
    {
        $this->ctMediumText = true;
        return $this;
    }

    public function text():self
    {
        $this->ctText = true;
        return $this;
    }

    public function datetime():self {
        $this->ctDateTime = true;
        return $this;
    }

    public function null():self
    {
        $this->ctNull = true;
        return $this;
    }

    public function autoIncrement():self
    {
        $this->ctAutoIncrement = true;
        return $this;
    }

    public function primaryKey():self
    {
        $this->ctPrimaryKey = true;
        return $this;
    }

    public function varcharSize(int $value = 45):self
    {
        $this->ctTamanho = $value;
        return $this;
    }

    public function intSize(int $value = 45):self
    {
        $this->ciTamanho = $value;
        return $this;
    }

    public function defaultValue(string $value):self
    {
        $this->ctDefaultValue = $value;
        return $this;
    }

    public function defaultValueZero():self
    {
        $this->ctDefaultValueZero = true;
        return $this;
    }

    public function after(string $value):self
    {
        $this->ctAfter = $value;
        return $this;
    }

    public function engine(string $name):self
    {
        $this->sEngine = $name;
        return $this;
    }

    public function add(string $name):self
    {
        $sql = $name;
        if ($this->ctLongText) {
            $sql .= ' LONGTEXT';
        } elseif ($this->ctMediumText) {
            $sql .= ' MEDIUMTEXT';
        } elseif ($this->ctText) {
            $sql .= ' TEXT';
        } elseif ($this->ctDateTime) {
            $sql .= ' DATETIME';
        } else {
            $sql .= ($this->ctInt) ? ' int(' . $this->ciTamanho . ')' : ' varchar(' . $this->ctTamanho . ')';
        }

        if (empty($this->ctDefaultValue)) {
            if ($this->ctDefaultValueZero) {
                $sql .= ' DEFAULT 0 NOT NULL';
            } else {
                $sql .= ($this->ctNull) ? ' DEFAULT NULL' : ' NOT NULL';
            }
        } else {
            $sql .= ' DEFAULT ' . $this->ctDefaultValue . ' NOT NULL';
        }

        if ($this->ctAutoIncrement) {
            $sql .= ' AUTO_INCREMENT';
        }

        if ($this->ctPrimaryKey) {
            $sql .= ' PRIMARY KEY';
        }

        if (!empty($this->ctAfter)) {
            $sql .= ' AFTER ' . $this->ctAfter;
        }

        $this->sCreateColumns[] = $sql;
        $this->clean();
        return $this;
    }

    public function create():self
    {
        try {
            $columns = '';
            foreach ($this->sCreateColumns as $value) {
                $columns .= $value . ', ';
            }
            $columns = rtrim($columns, ', ');

            $txt = sprintf('CREATE TABLE IF NOT EXISTS %s (%s) ENGINE=%s DEFAULT CHARSET=%s COLLATE=%s_general_ci;', $this->getTable(), $columns, $this->sEngine, $this->sCharset, $this->sCharset);
            mysqli_query($this->sConecta, $txt);

            $this->sFechaResult = false;
            $this->cleanAll();
        } catch (\mysqli_sql_exception $ex) {
            error_log($ex->__toString());
        } finally {
            return $this;
        }
    }

    public const ALTER_ADD = 'add';
    public const ALTER_MODIFY = 'modify';
    public function alter(string $type = 'add'):void
    {
        try {
            $columns = '';
            foreach ($this->sCreateColumns as $value) {
                $columns .= $value . ',';
            }

            $columns = rtrim($columns, ',');

            if ($type == 'add') {
                $txt = sprintf('ALTER TABLE %s ADD COLUMN %s', $this->getTable(), $columns);
            } elseif ($type == 'modify') {
                $txt = sprintf('ALTER TABLE %s MODIFY %s', $this->getTable(), $columns);
            }

            if (isset($txt)) mysqli_query($this->sConecta, $txt);

            $this->sFechaResult = false;
            $this->cleanAll();
        } catch (\mysqli_sql_exception $ex) {
            error_log($ex->__toString());
        }
    }

    public function columnExists(string $column): bool
    {
        $txt = false;
        try {
            $sql = sprintf("SELECT COUNT(*) AS count1 FROM information_schema.columns WHERE table_name='%s' AND column_name='%s'", $this->getTable(), $column);
            if ($this->sResult = mysqli_query($this->sConecta, $sql)) {
                $row = mysqli_fetch_array($this->sResult);
                if ($row['count1'] > 0) {
                    $txt = true;
                }
                mysqli_free_result($this->sResult);
            }
        } catch (\mysqli_sql_exception $ex) {
            error_log($ex->__toString());
        } finally {
            return $txt;
        }
    }
}
