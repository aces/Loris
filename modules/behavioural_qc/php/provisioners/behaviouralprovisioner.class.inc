<?php declare(strict_types=1);

/**
 * Behavioural QC data provisioner for behavioural feedback.
 *
 * PHP version 7
 *
 * @category Behavioural
 * @package  Loris
 * @author   Xavier Lecours <xavier.lecours@mcin.ca>
 *           Alizée Wickenheiser <alizee.wickenheiser@mcin.ca>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://github.com/aces/Loris-Trunk
 */
namespace LORIS\behavioural_qc\Provisioners;

/**
 * This class implements a data provisioner to get all feedback level
 * of visits.
 *
 * PHP version 7
 *
 * @category Behavioural
 * @package  Loris
 * @author   Xavier Lecours <xavier.lecours@mcin.ca>
 *           Alizée Wickenheiser <alizee.wickenheiser@mcin.ca>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://github.com/aces/Loris-Trunk
 */
class BehaviouralProvisioner extends \LORIS\Data\Provisioners\DBObjectProvisioner
{
    /**
     * Create a RowProvisioner
     */
    function __construct()
    {
        parent::__construct(
            "
            SELECT
                tn.Full_name AS _instrument,
                candid.Value AS _candID,
                pscid.Value AS _pscID,
                s.Visit_label AS _visit,
                COALESCE(s.ProjectID, ca.RegistrationProjectID) AS _project,
                s.CohortID AS _cohort,
                COALESCE(psc.CenterID, psc2.CenterID) AS _site,
	            fb.FeedbackID AS _feedbackID,
	            fb.SessionID AS _sessionID,
	            fb.CommentID AS _commentID,
                fb.Feedback_level AS _feedback_level,
                tn.Test_name AS _test_name,
                fb.FieldName AS _field_name,
                fb.Status as _feedback_status
            FROM
                feedback_bvl_thread AS fb
                JOIN candidate ca ON (ca.ID = fb.CandidateID)
                LEFT JOIN candidate_identifier_types ct
                    ON ct.Name = 'CandID'
                LEFT JOIN candidate_identifiers candid
                    ON candid.CandidateID = ca.ID
                    AND candid.CandidateIdentifierTypeID
                        = ct.CandidateIdentifierTypeID
                LEFT JOIN candidate_identifier_types pt
                    ON pt.Name = 'PSCID'
                LEFT JOIN candidate_identifiers pscid
                    ON pscid.CandidateID = ca.ID
                    AND pscid.CandidateIdentifierTypeID
                        = pt.CandidateIdentifierTypeID
                LEFT JOIN session s ON (s.ID = fb.SessionID)
                LEFT JOIN psc ON (s.CenterID = psc.CenterID)
                LEFT JOIN psc psc2 ON (ca.RegistrationCenterID=psc2.CenterID)
                LEFT JOIN flag f ON (fb.CommentID = f.CommentID)
                LEFT JOIN test_names tn ON (tn.ID = f.TestID)
            WHERE
                fb.Public = 'Y'
                AND fb.Status <> 'closed'
                AND fb.active = 'Y'
            ",
            [],
            '\LORIS\behavioural_qc\Models\BehaviouralDTO'
        );
    }
}
