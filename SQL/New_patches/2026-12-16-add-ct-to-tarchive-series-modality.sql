-- Add CT to the modalities accepted by the DICOM archive series table so that
-- CT series (CT-only and PET/CT studies) can be inserted by the DICOM importer.
ALTER TABLE `tarchive_series` MODIFY `Modality` ENUM ('MR', 'PT', 'CT') DEFAULT NULL;
