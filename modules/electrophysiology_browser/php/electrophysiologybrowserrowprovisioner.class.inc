<?php declare(strict_types=1);

/**
 * This file implements a data provisioner to get all possible rows
 * for the electrophysiology browser menu page.
 *
 * PHP Version 8
 *
 * @category   Behavioural
 * @package    Main
 * @subpackage Electrophysiology
 * @author     Cecile Madjar <cecile.madjar@mcin.ca>
 * @license    http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link       https://www.github.com/aces/Loris/
 */

namespace LORIS\electrophysiology_browser;

/**
 * This class implements a data provisioner to get all possible rows
 * for the electrophysiology browser menu page.
 *
 * PHP Version 8
 *
 * @category   Behavioural
 * @package    Main
 * @subpackage Electrophysiology
 * @author     Cecile Madjar <cecile.madjar@mcin.ca>
 * @license    http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link       https://www.github.com/aces/Loris/
 */
class ElectrophysiologyBrowserRowProvisioner
    extends \LORIS\Data\Provisioners\DBRowProvisioner
{
    /**
     * Create an ElectrophysiologyBrowserRowProvisioner, which gets rows for the
     * electrophysiology browser menu table.
     *
     * @param \LORIS\LorisInstance $loris The LORIS instance to retrieve data
     *                                    from.
     */
    function __construct(protected \LORIS\LorisInstance $loris)
    {
        parent::__construct(
            $loris,
            "SELECT
              psc.Name                                  AS Site,
              pscid.Value                               AS PSCID,
              candid.Value                              AS DCCID,
              Project.Name                              AS Project,
              s.Visit_label                             AS Visit_Label,
              (
                SELECT IF((
                  SELECT COUNT(*)
                  FROM bids_event_dataset_mapping
                  WHERE ProjectID = s.ProjectID
                ) + (
                  SELECT COUNT(*)
                  FROM physiological_task_event_hed_rel
                  WHERE PhysiologicalTaskEventID IN (
                    SELECT PhysiologicalTaskEventID
                    FROM physiological_task_event pte
                    JOIN physiological_file pf USING (PhysiologicalFileID)
                    WHERE pf.SessionID = s.ID
                  )
                ) > 0, 'Yes', 'No')
              )                                         AS HasHEDTags,
              MIN(pf.AcquisitionTime)                   AS Acquisition_Time,
              MIN(pf.InsertTime)                        AS Insert_Time,
              GROUP_CONCAT(DISTINCT pot.OutputTypeName) AS Links,
              GROUP_CONCAT(DISTINCT pot.OutputTypeName) AS Type,
              s.ID                                      AS SessionID,
              s.CenterID                                AS CenterID,
              s.ProjectID                               AS ProjectID
            FROM physiological_file pf
              JOIN ephys_browser_file_type ebft ON (ebft.Type=pf.FileType)
              LEFT JOIN session s   ON (s.ID=pf.SessionID)
              LEFT JOIN candidate c ON (c.ID=s.CandidateID)
              LEFT JOIN candidate_identifier_types ct ON ct.Name='CandID'
              LEFT JOIN candidate_identifiers candid
                  ON candid.CandidateID=c.ID
                  AND candid.CandidateIdentifierTypeID=ct.CandidateIdentifierTypeID
              LEFT JOIN candidate_identifier_types pt ON pt.Name='PSCID'
              LEFT JOIN candidate_identifiers pscid
                  ON pscid.CandidateID=c.ID
                  AND pscid.CandidateIdentifierTypeID=pt.CandidateIdentifierTypeID
              LEFT JOIN psc         ON (s.CenterID=psc.CenterID)
              LEFT JOIN Project     ON (s.ProjectID=Project.ProjectID)
              LEFT JOIN physiological_output_type pot
                USING (PhysiologicalOutputTypeID)
            WHERE c.Active='Y'
              AND s.Active='Y'
            GROUP BY SessionID",
            []
        );
    }

    /**
     * Returns an instance of a ElectrophysiologyBrowserRow object for a given
     * table row.
     *
     * @param array $row The database row from the LORIS Database class.
     *
     * @return \LORIS\Data\DataInstance An instance representing this row.
     */
    public function getInstance($row) : \LORIS\Data\DataInstance
    {
        $cid = \CenterID::singleton(intval($row['CenterID']));
        $pid = \ProjectID::singleton(intval($row['ProjectID']));
        unset($row['CenterID']);
        unset($row['ProjectID']);
        return new ElectrophysiologyBrowserRow($row, $cid, $pid);
    }
}
