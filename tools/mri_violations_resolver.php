#!/usr/bin/env php
<?php declare(strict_types=1);

/**
 * This script is used to move mri violations to the resolved tab in bulk.
 * This is the first step for a project that wants to insert scans that were
 * previously excluded.
 * Just modify the where clause and test on the front end with same filter first.
 *
 * Usage: php mri_violations_resolver.php [confirm]
 *
 * PHP Version 8
 *
 * @category MRI
 * @package  Main
 * @author   Gregory Luneau <gregory.luneau@mcgill.ca>
 * @license  Loris License
 * @link     https://www.github.com/aces/Loris/
 */
require_once __DIR__ . "/generic_includes.php";

$confirm = false;
if (isset($argv[1]) && $argv[1] === "confirm") {
    $confirm = true;
}

// Query as it is in the mri violation module
// It is complete as it apears in the module for two reasons:
//   1. for reproducibility, this tools expects that you have validated your search
//      in LORIS front end first.
//   2. for future feature improvements that will use currently unused part of this
//      query.
$query = "SELECT v.PatientName, v.Project, v.Cohort, v.Site, v.TimeRun,
          v.MincFile, v.Series_Description as Series_Description_Or_Scan_Type,
          v.Problem, v.SeriesUID, v.hash, v.join_id, v.Resolved FROM (
            SELECT PatientName as PatientName,
                time_run as TimeRun,
                s.ProjectID as Project,
                s.CohortID as Cohort,
                minc_location as MincFile,
                series_description as Series_Description,
                'Could not identify scan type' as Problem,
                SeriesUID,
            md5(concat_WS(':',minc_location,PatientName,SeriesUID,time_run)) as hash,
                mri_protocol_violated_scans.ID as join_id,
                p.CenterID as Site,
                violations_resolved.Resolved as Resolved
            FROM mri_protocol_violated_scans
            LEFT JOIN violations_resolved
            ON (violations_resolved.ExtID=mri_protocol_violated_scans.ID
            AND violations_resolved.TypeTable='mri_protocol_violated_scans')
            LEFT JOIN candidate c
            ON (mri_protocol_violated_scans.CandidateID = c.ID)
            LEFT JOIN session s
            ON (mri_protocol_violated_scans.CandidateID = s.CandidateID)
            LEFT JOIN psc p
            ON (p.CenterID = s.CenterID)
            WHERE Resolved is NULL UNION SELECT PatientName,
                TimeRun,
                s.ProjectID as Project,
                s.CohortID as Cohort,
                MincFile,
                mst.MriScanTypeName as ScanType,
                'Protocol Violation',
                SeriesUID,
                md5(concat_WS(':',MincFile,PatientName,SeriesUID,TimeRun)) as hash,
                mri_violations_log.LogID as join_id,
                p.CenterID as Site,
                violations_resolved.Resolved as Resolved
            FROM mri_violations_log
            LEFT JOIN mri_scan_type mst
            ON (mst.MriScanTypeID=mri_violations_log.MriScanTypeID)
            LEFT JOIN violations_resolved
            ON (violations_resolved.ExtID=mri_violations_log.LogID
            AND violations_resolved.TypeTable='mri_violations_log')
            LEFT JOIN candidate c
            ON (mri_violations_log.CandidateID=c.ID)
            LEFT JOIN session s
            ON (mri_violations_log.CandidateID = s.CandidateID)
            LEFT JOIN psc p
            ON (p.CenterID = s.CenterID)
            WHERE Resolved is NULL UNION SELECT PatientName,
                TimeRun,
                s.ProjectID as Project,
                s.CohortID as Cohort,
                MincFile,
                null,
                Reason,
                SeriesUID,
                md5(concat_WS(':',MincFile,PatientName,SeriesUID,TimeRun)) as hash,
                MRICandidateErrors.ID as join_id,
                p.CenterID as Site,
                violations_resolved.Resolved as Resolved
            FROM MRICandidateErrors
            LEFT JOIN violations_resolved
            ON (violations_resolved.ExtID=MRICandidateErrors.ID
            AND violations_resolved.TypeTable='MRICandidateErrors')
            LEFT JOIN candidate_identifier_types pt
            ON (pt.Name='PSCID')
            LEFT JOIN candidate_identifiers pscid
            ON (SUBSTRING_INDEX(MRICandidateErrors.PatientName,'_',1)=pscid.Value
            AND pscid.CandidateIdentifierTypeID=pt.CandidateIdentifierTypeID)
            LEFT JOIN candidate c
            ON (pscid.CandidateID=c.ID)
            LEFT JOIN session s
            ON (c.ID = s.CandidateID)
            LEFT JOIN psc p
            ON (p.CenterID = s.CenterID)
            WHERE Resolved is NULL)
            as v WHERE
            v.problem = :pr and
            v.series_description like :sd
            ORDER BY v.TimeRun DESC";

// Filter values to modify
$where   = [
    'pr' => 'Protocol Violation',
    'sd' => '%t1%',
];
$results = $DB->pselect($query, $where);

foreach ($results as $result) {
    $newlyResolved         = [];
    $newlyResolved['hash'] = $result['hash'];
    $newlyResolved['Resolved']   = 'inserted_flag';
    $newlyResolved['User']       = get_current_user();
    $newlyResolved['ChangeDate'] = date("Y-m-d H:i:s");
    $newlyResolved['TypeTable']  = 'mri_violations_log';
    $newlyResolved['ExtID']      = $result['join_id'];

    // Does a hash and a ExtID already exists?
    $row = $DB->pselectRow(
        "SELECT * FROM violations_resolved
        WHERE hash = :ha and ExtID = :ex ",
        ['ha' => $result['hash'], 'ex' => $result['join_id']]
    );

    // Insert if new
    if (empty($row)) {
        if ($confirm) {
            $DB->insert('violations_resolved', $newlyResolved);
            print "inserting\t";
        }
        print_r($newlyResolved);
    } else {
        print "skip\n";
    }
}
