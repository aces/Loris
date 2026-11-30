-- Add per-module default S3 buckets so that media files, document
-- repository files and issue tracker attachments can be stored in AWS S3.

INSERT INTO ConfigSettings (
    Name,
    Description,
    Visible,
    AllowMultiple,
    DataType,
    CategoryID,
    Label,
    OrderNumber
)
SELECT
    'AWS_S3_Default_Bucket_Media',
    'Default bucket for LORIS to use for accessing media files in S3.',
    1,
    0,
    'text',
    ID,
    'AWS S3 Default Bucket for Media',
    4
FROM ConfigCategories
WHERE Name = 'aws';

INSERT INTO ConfigSettings (
    Name,
    Description,
    Visible,
    AllowMultiple,
    DataType,
    CategoryID,
    Label,
    OrderNumber
)
SELECT
    'AWS_S3_Default_Bucket_Document_Repository',
    'Default bucket for LORIS to use for accessing Document Repository files in S3.',
    1,
    0,
    'text',
    ID,
    'AWS S3 Default Bucket for Document Repository',
    5
FROM ConfigCategories
WHERE Name = 'aws';

INSERT INTO ConfigSettings (
    Name,
    Description,
    Visible,
    AllowMultiple,
    DataType,
    CategoryID,
    Label,
    OrderNumber
)
SELECT
    'AWS_S3_Default_Bucket_Issue_Tracker',
    'Default bucket for LORIS to use for accessing Issue Tracker files in S3.',
    1,
    0,
    'text',
    ID,
    'AWS S3 Default Bucket for Issue Tracker',
    6
FROM ConfigCategories
WHERE Name = 'aws';

INSERT INTO Config (ConfigID, Value)
SELECT ID, ''
FROM ConfigSettings
WHERE Name = 'AWS_S3_Default_Bucket_Media';

INSERT INTO Config (ConfigID, Value)
SELECT ID, ''
FROM ConfigSettings
WHERE Name = 'AWS_S3_Default_Bucket_Document_Repository';

INSERT INTO Config (ConfigID, Value)
SELECT ID, ''
FROM ConfigSettings
WHERE Name = 'AWS_S3_Default_Bucket_Issue_Tracker';
