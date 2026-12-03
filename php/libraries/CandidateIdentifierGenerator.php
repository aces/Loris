<?php declare(strict_types=1);

/**
 * Generates candidate identifiers from identifier type configuration.
 *
 * PHP Version 8
 *
 * @category Main
 * @package  CandidateIdentifiers
 * @author   Jad El Hachem <jad.elhachem@mcgill.ca>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://www.github.com/aces/Loris/
 */

use LORIS\IdentifierType;

/**
 * Generates candidate identifiers using an IdentifierType.
 *
 * @category Main
 * @package  CandidateIdentifiers
 * @author   Jad El Hachem <jad.elhachem@mcgill.ca>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://www.github.com/aces/Loris/
 */
class CandidateIdentifierGenerator extends IdentifierGenerator
{
    /**
     * Constructor for CandidateIdentifierGenerator.
     *
     * @param Database       $database       Database connection
     * @param IdentifierType $identifierType Identifier type configuration
     * @param string         $siteAlias      Candidate site alias
     * @param string         $projectAlias   Candidate project alias
     */
    public function __construct(
        private readonly Database $database,
        private readonly IdentifierType $identifierType,
        string $siteAlias,
        string $projectAlias,
    ) {
        $this->siteAlias    = $siteAlias;
        $this->projectAlias = $projectAlias;

        try {
            $this->initializeFromFormat($this->identifierType->format);
        } catch (\ConfigurationException $e) {
            throw new \ConfigurationException(
                'Invalid generation template for identifier type '
                    . $this->identifierType->name . ': ' . $e->getMessage()
            );
        }
    }

    /**
     * Generates a new candidate identifier
     *
     * @return string
     */
    public function generate(): string
    {
        return $this->createNewID();
    }

    /**
     * Gets existing values for this identifier type
     *
     * @return string[]
     */
    protected function getExistingIDs(): array
    {
        if ($this->identifierType->candidateIdentifierTypeID === null) {
            throw new \LogicException(
                'Identifier type must be persisted before generating identifiers'
            );
        }

        $ids = $this->database->pselectCol(
            "SELECT SUBSTRING(Value, LENGTH(:prefix) + 1)
         FROM candidate_identifiers
         WHERE CandidateIdentifierTypeID = :typeID
           AND Value LIKE CONCAT(:prefix, '%')
         FOR UPDATE",
            [
                'typeID' => $this->identifierType->candidateIdentifierTypeID,
                'prefix' => $this->prefix,
            ]
        );

        if (empty(array_diff($this->alphabet, range('0', '9')))) {
            return array_filter($ids, 'is_numeric');
        }

        return $ids;
    }
}
