<?php
// Copyright (c) 2025-2026 Murilo Gomes <profmugomes.com.br>. All Rights Reserved. (https://profmugomes.com.br)

// Licensed under the PolyForm Perimeter License 1.0.1.
// See LICENSE.md for details.

declare(strict_types=1);

namespace MiPhantDB;

class database
{
    protected mixed $sConecta;
    protected mixed $sResult;
    protected mixed $sQuery;
    protected string $sCharset = 'utf8mb4';

    protected array $sPreparado = [];
    protected bool $sFechaResult = false;

    protected string $sPrefix = '';
    protected bool $sDisablePrefix = false;
    protected array $sTabelas = [];
    protected array $sWhere = [];
    protected array $sOrderBy = [];
    protected string $sLimit = '';

    protected bool $sSemAspas = false;
    protected bool $sSemIgual = false;
    protected string $sAndOr = ' AND ';

    public function __construct(array $db)
    {
        try {
            $this->sConecta = mysqli_connect($db['server'], $db['username'], $db['password'], $db['database']);
            if (mysqli_connect_errno()) {
                throw new \Exception(mysqli_connect_error());
            }
        } catch (\mysqli_sql_exception | \Exception $ex) {
            error_log($ex->__toString());
        }
    }

    public function charset(string $value):void
    {
        $this->sCharset = $value;
    }

    public function commit(int $flags = 0, ?string $name = null):bool {
        return mysqli_commit($this->sConecta, $flags, $name);
    }

    public function rollback(int $flags = 0, ?string $name = null):bool {
        return mysqli_rollback($this->sConecta, $flags, $name);
    }

    public function multiQuery(string $sql): bool
    {
        return mysqli_multi_query($this->sConecta, $sql);
    }

    public function prefix(string $name):self
    {
        $this->sPrefix = $name;
        return $this;
    }

    public function disablePrefix():self
    {
        $this->sDisablePrefix = true;
        return $this;
    }

    public function table(string $name):self
    {
        $this->sTabelas[] = (empty($this->sPrefix)) ? $name : $this->sPrefix . $name;
        return $this;
    }

    public function whereColumn(string $column1, string $column2):self
    {
        if (empty($this->sWhere)) {
            if ($this->sDisablePrefix || empty($this->sPrefix)) {
                $this->sWhere[] = $column1 . '=' . $column2;
            } else {
                $this->sWhere[] = $this->sPrefix . $column1 . '=' . $this->sPrefix . $column2;
            }
        } else {
            if ($this->sDisablePrefix || empty($this->sPrefix)) {
                $this->sWhere[] = $this->sAndOr . $column1 . '=' . $this->sPrefix . $column2;
            } else {
                $this->sWhere[] = $this->sAndOr . $this->sPrefix . $column1 . '=' . $this->sPrefix . $column2;
            }
        }

        $this->sAndOr = ' AND ';
        $this->sDisablePrefix = false;

        return $this;
    }

    public function where(string $name, string $value = '?'):self
    {
        $txtAspas = "'";
        $txtIgual = '=';

        if ($this->sSemAspas || is_int($value) | $value == '?') {
            $txtAspas = '';
        }

        if ($this->sSemIgual) {
            $txtIgual = '';
        }

        if (empty($this->sWhere)) {
            if ($this->sDisablePrefix || empty($this->sPrefix)) {
                $this->sWhere[] = $name . $txtIgual . $txtAspas . $value . $txtAspas;
            } else {
                $this->sWhere[] = $this->sPrefix . $name . $txtIgual . $txtAspas . $value . $txtAspas;
            }
        } else {
            if ($this->sDisablePrefix || empty($this->sPrefix)) {
                $this->sWhere[] = $this->sAndOr . $name . $txtIgual . $txtAspas . $value . $txtAspas;
            } else {
                $this->sWhere[] = $this->sAndOr . $this->sPrefix . $name . $txtIgual . $txtAspas . $value . $txtAspas;
            }
        }

        $this->sAndOr = ' AND ';
        $this->sSemAspas = false;
        $this->sSemIgual = false;
        $this->sDisablePrefix = false;

        return $this;
    }

    public function semAspas():self
    {
        $this->sSemAspas = true;
        return $this;
    }

    public function semIgual():self
    {
        $this->sSemIgual = true;
        return $this;
    }

    public function and():self
    {
        $this->sAndOr = ' AND ';
        return $this;
    }

    public function or():self
    {
        $this->sAndOr = ' OR ';
        return $this;
    }

    public function andNot():self
    {
        $this->sAndOr = ' AND NOT ';
        return $this;
    }

    public function orNot():self
    {
        $this->sAndOr = ' OR NOT ';
        return $this;
    }

    public function whereCustom(string $sql):self
    {
        $this->sWhere[] = $sql;
        return $this;
    }

    public function orderby(string $name, bool $crescent = true):self
    {
        $this->sOrderBy[] = ($crescent) ? "$name ASC" : "$name DESC";
        return $this;
    }

    public function limit(int $page, int $registermax):self
    {
        $this->sLimit = sprintf('%s,%s', $page, $registermax);
        return $this;
    }

    public function prepared(string $value, string $type = 's'):self
    {
        $this->sPreparado[] = [$type, $value];
        return $this;
    }

    protected function getTable():string
    {
        return (count($this->sTabelas) > 1) ? implode('', $this->sTabelas) : $this->sTabelas[0];
    }

    protected function getWhere(): string
    {
        $txt = '';
        if (!empty($this->sWhere)) {
            $txt = ' WHERE ' . implode('', $this->sWhere);
            $txt = rtrim($txt, ' AND ');
            $txt = rtrim($txt, ' OR ');
            $txt = rtrim($txt, ' ');
        }

        return $txt;
    }

    protected function getOrderBy(): string
    {
        return (empty($this->sOrderBy)) ? '' : ' ORDER BY ' . implode(', ', $this->sOrderBy);
    }

    protected function getLimit(): string
    {
        return (empty($this->sLimit)) ? '' : ' LIMIT ' . $this->sLimit;
    }

    public function close():void
    {
        if (empty($this->sPreparado)) {
            if ($this->sFechaResult) {
                mysqli_free_result($this->sResult);
            }
        } else {
            $this->sQuery = null;
            mysqli_stmt_free_result($this->sResult);
        }

        mysqli_close($this->sConecta);
    }
}
