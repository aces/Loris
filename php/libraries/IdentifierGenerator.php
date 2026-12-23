<?php declare(strict_types=1);

/**
 * This file contains a class to act as a generic way to generate the various
 * LORIS identifiers used in the codebase (CandID, PSCID, ExternalID). It
 * handles the creation and validation of new IDs using various generation
 * methods.
 *
 * PHP Version 8
 *
 * @category Main
 * @package  LORIS
 * @author   John Saigle <john.saigle@mcin.ca>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://www.github.com/aces/Loris/
 */
/**
 * This class serves as a generic parent for identifier generators.
 *
 * PHP Version 8
 *
 * @category Main
 * @package  LORIS
 * @author   John Saigle <john.saigle@mcin.ca>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://www.github.com/aces/Loris/
 */
abstract class IdentifierGenerator
{
    private const RANGE_FULL = 'Cannot create new identifier because all'
        . ' valid identifiers are in use!';
    /**
     * How the ID will be generated. 'sequential' or 'random'.
     *
     * @var string
     */
    protected $generationMethod;
    /**
     * An array of all the valid characters that can be used in the ID.
     *
     * @var array<int,float|int|string> This is derived from the return type of PHP's
     *                              range() which is used to generate the alphabet.
     */
    protected $alphabet = [];

    /**
     * Character used to pad identifiers to their configured length.
     *
     * @var string|null
     */
    protected ?string $padding = null;

    /**
     * The length of the "suffix" portion of the ID.
     * e.g. for an ID `MON1234` with prefix `MON`, the suffix is length 4.
     *
     * @var int
     */
    protected $length;
    /**
     * The minimum valid value for the suffix portion of the ID. Must be composed
     * of characters from $alphabet.
     *
     * @var string
     */
    protected $minValue;
    /**
     * The maximum valid value for the suffix portion of the ID. Must be composed
     * of characters from $alphabet.
     *
     * @var string
     */
    protected $maxValue;
    /**
     * The first part of the ID.
     * e.g. for an ID `MON1234` the prefix is MON (example short name for
     * 'Montreal').
     *
     * @var string
     */
    protected $prefix;
    /**
     * A short name for a Site.
     *
     * @var string
     */
    protected $siteAlias = '';
    /**
     * A short name for a Project.
     *
     * @var string
     */
    protected $projectAlias = '';

    /**
     * Initializes generation settings from an identifier format.
     *
     * @param string $structure The identifier format
     *
     * @return void
     */
    protected function initializeFromFormat(string $structure): void
    {
        $settings = \LORIS\IdentifierFormat::parseGeneration($structure);

        $this->generationMethod = $settings['generation'];
        $this->length           = $settings['length'];
        $this->alphabet         = $settings['alphabet'];
        $this->padding          = $settings['padding'];
        $this->minValue         = $settings['min'];
        $this->maxValue         = $settings['max'];

        $this->prefix = str_ireplace(
            ['{SITE:ALIAS}', '{PROJECT:ALIAS}'],
            [$this->siteAlias, $this->projectAlias],
            $settings['prefix']
        );

        $this->validateNumericRange();
    }

    /**
     * Generates a new unused identifier to represent a Candidate in LORIS.
     *
     * @return string The new identifier
     */
    protected function createNewID(): string
    {
        $this->validateNumericRange();

        if ($this->alphabet === range('0', '9')) {
            return $this->prefix . $this->_generateNumericID();
        }

        $this->checkIDRangeFull();

        $id = '';
        switch ($this->generationMethod) {
        case 'sequential':
            $id = $this->padID($this->generateSequentialID());
            break;
        case 'random':
            $id = $this->padID($this->generateRandomID());
            // If the Random ID is already in use or is outside of the range
            // defined by minValue and maxValue, increment it by using the
            // generateSequentialID function with the previous ID as a starting
            // point.
            if (in_array($id, $this->getExistingIDs(), true)
                || strcmp(strval($id), strval($this->minValue)) < 0
                || strcmp(strval($id), strval($this->maxValue)) > 0
            ) {
                $id = $this->generateSequentialID($id);
            }
            break;
        }

        return $this->prefix . $id;
    }

    /**
     * Retrieves existing identifiers and their numeric values.
     *
     * @return array<string|int, int>
     */
    private function _getExistingNumericIDs(): array
    {
        $existing = [];

        foreach ($this->getExistingIDs() as $id) {
            $id = strval($id);

            if (!ctype_digit($id)) {
                continue;
            }

            $values = \LORIS\IdentifierFormat::unpaddedValues(
                $id,
                $this->padding
            );

            foreach (array_reverse($values) as $value) {
                $value = ltrim($value, '0') ?: '0';

                if ($this->padID($value) === $id
                    && \LORIS\IdentifierFormat::compareValues(
                        $value,
                        $this->minValue,
                        'numeric'
                    ) >= 0
                    && \LORIS\IdentifierFormat::compareValues(
                        $value,
                        $this->maxValue,
                        'numeric'
                    ) <= 0
                ) {
                    $existing[$id] = intval($value);
                    break;
                }
            }
        }

        return $existing;
    }

    /**
     * Generates a numeric identifier within the configured range.
     *
     * @return string
     */
    private function _generateNumericID(): string
    {
        $min      = intval($this->minValue);
        $max      = intval($this->maxValue);
        $existing = $this->_getExistingNumericIDs();
        $next     = $min;

        if (count($existing) > $max - $min) {
            throw new \LorisException(self::RANGE_FULL);
        }

        if ($this->generationMethod === 'sequential') {
            if ($existing !== []) {
                $last = max($existing);

                if ($last === $max) {
                    throw new \LorisException(self::RANGE_FULL);
                }

                $next = $last + 1;
            }
        } elseif ($this->generationMethod === 'random') {
            for ($attempt = 0; $attempt < 32; $attempt++) {
                $id = $this->padID(strval(random_int($min, $max)));

                if (!isset($existing[$id])) {
                    return $id;
                }
            }
        }

        while (true) {
            $id = $this->padID(strval($next));

            if (!isset($existing[$id])) {
                return $id;
            }

            if ($next === $max) {
                throw new \LorisException(self::RANGE_FULL);
            }

            $next++;
        }
    }

    /**
     * Creates a new ID representing the next ID in a given sequence as defined
     * by configuration settings. By default this function will increment the
     * value of the largest existing ID in the database. If $id is passed,
     * the new ID will be an incremented value of that parameter.
     *
     * @param string $id An existing ID. This function will increment based on
     *                   this value if present.
     *
     * @return string The new ID.
     */
    protected function generateSequentialID(string $id = ''): string
    {
        // If this is the first ID ever created, return the minimum value.
        if (count($this->getExistingIDs()) < 1) {
            if (!is_int($this->length)) {
                throw new Exception(
                    "minimum ID length not configured in project/config.xml"
                );
            }
            return $this->padID(strval($this->minValue));
        }
        // Create the new ID by incrementing the value of the $id parameter OR
        // by incrementing the highest existing ID.
        $newID = !empty($id) ? $id : max($this->getExistingIDs());

        // Increment newID until we find an unused value within the boundaries
        // of $min and $max.
        do {
            $newID++;

            // Check that it is possible to create a new ID.
            $this->checkIDRangeFull();

            // If the $newID generated is greater than or equal to the max
            // value, then all possible IDs have been exhausted (since IDs
            // cannot be re-used without causing ambiguity in the data).
            if (strcmp(strval($newID), strval($this->maxValue)) >= 0) {
                throw new \LorisException(self::RANGE_FULL);
            }

            // Make sure $newID is greater than or equal to minimum and less
            // than or equal to maximum.
            if (strcmp(strval($newID), strval($this->minValue)) < 0) {
                // If newID is less than the minimum, increment again.
                continue;
            }
        } while (
            in_array(
                $this->padID(strval($newID)),
                $this->getExistingIDs(),
                true
            )
        );

        return $this->padID(strval($newID));
    }

    /**
     * Generates a new random string using the IdentifierGenerator's alphabet
     * and length variables.
     *
     * @return string The new ID.
     */
    protected function generateRandomID(): string
    {
        // Check that it is possible to create a new ID.
        $this->checkIDRangeFull();

        $id = '';
        assert(count($this->alphabet) >= 1);
        while (strlen($id) < $this->length) {
            $id .= $this->alphabet[random_int(0, count($this->alphabet) - 1)];
        }
        return strval($id);
    }

    /**
     * Queries the database for existing IDs.
     *
     * @return string[] The IDs retrieved from the database.
     */
    abstract protected function getExistingIDs(): array;

    /**
     * Ensure that an ID is the correct length by prepending the configured
     * padding character if the ID's length is shorter than it should be.
     *
     * @param string $id The ID to pad.
     *
     * @return string The ID padded to the correct length.
     */
    protected function padID(string $id): string
    {
        if ($this->padding === null) {
            return $id;
        }

        return str_pad(
            $id,
            $this->length,
            $this->padding,
            STR_PAD_LEFT
        );
    }

    /**
     * Validates the configured range for numeric identifiers.
     *
     * @return void
     *
     * @throws \ConfigurationException
     */
    protected function validateNumericRange(): void
    {
        if ($this->alphabet !== range('0', '9')) {
            return;
        }

        if (!ctype_digit($this->minValue)
            || !ctype_digit($this->maxValue)
            || strlen($this->minValue) > $this->length
            || strlen($this->maxValue) > $this->length
            || $this->minValue > PHP_INT_MAX
            || $this->maxValue > PHP_INT_MAX
            || intval($this->minValue) > intval($this->maxValue)
        ) {
            throw new \ConfigurationException(
                'Invalid numeric identifier range.'
            );
        }
    }

    /**
     * Check that the number of existing IDs does not exceed the range of
     * possible values (given by the size of the alphabet to the power of
     * number of characters in the ID).
     *
     * @throws \LorisException
     *
     * @return void
     */
    protected function checkIDRangeFull(): void
    {
        if ($this->alphabet === range('0', '9')) {
            $min = intval($this->minValue);
            $max = intval($this->maxValue);

            if (count($this->_getExistingNumericIDs()) > $max - $min) {
                throw new \LorisException(self::RANGE_FULL);
            }

            return;
        }
        // Check that the number of existing IDs does not exceed the range of
        // possible values (given by the size of the alphabet to the power of
        // number of characters in the ID).
        $sizeOfIDSpace = count($this->alphabet) ** $this->length;
        if (count($this->getExistingIDs()) >= $sizeOfIDSpace) {
            throw new \LorisException(self::RANGE_FULL);
        }
    }
}
