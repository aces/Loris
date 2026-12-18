<?php declare(strict_types=1);

/**
 * This file implements a data provisioner to get all possible rows
 * for the candidate list menu page.
 *
 * PHP Version 8
 *
 * @category   Behavioural
 * @package    Main
 * @subpackage Imaging
 * @author     Dave MacFarlane <david.macfarlane2@mcgill.ca>
 * @license    http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link       https://www.github.com/aces/Loris/
 */

namespace LORIS\candidate_list;

/**
 * This class implements a data provisioner to get all possible rows
 * for the candidate list menu page.
 *
 * PHP Version 8
 *
 * @category   Behavioural
 * @package    Main
 * @subpackage Imaging
 * @author     Dave MacFarlane <david.macfarlane2@mcgill.ca>
 * @license    http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link       https://www.github.com/aces/Loris/
 */
class CandidateListRowProvisioner extends \LORIS\Data\Provisioners\DBRowProvisioner
{
    private string $dobFormat;

    /**
     * Create a CandidateListRowProvisioner, which gets rows for
     * the candidate_list menu table.
     *
     * @param \LORIS\LorisInstance $loris The LORIS instance to retrieve data
     *                                    from.
     */
    function __construct(protected \LORIS\LorisInstance $loris)
    {
        $factory  = \NDB_Factory::singleton();
        $config   = $factory->config();
        $maybeEDC = '';

        if ($config->getSetting("useEDC") === "true") {
            $maybeEDC = ", DATE_FORMAT((c.EDC),'%Y-%m-%d') AS EDC";
        }
        $this->dobFormat = $config->getSetting("dobFormat");

        parent::__construct(
            $this->loris,
            "SELECT
                ci.Value AS PSCID,
                candid.Value AS DCCID,
                GROUP_CONCAT(DISTINCT s.Visit_label) AS VisitLabel,
                psc.Name AS RegistrationSite,
                CONCAT_WS(
                    ',',
                    rc.title,
                    GROUP_CONCAT(
                        DISTINCT CASE
                            WHEN s.CohortID <> c.RegistrationCohortID
                                OR c.RegistrationCohortID IS NULL
                            THEN sp.title
                        END
                    )
                ) AS Cohort,
                c.Entity_type AS EntityType,
                CASE
                    WHEN COUNT(s.ID) = 0 THEN NULL
                    WHEN COUNT(f.FileID) > 0
                        OR COUNT(mu.UploadID) > 0
                        OR COUNT(t.TarchiveID) > 0 
                    THEN 'Y'
                    ELSE 'N'
                END AS scanDone,
                COALESCE(pso.Description,'Active') AS ParticipantStatus,
                DATE_FORMAT(c.DoB,'%Y-%m-%d') AS DoB,
                DATE_FORMAT(c.Date_registered,'%Y-%m-%d') AS Date_registered,
                c.Sex,
                COUNT(DISTINCT s.Visit_label) AS VisitCount,
                IFNULL(MIN(feedback_bvl_thread.Status+0),0) AS Feedback,
                p.Name AS RegistrationProject,
                c.RegistrationCenterID,
                c.RegistrationProjectID
                $maybeEDC
                FROM candidate c
                    LEFT JOIN candidate_identifier_types ct
                        ON ct.Name = 'CandID'
                    LEFT JOIN candidate_identifiers candid
                        ON candid.CandidateID = c.ID
                        AND candid.CandidateIdentifierTypeID
                        = ct.CandidateIdentifierTypeID
                    LEFT JOIN candidate_identifier_types cit
                        ON cit.Name = 'PSCID'
                    LEFT JOIN candidate_identifiers ci
                        ON ci.CandidateID = c.ID
                        AND ci.CandidateIdentifierTypeID
                        = cit.CandidateIdentifierTypeID
                    LEFT JOIN psc ON (c.RegistrationCenterID=psc.CenterID)
                    LEFT JOIN session s ON (c.ID=s.CandidateID AND s.Active = 'Y')
                    LEFT JOIN feedback_bvl_thread
                        ON (c.ID=feedback_bvl_thread.CandidateID)
                    LEFT JOIN participant_status ps ON (ps.CandidateID=c.ID)
                    LEFT JOIN participant_status_options pso
                        ON (ps.participant_status=pso.ID)
                    LEFT JOIN Project p ON (c.RegistrationProjectID=p.ProjectID)
                    LEFT JOIN cohort rc
                        ON (c.RegistrationCohortID=rc.CohortID)
                    LEFT JOIN cohort sp ON (s.CohortID=sp.CohortID)
                    LEFT JOIN files f ON f.SessionID=s.ID
                    LEFT JOIN mri_upload mu ON mu.SessionID=s.ID
                    LEFT JOIN tarchive t ON t.SessionID=s.ID
                WHERE c.Active = 'Y'
                AND c.RegistrationProjectID IS NOT NULL
                GROUP BY c.ID, candid.Value, psc.Name, ci.Value, c.Sex,
                    c.Entity_type, pso.Description, c.DOB, c.Date_registered,
                    p.Name, c.RegistrationCenterID, c.RegistrationProjectID,
                    rc.title
                ORDER BY ci.Value ASC
            ",
            []
        );
    }

    /**
     * Returns an instance of a CandidateListRow object for a given
     * table row.
     *
     * @param array $row The database row from the LORIS Database class.
     *
     * @return \LORIS\Data\DataInstance An instance representing this row.
     */
    public function getInstance($row) : \LORIS\Data\DataInstance
    {
        // XXX This should probably be updated to allow users
        // to access candidates who have any session at one of the
        // user's sites, but for now this maintains the previous
        // behaviour of requiring the registration site to match
        // one of the user's sites.
        $cid = \CenterID::singleton($row['RegistrationCenterID']);
        $pid = \ProjectID::singleton($row['RegistrationProjectID']);
        if ($row['DoB'] !== null) {
            $dob = new \DateTimeImmutable($row['DoB']);
            switch ($this->dobFormat) {
            case 'Ym':
                $row['DoB'] = $dob->format('Y-m');
                break;
            case 'Ymd':
                $row['DoB'] = $dob->format('Y-m-d');
                break;
            default:
                throw new \Exception("Unhandled DoB format: $this->dobFormat");
            }
        }
        $row['RegistrationSite'] = dgettext("psc", $row['RegistrationSite']);

        if (isset($row['Cohort'])) {
            $cohorts    = explode(',', $row['Cohort']);
            $translated = [];
            foreach ($cohorts as $cohort) {
                $translated[] = dgettext("cohort", $cohort);
            }
            $row['Cohort'] = implode(',', $translated);
        }

        $row['Sex'] = isset($row['Sex']) ? dgettext("sex", $row['Sex']) : '';

        $row['EntityType'] = dgettext("candidate", $row['EntityType']);

        $row['ParticipantStatus']   = dgettext(
            "participant_status_options",
            $row['ParticipantStatus'],
        );
        $row['RegistrationProject'] = dgettext(
            "Project",
            $row['RegistrationProject']
        );

        unset($row['RegistrationCenterID']);
        unset($row['RegistrationProjectID']);
        return new CandidateListRow($row, $cid, $pid);
    }
}
