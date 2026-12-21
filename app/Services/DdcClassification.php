<?php

namespace App\Services;

class DdcClassification
{
    public function normalize(?string $classification, ?string $callNumber = null): ?string
    {
        $raw = $this->prefix($classification);
        $call = $this->prefix($callNumber);

        if ($this->isValid($raw)) {
            return $raw;
        }

        if ($this->isValid($call)) {
            return $call;
        }

        if ($raw === null || ! preg_match('/^\d+(?:\.+\d+)*$/', $raw)) {
            return null;
        }

        $parts = explode('.', $raw);
        if (strlen($parts[0]) < 3 && count($parts) <= 2) {
            $code = str_pad($parts[0], 3, '0', STR_PAD_LEFT).(isset($parts[1]) ? '.'.$parts[1] : '');
        } else {
            $digits = str_replace('.', '', $raw);
            $code = substr($digits, 0, 3).(strlen($digits) > 3 ? '.'.substr($digits, 3) : '');
        }

        return $this->isValid($code) ? $code : null;
    }

    public function isValid(?string $code): bool
    {
        return $code !== null && strlen($code) <= 20
            && preg_match('/^(?:\d{3}(?:\.\d+)?|2X[0-9A-Z]?(?:\.\d+)*)$/D', $code) === 1;
    }

    public function classCode(?string $classification): string
    {
        return $this->isValid($classification) ? $this->category($classification) : 'UNK';
    }

    public function category(?string $classification): string
    {
        if ($classification !== null && str_starts_with($classification, '2X')) {
            return '200';
        }

        return $classification !== null && $classification !== '' && ctype_digit($classification[0]) ? $classification[0].'00' : '000';
    }

    private function prefix(?string $value): ?string
    {
        $value = strtoupper(trim((string) $value));
        $value = preg_replace('/^(?:R|REF)(?:\s+|\/\s*)/', '', $value) ?? $value;

        if (preg_match('/^(2X[0-9A-Z]?(?:\.\d+)*|[0-9.]+)(?=\s|\/|$|[A-Z]+\d*\/)/', $value, $matches) === 1) {
            return rtrim($matches[1], '.');
        }

        return null;
    }
}
