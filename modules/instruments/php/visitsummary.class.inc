<?php declare(strict_types=1);

namespace LORIS\instruments;

use \Psr\Http\Message\ServerRequestInterface;
use \Psr\Http\Message\ResponseInterface;

/**
 * The VisitSummary endpoint returns a summary of instrument
 * data entry for a particular candidate's visit. This is primarily
 * to be used by the instrument list widget.
 *
 * @license http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 */
class VisitSummary extends \NDB_Page
{
    /**
     * {@inheritDoc}
     *
     * @param ServerRequestInterface $request The incoming PSR7 request
     *
     * @return ResponseInterface
     */
    public function handle(ServerRequestInterface $request) : ResponseInterface
    {
        $user = $request->getAttribute("user");
        if ($user === null && !($user instanceof \User)) {
            return new \LORIS\Http\Response\JSON\InternalServerError(
                "No valid user"
            );
        }
        if (!($this->isAccessibleBy($user))) {
            return new \LORIS\Http\Response\JSON\Forbidden();
        }

        $params = $request->getQueryParams();
        if (!isset($params['CandID'])) {
            return new \LORIS\Http\Response\JSON\BadRequest(
                "Missing CandID query parameter"
            );
        }

        if (!isset($params['VisitLabel'])) {
            return new \LORIS\Http\Response\JSON\BadRequest(
                "Missing VisitLabel query parameter"
            );
        }

        switch ($request->getMethod()) {
        case 'GET':
            $candID = $params['CandID'];
            if (!\Candidate::validateCandID($candID)) {
                throw new \DomainException('The value is not valid');
            }
            return $this->_handleGET(
                $candID,
                $params['VisitLabel'],
                $user,
            );
        default:
            return new \LORIS\Http\Response\JSON\MethodNotAllowed(
                ['GET']
            );
        }
    }

    /**
     * Helper to specifically handle GET HTTP methods to the endpoint.
     *
     * @param string $candid     The CandID for the visit.
     * @param string $visitLabel The visit label string.
     * @param \User  $user       The user accessing the endpoint
     *
     * @return ResponseInterface
     */
    private function _handleGET(
        string $candid, string $visitLabel, \User $user
    ) : ResponseInterface {
        $DB = \NDB_Factory::singleton()->database();

        $bvl_result = $DB->pselect(
            "SELECT
                tn.Test_name,
                f.CommentID,
                COUNT(cu.ConflictID) AS NumOfConflict
            FROM session s
                LEFT JOIN flag f ON (s.ID = f.SessionID)
                	JOIN test_names tn ON (tn.ID = f.TestID)
                LEFT JOIN conflicts_unresolved cu
                    ON (cu.CommentId1=f.CommentID OR cu.CommentID2=f.CommentID)
                LEFT JOIN candidate c ON (c.ID=s.CandidateID)
                JOIN candidate_identifier_types ct ON ct.Name = 'CandID'
                JOIN candidate_identifiers candid ON (candid.CandidateID=c.ID
                    AND candid.CandidateIdentifierTypeID
                    =ct.CandidateIdentifierTypeID)
            WHERE c.Active='Y' AND s.Active='Y' AND
                candid.Value=:candid AND s.Visit_label=:vl
                AND f.CommentID NOT LIKE 'DDE%'
            GROUP BY
                s.Visit_label,
                s.ID,
                s.Date_visit,
                tn.Test_name,
                f.CommentID,
                s.Current_stage,
                s.Screening,
                s.Visit,
                s.Approval
            ORDER BY s.Visit_label, tn.Test_name, f.CommentID",
            ['candid' => $candid, 'vl' => $visitLabel]
        );

        $rslt = [];
        foreach ($bvl_result as $key => $row) {
            $testName  = $row['Test_name'];
            $commentID = $row['CommentID'];

            $instrument = \NDB_BVL_Instrument::factory(
                $this->loris,
                $testName,
                $commentID,
                '',
                false
            );
            if ($instrument->isAccessibleBy($user) == false) {
                $this->logger->debug(
                    "Skipping $testName"
                    . " because user does not have permission"
                );
                continue;
            }

            $rslt[$key] = [
                'Test_name'     => $row['Test_name'],
                'CommentID'     => $row['CommentID'],
                'NumOfConflict' => $row['NumOfConflict'],
            ];
            if ($instrument === null) {
                $rslt[$key]['Completion'] = 0;
            } else {
                $completion = $instrument->determineDataEntryCompletionProgress();
                $rslt[$key]['Completion'] = $completion;
            }
        }

        return new \LORIS\Http\Response\JSON\OK($rslt);
    }
}
