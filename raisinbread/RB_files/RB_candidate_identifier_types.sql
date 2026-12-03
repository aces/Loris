SET FOREIGN_KEY_CHECKS=0;
TRUNCATE TABLE `candidate_identifier_types`;
LOCK TABLES `candidate_identifier_types` WRITE;
INSERT INTO `candidate_identifier_types` (`CandidateIdentifierTypeID`, `Name`, `Format`, `IsRequired`, `IsUnique`, `AutoGenerate`, `AllowMultiple`, `permID`) VALUES (1,'PSCID','{SITE:ALIAS}{SEQUENCE:4,FORMAT:alphanumeric,PADDING:0}',1,1,1,0,NULL);
INSERT INTO `candidate_identifier_types` (`CandidateIdentifierTypeID`, `Name`, `Format`, `IsRequired`, `IsUnique`, `AutoGenerate`, `AllowMultiple`, `permID`) VALUES (2,'CandID','{RANDOM:10,FORMAT:numeric,MIN:100000,MAX:4294967295}',1,1,1,0,NULL);
UNLOCK TABLES;
SET FOREIGN_KEY_CHECKS=1;
