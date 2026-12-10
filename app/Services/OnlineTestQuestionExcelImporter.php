<?php

namespace App\Services;

use App\Models\OnlineTest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class OnlineTestQuestionExcelImporter
{
    public function import(OnlineTest $test, string $path): int
    {
        $rows = $this->rows($path);
        if ($rows === []) {
            throw ValidationException::withMessages([
                'fichier' => 'Le fichier Excel est vide.',
            ]);
        }

        $header = array_shift($rows);
        $columns = $this->columns($header);
        if (! isset($columns['question'])) {
            throw ValidationException::withMessages([
                'fichier' => 'Le fichier doit contenir une colonne « Question », et des colonnes Option A à Option E.',
            ]);
        }

        $position = (int) $test->questions()->max('position');
        $created = 0;

        DB::beginTransaction();
        try {
            $created = $this->createQuestions($test, $rows, $columns, $position);
            DB::commit();
        } catch (ValidationException $exception) {
            DB::rollBack();
            throw $exception;
        }

        return $created;
    }

    /**
     * @param  list<list<string>>  $rows
     * @param  array<string, int>  $columns
     */
    private function createQuestions(OnlineTest $test, array $rows, array $columns, int $position): int
    {
        $created = 0;

        foreach ($rows as $index => $row) {
            $enonce = trim((string) ($row[$columns['question']] ?? ''));
            if ($enonce === '') {
                continue;
            }

            $options = [];
            foreach (['a', 'b', 'c', 'd', 'e'] as $letter) {
                if (! isset($columns[$letter])) {
                    continue;
                }
                $option = trim((string) ($row[$columns[$letter]] ?? ''));
                if ($option !== '') {
                    $options[] = $option;
                }
            }

            if (count($options) < 2) {
                throw ValidationException::withMessages([
                    'fichier' => 'La ligne '.($index + 2).' (« '.$this->extrait($enonce).' ») doit avoir au moins 2 options.',
                ]);
            }

            $position++;
            $test->questions()->create([
                'enonce' => $enonce,
                'type' => 'qcm',
                'options' => $options,
                'bonne_reponse' => null,
                'points' => 1,
                'position' => $position,
            ]);
            $created++;
        }

        if ($created === 0) {
            throw ValidationException::withMessages([
                'fichier' => 'Aucune question à importer.',
            ]);
        }

        return $created;
    }

    /**
     * @param  list<string>  $header
     * @return array<string, int>
     */
    private function columns(array $header): array
    {
        $columns = [];
        foreach ($header as $index => $label) {
            $key = $this->headerKey($label);
            if ($key !== null) {
                $columns[$key] = $index;
            }
        }

        return $columns;
    }

    private function headerKey(string $label): ?string
    {
        $label = mb_strtolower(trim($label));
        $label = str_replace(['é', 'è', 'ê'], 'e', $label);

        if (in_array($label, ['question', 'enonce'], true)) {
            return 'question';
        }

        if (preg_match('/^option\s*([a-e])$/', $label, $match) === 1) {
            return $match[1];
        }

        return null;
    }

    /**
     * @return list<list<string>>
     */
    private function rows(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw ValidationException::withMessages([
                'fichier' => 'Le fichier Excel est illisible. Utilisez un fichier .xlsx.',
            ]);
        }

        $shared = $this->sharedStrings($zip->getFromName('xl/sharedStrings.xml') ?: '');
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml') ?: '';
        $zip->close();

        if ($sheet === '') {
            throw ValidationException::withMessages([
                'fichier' => 'La première feuille du fichier est vide.',
            ]);
        }

        $xml = simplexml_load_string($sheet);
        if ($xml === false) {
            throw ValidationException::withMessages([
                'fichier' => 'Le fichier Excel est illisible.',
            ]);
        }

        $ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $xml->registerXPathNamespace('m', $ns);
        $rows = [];
        foreach ($xml->xpath('//m:sheetData/m:row') ?: [] as $row) {
            $values = [];
            foreach ($row->children($ns) as $cell) {
                if ($cell->getName() !== 'c') {
                    continue;
                }
                $attributes = $cell->attributes();
                $ref = (string) ($attributes['r'] ?? '');
                $column = preg_replace('/\d+/', '', $ref) ?: '';
                $index = $column !== '' ? $this->columnIndex($column) : count($values);
                $values[$index] = $this->nombre($this->cellValue($cell, $ns, $shared));
            }
            if ($values === []) {
                continue;
            }
            $max = max(array_keys($values));
            $line = array_fill(0, $max + 1, '');
            foreach ($values as $index => $value) {
                $line[$index] = $value;
            }
            $rows[] = $line;
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    private function sharedStrings(string $xml): array
    {
        if ($xml === '') {
            return [];
        }

        $document = simplexml_load_string($xml);
        if ($document === false) {
            return [];
        }

        $ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $strings = [];
        foreach ($document->children($ns)->si as $item) {
            $strings[] = $this->texteXml($item, $ns);
        }

        return $strings;
    }

    /**
     * @param  list<string>  $shared
     */
    private function cellValue(\SimpleXMLElement $cell, string $ns, array $shared): string
    {
        $type = (string) ($cell->attributes()['t'] ?? '');

        if ($type === 'inlineStr') {
            $inline = $cell->children($ns)->is;

            return $inline === null ? '' : $this->texteXml($inline, $ns);
        }

        $raw = (string) $cell->children($ns)->v;

        return $type === 's' ? ($shared[(int) $raw] ?? '') : $raw;
    }

    private function texteXml(\SimpleXMLElement $node, string $ns): string
    {
        $text = '';
        foreach ($node->children($ns) as $child) {
            $text .= $child->getName() === 't' ? (string) $child : $this->texteXml($child, $ns);
        }

        return $text;
    }

    private function columnIndex(string $column): int
    {
        $index = 0;
        foreach (str_split(strtoupper($column)) as $letter) {
            $index = ($index * 26) + (ord($letter) - 64);
        }

        return $index - 1;
    }

    private function nombre(string $value): string
    {
        if ($value === '' || ! is_numeric($value)) {
            return $value;
        }

        $number = (float) $value;
        if (abs($number - round($number)) < 0.0000001) {
            return (string) (int) round($number);
        }

        return rtrim(rtrim(number_format($number, 6, '.', ''), '0'), '.');
    }

    private function extrait(string $enonce): string
    {
        return mb_strlen($enonce) > 60 ? mb_substr($enonce, 0, 59).'…' : $enonce;
    }
}
