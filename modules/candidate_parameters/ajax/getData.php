<?php declare(strict_types=1);

/**
 * Candidate parameters data fetch
 *
 * Gets data to populate the front-end form fields
 *
 * PHP Version 8
 *
 * @category Loris
 * @package  Media
 * @author   Stella L. <slee.mcin@gmail.com>
 * @license  Loris license
 * @link     https://github.com/aces/Loris-Trunk
 */

$user      = \NDB_Factory::singleton()->user();
$candID    = $_GET['candID'];
$candidate = \Candidate::singleton($candID);

if (!$user->hasPermission('access_all_profiles')
    && !($user->hasAnyPermission(
        [
            'candidate_parameter_edit',
            'candidate_parameter_view'
        ]
    ) && $user->hasCenter($candidate->getCenterID()))
) {
    header("HTTP/1.1 403 Forbidden");
    exit(0);
}

$data = $_GET['data'] ?? '';
if ($data == '') {
    header("HTTP/1.1 400 Bad Request");
    exit(0);
}

switch ($data) {
case 'candidateInfo':
    echo json_encode(getCandInfoFields());
    exit(0);
case 'probandInfo':
    echo json_encode(getProbandInfoFields());
    exit(0);
case 'familyInfo':
    echo json_encode(getFamilyInfoFields());
    exit(0);
case 'participantStatus':
    echo json_encode(getParticipantStatusFields());
    exit(0);
case 'consentStatus':
    echo json_encode(getConsentStatusFields());
    exit(0);
case 'candidateDOB':
    echo json_encode(getDOBFields());
    exit(0);
case 'candidateDOD':
    echo json_encode(getDODFields());
    exit(0);
case 'diagnosisEvolution':
    echo json_encode(getDiagnosisEvolutionFields());
    exit(0);
default:
    header("HTTP/1.1 404 Not Found");
    exit(0);
}

/**
 * Handles the fetching of Candidate Info fields
 *
 * @throws DatabaseException
 *
 * @return array
 */
function getCandInfoFields()
{
    $candID      = $_GET['candID'];
    $candidateID = \Candidate::singleton($candID)->getID();

    $db = \NDB_Factory::singleton()->database();

    // get caveat options
    $caveat_options = [];
    $options        = $db->pselect(
        "SELECT ID, Description FROM caveat_options",
        []
    );
    foreach ($options as $row) {
        $caveat_options[$row['ID']] = $row['Description'];
    }

    $candidateInfo = $db->pselectRow(
        'SELECT ci.Value AS PSCID, p.Name AS RegistrationProject,
            ch.title AS RegistrationCohort
        FROM candidate c
        LEFT JOIN candidate_identifier_types cit
            ON cit.Name = "PSCID"
        LEFT JOIN candidate_identifiers ci
            ON ci.CandidateID = c.ID
            AND ci.CandidateIdentifierTypeID = cit.CandidateIdentifierTypeID
        LEFT JOIN Project p ON p.ProjectID=c.RegistrationProjectID
        LEFT JOIN cohort ch ON ch.CohortID=c.RegistrationCohortID
        WHERE c.ID=:candid',
        ['candid' => $candidateID]
    );
    assert($candidateInfo !== null);

    $flag = $db->pselectOne(
        'SELECT flagged_caveatemptor FROM candidate WHERE ID = :candid',
        ['candid' => $candidateID]
    );

    $reason = $db->pselectOne(
        'SELECT flagged_reason FROM candidate WHERE ID = :candid',
        ['candid' => $candidateID]
    );

    $other = $db->pselectOne(
        'SELECT flagged_other FROM candidate WHERE ID = :candid',
        ['candid' => $candidateID]
    );

    $extra_parameters = iterator_to_array(
        $db->pselect(
            "SELECT CONCAT('PTID', pt.ParameterTypeID) AS ParameterTypeID, pt.Name,
            pt.Type, pt.Description, pcr.Required
            FROM parameter_type pt
            JOIN parameter_type_category_rel ptcr USING (ParameterTypeID)
            JOIN parameter_type_category ptc USING (ParameterTypeCategoryID)
            JOIN parameter_candidate_rules pcr USING (ParameterTypeID)
            JOIN candidate c ON c.RegistrationProjectID = pcr.ProjectID
            WHERE ptc.Name='Candidate Parameters'
            AND c.ID = :candid
            ORDER BY pt.ParameterTypeID, pt.name ASC",
            ['candid' => $candidateID]
        )
    );

    $fields = $db->pselect(
        "SELECT CONCAT('PTID', ParameterTypeID) AS ParameterTypeID, Value
        FROM parameter_candidate pc
        JOIN candidate c ON c.ID=pc.CandidateID
        WHERE c.ID=:cid",
        ['cid' => $candidateID]
    );

    $parameter_values = [];
    foreach ($fields as $row) {
        $parameter_values[$row['ParameterTypeID']] = $row['Value'];
    }

    $result = [
        'pscid'                => $candidateInfo['PSCID'],
        'candID'               => $candID,
        'registrationProject'  => dgettext(
            'Project',
            $candidateInfo['RegistrationProject'] ?? ''
        ),
        'registrationCohort'   => dgettext(
            'cohort',
            $candidateInfo['RegistrationCohort'] ?? ''
        ),
        'caveatReasonOptions'  => $caveat_options,
        'flagged_caveatemptor' => $flag,
        'flagged_reason'       => $reason,
        'flagged_other'        => $other,
        'extra_parameters'     => $extra_parameters,
        'parameter_values'     => $parameter_values,
    ];

    return $result;
}

/**
 * Handles the fetching of Proband Info fields
 *
 * @throws DatabaseException
 *
 * @return array
 */
function getProbandInfoFields()
{
    $candID      = $_GET['candID'];
    $candidateID = \Candidate::singleton($candID)->getID();

    $db = \NDB_Factory::singleton()->database();

    // get pscid
    $pscid = $db->pselectOne(
        "SELECT COALESCE(ci.Value, '')
         FROM candidate c
         LEFT JOIN candidate_identifier_types cit
             ON cit.Name = 'PSCID'
         LEFT JOIN candidate_identifiers ci
             ON ci.CandidateID = c.ID
             AND ci.CandidateIdentifierTypeID = cit.CandidateIdentifierTypeID
         WHERE c.ID = :candid",
        ['candid' => $candidateID]
    );

    $sex = $db->pselectOne(
        'SELECT ProbandSex FROM candidate WHERE ID = :candid',
        ['candid' => $candidateID]
    );

    $dob = $db->pselectOne(
        'SELECT ProbandDoB FROM candidate WHERE ID = :candid',
        ['candid' => $candidateID]
    );

    $extra_parameters = $db->pselect(
        "SELECT CONCAT('PTID', pt.ParameterTypeID) AS ParameterTypeID, pt.Name,
        pt.Type, pt.Description
        FROM parameter_type pt
        JOIN parameter_type_category_rel ptcr USING (ParameterTypeID)
        JOIN parameter_type_category ptc USING (ParameterTypeCategoryID)
        WHERE ptc.Name='Candidate Parameters Proband'
        ORDER BY pt.ParameterTypeID, pt.name ASC",
        []
    );

    $fields = $db->pselect(
        "SELECT CONCAT('PTID', ParameterTypeID) AS ParameterTypeID, Value
        FROM parameter_candidate pc
        JOIN candidate c ON c.ID=pc.CandidateID
        WHERE c.ID=:cid",
        ['cid' => $candidateID]
    );

    $parameter_values = [];
    foreach ($fields as $row) {
        $parameter_values[$row['ParameterTypeID']] = $row['Value'];
    }

    // Calculate age difference
    $ageDifference = "Could not calculate age";
    $candidateDOB  = $db->pselectOne(
        "SELECT DoB FROM candidate WHERE ID=:CandidateID",
        ['CandidateID' => $candidateID]
    );
    if (!empty($candidateDOB) && !empty($dob)) {
        $age = \Utility::calculateAge($dob, $candidateDOB);

        if ($age !== null) {
            $ageDifference = $age['year'] * 12
                + $age['mon']
                + round($age['day'] / 30, 2);
        }
    }

    $result = [
        'pscid'            => $pscid,
        'candID'           => $candID,
        'ProbandSex'       => $sex,
        'ProbandDoB'       => $dob,
        'ageDifference'    => $ageDifference,
        'extra_parameters' => $extra_parameters,
        'parameter_values' => $parameter_values,
        'sexOptions'       => \Utility::getSexList(),
    ];

    return $result;
}

/**
 * Handles the fetching of Family Info fields
 *
 * @throws DatabaseException
 *
 * @return array
 */
function getFamilyInfoFields()
{
    $candID      = $_GET['candID'];
    $candidateID = \Candidate::singleton($candID)->getID();

    $db = \NDB_Factory::singleton()->database();

    // get pscid
    $pscid = $db->pselectOne(
        "SELECT COALESCE(ci.Value, '')
         FROM candidate c
         LEFT JOIN candidate_identifier_types cit
             ON cit.Name = 'PSCID'
         LEFT JOIN candidate_identifiers ci
             ON ci.CandidateID = c.ID
             AND ci.CandidateIdentifierTypeID = cit.CandidateIdentifierTypeID
         WHERE c.ID = :candid",
        ['candid' => $candidateID]
    );

    $candidatesList = iterator_to_array(
        $db->pselect(
            "SELECT ci.Value AS CandID
             FROM candidate c
             JOIN candidate_identifiers ci ON ci.CandidateID = c.ID
             JOIN candidate_identifier_types cit
                 ON cit.CandidateIdentifierTypeID = ci.CandidateIdentifierTypeID
             WHERE cit.Name = 'CandID'
             ORDER BY CAST(ci.Value AS UNSIGNED)",
            []
        )
    );

    $siblingsList = iterator_to_array(
        $db->pselect(
            "SELECT ci.Value AS CandID
                FROM family f1
                JOIN family f2 ON f1.FamilyID=f2.FamilyID
                JOIN candidate c1 ON f1.CandidateID=c1.ID
                JOIN candidate c2 ON f2.CandidateID=c2.ID
                JOIN candidate_identifiers ci ON ci.CandidateID = c1.ID
                JOIN candidate_identifier_types cit
                    ON cit.CandidateIdentifierTypeID = ci.CandidateIdentifierTypeID
                WHERE c2.ID=:candid
                    AND cit.Name = 'CandID'
                GROUP BY ci.Value",
            ['candid' => $candidateID]
        )
    );

    $siblings = [];
    foreach (array_values($siblingsList) as $siblingArray) {
        foreach ($siblingArray as $ID) {
            array_push($siblings, $ID);
        }
    }

    $candidates = [];
    // Remove own ID and sibling IDs from list of possible family members
    foreach ($candidatesList as $key => $candidate) {
        foreach ($candidate as $ID) {
            if ($ID === $candID
                || in_array($ID, $siblings, true)
            ) {
                unset($candidatesList[$key]);
            } else {
                $candidates[$ID] = $ID;
            }
        }
    }

    $familyMembers = iterator_to_array(
        $db->pselect(
            "SELECT ci.Value AS FamilyCandID,
                f1.Relationship_type
            FROM family f1
            JOIN family f2 ON f1.FamilyID=f2.FamilyID
            JOIN candidate c1 ON f1.CandidateID=c1.ID
            JOIN candidate c2 ON f2.CandidateID=c2.ID
            JOIN candidate_identifiers ci ON ci.CandidateID = c1.ID
            JOIN candidate_identifier_types cit
                ON cit.CandidateIdentifierTypeID = ci.CandidateIdentifierTypeID
            WHERE c2.ID=:candid AND c1.ID <> :candid2
                AND cit.Name = 'CandID'
            ORDER BY CAST(ci.Value AS UNSIGNED)",
            [
                'candid'  => $candidateID,
                'candid2' => $candidateID,
            ]
        )
    );

    $result = [
        'pscid'                 => $pscid,
        'candID'                => $candID,
        'candidates'            => $candidates,
        'existingFamilyMembers' => $familyMembers,
    ];

    return $result;
}

/**
 * Handles the fetching of Participant Status fields
 *
 * @throws DatabaseException
 *
 * @return array
 */
function getParticipantStatusFields()
{
    global $loris;

    $loris->getModule('candidate_parameters')->registerAutoloader();
    $candID      = $_GET['candID'];
    $candidateID = \Candidate::singleton($candID)->getID();

    $db = \NDB_Factory::singleton()->database();

    // get pscid
    $pscid = $db->pselectOne(
        "SELECT COALESCE(ci.Value, '')
         FROM candidate c
         LEFT JOIN candidate_identifier_types cit
             ON cit.Name = 'PSCID'
         LEFT JOIN candidate_identifiers ci
             ON ci.CandidateID = c.ID
             AND ci.CandidateIdentifierTypeID = cit.CandidateIdentifierTypeID
         WHERE c.ID = :candid",
        ['candid' => $candidateID]
    );

    $statusOptions = \Candidate::getParticipantStatusOptions();
    $reasonOptions = [];

    $req      = $db->pselect(
        'SELECT ID, Required, commentRequired from participant_status_options
        WHERE Required=1 OR commentRequired=1',
        []
    );
    $required = [];
    $commentRequired = [];
    foreach ($req as $_=>$row) {
        if ($row['Required'] == 1) {
            $required[] = $row['ID'];
        }
        if ($row['commentRequired'] == 1) {
            $commentRequired[] = $row['ID'];
        }
    }
    $parentIDs   = $db->pselect(
        'SELECT distinct(parentID) from participant_status_options',
        []
    );
    $parentIDMap = [];
    foreach ($parentIDs as $ID) {
        $reasonOptions = [];
        foreach ($ID as $parentID) {
            if ($parentID != null) {
                $options = $db->pselect(
                    "SELECT ID, Description
                    FROM participant_status_options
                    WHERE parentID=:pid",
                    ['pid' => $parentID]
                );
                foreach ($options as $option) {
                    $reasonOptions[$option['ID']] = $option['Description'];
                }
                $parentIDMap[$parentID] = $reasonOptions;
            }
        }
    }

    $query = "SELECT participant_status, participant_suboptions, reason_specify
        FROM participant_status ps
        JOIN candidate c ON c.ID=ps.CandidateID
        WHERE c.ID=:cid";
    $row   = $db->pselectRow($query, ['cid' => $candidateID]);

    $status    = !empty($row['participant_status']) ? $row['participant_status']
        : null;
    $suboption = !empty($row['participant_suboptions'])
        ? $row['participant_suboptions'] : null;
    $reason    = !empty($row['reason_specify']) ? $row['reason_specify'] : null;

    $history = getParticipantStatusHistory($candID);

    $result = [
        'pscid'                 => $pscid,
        'candID'                => $candID,
        'statusOptions'         => $statusOptions,
        'required'              => $required,
        'commentRequired'       => $commentRequired,
        'reasonOptions'         => $reasonOptions,
        'parentIDs'             => $parentIDMap,
        'participantStatus'     => $status,
        'participantSuboptions' => $suboption,
        'reasonSpecify'         => $reason,
        'history'               => $history,
    ];
    return $result;
}

/**
 * Handles the fetching of Participant Status History
 *
 * @param string $candID current candidate's ID
 *
 * @throws DatabaseException
 *
 * @return array
 */
function getParticipantStatusHistory(string $candID)
{
    $candidateID = \Candidate::singleton($candID)->getID();
    $db          = \NDB_Factory::singleton()->database();
    $unformattedComments = $db->pselect(
        "SELECT entry_staff, data_entry_date,
            (SELECT Description
              FROM participant_status_options pso
              WHERE ID=psh.participant_status) AS status,
            (SELECT Description from participant_status_options pso
              WHERE ID=psh.participant_subOptions)
              AS suboption,  reason_specify
            FROM participant_status_history psh
            JOIN candidate c ON c.ID=psh.CandidateID
            WHERE c.ID=:cid",
        ['cid' => $candidateID]
    );

    return iterator_to_array($unformattedComments);
}

/**
 * Handles the fetching of Consent Status fields
 *
 * @throws DatabaseException
 *
 * @return array
 */
function getConsentStatusFields()
{
    $candID = $_GET['candID'];

    $candidate = \Candidate::singleton($candID);

    // get pscid
    $pscid = $candidate->getPSCID();

    $consentList    = [];
    $status         = [];
    $date           = [];
    $withdrawalDate = [];

    // Get consent groups
    $consentGroups = \Utility::getConsentGroups();

    // Get list of all consent types
    $consentDetails = \Utility::getConsentList();
    // Get list of consents for candidate
    $candidateConsent = $candidate->getConsents();

    foreach ($consentDetails as $consentID=>$consent) {
        $consentName = $consent['Name'];
        $consentList[$consentName] = $consent['Label'];
        $groupID = $consent['ConsentGroupID'];

        // Append consent as a child to its group
        $consentGroups[$groupID]['Children'][] = $consentName;

        if (isset($candidateConsent[$consentID])) {
            $candidateConsentID           = $candidateConsent[$consentID];
            $status[$consentName]         = $candidateConsentID['Status'];
            $date[$consentName]           = $candidateConsentID['DateGiven'];
            $withdrawalDate[$consentName] = $candidateConsentID['DateWithdrawn'];
        } else {
            $status[$consentName]         = null;
            $date[$consentName]           = null;
            $withdrawalDate[$consentName] = null;
        }
    }
    $history = getConsentStatusHistory($pscid);

    $result = [
        'pscid'           => $pscid,
        'candID'          => $candID,
        'consentStatuses' => $status,
        'consentDates'    => $date,
        'withdrawals'     => $withdrawalDate,
        'consents'        => $consentList,
        'history'         => $history,
        'consentGroups'   => $consentGroups,
    ];

    return $result;
}

/**
 * Handles the fetching of Consent Status history
 *
 * @param string $pscid current candidate's PSCID
 *
 * @throws DatabaseException
 *
 * @return array
 */
function getConsentStatusHistory($pscid)
{
    $db = (\NDB_Factory::singleton())->database();

    $historyData = $db->pselect(
        "SELECT EntryDate, DateGiven, DateWithdrawn, PSCID,
         ConsentName, ConsentLabel, Status, EntryStaff
         FROM candidate_consent_history
         WHERE PSCID=:pscid
         ORDER BY EntryDate ASC",
        ['pscid' => $pscid]
    );

    $formattedHistory = [];
    foreach ($historyData as $entry) {
          $formattedHistory[] = [
              'data_entry_date' => $entry['EntryDate'],
              'entry_staff'     => $entry['EntryStaff'],
              'consentStatus'   => $entry['Status'],
              'date'            => $entry['DateGiven'],
              'withdrawal'      => $entry['DateWithdrawn'],
              'label'           => $entry['ConsentLabel'],
              'consentType'     => $entry['ConsentName'],
          ];
    }
    return $formattedHistory;
}

/**
 * Handles the fetching of candidate's date of birth.
 *
 * @return array
 */
function getDOBFields(): array
{
    $candID      = $_GET['candID'];
    $candidateID = \Candidate::singleton($candID)->getID();
    $db          = \NDB_Factory::singleton()->database();
    // Get PSCID
    $candidateData = $db->pselectRow(
        "SELECT COALESCE(ci.Value, '') AS PSCID, c.DoB
         FROM candidate c
         LEFT JOIN candidate_identifier_types cit
             ON cit.Name = 'PSCID'
         LEFT JOIN candidate_identifiers ci
             ON ci.CandidateID = c.ID
             AND ci.CandidateIdentifierTypeID = cit.CandidateIdentifierTypeID
         WHERE c.ID = :candid",
        ['candid' => $candidateID]
    );
    $pscid         = $candidateData['PSCID'] ?? null;
    $dob           = $candidateData['DoB'] ?? null;

    // Get DoB format
    $factory = \NDB_Factory::singleton();
    $config  = $factory->config();

    $dobFormat = $config->getSetting('dobFormat');

    $dobProcessedFormat = implode("-", str_split($dobFormat, 1));
    $formattedDate      = formatCandidateDate($dob, $dobProcessedFormat);

    $result = [
        'pscid'     => $pscid,
        'candID'    => $candID,
        'dob'       => $formattedDate,
        'dobFormat' => $dobFormat,
    ];
    return $result;
}

/**
 * Handles the fetching of candidate's date of death.
 *
 * @return array
 */
function getDODFields(): array
{
    $candID      = $_GET['candID'];
    $candidateID = \Candidate::singleton($candID)->getID();
    $db          = \NDB_Factory::singleton()->database();

    $candidateData = $db->pselectRow(
        "SELECT
            COALESCE(ci.Value, '') AS PSCID,
            c.DoD,
            c.DoD_precision,
            c.DoB
        FROM candidate c
        LEFT JOIN candidate_identifier_types cit
            ON cit.Name = 'PSCID'
        LEFT JOIN candidate_identifiers ci
            ON ci.CandidateID = c.ID
            AND ci.CandidateIdentifierTypeID = cit.CandidateIdentifierTypeID
        WHERE c.ID = :candid",
        ['candid' => $candidateID]
    );
    if ($candidateData === null) {
        throw new \LorisException("Invalid candidate");
    }

    $factory = \NDB_Factory::singleton();
    $config  = $factory->config();

    // Get formatted dod
    $dodFormat = $config->getSetting('dodFormat');

    $dodProcessedFormat = implode("-", str_split($dodFormat, 1));
    $dodDate            = DateTime::createFromFormat(
        'Y-m-d',
        $candidateData['DoD'] ?? ''
    );
    $dod = $dodDate ? $dodDate->format($dodProcessedFormat) : null;

    // Get formatted dob
    $dobFormat = $config->getSetting('dobFormat');

    $dobProcessedFormat = implode("-", str_split($dobFormat, 1));
    $dob    = formatCandidateDate(
        $candidateData['DoB'] ?? null,
        $dobProcessedFormat
    );
    $result = [
        'pscid'         => $candidateData['PSCID'],
        'candID'        => $candID,
        'dod'           => $dod,
        'dob'           => $dob,
        'dod_precision' => $candidateData['DoD_precision'],
        'dodFormat'     => $config->getSetting('dodFormat'),
    ];
    return $result;
}

/**
 * Handles the fetching of candidate's diagnosis evolution.
 *
 * @return array
 */
function getDiagnosisEvolutionFields(): array
{
    $candID      = $_GET['candID'];
    $candidateID = \Candidate::singleton($candID)->getID();
    $db          = \NDB_Factory::singleton()->database();

    $pscid = $db->pselectOne(
        "SELECT COALESCE(ci.Value, '')
         FROM candidate c
         LEFT JOIN candidate_identifier_types cit
             ON cit.Name = 'PSCID'
         LEFT JOIN candidate_identifiers ci
             ON ci.CandidateID = c.ID
             AND ci.CandidateIdentifierTypeID = cit.CandidateIdentifierTypeID
         WHERE c.ID=:candID",
        ['candID' => $candidateID]
    );

    $candidateDiagnosisEvolution = iterator_to_array(
        $db->pselect(
            "SELECT
                de.Name AS TrajectoryName,
                p.Name AS Project,
                visitLabel,
                instrumentName,
                sourceField,
                Diagnosis,
                Confirmed,
                LastUpdate,
                OrderNumber
            FROM candidate_diagnosis_evolution_rel cder
            JOIN diagnosis_evolution de USING (DxEvolutionID)
            JOIN Project p USING (ProjectID)
            JOIN candidate c ON c.ID=cder.CandidateID
            WHERE c.ID=:candID",
            ['candID' => $candidateID]
        )
    );

    $projectList = \Utility::getProjectList();

    // Get all candidate's project affiliations
    $candProjIDs = $db->pselectCol(
        "SELECT DISTINCT ProjectID
        FROM session s
        JOIN candidate c on c.ID=s.CandidateID
        WHERE c.ID=:candID",
        ['candID' => $candidateID]
    );

    $candProjects    = [];
    $candidate       = \Candidate::singleton($candID);
    $latestDiagnosis = [];
    $latestConfirmedDiagnosis = [];
    foreach ($candProjIDs as $projectID) {
        $candProjects[$projectID]   = $projectList[$projectID];
        $latestDiagnosis[]          = $candidate->getLatestDiagnosis(
            \ProjectID::singleton(intval($projectID)),
            false
        );
        $latestConfirmedDiagnosis[] = $candidate->getLatestDiagnosis(
            \ProjectID::singleton(intval($projectID)),
            true
        );
    }

    // remove null results and re-index
    $latestDiagnosis          = array_values(array_filter($latestDiagnosis));
    $latestConfirmedDiagnosis = array_values(
        array_filter($latestConfirmedDiagnosis)
    );

    $result = [
        'pscid'                           => $pscid,
        'candID'                          => $candID,
        'diagnosisEvolution'              => $candidateDiagnosisEvolution,
        'latestProjectDiagnosis'          => $latestDiagnosis,
        'latestConfirmedProjectDiagnosis' => $latestConfirmedDiagnosis,
        'projects'                        => $candProjects
    ];
    return $result;
}

/**
 * Format a candidate date for display.
 *
 * Returns null when the date is null or invalid.
 *
 * @param string|null $date   Database date in Y-m-d format
 * @param string      $format Display format
 *
 * @return string|null
 */
function formatCandidateDate(?string $date, string $format): ?string
{
    if (empty($date)) {
        return null;
    }

    $dateTime = DateTime::createFromFormat('Y-m-d', $date);

    if ($dateTime === false) {
        return null;
    }

    return $dateTime->format($format);
}
