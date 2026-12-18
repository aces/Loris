<?php declare(strict_types=1);

require_once 'DataImporter.class.inc';

/**
 * {@inheritDoc}
 *
 * @license http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 */
class CandidateImporter extends DataImporter
{
    /**
     * SQL statements for importing candidate identifiers.
     *
     * @var string[]
     */
    private array $_identifierStatements = [];

    /**
     * {@inheritDoc}
     *
     * @param SplFileInfo $mappingFile A path to the CSV mapping file.
     * @param SplFileInfo $dataFile    A path to the CSV data file.
     *
     * @return void
     */
    public function __construct(SplFileInfo $mappingFile, SplFileInfo $dataFile)
    {
        $this->table = 'candidate';
        // Populate arrays with contents of CSV files.
        parent::__construct($mappingFile, $dataFile);
    }

    /**
     * {@inheritDoc}
     *
     * @return void
     */
    function calculateSharedCandidates(): void
    {
        // Filter out candidates present in data export but not included in the
        // mapping file. If the candidates are not present in the mapping file
        // that means that they are being deliberately excluded from import.
        foreach ($this->dataRows as $row) {
            $oldPSCID = $row[$this->dataHeaders[parent::OLD_PSCID]];
            if (!is_null($this->newPSCID($oldPSCID))) {
                $this->sharedCandidates[] = $oldPSCID;
            }
        }
    }

    /**
     * {@inheritDoc}
     *
     * @param string[] $row CSV data to be converted to an SQL statement.
     *
     * @return void
     */
    function buildSQLQuery(array $row): void
    {
        $data = $row;
        // Discard the PSCID value in this CSV row. It is equal to the old
        // PSCID and only used for linking. It should not be included in the
        // UPDATE statement.
        unset($data['PSCID']);

        // Get the new PSCID value using the old PSCID found in the row.
        $newPSCID = $this->newPSCID(
            $row[$this->dataHeaders[parent::OLD_PSCID]]
        );

        $identifierData = [];

        foreach (['CandID', 'ExternalID'] as $identifier) {
            if (array_key_exists($identifier, $data)) {
                $identifierData[$identifier] = $data[$identifier];
                unset($data[$identifier]);
            }
        }

        $qualifiedData = [];
        foreach ($data as $column => $value) {
            $qualifiedData["c.$column"] = $value;
        }

        $pscidValue = "CONVERT(X'" . bin2hex($newPSCID) . "' USING utf8mb4)";

        if (!empty($qualifiedData)) {
            $this->UPDATEQueue[] = [
                'table'           => "candidate c
                JOIN candidate_identifier_types pt
                    ON pt.Name = 'PSCID'
                JOIN candidate_identifiers pscid
                    ON pscid.CandidateID = c.ID
                    AND pscid.CandidateIdentifierTypeID
                        = pt.CandidateIdentifierTypeID",
                'data'            => $qualifiedData,
                'where'           => [],
                'whereExpression' => "pscid.Value = $pscidValue",
            ];
        }

        foreach ($identifierData as $identifier => $value) {
            $joins = <<<SQL
JOIN candidate_identifier_types ct
    ON ct.CandidateIdentifierTypeID = ci.CandidateIdentifierTypeID
JOIN candidate_identifiers pscid
    ON pscid.CandidateID = ci.CandidateID
JOIN candidate_identifier_types pt
    ON pt.CandidateIdentifierTypeID = pscid.CandidateIdentifierTypeID
SQL;

            $where = <<<SQL
WHERE ct.Name = '$identifier'
    AND pt.Name = 'PSCID'
    AND pscid.Value = $pscidValue
SQL;

            if ($identifier === 'ExternalID' && $value === 'NULL') {
                $this->_identifierStatements[] = <<<SQL
DELETE ci FROM candidate_identifiers ci
$joins
$where;

SQL;
                continue;
            }

            $identifierValue = $value === 'NULL'
                ? 'NULL'
                : "CONVERT(X'" . bin2hex($value) . "' USING utf8mb4)";

            $this->_identifierStatements[] = <<<SQL
UPDATE candidate_identifiers ci
$joins
SET ci.Value = $identifierValue
$where;

SQL;

            if ($identifier === 'ExternalID') {
                $this->_identifierStatements[] = <<<SQL
INSERT INTO candidate_identifiers
    (CandidateID, CandidateIdentifierTypeID, Value)
SELECT DISTINCT pscid.CandidateID, ct.CandidateIdentifierTypeID,
    $identifierValue
FROM candidate_identifiers pscid
JOIN candidate_identifier_types pt
    ON pt.CandidateIdentifierTypeID = pscid.CandidateIdentifierTypeID
JOIN candidate_identifier_types ct
    ON ct.Name = 'ExternalID'
WHERE pt.Name = 'PSCID'
    AND pscid.Value = $pscidValue
    AND NOT EXISTS (
        SELECT 1 FROM candidate_identifiers ci
        WHERE ci.CandidateID = pscid.CandidateID
            AND ci.CandidateIdentifierTypeID = ct.CandidateIdentifierTypeID
    );

SQL;
            }
        }
    }

    /**
     * {@inheritDoc}
     *
     * @return string
     */
    public function report(): string
    {
        return parent::report()
            . "\n"
            . implode("\n", $this->_identifierStatements);
    }
}
