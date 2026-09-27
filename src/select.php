<?php
// Copyright (c) 2025-2026 Murilo Gomes <profmugomes.com.br>. All Rights Reserved. (https://profmugomes.com.br)

// Licensed under the PolyForm Perimeter License 1.0.1.
// See LICENSE.md for details.

declare(strict_types=1);

namespace MiPhantDB;

class select extends database
{
    private bool $sDesativarSQLCache = false;
    private array $sColunas = [];

    private array $sRows = [];

    public function disableSQLCache():self
    {
        $this->sDesativarSQLCache = true;
        return $this;
    }

    public function innerJoin(string $name):self
    {
        if ($this->sDisablePrefix || empty($this->sPrefix)) {
            $this->sTabelas[] = ' INNER JOIN ' . $name;
        } else {
            $this->sTabelas[] = ' INNER JOIN ' . $this->sPrefix . $name;
        }
        $this->sDisablePrefix = false;
        return $this;
    }

    public function column(string $name, string $apelido = ''):self
    {
        if ($this->sDisablePrefix || empty($this->sPrefix)) {
            $this->sColunas[] = (empty($apelido)) ? $name : sprintf('%s AS %s', $name, $apelido);
        } else {
            $this->sColunas[] = (empty($apelido)) ? $this->sPrefix . $name : sprintf('%s AS %s', $this->sPrefix . $name, $apelido);
        }
        $this->sDisablePrefix = false;
        return $this;
    }

    private function getColunas():string
    {
        return implode(', ', $this->sColunas);
    }

    public function select():self
    {
        try {
            $txt = 'SELECT ';
            $txt .= ($this->sDesativarSQLCache) ? '' : 'SQL_CACHE ';
            $txt .= (empty($this->getColunas())) ? '* ' : sprintf('%s ', $this->getColunas());
            $txt .= 'FROM ' . $this->getTable();
            $txt .= $this->getWhere();
            $txt .= $this->getOrderBy();
            $txt .= $this->getLimit();

            if (empty($this->sPreparado)) {
                if ($this->sResult = mysqli_query($this->sConecta, $txt)) {
                    $this->sFechaResult = true;
                } else {
                    $this->sFechaResult = false;
                }
            } else {
                $sTipo = '';
                $sValores = [];
                foreach ($this->sPreparado as $row) {
                    $sTipo .= $row[0];
                    $sValores[] = $row[1];
                }

                if ($this->sResult = mysqli_prepare($this->sConecta, $txt)) {
                    mysqli_stmt_bind_param($this->sResult, $sTipo, ...$sValores);
                    mysqli_stmt_execute($this->sResult);
                }
            }
        } catch (\mysqli_sql_exception | \Exception $ex) {
            error_log($ex->__toString());
        } finally {
            return $this;
        }
    }

    public function execute():void
    {
        mysqli_stmt_execute($this->sResult);
    }

    public function count(): string|int
    {
        return (empty($this->sPreparado)) ? mysqli_num_rows($this->sResult) : mysqli_num_rows($this->sQuery);
    }

    public function getResult():void
    {
        $this->sQuery = mysqli_stmt_get_result($this->sResult);
    }

    public function fetchArray(int $mode = MYSQLI_ASSOC):array|false|null {
        return (empty($this->sPreparado)) ? mysqli_fetch_array($this->sResult, $mode) : mysqli_fetch_array($this->sQuery, $mode);
    }

    public function fetchAssoc():array|false|null {
        return (empty($this->sPreparado)) ? mysqli_fetch_assoc($this->sResult) : mysqli_fetch_assoc($this->sQuery);
    }

    public function fetchAll():array|false|null {
        return (empty($this->sPreparado)) ? mysqli_fetch_all($this->sResult, MYSQLI_ASSOC) : mysqli_fetch_all($this->sQuery, MYSQLI_ASSOC);
    }

    public function rows(array $rows):void
    {
        $this->sRows = $rows;
    }

    public function row(string $name): mixed
    {
        return empty($this->sRows[$name]) ? '' : $this->sRows[$name];
    }
}
