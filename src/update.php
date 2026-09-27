<?php
// Copyright (c) 2025-2026 Murilo Gomes <profmugomes.com.br>. All Rights Reserved. (https://profmugomes.com.br)

// Licensed under the PolyForm Perimeter License 1.0.1.
// See LICENSE.md for details.

declare(strict_types=1);

namespace MiPhantDB;

class update extends database
{
    private array $sUpdate = [];

    public function add(string $name, string $value = '?'):self
    {
        $this->sUpdate[] = ['coluna' => $name, 'valor' => $value];
        return $this;
    }

    public function update():self {
        try {
            $valores = '';
            foreach ($this->sUpdate as $row) {
                if (empty($this->sPreparado)) {
                    $valores .= sprintf("%s='%s', ", $row['coluna'], $row['valor']);
                } else {
                    $valores .= sprintf('%s=%s, ', $row['coluna'], $row['valor']);
                }
            }

            $valores = rtrim($valores, ', ');

            $sql = $this->getWhere() . $this->getOrderBy() . $this->getLimit();

            $txt = sprintf('Update %s SET %s %s', $this->getTable(), $valores, $sql);

            if (empty($this->sPreparado)) {
                $this->sResult = mysqli_query($this->sConecta, $txt);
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

            $this->sFechaResult = false;
            $this->sUpdate = [];
            $this->sPreparado = [];
        } catch (\mysqli_sql_exception $ex) {
            error_log($ex->__toString());
        } finally {
            return $this;
        }
    }
}
