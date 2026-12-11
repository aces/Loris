<?php declare(strict_types=1);

namespace LORIS\genomic_browser\provisioners;

/**
 * The ProfileProvisioner class.
 *
 * PHP version 7
 *
 * @category Genomics
 * @package  Main
 * @author   Xavier Lecours <xavier.lecours@mcin.ca>
 *           Alizée Wickenheiser <alizee.wickenheiser@mcin.ca>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://github.com/aces/Loris
 */
class ProfileProvisioner extends \LORIS\Data\Provisioners\DBObjectProvisioner
{
    /**
     * Create a RowProvisioner
     */
    function __construct()
    {
        parent::__construct(
            "
            SELECT
                psc.Name AS _PSC,
                candid.Value AS _DCCID,
                pscid.Value AS _PSCID,
                candidate.Sex AS _Sex,
                subproj.title AS _Cohort,
                externalid.Value AS _externalID,
                candidate.RegistrationCenterID as _centerID,
                candidate.RegistrationProjectID as _projectID,
                CASE WHEN EXISTS (
                    SELECT
                        genomicfileid
                    FROM
                        genomic_candidate_files_rel gcfr
                    WHERE
                        candidate.ID = gcfr.CandidateID) THEN
                    'Y'
                ELSE
                    'N'
                END AS _File, CASE WHEN EXISTS (
                    SELECT
                        snpid
                    FROM
                        SNP_candidate_rel scr
                    WHERE
                        candidate.ID = scr.CandidateID) THEN
                    'Y'
                ELSE
                    'N'
                END AS _SNP, CASE WHEN EXISTS (
                    SELECT
                        cnvid
                    FROM
                        CNV cnv
                    WHERE
                        candidate.ID = cnv.CandidateID) THEN
                    'Y'
                ELSE
                    'N'
                END AS _CNV, CASE WHEN EXISTS (
                    SELECT
                        cpg_name
                    FROM
                        genomic_sample_candidate_rel gscr
                    LEFT JOIN genomic_cpg USING (sample_label)
                WHERE
                    candidate.ID = gscr.CandidateID) THEN
                    'Y'
                ELSE
                    'N'
                END AS _CPG
            FROM
                candidate
                LEFT JOIN candidate_identifier_types ct ON ct.Name='CandID'
                LEFT JOIN candidate_identifiers candid
                    ON candid.CandidateID=candidate.ID
                    AND candid.CandidateIdentifierTypeID=ct.CandidateIdentifierTypeID
                LEFT JOIN candidate_identifier_types pt ON pt.Name='PSCID'
                LEFT JOIN candidate_identifiers pscid
                    ON pscid.CandidateID=candidate.ID
                    AND pscid.CandidateIdentifierTypeID=pt.CandidateIdentifierTypeID
                LEFT JOIN candidate_identifier_types et ON et.Name='ExternalID'
                LEFT JOIN candidate_identifiers externalid
                    ON externalid.CandidateID=candidate.ID
                    AND externalid.CandidateIdentifierTypeID
                    =et.CandidateIdentifierTypeID
                LEFT JOIN (
                    SELECT
                        s.CandidateID,
                        min(s.cohortID) AS CohortID
                    FROM session s
                    GROUP BY
                        s.CandidateID
                ) AS cohort ON (cohort.CandidateID = candidate.ID)
                LEFT JOIN cohort AS subproj
                    ON (cohort.CohortID = subproj.CohortID)
                LEFT JOIN psc ON (psc.CenterID = candidate.RegistrationCenterID)
            WHERE
                candidate.Entity_type = 'Human'
                AND candidate.Active = 'Y'
            ",
            [],
            '\LORIS\genomic_browser\Models\ProfileDTO'
        );
    }
}
