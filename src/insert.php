<?php
// Copyright (c) 2025-2026 Murilo Gomes <profmugomes.com.br>. All Rights Reserved. (https://profmugomes.com.br)

// Licensed under the PolyForm Perimeter License 1.0.1.
// See LICENSE.md for details.

declare(strict_types=1);

namespace MiPhantDB;

class insert extends database
{
    private array $sInsert = [];

    public function add(string $name, string $value = '?'):self
    {
        $this->sInsert[] = [
            'coluna' => $name,
            'valor' => $value
        ];
        return $this;
    }

    public function insert():self
    {
        try {
            $colunas = '';
            $valores = '';

            foreach ($this->sInsert as $row) {
                $colunas .= $row['coluna'] . ',';
                $valores .= (empty($this->sPreparado)) ? sprintf("'%s',", $row['valor']) : sprintf('%s,', $row['valor']);
            }
            
            $colunas = rtrim($colunas, ',');
            $valores = rtrim($valores, ',');

            $txt = sprintf('INSERT INTO %s (%s) VALUES (%s)', $this->getTable(), $colunas, $valores);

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
            $this->sInsert = [];
            $this->sPreparado = [];
        } catch (\mysqli_sql_exception $ex) {
            error_log($ex->__toString());
        } finally {
            return $this;
        }
    }

    public function idinsert():string|int
    {
        return mysqli_insert_id($this->sConecta);
    }
}
