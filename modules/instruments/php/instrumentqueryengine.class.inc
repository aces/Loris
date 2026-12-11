<?php declare(strict_types=1);

namespace LORIS\instruments;
use \LORIS\Data\Scope;
use \LORIS\Data\Cardinality;

use \LORIS\Data\Types\Enumeration;
use LORIS\StudyEntities\Candidate\CandidateIdentifier;

/**
 * InstrumentQueryEngine implements a LORIS QueryEngine for querying
 * against instrument data from a LORIS instance.
 *
 * @license http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 */
class InstrumentQueryEngine implements \LORIS\Data\Query\QueryEngine
{
    protected $loris;

    /**
     * Cache of an instrument's visits for getVisitList
     */
    private $visitcache = [];

    /**
     * Constructor
     *
     * @param \LORIS\LorisInstance $loris The LORIS instance
     */
    public function __construct(\LORIS\LorisInstance $loris)
    {
        $this->loris = $loris;
    }

    /**
     * Return the data dictionary for all instruments installed on a LORIS
     * instance.
     *
     * @return \LORIS\Data\Dictionary\Category[]
     */
    public function getDataDictionary() : iterable
    {
        $DB = $this->loris->getDatabaseConnection();

        $rows = $DB->pselectCol("SELECT Test_name FROM test_names", []);

        // Instruments in the excluded_instruments config setting should
        // not be queryable through the data dictionary or DQT.
        $excluded = [];
        $config   = $this->loris->getConfiguration();
        $setting  = $config->getSetting('excluded_instruments');
        foreach ($setting as $instruments) {
            foreach (\Utility::asArray($instruments) as $instrument) {
                $excluded[$instrument] = $instrument;
            }
        }

        $dict = [];

        // Use the same option enums for all instruments
        $adminoptions     = new Enumeration('None', 'Partial', 'All');
        $dataentryoptions = new Enumeration('In Progress', 'Complete');
        $validityoptions  = new Enumeration('Questionable', 'Invalid', 'Valid');

        $cardinality = new Cardinality(Cardinality::SINGLE);
        $scope       = new Scope(Scope::SESSION);

        foreach ($rows as $testname) {
            if (isset($excluded[$testname])) {
                continue;
            }
            try {
                $inst = \NDB_BVL_Instrument::factory(
                    $this->loris,
                    $testname,
                    "",
                    "",
                );
                $cat  = new \LORIS\Data\Dictionary\Category(
                    $testname,
                    $inst->getFullName()
                );

                $fields = [
                    new DictionaryItem(
                        $inst->testName.'_Administration',
                        'Administration flag for ' . $inst->getFullName(),
                        $scope,
                        $adminoptions,
                        $cardinality,
                        'Administration',
                    ),
                    new DictionaryItem(
                        $inst->testName.'_Data_entry',
                        'Data entry status for ' . $inst->getFullName(),
                        $scope,
                        $dataentryoptions,
                        $cardinality,
                        'Data_entry',
                    ),
                ];
                if ($inst->ValidityEnabled) {
                            $fields[] =    new DictionaryItem(
                                $inst->testName.'_Validity',
                                'Test validity for ' . $inst->getFullName(),
                                $scope,
                                $validityoptions,
                                $cardinality,
                                'Validity',
                            );
                }
                $fields = array_merge($fields, $inst->getDataDictionary());
                $dict[] = $cat->withItems($fields);
            } catch (\LorisException $e) {
                error_log($e->getMessage());
            }
        }
        return $dict;
    }

    /**
     * {@inheritDoc}
     *
     * @param \LORIS\Data\Query\QueryTerm $term      The criteria being matched
     * @param ?array                      $visitlist The list of visits that must
     *                                               match for session scoped
     *                                               variables
     *
     * @return iterable<CandidateIdentifier>
     */
    public function getCandidateMatches(
        \LORIS\Data\Query\QueryTerm $term,
        ?array $visitlist=null
    ) : iterable {
        // This is stupid, but the parameter_type_override table uses '_' as
        // a delimiter between instrument and fieldname, despite the fact that
        // either one may itself have a _ in the name. This can't be easily
        // changed without losing all existing overrides from the old datadict
        // module.
        //
        // We walk the existing test names ordered by length to look for the
        // longest prefix match to find out what the instrument for the fieldname is.
        $DB = $this->loris->getNewDatabaseConnection();
        $DB->setBuffering(false);

        $rows = $DB->pselectCol(
            "SELECT Test_name FROM test_names ORDER BY Length(Test_name) DESC",
            []
        );

        $testname = null;
        $fullname = $term->dictionary->getName();
        foreach ($rows as $testcandidate) {
            if (strpos($fullname, $testcandidate) === 0) {
                $testname = $testcandidate;
                break;
            }
        }
        if ($testname === null) {
            throw new \DomainException("Field for unknown instrument");
        }

        $inst = \NDB_BVL_Instrument::factory($this->loris, $testname);
        \Profiler::checkpoint("After NDB_BVL_Instrument::factory for $testname");
        $values = $inst->bulkLoadInstanceData(
            null,
            $term,
            $visitlist,
        );

        foreach ($values as $match) {
            $candID = $match->getCandID();
            assert($candID !== null);
            yield $candID;
        }
        \Profiler::checkpoint("Finished bulk load for $testname");
        return;
    }

    /**
     * Get list of visits that an instrument is valid at
     *
     * @param \LORIS\Data\Dictionary\Category       $inst The instrument
     *                                                    category
     * @param \LORIS\Data\Dictionary\DictionaryItem $item The field
     *
     * @return string[]
     */
    public function getVisitList(
        \LORIS\Data\Dictionary\Category $inst,
        \LORIS\Data\Dictionary\DictionaryItem $item
    ) : iterable {
        if ($item->getScope()->__toString() !== 'session') {
            return [];
        }

        // An instrument's fields all have the same visit list, so cache
        // the results to ensure it's only queried once.
        if (isset($this->visitcache[$inst->getName()])) {
            return $this->visitcache[$inst->getName()];
        }
        $user        = \NDB_Factory::singleton()->user();
        $user_visits = "('" . join("','", $user->getVisits()) . "')";

        $DB     = \NDB_Factory::singleton()->database();
        $visits = $DB->pselectCol(
            "SELECT DISTINCT s.Visit_Label
                FROM flag f
                   JOIN test_names tn ON (tn.ID=f.TestID)
                   JOIN session s ON (f.SessionID=s.ID)
                   JOIN candidate c ON (c.ID=s.CandidateID)
                WHERE s.Active='Y' AND c.Active='Y' and tn.Test_name=:tn
                AND s.Visit_Label IN $user_visits
            ORDER BY s.Visit_label",
            ['tn' => $inst->getName()]
        );

        $this->visitcache[$inst->getName()] = $visits;

        return $visits;
    }

    /**
     * {inheritDoc}
     *
     * @param array                         $items      Dictionary items
     * @param iterable<CandidateIdentifier> $candidates Candidates to retrieve
     * @param ?array                        $visitlist  Visits to retrieve
     *
     * @return iterable<string, \LORIS\Data\DataInstance>
     */
    public function getCandidateData(
        array $items,
        iterable $candidates,
        ?array $visitlist
    ) : iterable {
        // We need to know what category the item is in to get the instrument,
        // so get the full data dictionary and go through each to see if
        // it's the same as $item
        $field2instMap = [];

        $fullDictionary = $this->getDataDictionary();
        foreach ($fullDictionary as $category) {
            $instrument = $category->getName();
            foreach ($category->getItems() as $dict) {
                $field2instMap[$dict->getName()] = $instrument;
            }
        }

        $instruments = [];
        foreach ($items as $dict) {
            $instr = $field2instMap[$dict->getName()];

            if (!in_array($instr, $instruments, true)) {
                $instruments[] = $instr;
            }

        }
        $DB = $this->loris->getDatabaseConnection();

        // Put candidates into a temporary table so that it can be used in a join
        // clause. Directly using "candid.Value IN (candid1, candid2, candid3, etc)"
        // is too slow.
        $DB->run("DROP TEMPORARY TABLE IF EXISTS querycandidates");
        $DB->run(
            "CREATE TEMPORARY TABLE querycandidates (
                 CandID VARCHAR(255),
                 PRIMARY KEY (CandID)
            ) DEFAULT CHARSET=utf8mb4;"
        );
        if (is_array($candidates) && !empty($candidates)) {
            foreach (array_chunk($candidates, 2000) as $chunk) {
                $insertstmt = "INSERT INTO querycandidates VALUES "
                    . implode(',', array_fill(0, count($chunk), '(?)'));
                $q          = $DB->prepare($insertstmt);
                $q->execute(
                    array_map(
                        fn (CandidateIdentifier $candID): string => $candID->value,
                        $chunk
                    )
                );
            }
        }
        $rows = $DB->pselect(
            "SELECT candid.Value AS CandID, CommentID FROM flag f
		        JOIN test_names tn ON (f.TestID=tn.ID)
                JOIN session s ON (f.SessionID=s.ID)
                JOIN candidate c ON (s.CandidateID=c.ID)
                JOIN candidate_identifier_types ct ON ct.Name = 'CandID'
                JOIN candidate_identifiers candid ON (candid.CandidateID=c.ID
                    AND candid.CandidateIdentifierTypeID
                    =ct.CandidateIdentifierTypeID)
                WHERE f.CommentID NOT LIKE 'DDE%'
                    AND candid.Value IN (SELECT CandID FROM querycandidates)
                    AND tn.Test_name IN ('" . join("', '", $instruments). "')
                    AND c.Active='Y' AND s.Active='Y'
                ORDER BY CAST(candid.Value AS UNSIGNED), candid.Value",
            [],
        );

        $commentID2CandID = [];
        foreach ($rows as $row) {
            $commentID2CandID[$row['CommentID']] = $row['CandID'];
        }

        $instrumentIterators = [];
        foreach ($instruments as $instrument) {
            $inst   = \NDB_BVL_Instrument::factory($this->loris, $instrument);
            $values = $inst->bulkLoadInstanceData(
                array_keys($commentID2CandID),
                null,
                null
            );

            $instrumentIterators[$instrument] = $this->_dataToIterator(
                $values,
                $commentID2CandID,
                $items,
                $field2instMap
            );
        }
        return $this->_mergeIterators($candidates, $instrumentIterators);
    }

    /**
     * Merge the iterators for each instrument into a single iterator for the
     * candidate.
     *
     * @param iterable<CandidateIdentifier> $candidates Expected candidates
     * @param \Generator[]                  $iterators  Instrument iterators
     *
     * @return \Generator
     */
    private function _mergeIterators($candidates, $iterators)
    {
        foreach ($candidates as $candID) {
            // Go through each module, if it has data for this candidate
            // put it in the appropriate columns.
            $candidateData = [];
            $candIDStr     = $candID->value;
            foreach ($iterators as $instrData) {
                if (!$instrData->valid()) {
                    continue;
                }
                $instCandidate = $instrData->key();
                // The candidate data must have been sorted by
                // CandID for our logic to work.
                assert($candIDStr <= $instCandidate);

                // If the module has data for this candID, populate it,
                // if not, don't advance the iterator.
                while ($instCandidate === $candIDStr && $instrData->valid()) {
                    // Go through each field and put the data in the right
                    // index if applicable.
                    $data = $instrData->current();
                    foreach ($data as $fieldkey=> $sessionobjs) {
                        foreach ($sessionobjs as $sessionID => $val) {
                            assert(!isset($candidateData[$fieldkey][$sessionID]));
                            $candidateData[$fieldkey][$sessionID] = $val;
                        }
                    }
                    $instrData->next();
                    $instCandidate = $instrData->key();
                }
            }
            if (!empty($candidateData)) {
                    yield $candIDStr => $candidateData;
            }
        }
    }

    /**
     * Take the data loaded by bulkLoadInstrumentData and convert it to an
     * iterator of the format expected by a QueryEngine
     *
     * @param array $values           Loaded instruments with data
     * @param array $commentID2CandID A Mapping from CommentID to CandID
     * @param array $items            The QueryEngine items selected
     * @param array $field2instMap    A Map of fields to which instrument
     *                                the field is from for each item
     *                                in $items
     *
     * @return iterable
     */
    private function _dataToIterator(
        $values,
        $commentID2CandID,
        $items,
        $field2instMap,
    ) {
        foreach ($values as $loadedInstrument) {
            $candData = [];
            $iCandID  = $commentID2CandID[$loadedInstrument->getCommentID()];

            foreach ($items as $dict) {
                $fieldinst = $field2instMap[$dict->getName()];
                if ($fieldinst  == $loadedInstrument->testName) {
                    if (!isset($candData[$dict->getName()])) {
                        $candData[$dict->getName()] = [];
                    }
                    $sid = $loadedInstrument->getSessionID();

                    switch ($dict->fieldname) {
                    case 'Administration':
                    case 'Data_entry':
                    case 'Validity':
                        $flags = $loadedInstrument->getFlags()->toArray();
                        $candData[$dict->getName()][$sid->__toString()] = [
                            'VisitLabel' => $loadedInstrument->getVisitLabel(),
                            'SessionID'  => $sid->__toString(),
                            'value'      => $flags[$dict->fieldname],
                        ];
                        break;
                    default:
                        if ($dict->getCardinality()->__toString() == "many") {
                            $candData[$dict->getName()][$sid->__toString()] = [
                                'keytype'    => $dict->getName() . " response",
                                'VisitLabel' => $loadedInstrument->getVisitLabel(),
                                'SessionID'  => $sid->__toString(),
                                'values'     => [],
                            ];
                            $i = 1;

                            // Line length work-arounds
                            $candData =& $candData[$dict->getName()];
                            $vals     =& $candData[$sid->__toString()]['values'];

                            $values = explode(
                                '{@}',
                                $loadedInstrument->getDictionaryValue($dict)
                            );
                            foreach ($values as $value) {
                                $vals["Response $i"] = $value;
                                $i++;
                            }
                        } else {
                            $candData[$dict->getName()][$sid->__toString()] = [
                                'VisitLabel' => $loadedInstrument->getVisitLabel(),
                                'SessionID'  => $sid->__toString(),
                                'value'      =>
                            $loadedInstrument->getDictionaryValue($dict),
                            ];
                        }
                    }
                }
            }
            yield "$iCandID" => $candData;
        }
    }
}
