<?php

namespace Utilities;

class CaseFixer
{
    public static function fix(string $name)
    {
        // A list of properly cased parts
        $CASED = [
            "O'", "l'", "d'", 'St.', 'Mc', 'the', 'van', 'het', 'in', "'t", 'ten',
            'den', 'von', 'und', 'der', 'de', 'da', 'of', 'and', 'the', 'PO'
        ];

        // Trim whitespace sequences to one space, append space to properly chunk
        $name = preg_replace('/\s+/', ' ', $name) . ' ';

        // Break name up into parts split by name separators
        $parts = preg_split('/( |-|O\'|l\'|d\'|St\\.|Mc)/i', $name, -1, PREG_SPLIT_DELIM_CAPTURE);

        // Chunk parts, use $CASED or uppercase first, remove unfinished chunks
        $parts = array_chunk($parts, 2);
        $parts = array_filter($parts, function ($part) {
            return sizeof($part) == 2;
        });
        $parts = array_map(function ($part) use ($CASED) {
            // Extract to name and separator part
            list($name, $separator) = $part;

            // Use specified case for separator if set
            $cased = current(array_filter($CASED, function ($i) use ($separator) {
                return strcasecmp($i, $separator) == 0;
            }));
            $separator = $cased ? $cased : $separator;

            // Choose specified part case, or uppercase first as default
            $cased = current(array_filter($CASED, function ($i) use ($name) {
                return strcasecmp($i, $name) == 0;
            }));
            return [$cased ? $cased : ucfirst(strtolower($name)), $separator];
        }, $parts);
        $parts = array_map(function ($part) {
            return implode($part);
        }, $parts);
        $name = implode($parts);

        // Trim and return normalized name
        return trim($name);
    }
}
