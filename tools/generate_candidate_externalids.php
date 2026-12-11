#!/usr/bin/env php
<?php declare(strict_types=1);

/**
 * Script generating an externalID for each candidate
 * where external ID is NULL.
 * Config useExternalID property must be set.
 *
 * Take an optional argument to reset all the externalID to NULL
 * before running the algorithm
 *
 * Ways to use this script:
 * -- display a help screen
 * generate_candidate_externalids.php help
 *
 * -- to fix missing external IDS on candidates
 * generate_candidate_externalids.php
 *
 * -- to reset all candidates external IDs and regenerate them
 * generate_candidate_externalids.php reset
 *
 * PHP Version 8
 *
 * @category Main
 * @package  Loris
 * @author   Laetitia Fesselier <laetitia.fesselier@mcin.ca>
 * @license  Loris license
 * @link     https://www.github.com/aces/Loris/
 */

require_once __DIR__ . "/../tools/generic_includes.php";

$reset = false;
if ((isset($argv[1]) && $argv[1] === "reset")) {
    $reset = true;
}

/**
 * HELP SCREEN
 * display and stop processing if action=help
 */
if ((isset($argv[1]) && $argv[1] == 'help')) {
    fwrite(STDERR, "Usage: \n\n");
    fwrite(STDERR, "Display a help screen:\n");
    fwrite(STDERR, "generate_candidate_externalids.php help\n\n");

    fwrite(STDERR, "To fix missing external IDS on candidates:\n");
    fwrite(STDERR, "generate_candidate_externalids.php\n\n");

    fwrite(STDERR, "To reset all candidates external IDs and regenerate them:\n");
    fwrite(STDERR, "generate_candidate_externalids.php reset\n\n");

    return;
}

echo "\n---------------------------------------------------------------\n\n".
    "  This script will generate an externalID for each candidate \n".
    "  with misssing external ID.\n".
    "\n---------------------------------------------------------------\n\n";

if ($config->getSetting('useExternalID') !== 'true') {
    echo "ERROR: useExternalID is deactivated in your config. \n"
         . "Please activate it before running this script.\n\n";
    exit(1);
}

$identifierTypeController = new \LORIS\IdentifierTypeController($DB);
$identifierController     = new \LORIS\CandidateIdentifierController($DB);

$identifierType = $identifierTypeController->getIdentifierTypeFromName(
    'ExternalID'
);

if (!$identifierType->autoGenerate) {
    throw new \ConfigurationException(
        'Generation method must be either `sequential` or `random`.'
    );
}

// Get all Candidates
$cands = $DB->pselect(
    "SELECT c.ID,
        candid.Value AS CandID,
        externalid.Value AS ExternalID,
        externalid.CandidateIdentifierID AS ExternalIdentifierID,
        c.RegistrationCenterID AS site,
        c.RegistrationProjectID AS project
     FROM candidate c
     LEFT JOIN candidate_identifier_types ct
         ON ct.Name = 'CandID'
     LEFT JOIN candidate_identifiers candid
         ON candid.CandidateID = c.ID
         AND candid.CandidateIdentifierTypeID = ct.CandidateIdentifierTypeID
     LEFT JOIN candidate_identifier_types et
         ON et.Name = 'ExternalID'
     LEFT JOIN candidate_identifiers externalid
         ON externalid.CandidateID = c.ID
         AND externalid.CandidateIdentifierTypeID = et.CandidateIdentifierTypeID
     WHERE c.Entity_type <> 'Scanner'",
    []
);

$i = 0;
// Update all candidates external IDs
foreach ($cands as $cand) {
    if (!$reset && !is_null($cand['ExternalID'])) {
        continue;
    }

    $site    = \Site::singleton(new \CenterID(strval($cand['site'])));
    $project = \Project::getProjectFromID(new \ProjectID(strval($cand['project'])));

    $externalID = (new \CandidateIdentifierGenerator(
        $DB,
        $identifierType,
        $site->getSiteAlias(),
        $project->getAlias()
    ))->generate();

    echo "Candidate " . $cand['CandID'] ." external ID changed from "
         . ($cand['ExternalID'] ?? "NULL") . " to " . $externalID . "\n";

    $candidateIdentifier = new \LORIS\StudyEntities\Candidate\CandidateIdentifier(
        candidateIdentifierID: $cand['ExternalIdentifierID'] === null
            ? null
            : (int) $cand['ExternalIdentifierID'],
        candidateID: (int) $cand['ID'],
        type: $identifierType,
        value: $externalID,
    );

    if ($cand['ExternalIdentifierID'] === null) {
        $identifierController->createCandidateIdentifier($candidateIdentifier);
    } else {
        $identifierController->updateCandidateIdentifier($candidateIdentifier);
    }
    $i++;
}

echo "\nUpdated " . $i . " candidate external ID(s). \n\n";


