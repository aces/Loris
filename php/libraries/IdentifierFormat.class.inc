<?php declare(strict_types=1);

/**
 * Parser for candidate identifier formats.
 *
 * PHP Version 8
 *
 * @category Main
 * @package  LORIS
 * @author   Jad El Hachem <jad.elhachem@mcgill.ca>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://github.com/aces/Loris
 */

namespace LORIS;

/**
 * Shared parser for identifier generation and validation.
 *
 * @category Main
 * @package  LORIS
 * @author   Jad El Hachem <jad.elhachem@mcgill.ca>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://github.com/aces/Loris
 */
class IdentifierFormat
{
    /**
     * Parses the settings of a generation token.
     *
     * @param string $structure The identifier format
     *
     * @return array The parsed generation settings
     */
    public static function parseGeneration(string $structure): array
    {
        if (preg_match(
            '/\{(SEQUENCE|RANDOM):(\d+)([^{}]*)\}\z/i',
            $structure,
            $matches,
            PREG_OFFSET_CAPTURE
        ) !== 1
        ) {
            throw new \ConfigurationException(
                'Invalid identifier generation template.'
            );
        }

        $prefix = substr($structure, 0, $matches[0][1]);

        $remainingPrefix = str_ireplace(
            ['{SITE:ALIAS}', '{PROJECT:ALIAS}'],
            '',
            $prefix
        );

        if (str_contains($remainingPrefix, '{')
            || str_contains($remainingPrefix, '}')
        ) {
            throw new \ConfigurationException(
                'Unsupported token in identifier prefix.'
            );
        }

        $length = intval($matches[2][0]);

        if ($length < 1 || $length > 255) {
            throw new \ConfigurationException(
                'Invalid identifier length.'
            );
        }

        $options    = [];
        $rawOptions = $matches[3][0];

        if ($rawOptions !== '') {
            if (!str_starts_with($rawOptions, ',')) {
                throw new \ConfigurationException(
                    'Invalid identifier format options.'
                );
            }

            foreach (explode(',', substr($rawOptions, 1)) as $option) {
                $parts = explode(':', $option, 2);
                $key   = strtoupper($parts[0]);
                $value = $parts[1] ?? '';

                if (!in_array(
                    $key,
                    ['FORMAT', 'MIN', 'MAX', 'PADDING'],
                    true
                ) || isset($options[$key]) || $value === ''
                ) {
                    throw new \ConfigurationException(
                        "Invalid identifier format option: $option"
                    );
                }

                $options[$key] = $value;
            }
        }

        $format = strtolower($options['FORMAT'] ?? 'numeric');

        $alphabet = match ($format) {
            'numeric'      => range('0', '9'),
            'alpha'        => range('A', 'Z'),
            'alphanumeric' => array_merge(
                range('0', '9'),
                range('A', 'Z')
            ),
            default        => throw new \ConfigurationException(
                'Unsupported identifier format.'
            ),
        };

        $padding = $options['PADDING'] ?? null;

        if ($padding !== null
            && !in_array($padding, array_map('strval', $alphabet), true)
        ) {
            throw new \ConfigurationException(
                'Padding character must be part of the configured alphabet.'
            );
        }

        $min = $options['MIN']
            ?? str_repeat(strval($alphabet[0]), $length);

        $max = $options['MAX']
            ?? str_repeat(strval($alphabet[count($alphabet) - 1]), $length);

        $characters = implode('', $alphabet);

        if (strlen($min) > $length
            || strlen($max) > $length
            || strspn($min, $characters) !== strlen($min)
            || strspn($max, $characters) !== strlen($max)
            || self::compareValues($min, $max, $format) > 0
        ) {
            throw new \ConfigurationException(
                'Invalid identifier range.'
            );
        }

        return [
            'generation' => strtoupper($matches[1][0]) === 'SEQUENCE'
                ? 'sequential' : 'random',
            'prefix'     => $prefix,
            'length'     => $length,
            'format'     => $format,
            'alphabet'   => $alphabet,
            'padding'    => $padding,
            'min'        => $min,
            'max'        => $max,
            'options'    => $options,
        ];
    }

    /**
     * Parses an identifier format into literal and variable components.
     *
     * @param string      $structure    The identifier format
     * @param string|null $siteAlias    The site alias
     * @param string|null $projectAlias The project alias
     *
     * @return array
     */
    private static function _parse(
        string $structure,
        ?string $siteAlias = null,
        ?string $projectAlias = null
    ): array {
        if (preg_match('/\{(SEQUENCE|RANDOM):/i', $structure)) {
            $settings = self::parseGeneration($structure);

            $prefix = str_ireplace(
                ['{SITE:ALIAS}', '{PROJECT:ALIAS}'],
                [$siteAlias ?? '', $projectAlias ?? ''],
                $settings['prefix']
            );

            return [$prefix, $settings];
        }

        $parts = preg_split(
            '/(\{[^{}]*\})/',
            $structure,
            -1,
            PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY
        );

        $result = [];

        foreach ($parts as $part) {
            if (strtoupper($part) === '{SITE:ALIAS}') {
                $result[] = $siteAlias ?? '';
            } elseif (strtoupper($part) === '{PROJECT:ALIAS}') {
                $result[] = $projectAlias ?? '';
            } elseif (preg_match(
                '/^\{(NUMERIC|ALPHA|ALPHANUMERIC):(\d+)\}$/iD',
                $part,
                $matches
            ) === 1
            ) {
                $length = intval($matches[2]);

                if ($length < 1 || $length > 255) {
                    throw new \ConfigurationException(
                        'Invalid identifier length.'
                    );
                }

                $result[] = [
                    'format' => strtolower($matches[1]),
                    'length' => $length,
                    'raw'    => $part,
                ];
            } elseif (str_contains($part, '{')
                || str_contains($part, '}')
            ) {
                throw new \ConfigurationException(
                    "Unsupported identifier token: $part"
                );
            } else {
                $result[] = $part;
            }
        }

        return $result;
    }

    /**
     * Converts an identifier format into a regular expression.
     *
     * @param string      $structure    The identifier format
     * @param string|null $siteAlias    The site alias
     * @param string|null $projectAlias The project alias
     *
     * @return string
     */
    public static function toPCRE(
        string $structure,
        ?string $siteAlias = null,
        ?string $projectAlias = null
    ): string {
        $regex = '';

        foreach (self::_parse($structure, $siteAlias, $projectAlias) as $part) {
            if (is_string($part)) {
                $regex .= preg_quote($part, '/');
                continue;
            }

            $characters = match ($part['format']) {
                'numeric'      => '[0-9]',
                'alpha'        => '[A-Z]',
                'alphanumeric' => '[0-9A-Z]',
                default        => throw new \ConfigurationException(
                    'Unsupported identifier format.'
                ),
            };

            $length = isset($part['generation'])
                && $part['padding'] === null
                ? '1,' . $part['length']
                : strval($part['length']);

            $regex .= $characters . '{' . $length . '}';
        }

        return '/^' . $regex . '$/i';
    }

    /**
     * Converts an identifier format into a human-readable pattern.
     *
     * @param string      $structure    The identifier format
     * @param string|null $siteAlias    The site alias
     * @param string|null $projectAlias The project alias
     *
     * @return string
     */
    public static function toPattern(
        string $structure,
        ?string $siteAlias = null,
        ?string $projectAlias = null
    ): string {
        $pattern     = '';
        $constraints = [];

        foreach (self::_parse($structure, $siteAlias, $projectAlias) as $part) {
            if (is_string($part)) {
                $pattern .= $part;
                continue;
            }

            if (!isset($part['generation'])) {
                $pattern .= $part['raw'];
                continue;
            }

            [$symbol, $description] = match ($part['format']) {
                'numeric'      => ['#', 'number (0-9)'],
                'alpha'        => ['A', 'letter (A-Z)'],
                'alphanumeric' => ['*', 'number (0-9) or letter (A-Z)'],
                default        => throw new \ConfigurationException(
                    'Unsupported identifier format.'
                ),
            };

            $length = $part['length'];
            $min    = $part['options']['MIN'] ?? null;
            $max    = $part['options']['MAX'] ?? null;

            if ($min !== null && $max !== null) {
                $constraints[] = "The value must be between $min and $max.";
            } elseif ($min !== null) {
                $constraints[] = "The value must be at least $min.";
            } elseif ($max !== null) {
                $constraints[] = "The value must be at most $max.";
            }

            if ($part['padding'] === null) {
                $pattern      .= $symbol;
                $constraints[]
                    = "The length must be between 1 and $length characters.";
            } else {
                $pattern .= str_repeat($symbol, $length);
            }

            $pattern .= ", where $symbol represents a $description.";
        }

        if ($constraints !== []) {
            $pattern .= ' ' . implode(' ', $constraints);
        }

        return $pattern;
    }

    /**
     * Compares identifier values according to their alphabet.
     *
     * @param string $left   The first value
     * @param string $right  The second value
     * @param string $format The identifier format
     *
     * @return int
     */
    public static function compareValues(
        string $left,
        string $right,
        string $format
    ): int {
        if ($format === 'numeric') {
            $left  = ltrim($left, '0') ?: '0';
            $right = ltrim($right, '0') ?: '0';

            return (strlen($left) <=> strlen($right))
                ?: strcmp($left, $right);
        }

        return strcasecmp($left, $right);
    }

    /**
     * Returns possible values before padding was applied.
     *
     * @param string      $value   The identifier value
     * @param string|null $padding The configured padding character
     *
     * @return string[]
     */
    public static function unpaddedValues(
        string $value,
        ?string $padding
    ): array {
        $values = [$value];

        while ($padding !== null
            && strlen($value) > 1
            && strncasecmp($value, $padding, 1) === 0
        ) {
            $value    = substr($value, 1);
            $values[] = $value;
        }

        return $values;
    }

    /**
     * Validates an identifier against its format and range.
     *
     * @param string      $structure    The identifier format
     * @param string      $value        The identifier value
     * @param string|null $siteAlias    The site alias
     * @param string|null $projectAlias The project alias
     *
     * @return bool
     */
    public static function matches(
        string $structure,
        string $value,
        ?string $siteAlias = null,
        ?string $projectAlias = null
    ): bool {
        $regex = self::toPCRE($structure, $siteAlias, $projectAlias);

        if (preg_match($regex, $value, $matches) !== 1
            || $matches[0] !== $value
        ) {
            return false;
        }

        $parts    = self::_parse($structure, $siteAlias, $projectAlias);
        $settings = end($parts);

        if (!is_array($settings) || !isset($settings['generation'])) {
            return true;
        }

        $suffix = substr($value, strlen($parts[0]));
        $min    = $settings['options']['MIN'] ?? null;
        $max    = $settings['options']['MAX'] ?? null;

        foreach (self::unpaddedValues($suffix, $settings['padding']) as $id) {
            if (($min === null
                || self::compareValues($id, $min, $settings['format']) >= 0)
                && ($max === null
                || self::compareValues($id, $max, $settings['format']) <= 0)
            ) {
                return true;
            }
        }

        return false;
    }
}
