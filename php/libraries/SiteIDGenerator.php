<?php declare(strict_types=1);

/**
 * This file contains a class used to generate SiteIDs i.e. both PSCIDs and
 * ExternalIDs.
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
 * This class is responsible for extracting configuration settings relating to
 * generation of SiteIDs and validates these values.
 *
 * @category Main
 * @package  LORIS
 * @author   John Saigle <john.saigle@mcin.ca>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://www.github.com/aces/Loris/
 */
class SiteIDGenerator extends IdentifierGenerator
{

    /**
     * Either 'PSCID' or 'ExternalID'
     *
     * @var string
     */
    protected $kind;

    /**
     * Creates a new instance of a SiteIDGenerator to create either PSCIDs or
     * ExternalIDs. Relevant properties are extracted from the database
     *
     * @param string $siteAlias    To be appended to the ID value. Usually an
     *                             abbreviation for the name of a site.
     * @param string $projectAlias To be appended to the ID value. Usually an
     *                             abbreviation for the name of a project.
     *
     * @return void
     */
    public function __construct(string $siteAlias, string $projectAlias)
    {
        $db = \NDB_Factory::singleton()->database();

        $controller     = new \LORIS\IdentifierTypeController($db);
        $identifierType = $controller->getIdentifierTypeFromName(
            $this->kind
        );

        if (!$identifierType->autoGenerate) {
            throw new \ConfigurationException(
                'Generation method must be either `sequential` or `random`.'
            );
        }

        $this->siteAlias    = $siteAlias;
        $this->projectAlias = $projectAlias;

        $this->initializeFromFormat($identifierType->format);
        $this->validate();
    }

    /**
     * Throws an exception if values extracted from the configuration settings
     * are not well-formed.
     *
     * @throws \DomainException
     *
     * @return void
     */
    protected function validate(): void
    {
        if (empty($this->generationMethod)
            || empty($this->length)
            || empty($this->alphabet)
            || $this->minValue === ''
            || $this->maxValue === ''
            || empty($this->prefix)
        ) {
            throw new \DomainException(
                'Values not configured properly for ' . get_class($this) . '. '
                . 'Please correct the identifier format.'
                . "Length: `{$this->length}`\n"
                . "Alphabet: `" . implode($this->alphabet) . "`\n"
                . "Min: `{$this->minValue}`\n"
                . "Max: `{$this->maxValue}`\n"
                . "Length: `{$this->prefix}`\n"
                . "Generation: `{$this->generationMethod}`\n"
            );
        }
    }

    /**
     * Generates a new ID for use in the rest of LORIS.
     * This function should be updated to use PSCID and ExternalID classes when
     * they are created. See CandIDGenerator for an example.
     *
     * @return string
     */
    public function generate()
    {
        return $this->createNewID();
    }

    /**
     * {@inheritDoc}
     *
     * Get all existing IDs for a given site. The prefix will be stripped from
     * the IDs as the calling code will be interested in and aware of the Site
     * corresponding to the prefix. Returning the bare IDs allows for easier
     * processing.
     *
     * When using the 'numeric' generation method, IDs of a different alphabet,
     * such as 'alphanumeric', should be filtered out to prevent string
     * comparison confusion. For example if the database contains an
     * alphabetical ID, these will be considered greater than the upper bound
     * of a numerical ID (PHP says 'AAA' > '999').
     * This will result in a RANGE_FULL error if the values are not filtered.
     *
     * @return string[] The IDs retrieved from the database with the prefix
     *                      stripped. E.g. MON1234 becomes 1234.
     */
    protected function getExistingIDs(): array
    {
        if (!in_array($this->kind, ['PSCID', 'ExternalID'], true)) {
            throw new \ConfigurationException(
                'Invalid identifier type.'
            );
        }

        $ids = \NDB_Factory::singleton()->database()->pselectCol(
            "SELECT SUBSTRING($this->kind, LENGTH(:prefix) + 1)
             FROM candidate
             WHERE {$this->kind} LIKE :pattern",
            [
                'prefix'  => $this->prefix,
                'pattern' => $this->prefix . '%',
            ]
        );

        if (empty($ids)) {
            return [];
        }

        // Filter out non-numeric ids if using a numeric alphabet.
        if (empty(array_diff($this->alphabet, range('0', '9')))) {
            return array_filter($ids, 'is_numeric');
        }
        return $ids;
    }
}
