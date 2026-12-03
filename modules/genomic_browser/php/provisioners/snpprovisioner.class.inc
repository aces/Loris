<?php declare(strict_types=1);

namespace LORIS\genomic_browser\provisioners;

/**
 * The SnpProvisioner class.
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
class SnpProvisioner extends \LORIS\Data\Provisioners\DBObjectProvisioner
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
                co.title AS _Cohort,
                externalid.Value AS _externalID,
                candidate.RegistrationCenterID as _centerID,
                candidate.RegistrationProjectID as _projectID,
                SNP.Chromosome AS _Chromosome,
                SNP.Strand AS _Strand,
                SNP.StartLoc AS _StartLoc,
                SNP.EndLoc AS _EndLoc,
                SNP.OfficialSymbol AS _Gene_Symbol,
                SNP.OfficialName AS _Gene_Name,
                genotyping_platform.Name AS _Platform,
                SNP.rsID AS _rsID,
                SNP.SNPExternalName AS _SNP_Name,
                SNP.Description AS _SNP_Description,
                SNP.SNPExternalSource AS _External_Source,
                SNP_candidate_rel.AlleleA AS _Allele_A,
                SNP_candidate_rel.AlleleB AS _Allele_B,
                SNP.ReferenceBase AS _Reference_Base,
                SNP.MinorAllele AS _Minor_Allele,
                SNP_candidate_rel.ArrayReport AS _Array_Report,
                SNP.Markers AS _Markers,
                SNP_candidate_rel.ValidationMethod AS _Validation_Method,
                SNP_candidate_rel.Validated AS _Validated,
                SNP.FunctionPrediction AS _Function_Prediction,
                SNP.Damaging AS _Damaging,
                SNP_candidate_rel.GenotypeQuality AS _Genotype_Quality,
                SNP.ExonicFunction AS _Exonic_Function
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
                LEFT JOIN cohort AS co
                    ON (cohort.CohortID = co.CohortID)
                LEFT JOIN psc ON (psc.CenterID = candidate.RegistrationCenterID)
                JOIN SNP_candidate_rel
                    ON (candidate.ID = SNP_candidate_rel.CandidateID)
                LEFT JOIN SNP ON (SNP.SNPID = SNP_candidate_rel.SNPID)
                LEFT JOIN genotyping_platform
                    ON (SNP_candidate_rel.PlatformID =
                        genotyping_platform.PlatformID)
            WHERE
                candidate.Entity_type = 'Human'
                AND candidate.Active = 'Y'
            ",
            [],
            '\LORIS\genomic_browser\Models\SnpDTO'
        );
    }
}
