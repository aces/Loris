INSERT INTO candidate_identifier_types (
    Name,
    Format,
    IsRequired,
    IsUnique,
    AutoGenerate,
    AllowMultiple
)
VALUES (
    'CandID',
    '{RANDOM:10,FORMAT:numeric,MIN:100000,MAX:4294967295}',
    1, 1, 1, 0
);

INSERT INTO candidate_identifiers (
    CandidateID,
    CandidateIdentifierTypeID,
    Value
)
SELECT
    c.ID,
    t.CandidateIdentifierTypeID,
    c.PSCID
FROM candidate c
JOIN candidate_identifier_types t
    ON t.Name = 'PSCID'
WHERE c.PSCID IS NOT NULL
  AND c.PSCID <> ''
  AND NOT EXISTS (
      SELECT 1
      FROM candidate_identifiers ci
      WHERE ci.CandidateID = c.ID
      AND ci.CandidateIdentifierTypeID = t.CandidateIdentifierTypeID
);

INSERT INTO candidate_identifiers (
    CandidateID,
    CandidateIdentifierTypeID,
    Value
)
SELECT
    c.ID,
    t.CandidateIdentifierTypeID,
    c.ExternalID
FROM candidate c
JOIN candidate_identifier_types t
    ON t.Name = 'ExternalID'
WHERE c.ExternalID IS NOT NULL
  AND c.ExternalID <> ''
  AND NOT EXISTS (
      SELECT 1
      FROM candidate_identifiers ci
      WHERE ci.CandidateID = c.ID
        AND ci.CandidateIdentifierTypeID = t.CandidateIdentifierTypeID
);

INSERT INTO candidate_identifiers (
    CandidateID,
    CandidateIdentifierTypeID,
    Value
)
SELECT
    c.ID,
    t.CandidateIdentifierTypeID,
    CAST(c.CandID AS CHAR)
FROM candidate c
JOIN candidate_identifier_types t
    ON t.Name = 'CandID'
WHERE NOT EXISTS (
    SELECT 1
    FROM candidate_identifiers ci
    WHERE ci.CandidateID = c.ID
      AND ci.CandidateIdentifierTypeID = t.CandidateIdentifierTypeID
);

ALTER TABLE candidate
    DROP COLUMN CandID,
    DROP COLUMN PSCID,
    DROP COLUMN ExternalID;